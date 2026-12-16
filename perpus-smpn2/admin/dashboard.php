<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

$judul_halaman = "Dashboard";
$total_judul = $koneksi->query("SELECT COUNT(*) n FROM buku")->fetch_assoc()["n"];
$total_siswa = $koneksi->query("SELECT COUNT(*) n FROM users WHERE role='siswa'")->fetch_assoc()["n"];
$dipinjam    = $koneksi->query("SELECT COUNT(*) n FROM peminjaman WHERE status='dipinjam'")->fetch_assoc()["n"];
$rt = $koneksi->query("SELECT COUNT(*) AS buku, COUNT(DISTINCT user_id) AS siswa,
                              COALESCE(SUM(DATEDIFF(CURDATE(), tgl_jatuh_tempo)), 0) AS hari
                       FROM peminjaman WHERE status = 'dipinjam' AND tgl_jatuh_tempo < CURDATE()")->fetch_assoc();
$terlambat   = (int)$rt["buku"];
$denda_total = (int)$rt["hari"] * DENDA_PER_HARI;

require "../includes/header_admin.php";
?>
<div class="banner" role="img" aria-label="Gedung SMP Negeri 2 Gorontalo"><span>Panel Admin Perpustakaan</span></div>
<h1>Halo, <?= h($_SESSION["nama"]) ?></h1>

<?php if ($terlambat > 0): ?>
  <div class="banner-denda" role="alert">
    <b>Denda berjalan: <?= rupiah($denda_total) ?></b>
    <span><?= $terlambat ?> buku terlambat dari <?= (int)$rt["siswa"] ?> siswa. Denda dihitung otomatis dan bertambah setiap hari.</span>
    <a href="peminjaman.php?tampil=terlambat">Lihat yang terlambat</a>
  </div>
<?php endif; ?>

<div class="ringkasan">
  <div><b><?= (int)$total_judul ?></b><span>judul buku</span></div>
  <div><b><?= (int)$total_siswa ?></b><span>siswa terdaftar</span></div>
  <div><b><?= (int)$dipinjam ?></b><span>sedang dipinjam</span></div>
  <div><b class="<?= $terlambat ? "merah" : "" ?>"><?= $terlambat ?></b><span>terlambat</span></div>
  <div><b class="<?= $denda_total ? "merah" : "" ?>"><?= rupiah($denda_total) ?></b><span>denda berjalan</span></div>
</div>

<p class="aksi-cepat">
  <a class="tombol" href="pinjam_form.php">Catat peminjaman</a>
  <a class="tombol" href="peminjaman.php">Lihat peminjaman</a>
  <a class="tombol" href="siswa.php">Kelola siswa</a>
  <a class="tombol" href="buku.php">Kelola buku</a>
</p>
<?php require "../includes/footer_admin.php"; ?>
