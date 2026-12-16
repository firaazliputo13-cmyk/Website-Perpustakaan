<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

$id = (int)($_GET["id"] ?? 0);
$u  = ["nama" => "", "nis" => "", "kelas" => ""];

if ($id > 0) {
    $s = $koneksi->prepare("SELECT nama, nis, kelas FROM users WHERE id = ? AND role = 'siswa'");
    $s->bind_param("i", $id);
    $s->execute();
    $data = $s->get_result()->fetch_assoc();
    if (!$data) {
        flash("error", "Siswa tidak ditemukan.");
        header("Location: siswa.php");
        exit;
    }
    $u = $data;
}
if (!empty($_SESSION["old"])) {
    $u = array_merge($u, $_SESSION["old"]);
    unset($_SESSION["old"]);
}

$judul_halaman = $id > 0 ? "Ubah siswa" : "Tambah siswa";
require "../includes/header_admin.php";
?>
<h1><?= $judul_halaman ?></h1>

<form class="form-buku" method="post" action="siswa_simpan.php">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="id" value="<?= $id ?>">

  <label for="nama">Nama lengkap</label>
  <input id="nama" name="nama" required maxlength="100" value="<?= h($u["nama"]) ?>">

  <label for="nis">NIS (dipakai untuk login)</label>
  <input id="nis" name="nis" required maxlength="20" value="<?= h($u["nis"]) ?>">

  <label for="kelas">Kelas (contoh: 7A)</label>
  <input id="kelas" name="kelas" maxlength="10" value="<?= h($u["kelas"] ?? "") ?>">

  <label for="password"><?= $id > 0 ? "Password baru (kosongkan jika tidak diubah)" : "Password awal (minimal 6 karakter)" ?></label>
  <input id="password" name="password" type="text" minlength="6" autocomplete="off" <?= $id > 0 ? "" : "required" ?>>

  <div class="aksi-form">
    <button type="submit">Simpan</button>
    <a href="siswa.php">Batal</a>
  </div>
</form>
<?php require "../includes/footer_admin.php"; ?>
