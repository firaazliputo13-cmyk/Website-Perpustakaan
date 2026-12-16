<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

$judul_halaman = "Kelola buku";
$q    = trim($_GET["q"] ?? "");
$like = "%" . $q . "%";

$stmt = $koneksi->prepare(
  "SELECT b.*, k.nama_kategori
   FROM buku b JOIN kategori k ON k.id = b.kategori_id
   WHERE b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ?
   ORDER BY b.judul"
);
$stmt->bind_param("sss", $like, $like, $like);
$stmt->execute();
$hasil = $stmt->get_result();

require "../includes/header_admin.php";
?>
<div class="judul-baris">
  <h1>Kelola buku</h1>
  <a class="tombol" href="buku_form.php">Tambah buku</a>
</div>

<form class="cari" method="get">
  <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari judul, penulis, atau kode" aria-label="Cari buku">
  <button type="submit">Cari</button>
</form>

<?php if ($hasil->num_rows === 0): ?>
  <p class="kosong">Tidak ada buku yang cocok. Coba kata kunci lain atau tambahkan buku baru.</p>
<?php else: ?>
  <div class="tabel-bungkus">
  <table class="tabel">
    <thead><tr><th>Sampul</th><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Stok</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php while ($b = $hasil->fetch_assoc()): ?>
      <tr>
        <td class="kolom-sampul"><?= sampul_html($b, "../", "kecil") ?></td>
        <td><?= htmlspecialchars($b["judul"]) ?>
          <?php if (!$b["dapat_dipinjam"]): ?><small class="label">baca di tempat</small><?php endif; ?></td>
        <td><?= htmlspecialchars($b["penulis"] ?? "-") ?></td>
        <td><?= htmlspecialchars($b["nama_kategori"]) ?></td>
        <td><?= (int)$b["stok"] ?> / <?= (int)$b["jumlah"] ?></td>
        <td class="aksi">
          <a href="buku_form.php?id=<?= (int)$b["id"] ?>">Ubah</a>
          <form method="post" action="buku_hapus.php"
                onsubmit="return confirm('Hapus buku ini? Tindakan ini tidak bisa dibatalkan.')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= (int)$b["id"] ?>">
            <button class="hapus" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
<?php require "../includes/footer_admin.php"; ?>
