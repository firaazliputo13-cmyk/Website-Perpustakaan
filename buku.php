<?php
require "../includes/auth.php";
wajib_login("siswa");
require "../config/koneksi.php";

$id  = (int)($_GET["id"] ?? 0);
$uid = (int)$_SESSION["user_id"];

$s = $koneksi->prepare("SELECT b.*, k.nama_kategori FROM buku b JOIN kategori k ON k.id = b.kategori_id WHERE b.id = ?");
$s->bind_param("i", $id);
$s->execute();
$b = $s->get_result()->fetch_assoc();
if (!$b) {
    flash("error", "Buku tidak ditemukan.");
    header("Location: katalog.php");
    exit;
}

// Status peminjam, supaya tombol hanya aktif kalau memang boleh meminjam
$a = $koneksi->prepare(
    "SELECT COUNT(*) AS aktif,
            COALESCE(SUM(tgl_jatuh_tempo < CURDATE()), 0) AS telat,
            COALESCE(SUM(buku_id = ?), 0) AS sama
     FROM peminjaman WHERE user_id = ? AND status = 'dipinjam'"
);
$a->bind_param("ii", $id, $uid);
$a->execute();
$r = $a->get_result()->fetch_assoc();

$alasan = null;
if (!$b["dapat_dipinjam"])            $alasan = "Buku ini hanya boleh dibaca di tempat (perpustakaan).";
elseif ((int)$b["stok"] < 1)          $alasan = "Semua eksemplar sedang dipinjam. Coba lagi nanti.";
elseif ((int)$r["sama"] > 0)          $alasan = "Kamu sedang meminjam buku ini.";
elseif ((int)$r["aktif"] >= MAKS_PINJAM) $alasan = "Kamu sudah meminjam " . MAKS_PINJAM . " buku (batas maksimal). Kembalikan salah satu dulu.";
elseif ((int)$r["telat"] > 0)         $alasan = "Kamu punya buku terlambat. Kembalikan dulu agar bisa meminjam lagi.";

$tempo = date("d/m/Y", strtotime("+" . MASA_PINJAM . " days"));
$judul_halaman = $b["judul"];
require "../includes/header_siswa.php";
?>
<p><a class="kembali-kiri" href="katalog.php">← Kembali ke katalog</a></p>

<article class="detail-buku">
  <div class="sampul-besar"><?= sampul_html($b) ?></div>
  <div>
    <p class="kat"><?= h($b["nama_kategori"]) ?></p>
    <h1><?= h($b["judul"]) ?></h1>
    <p class="penulis"><?= h($b["penulis"] ?? "Penulis tidak dicantumkan") ?></p>

    <dl class="rincian">
      <div><dt>Tersedia</dt><dd><?= (int)$b["stok"] ?> dari <?= (int)$b["jumlah"] ?> eksemplar</dd></div>
      <?php if ($b["kode_buku"]): ?><div><dt>Kode buku</dt><dd><?= h($b["kode_buku"]) ?></dd></div><?php endif; ?>
      <div><dt>Masa pinjam</dt><dd><?= MASA_PINJAM ?> hari (jatuh tempo <?= $tempo ?> jika dipinjam hari ini)</dd></div>
    </dl>

    <?php if ($alasan): ?>
      <p class="alasan"><?= h($alasan) ?></p>
      <button class="tombol-besar" type="button" disabled>Pinjam buku ini</button>
    <?php else: ?>
      <form method="post" action="pinjam_simpan.php"
            onsubmit="return confirm('Pinjam buku ini selama <?= MASA_PINJAM ?> hari? Jatuh tempo <?= $tempo ?>.')">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="buku_id" value="<?= (int)$b["id"] ?>">
        <button class="tombol-besar" type="submit">Pinjam buku ini</button>
      </form>
      <p class="sub">Setelah meminjam, ambil bukunya di meja layanan dengan kartu pelajar.</p>
    <?php endif; ?>
  </div>
</article>
<?php require "../includes/footer_siswa.php"; ?>
