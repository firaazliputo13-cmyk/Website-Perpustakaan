<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";
require "../includes/gambar.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: buku.php");
    exit;
}
cek_csrf();

$id      = (int)($_POST["id"] ?? 0);
$judul   = trim($_POST["judul"] ?? "");
$penulis = trim($_POST["penulis"] ?? "");
$kode    = trim($_POST["kode_buku"] ?? "");
$kat     = (int)($_POST["kategori_id"] ?? 0);
$jumlah  = (int)($_POST["jumlah"] ?? 0);
$boleh   = isset($_POST["dapat_dipinjam"]) ? 1 : 0;

$penulis = $penulis === "" ? null : $penulis;
$kode    = $kode === "" ? null : $kode;

function kembali_ke_form($id, $pesan) {
    flash("error", $pesan);
    $_SESSION["old"] = [
        "judul" => $_POST["judul"] ?? "", "penulis" => $_POST["penulis"] ?? "",
        "kode_buku" => $_POST["kode_buku"] ?? "", "kategori_id" => (int)($_POST["kategori_id"] ?? 0),
        "jumlah" => (int)($_POST["jumlah"] ?? 1), "dapat_dipinjam" => isset($_POST["dapat_dipinjam"]) ? 1 : 0,
    ];
    header("Location: buku_form.php" . ($id > 0 ? "?id=$id" : ""));
    exit;
}

// Validasi
if ($judul === "" || mb_strlen($judul) > 200) {
    kembali_ke_form($id, "Judul wajib diisi (maksimal 200 huruf).");
}
if ($jumlah < 1 || $jumlah > 10000) {
    kembali_ke_form($id, "Jumlah eksemplar harus antara 1 dan 10.000.");
}
$cek = $koneksi->prepare("SELECT id FROM kategori WHERE id = ?");
$cek->bind_param("i", $kat);
$cek->execute();
if ($cek->get_result()->num_rows === 0) {
    kembali_ke_form($id, "Pilih kategori yang tersedia.");
}

// Gambar sampul (opsional)
list($ok_gambar, $gambar_baru) = simpan_sampul($_FILES["gambar"] ?? ["error" => UPLOAD_ERR_NO_FILE]);
if (!$ok_gambar) {
    kembali_ke_form($id, $gambar_baru);
}

if ($id > 0) {
    // Gambar lama
    $g = $koneksi->prepare("SELECT gambar FROM buku WHERE id = ?");
    $g->bind_param("i", $id);
    $g->execute();
    $row_lama = $g->get_result()->fetch_assoc();
    if (!$row_lama) {
        flash("error", "Buku tidak ditemukan.");
        header("Location: buku.php");
        exit;
    }
    $gambar = $row_lama["gambar"];
    if ($gambar_baru !== null) {
        hapus_sampul($gambar);
        $gambar = $gambar_baru;
    } elseif (isset($_POST["hapus_gambar"])) {
        hapus_sampul($gambar);
        $gambar = null;
    }

    // Hitung eksemplar yang sedang dipinjam supaya stok tetap benar
    $s = $koneksi->prepare("SELECT COUNT(*) n FROM peminjaman WHERE buku_id = ? AND status = 'dipinjam'");
    $s->bind_param("i", $id);
    $s->execute();
    $dipinjam = (int)$s->get_result()->fetch_assoc()["n"];

    if ($jumlah < $dipinjam) {
        kembali_ke_form($id, "Jumlah tidak boleh kurang dari $dipinjam, karena sebanyak itu sedang dipinjam.");
    }
    $stok = $jumlah - $dipinjam;

    $u = $koneksi->prepare("UPDATE buku SET kode_buku=?, judul=?, penulis=?, kategori_id=?, jumlah=?, stok=?, dapat_dipinjam=?, gambar=? WHERE id=?");
    $u->bind_param("sssiiiisi", $kode, $judul, $penulis, $kat, $jumlah, $stok, $boleh, $gambar, $id);
    $u->execute();
    flash("ok", "Perubahan buku disimpan.");
} else {
    $i = $koneksi->prepare("INSERT INTO buku (kode_buku, judul, penulis, kategori_id, jumlah, stok, dapat_dipinjam, gambar) VALUES (?,?,?,?,?,?,?,?)");
    $i->bind_param("sssiiiis", $kode, $judul, $penulis, $kat, $jumlah, $jumlah, $boleh, $gambar_baru);
    $i->execute();
    flash("ok", "Buku baru ditambahkan.");
}

header("Location: buku.php");
exit;
