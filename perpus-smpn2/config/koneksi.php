<?php
// Koneksi ke database MySQL (pengaturan bawaan XAMPP)
date_default_timezone_set("Asia/Makassar");   // WITA (Gorontalo)

$host = "localhost";
$user = "root";
$pass = "";               // bawaan XAMPP: kosong
$db   = "perpus_smpn2";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($host, $user, $pass, $db);
    $koneksi->set_charset("utf8mb4");
    $koneksi->query("SET time_zone = '+08:00'");   // samakan jam MySQL dengan PHP
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die("Database belum bisa dihubungi. Pastikan MySQL di XAMPP sudah dijalankan dan database perpus_smpn2 sudah diimpor.");
}

require __DIR__ . "/pengaturan.php";
