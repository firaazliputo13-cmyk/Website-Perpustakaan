<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

$nis = trim($_GET["nis"] ?? "");
if (!empty($_SESSION["old_nis"])) {
    $nis = $_SESSION["old_nis"];
    unset($_SESSION["old_nis"]);
}

$buku = $koneksi->query("SELECT id, judul, stok FROM buku WHERE dapat_dipinjam = 1 AND stok > 0 ORDER BY judul");

$judul_halaman = "Catat peminjaman";
require "../includes/header_admin.php";
?>
<h1>Catat peminjaman</h1>
<p class="sub">Masa pinjam <?= MASA_PINJAM ?> hari, maksimal <?= MAKS_PINJAM ?> buku per siswa. Siswa yang punya buku terlambat belum bisa meminjam lagi.</p>

<form class="form-buku" method="post" action="pinjam_simpan.php">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

  <label for="nis">NIS siswa</label>
  <input id="nis" name="nis" required maxlength="20" value="<?= h($nis) ?>" autofocus>

  <label for="buku_id">Buku</label>
  <select id="buku_id" name="buku_id" required>
    <option value="">Pilih buku yang tersedia</option>
    <?php while ($b = $buku->fetch_assoc()): ?>
      <option value="<?= (int)$b["id"] ?>"><?= h($b["judul"]) ?> (stok <?= (int)$b["stok"] ?>)</option>
    <?php endwhile; ?>
  </select>

  <div class="aksi-form">
    <button type="submit">Catat peminjaman</button>
    <a href="peminjaman.php">Batal</a>
  </div>
</form>
<?php require "../includes/footer_admin.php"; ?>
