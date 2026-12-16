<?php
// Penjaga halaman + fungsi bantu (CSRF, notifikasi, format, paginasi)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Panggil di awal halaman: wajib_login("siswa") atau wajib_login("admin")
function wajib_login($role) {
    if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== $role) {
        header("Location: ../login.php");
        exit;
    }
}

// Token pengaman formulir (CSRF)
function csrf_token() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function cek_csrf() {
    if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
        http_response_code(403);
        die("Permintaan tidak valid. Kembali dan coba lagi.");
    }
}

// Notifikasi sekali tampil
function flash($jenis, $pesan) {
    $_SESSION["flash"] = [$jenis, $pesan];
}

function ambil_flash() {
    $f = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $f;
}

// Format tampilan
function rupiah($n) {
    return "Rp" . number_format((int)$n, 0, ",", ".");
}

function tgl($d) {
    return $d ? date("d/m/Y", strtotime($d)) : "-";
}

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

// Tautan nomor halaman
function paginasi($total, $per, $hal, $params = []) {
    $n = (int)ceil($total / $per);
    if ($n <= 1) return "";
    $out = '<nav class="paginasi" aria-label="Halaman">';
    for ($i = 1; $i <= $n; $i++) {
        $params["hal"] = $i;
        $url = "?" . http_build_query($params);
        $out .= $i === $hal ? "<b>$i</b>" : '<a href="' . h($url) . '">' . $i . '</a>';
    }
    return $out . "</nav>";
}

// Nama dasar file sampul otomatis dari judul (contoh: "Laskar Pelangi" -> laskar-pelangi)
function slug_judul($judul) {
    return substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$judul)), '-'), 0, 80);
}

// Tampilan sampul buku. Urutan: foto unggahan admin, lalu gambar sampul otomatis
// (uploads/sampul/auto-<judul>.jpg), terakhir sampul berwarna dengan judul.
function sampul_html(array $b, string $prefix = "../", string $kelas = "") {
    $judul = h($b["judul"] ?? "");
    $dir = __DIR__ . "/../uploads/sampul/";
    $file = "";
    $g = basename((string)($b["gambar"] ?? ""));
    if ($g !== "" && is_file($dir . $g)) {
        $file = $g;
    } else {
        $auto = "auto-" . slug_judul($b["judul"] ?? "") . ".jpg";
        if (is_file($dir . $auto)) $file = $auto;
    }
    if ($file !== "") {
        return '<img class="sampul-img ' . h($kelas) . '" src="' . h($prefix . "uploads/sampul/" . $file)
             . '" alt="Sampul buku ' . $judul . '" loading="lazy">';
    }
    $hue = ((int)($b["id"] ?? 0) * 47) % 360;
    return '<div class="sampul-kosong ' . h($kelas) . '" style="background:hsl(' . $hue . ',42%,30%)" role="img" aria-label="Sampul buku '
         . $judul . '"><span>' . $judul . '</span></div>';
}

// Denda yang sedang berjalan untuk satu siswa (dihitung langsung dari tanggal, tanpa perlu proses harian)
function ringkasan_denda(mysqli $koneksi, int $user_id): array {
    $s = $koneksi->prepare(
        "SELECT COUNT(*) AS buku, COALESCE(SUM(DATEDIFF(CURDATE(), tgl_jatuh_tempo)), 0) AS hari
         FROM peminjaman WHERE user_id = ? AND status = 'dipinjam' AND tgl_jatuh_tempo < CURDATE()"
    );
    $s->bind_param("i", $user_id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    return ["buku" => (int)$r["buku"], "denda" => (int)$r["hari"] * DENDA_PER_HARI];
}
