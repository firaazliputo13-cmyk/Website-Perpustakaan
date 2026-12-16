<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: siswa.php");
    exit;
}
cek_csrf();

$id = (int)($_POST["id"] ?? 0);

$s = $koneksi->prepare("SELECT COUNT(*) n FROM peminjaman WHERE user_id = ?");
$s->bind_param("i", $id);
$s->execute();
if ((int)$s->get_result()->fetch_assoc()["n"] > 0) {
    flash("error", "Siswa ini punya riwayat peminjaman, jadi tidak bisa dihapus agar laporan tetap utuh.");
} else {
    $d = $koneksi->prepare("DELETE FROM users WHERE id = ? AND role = 'siswa'");
    $d->bind_param("i", $id);
    $d->execute();
    flash("ok", "Siswa dihapus.");
}

header("Location: siswa.php");
exit;
