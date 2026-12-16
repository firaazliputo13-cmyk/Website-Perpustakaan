<?php
session_start();
require "config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

// Cek token formulir
if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
    $_SESSION["error"] = "Formulir kedaluwarsa. Silakan coba lagi.";
    header("Location: login.php");
    exit;
}

$nis      = trim($_POST["nis"] ?? "");
$password = $_POST["password"] ?? "";

// Prepared statement: aman dari SQL injection.
// Akun dicari lewat NIS/ID; hak akses (admin/siswa) diambil dari kolom role di database.
$stmt = $koneksi->prepare("SELECT id, nama, password, role FROM users WHERE nis = ? LIMIT 1");
$stmt->bind_param("s", $nis);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user && password_verify($password, $user["password"])) {
    session_regenerate_id(true);
    $_SESSION["user_id"] = $user["id"];
    $_SESSION["nama"]    = $user["nama"];
    $_SESSION["role"]    = $user["role"];
    header("Location: " . ($user["role"] === "admin" ? "admin/dashboard.php" : "siswa/dashboard.php"));
    exit;
}

// Pesan sengaja umum, tidak memberi tahu apakah NIS/ID atau password yang salah
$_SESSION["error"] = "NIS/ID atau password salah.";
header("Location: login.php");
exit;
