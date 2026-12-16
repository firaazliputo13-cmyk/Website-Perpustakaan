<?php
// Butuh variabel $judul_halaman. Dipanggil setelah wajib_login("siswa") dan koneksi.
$flash = ambil_flash();
$rd = ringkasan_denda($koneksi, (int)$_SESSION["user_id"]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($judul_halaman) ?> – Perpustakaan SMPN 2</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
  <header class="bar">
    <b>Perpustakaan SMPN 2 Gorontalo</b>
    <nav>
      <a href="dashboard.php">Beranda</a>
      <a href="katalog.php">Katalog</a>
      <a href="pinjaman.php">Pinjaman saya</a>
      <a href="ganti_password.php">Ganti password</a>
      <a href="../logout.php">Keluar (<?= h($_SESSION["nama"]) ?>)</a>
    </nav>
  </header>
  <main class="konten">
    <?php if ($rd["buku"] > 0): ?>
      <div class="banner-denda" role="alert">
        <b>Denda saat ini: <?= rupiah($rd["denda"]) ?></b>
        <span>Kamu punya <?= $rd["buku"] ?> buku yang terlambat dikembalikan. Denda bertambah <?= rupiah(DENDA_PER_HARI * $rd["buku"]) ?> setiap hari. Segera kembalikan ke meja layanan.</span>
        <a href="pinjaman.php">Lihat rincian</a>
      </div>
    <?php endif; ?>
    <?php if ($flash): ?>
      <p class="<?= $flash[0] === "ok" ? "pesan-info" : "pesan-error" ?>" role="status"><?= h($flash[1]) ?></p>
    <?php endif; ?>
