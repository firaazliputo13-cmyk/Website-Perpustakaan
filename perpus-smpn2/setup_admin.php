<?php
// SKRIP SEKALI PAKAI: membuat akun admin pertama + satu akun siswa untuk uji coba.
// HAPUS FILE INI setelah dipakai.
require "config/koneksi.php";

$pesan = "";
$ada = $koneksi->query("SELECT COUNT(*) AS n FROM users WHERE role='admin'")->fetch_assoc()["n"] > 0;

if (!$ada && $_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $id   = trim($_POST["id"] ?? "");
    $pw   = $_POST["password"] ?? "";

    if ($nama === "" || $id === "" || strlen($pw) < 8) {
        $pesan = "Isi semua kolom. Password minimal 8 karakter.";
    } else {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $koneksi->prepare("INSERT INTO users (nama, nis, kelas, password, role) VALUES (?, ?, NULL, ?, 'admin')");
        $stmt->bind_param("sss", $nama, $id, $hash);
        $stmt->execute();

        // Siswa uji coba (NIS 12345678, kelas 7A), password sama dengan admin
        $stmt2 = $koneksi->prepare("INSERT IGNORE INTO users (nama, nis, kelas, password, role) VALUES ('Siswa Uji Coba', '12345678', '7A', ?, 'siswa')");
        $stmt2->bind_param("s", $hash);
        $stmt2->execute();

        $ada = true;
        $pesan = "Berhasil. Akun admin dibuat. Sekarang HAPUS file setup_admin.php.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Buat akun admin pertama</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="latar-sekolah">
  <main class="login-tengah"><div class="kotak-login admin">
    <h1>Buat akun admin pertama</h1>
    <?php if ($pesan): ?><p class="pesan-info"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>

    <?php if ($ada): ?>
      <p>Akun admin sudah ada. Hapus file <b>setup_admin.php</b> dari folder proyek.</p>
      <a class="kembali" href="index.php">Ke halaman awal</a>
    <?php else: ?>
      <form method="post">
        <label for="nama">Nama petugas</label>
        <input id="nama" name="nama" required>
        <label for="id">ID petugas (untuk login)</label>
        <input id="id" name="id" required placeholder="contoh: admin">
        <label for="password">Password (minimal 8 karakter)</label>
        <input id="password" name="password" type="password" required minlength="8">
        <button type="submit">Buat akun</button>
      </form>
    <?php endif; ?>
  </div></main>
</body>
</html>
