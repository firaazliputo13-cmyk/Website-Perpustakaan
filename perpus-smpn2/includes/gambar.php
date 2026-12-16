<?php
// Penyimpanan gambar sampul buku. Gambar dibaca ulang dan disimpan sebagai JPG (maks. 600 px)
// sehingga file berbahaya yang menyamar sebagai gambar tidak ikut tersimpan.
function simpan_sampul(array $f): array {
    if (($f["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [true, null];
    if ($f["error"] !== UPLOAD_ERR_OK) return [false, "Gambar gagal diunggah. Coba lagi dengan file yang lebih kecil."];
    if ($f["size"] > 5 * 1024 * 1024) return [false, "Ukuran gambar maksimal 5 MB."];

    $info = @getimagesize($f["tmp_name"]);
    $izin = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_WEBP => "webp"];
    if (!$info || !isset($izin[$info[2]])) return [false, "Gambar harus berformat JPG, PNG, atau WebP."];

    $dir = __DIR__ . "/../uploads/sampul";
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $nama = bin2hex(random_bytes(8));

    if (function_exists("imagecreatefromstring") && function_exists("imagejpeg")) {
        $src = @imagecreatefromstring(file_get_contents($f["tmp_name"]));
        if (!$src) return [false, "File gambar tidak dapat dibaca."];
        $w = imagesx($src); $h = imagesy($src);
        $skala = min(1, 600 / max($w, $h));
        $nw = max(1, (int)round($w * $skala)); $nh = max(1, (int)round($h * $skala));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $nama .= ".jpg";
        imagejpeg($dst, "$dir/$nama", 85);
        imagedestroy($src); imagedestroy($dst);
    } else {
        $nama .= "." . $izin[$info[2]];
        if (!move_uploaded_file($f["tmp_name"], "$dir/$nama")) return [false, "Gambar gagal disimpan."];
    }
    return [true, $nama];
}

function hapus_sampul($nama) {
    if ($nama) {
        $p = __DIR__ . "/../uploads/sampul/" . basename($nama);
        if (is_file($p)) @unlink($p);
    }
}
