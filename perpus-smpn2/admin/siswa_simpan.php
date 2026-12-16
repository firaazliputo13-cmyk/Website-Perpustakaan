<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: siswa.php");
    exit;
}
cek_csrf();

$id    = (int)($_POST["id"] ?? 0);
$nama  = trim($_POST["nama"] ?? "");
$nis   = trim($_POST["nis"] ?? "");
$kelas = trim($_POST["kelas"] ?? "");
$pw    = $_POST["password"] ?? "";

function balik($id, $pesan) {
    flash("error", $pesan);
    $_SESSION["old"] = [
        "nama" => $_POST["nama"] ?? "", "nis" => $_POST["nis"] ?? "", "kelas" => $_POST["kelas"] ?? "",
    ];
    header("Location: siswa_form.php" . ($id > 0 ? "?id=$id" : ""));
    exit;
}

if ($nama === "" || mb_strlen($nama) > 100) balik($id, "Nama wajib diisi (maksimal 100 huruf).");
if (!preg_match('/^[A-Za-z0-9]{3,20}$/', $nis)) balik($id, "NIS hanya boleh huruf dan angka, 3 sampai 20 karakter.");
if (mb_strlen($kelas) > 10) balik($id, "Kelas maksimal 10 karakter.");
if ($id === 0 && strlen($pw) < 6) balik($id, "Password awal minimal 6 karakter.");
if ($id > 0 && $pw !== "" && strlen($pw) < 6) balik($id, "Password baru minimal 6 karakter.");
$kelas = $kelas === "" ? null : $kelas;

// NIS tidak boleh kembar
$cek = $koneksi->prepare("SELECT id FROM users WHERE nis = ? AND id <> ?");
$cek->bind_param("si", $nis, $id);
$cek->execute();
if ($cek->get_result()->num_rows > 0) balik($id, "NIS $nis sudah dipakai akun lain.");

if ($id > 0) {
    $ada = $koneksi->prepare("SELECT id FROM users WHERE id = ? AND role = 'siswa'");
    $ada->bind_param("i", $id);
    $ada->execute();
    if ($ada->get_result()->num_rows === 0) {
        flash("error", "Siswa tidak ditemukan.");
        header("Location: siswa.php");
        exit;
    }
    if ($pw !== "") {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $u = $koneksi->prepare("UPDATE users SET nama=?, nis=?, kelas=?, password=? WHERE id=? AND role='siswa'");
        $u->bind_param("ssssi", $nama, $nis, $kelas, $hash, $id);
    } else {
        $u = $koneksi->prepare("UPDATE users SET nama=?, nis=?, kelas=? WHERE id=? AND role='siswa'");
        $u->bind_param("sssi", $nama, $nis, $kelas, $id);
    }
    $u->execute();
    flash("ok", "Data siswa disimpan." . ($pw !== "" ? " Password sudah diganti." : ""));
} else {
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $i = $koneksi->prepare("INSERT INTO users (nama, nis, kelas, password, role) VALUES (?, ?, ?, ?, 'siswa')");
    $i->bind_param("ssss", $nama, $nis, $kelas, $hash);
    $i->execute();
    flash("ok", "Siswa baru ditambahkan.");
}

header("Location: siswa.php");
exit;
