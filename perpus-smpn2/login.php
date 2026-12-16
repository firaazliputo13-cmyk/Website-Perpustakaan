<?php
session_start();
require "config/koneksi.php";

if (isset($_SESSION["role"])) {
    header("Location: " . ($_SESSION["role"] === "admin" ? "admin/dashboard.php" : "siswa/dashboard.php"));
    exit;
}

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}
$error = $_SESSION["error"] ?? "";
unset($_SESSION["error"]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk – Perpustakaan SMP Negeri 2 Gorontalo</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="latar-sekolah">
  <main class="login-tengah">
    <div class="kotak-login">
      <p class="kecil">Perpustakaan</p>
      <h1>SMP Negeri 2 Gorontalo</h1>
      <p class="sub">Masuk untuk melanjutkan.</p>

      <?php if ($error): ?>
        <p class="pesan-error" role="alert"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <form action="proses_login.php" method="post">
        <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">

        <label for="nis">NIS (siswa) atau ID petugas (admin)</label>
        <input id="nis" name="nis" required autocomplete="username" autofocus>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">

        <button type="submit">Masuk</button>
      </form>
      <p class="bantuan">Lupa password? Hubungi petugas perpustakaan.</p>
      <a class="kembali" href="index.php">Kembali ke beranda</a>
    </div>
  </main>
</body>
</html>
