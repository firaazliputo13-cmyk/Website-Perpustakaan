<?php
// Butuh variabel $judul_halaman. Dipanggil setelah wajib_login("admin").
$flash = ambil_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($judul_halaman) ?> – Admin Perpustakaan</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
  <header class="bar admin">
    <b>Perpustakaan SMPN 2 · Admin</b>
    <nav>
      <a href="dashboard.php">Dashboard</a>
      <a href="buku.php">Buku</a>
      <a href="siswa.php">Siswa</a>
      <a href="peminjaman.php">Peminjaman</a>
      <a href="../logout.php">Keluar (<?= h($_SESSION["nama"]) ?>)</a>
    </nav>
  </header>
  <main class="konten">
    <?php if ($flash): ?>
      <p class="<?= $flash[0] === "ok" ? "pesan-info" : "pesan-error" ?>" role="status"><?= h($flash[1]) ?></p>
    <?php endif; ?>
