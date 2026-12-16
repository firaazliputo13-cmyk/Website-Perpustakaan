<?php
require "../includes/auth.php";
wajib_login("siswa");
require "../config/koneksi.php";

$uid = (int)$_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    cek_csrf();
    $lama = $_POST["lama"] ?? "";
    $baru = $_POST["baru"] ?? "";
    $ulang = $_POST["ulang"] ?? "";

    $s = $koneksi->prepare("SELECT password FROM users WHERE id = ? AND role = 'siswa'");
    $s->bind_param("i", $uid);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();

    if (!$row || !password_verify($lama, $row["password"])) {
        flash("error", "Password lama salah.");
    } elseif (strlen($baru) < 6) {
        flash("error", "Password baru minimal 6 karakter.");
    } elseif ($baru !== $ulang) {
        flash("error", "Ulangi password baru dengan sama persis.");
    } else {
        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $u = $koneksi->prepare("UPDATE users SET password = ? WHERE id = ?");
        $u->bind_param("si", $hash, $uid);
        $u->execute();
        flash("ok", "Password berhasil diganti.");
    }
    header("Location: ganti_password.php");
    exit;
}

$judul_halaman = "Ganti password";
require "../includes/header_siswa.php";
?>
<h1>Ganti password</h1>

<form class="form-buku" method="post">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

  <label for="lama">Password lama</label>
  <input id="lama" name="lama" type="password" required autocomplete="current-password">

  <label for="baru">Password baru (minimal 6 karakter)</label>
  <input id="baru" name="baru" type="password" required minlength="6" autocomplete="new-password">

  <label for="ulang">Ulangi password baru</label>
  <input id="ulang" name="ulang" type="password" required minlength="6" autocomplete="new-password">

  <div class="aksi-form">
    <button type="submit">Simpan password</button>
    <a href="dashboard.php">Batal</a>
  </div>
</form>
<?php require "../includes/footer_siswa.php"; ?>
