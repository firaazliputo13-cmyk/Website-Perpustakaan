<?php
require "../includes/auth.php";
wajib_login("siswa");
require "../config/koneksi.php";

$judul_halaman = "Beranda";
$uid = (int)$_SESSION["user_id"];

$s = $koneksi->prepare("SELECT COUNT(*) AS aktif FROM peminjaman WHERE user_id = ? AND status = 'dipinjam'");
$s->bind_param("i", $uid);
$s->execute();
$aktif = (int)$s->get_result()->fetch_assoc()["aktif"];
$rd = ringkasan_denda($koneksi, $uid);

require "../includes/header_siswa.php";
?>
<div class="banner" role="img" aria-label="Gedung SMP Negeri 2 Gorontalo"><span>Selamat datang di perpustakaan sekolah</span></div>
<h1>Halo, <?= h($_SESSION["nama"]) ?></h1>

<div class="ringkasan">
  <div><b><?= $aktif ?></b><span>buku sedang dipinjam (maks. <?= MAKS_PINJAM ?>)</span></div>
  <div><b class="<?= $rd["buku"] ? "merah" : "" ?>"><?= $rd["buku"] ?></b><span>buku terlambat</span></div>
  <div><b class="<?= $rd["denda"] ? "merah" : "" ?>"><?= rupiah($rd["denda"]) ?></b><span>denda saat ini</span></div>
</div>

<p class="aksi-cepat">
  <a class="tombol" href="katalog.php">Cari buku</a>
  <a class="tombol" href="pinjaman.php">Pinjaman saya</a>
</p>
<p class="sub">Cara meminjam: buka Katalog, klik judul buku, lalu tekan Pinjam. Setelah itu ambil bukunya di meja layanan dengan kartu pelajar. Pengembalian dicatat oleh petugas. Denda <?= rupiah(DENDA_PER_HARI) ?> per hari per buku dihitung otomatis sejak lewat jatuh tempo.</p>
<?php require "../includes/footer_siswa.php"; ?>
