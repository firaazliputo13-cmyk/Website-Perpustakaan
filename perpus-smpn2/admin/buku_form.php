<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

$id = (int)($_GET["id"] ?? 0);

// Nilai awal; kalau mengubah buku, isi dari database
$b = ["kode_buku" => "", "judul" => "", "penulis" => "", "kategori_id" => 0, "jumlah" => 1, "dapat_dipinjam" => 1];
if ($id > 0) {
    $stmt = $koneksi->prepare("SELECT * FROM buku WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    if (!$data) {
        flash("error", "Buku tidak ditemukan.");
        header("Location: buku.php");
        exit;
    }
    $b = $data;
}
// Kalau sebelumnya ada kesalahan input, tampilkan lagi isian tadi
if (!empty($_SESSION["old"])) {
    $b = array_merge($b, $_SESSION["old"]);
    unset($_SESSION["old"]);
}

$kategori = $koneksi->query("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori");

$judul_halaman = $id > 0 ? "Ubah buku" : "Tambah buku";
require "../includes/header_admin.php";
?>
<h1><?= $judul_halaman ?></h1>

<form class="form-buku" method="post" action="buku_simpan.php" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="id" value="<?= $id ?>">

  <label for="judul">Judul buku</label>
  <input id="judul" name="judul" required maxlength="200" value="<?= htmlspecialchars($b["judul"]) ?>">

  <label for="penulis">Penulis</label>
  <input id="penulis" name="penulis" maxlength="120" value="<?= htmlspecialchars($b["penulis"] ?? "") ?>">

  <label for="kode_buku">Kode buku (boleh kosong)</label>
  <input id="kode_buku" name="kode_buku" maxlength="20" value="<?= htmlspecialchars($b["kode_buku"] ?? "") ?>">

  <label for="kategori_id">Kategori</label>
  <select id="kategori_id" name="kategori_id" required>
    <option value="">Pilih kategori</option>
    <?php while ($k = $kategori->fetch_assoc()): ?>
      <option value="<?= (int)$k["id"] ?>" <?= (int)$b["kategori_id"] === (int)$k["id"] ? "selected" : "" ?>>
        <?= htmlspecialchars($k["nama_kategori"]) ?></option>
    <?php endwhile; ?>
  </select>

  <label for="jumlah">Jumlah eksemplar</label>
  <input id="jumlah" name="jumlah" type="number" min="1" max="10000" required value="<?= (int)$b["jumlah"] ?>">

  <label for="gambar">Gambar sampul buku (JPG, PNG, atau WebP, maks. 5 MB)</label>
  <?php if ($id > 0 && !empty($b["gambar"])): ?>
    <div class="pratinjau-sampul"><?= sampul_html($b, "../") ?></div>
    <label class="centang"><input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar saat ini</label>
  <?php endif; ?>
  <input id="gambar" name="gambar" type="file" accept="image/jpeg,image/png,image/webp">

  <label class="centang">
    <input type="checkbox" name="dapat_dipinjam" value="1" <?= $b["dapat_dipinjam"] ? "checked" : "" ?>>
    Boleh dipinjam (hilangkan centang untuk buku baca di tempat)
  </label>

  <div class="aksi-form">
    <button type="submit">Simpan</button>
    <a href="buku.php">Batal</a>
  </div>
</form>
<?php require "../includes/footer_admin.php"; ?>
