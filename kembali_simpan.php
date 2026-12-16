<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: peminjaman.php");
    exit;
}
cek_csrf();

$id = (int)($_POST["id"] ?? 0);
$tampil = in_array($_POST["tampil"] ?? "", ["aktif", "terlambat"], true) ? $_POST["tampil"] : "aktif";
$error = null;
$pesan_ok = "";

$koneksi->begin_transaction();
try {
    $p = $koneksi->prepare("SELECT id, buku_id, GREATEST(DATEDIFF(CURDATE(), tgl_jatuh_tempo), 0) AS telat
                            FROM peminjaman WHERE id = ? AND status = 'dipinjam' FOR UPDATE");
    $p->bind_param("i", $id);
    $p->execute();
    $row = $p->get_result()->fetch_assoc();

    if (!$row) {
        $error = "Data peminjaman tidak ditemukan atau sudah dikembalikan.";
    } else {
        // Denda dihitung dari hari keterlambatan dan disimpan sebagai catatan
        $denda = (int)$row["telat"] * DENDA_PER_HARI;
        $u = $koneksi->prepare("UPDATE peminjaman SET status = 'kembali', tgl_kembali = CURDATE(), denda = ? WHERE id = ?");
        $u->bind_param("ii", $denda, $id);
        $u->execute();

        $k = $koneksi->prepare("UPDATE buku SET stok = stok + 1 WHERE id = ? AND stok < jumlah");
        $k->bind_param("i", $row["buku_id"]);
        $k->execute();

        $telat = (int)$row["telat"];
        $pesan_ok = "Buku dikembalikan.";
        if ($telat > 0) {
            $pesan_ok .= " Terlambat $telat hari, denda " . rupiah($telat * DENDA_PER_HARI) . ".";
        }
    }
    if ($error) $koneksi->rollback(); else $koneksi->commit();
} catch (Throwable $e) {
    $koneksi->rollback();
    $error = "Terjadi kesalahan saat menyimpan. Coba lagi.";
}

flash($error ? "error" : "ok", $error ?: $pesan_ok);
header("Location: peminjaman.php?tampil=$tampil");
exit;
