<?php
require "../includes/auth.php";
wajib_login("siswa");
require "../config/koneksi.php";

$judul_halaman = "Katalog buku";
$q    = trim($_GET["q"] ?? "");
$kat  = (int)($_GET["kategori"] ?? 0);
$hal  = max(1, (int)($_GET["hal"] ?? 1));
$per  = 12;
$like = "%" . $q . "%";

$where = "(b.judul LIKE ? OR b.penulis LIKE ?)";
$types = "ss";
$args  = [$like, $like];
if ($kat > 0) {
    $where .= " AND b.kategori_id = ?";
    $types .= "i";
    $args[] = $kat;
}

$c = $koneksi->prepare("SELECT COUNT(*) n FROM buku b WHERE $where");
$c->bind_param($types, ...$args);
$c->execute();
$total = (int)$c->get_result()->fetch_assoc()["n"];

$s = $koneksi->prepare(
  "SELECT b.id, b.judul, b.penulis, b.gambar, b.stok, b.jumlah, b.dapat_dipinjam, k.nama_kategori
   FROM buku b JOIN kategori k ON k.id = b.kategori_id
   WHERE $where ORDER BY b.judul LIMIT ? OFFSET ?"
);
$args2 = array_merge($args, [$per, ($hal - 1) * $per]);
$s->bind_param($types . "ii", ...$args2);
$s->execute();
$hasil = $s->get_result();

$daftar_kat = $koneksi->query("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori");

require "../includes/header_siswa.php";
?>
<h1>Katalog buku</h1>
<p class="sub">Klik judul buku untuk melihat detail dan meminjamnya.</p>

<form class="cari" method="get">
  <input name="q" value="<?= h($q) ?>" placeholder="Cari judul atau penulis" aria-label="Cari buku">
  <select name="kategori" aria-label="Kategori">
    <option value="0">Semua kategori</option>
    <?php while ($k = $daftar_kat->fetch_assoc()): ?>
      <option value="<?= (int)$k["id"] ?>" <?= $kat === (int)$k["id"] ? "selected" : "" ?>><?= h($k["nama_kategori"]) ?></option>
    <?php endwhile; ?>
  </select>
  <button type="submit">Cari</button>
</form>

<?php if ($total === 0): ?>
  <p class="kosong">Tidak ada buku yang cocok. Coba kata kunci lain atau pilih Semua kategori.</p>
<?php else: ?>
  <p class="sub"><?= $total ?> buku ditemukan</p>
  <div class="grid-buku">
    <?php while ($b = $hasil->fetch_assoc()): ?>
      <article class="kartu-buku">
        <a class="sampul-link" href="buku.php?id=<?= (int)$b["id"] ?>" tabindex="-1" aria-hidden="true"><?= sampul_html($b) ?></a>
        <h2><a href="buku.php?id=<?= (int)$b["id"] ?>"><?= h($b["judul"]) ?></a></h2>
        <p class="penulis"><?= h($b["penulis"] ?? "Penulis tidak dicantumkan") ?></p>
        <p class="kat"><?= h($b["nama_kategori"]) ?></p>
        <?php if (!$b["dapat_dipinjam"]): ?>
          <span class="status kuning">Baca di tempat</span>
        <?php elseif ($b["stok"] > 0): ?>
          <span class="status hijau"><?= (int)$b["stok"] ?> tersedia · <a href="buku.php?id=<?= (int)$b["id"] ?>">Pinjam</a></span>
        <?php else: ?>
          <span class="status merah">Sedang dipinjam semua</span>
        <?php endif; ?>
      </article>
    <?php endwhile; ?>
  </div>
  <?= paginasi($total, $per, $hal, ["q" => $q, "kategori" => $kat]) ?>
<?php endif; ?>
<?php require "../includes/footer_siswa.php"; ?>
