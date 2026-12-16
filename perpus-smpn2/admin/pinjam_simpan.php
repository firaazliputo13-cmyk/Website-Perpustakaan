<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";
require "../includes/pinjam_fungsi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: peminjaman.php");
    exit;
}
cek_csrf();

$nis     = trim($_POST["nis"] ?? "");
$buku_id = (int)($_POST["buku_id"] ?? 0);

$s = $koneksi->prepare("SELECT id FROM users WHERE nis = ? AND role = 'siswa'");
$s->bind_param("s", $nis);
$s->execute();
$siswa = $s->get_result()->fetch_assoc();

if (!$siswa) {
    flash("error", "Siswa dengan NIS $nis tidak ditemukan.");
    $_SESSION["old_nis"] = $nis;
    header("Location: pinjam_form.php");
    exit;
}

$hasil = proses_pinjam($koneksi, (int)$siswa["id"], $buku_id);

if ($hasil["ok"]) {
    flash("ok", "Tercatat: " . $hasil["judul"] . " dipinjam oleh " . $hasil["nama"] . ". Jatuh tempo " . $hasil["tempo"] . ".");
    header("Location: peminjaman.php");
} else {
    flash("error", $hasil["pesan"]);
    $_SESSION["old_nis"] = $nis;
    header("Location: pinjam_form.php");
}
exit;
