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

$id = (int)($_POST["id"] ?? 0);

// Buku yang punya riwayat peminjaman tidak boleh dihapus (data laporan ikut hilang)
$s = $koneksi->prepare("SELECT COUNT(*) n FROM peminjaman WHERE buku_id = ?");
$s->bind_param("i", $id);
$s->execute();
if ((int)$s->get_result()->fetch_assoc()["n"] > 0) {
    flash("error", "Buku ini punya riwayat peminjaman, jadi tidak bisa dihapus. Ubah jumlahnya atau tandai sebagai baca di tempat.");
} else {
    $g = $koneksi->prepare("SELECT gambar FROM buku WHERE id = ?");
    $g->bind_param("i", $id);
    $g->execute();
    $lama = $g->get_result()->fetch_assoc();

    $d = $koneksi->prepare("DELETE FROM buku WHERE id = ?");
    $d->bind_param("i", $id);
    $d->execute();
    if ($lama) hapus_sampul($lama["gambar"]);
    flash("ok", "Buku dihapus.");
}

header("Location: buku.php");
exit;
