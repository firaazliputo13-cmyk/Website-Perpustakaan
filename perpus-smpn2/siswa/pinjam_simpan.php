<?php
require "../includes/auth.php";
wajib_login("siswa");
require "../config/koneksi.php";
require "../includes/pinjam_fungsi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katalog.php");
    exit;
}
cek_csrf();

$buku_id = (int)($_POST["buku_id"] ?? 0);
$uid     = (int)$_SESSION["user_id"];   // selalu akun yang sedang login

$hasil = proses_pinjam($koneksi, $uid, $buku_id);

if ($hasil["ok"]) {
    flash("ok", "Berhasil meminjam \"" . $hasil["judul"] . "\". Jatuh tempo " . $hasil["tempo"] . ". Ambil bukunya di meja layanan dengan kartu pelajar.");
    header("Location: pinjaman.php");
} else {
    flash("error", $hasil["pesan"]);
    header("Location: buku.php?id=" . $buku_id);
}
exit;
