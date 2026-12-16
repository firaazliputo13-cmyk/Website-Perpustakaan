<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

$judul_halaman = "Kelola siswa";
$q    = trim($_GET["q"] ?? "");
$like = "%" . $q . "%";
$per  = 25;
$hal  = max(1, (int)($_GET["hal"] ?? 1));

$c = $koneksi->prepare("SELECT COUNT(*) n FROM users WHERE role='siswa' AND (nama LIKE ? OR nis LIKE ? OR kelas LIKE ?)");
$c->bind_param("sss", $like, $like, $like);
$c->execute();
$total = (int)$c->get_result()->fetch_assoc()["n"];

$off = ($hal - 1) * $per;
$s = $koneksi->prepare(
  "SELECT u.id, u.nama, u.nis, u.kelas,
          (SELECT COUNT(*) FROM peminjaman p WHERE p.user_id = u.id AND p.status = 'dipinjam') AS aktif
   FROM users u
   WHERE u.role = 'siswa' AND (u.nama LIKE ? OR u.nis LIKE ? OR u.kelas LIKE ?)
   ORDER BY u.kelas, u.nama
   LIMIT ? OFFSET ?"
);
$s->bind_param("sssii", $like, $like, $like, $per, $off);
$s->execute();
$hasil = $s->get_result();

require "../includes/header_admin.php";
?>
<div class="judul-baris">
  <h1>Kelola siswa</h1>
  <a class="tombol" href="siswa_form.php">Tambah siswa</a>
</div>

<form class="cari" method="get">
  <input name="q" value="<?= h($q) ?>" placeholder="Cari nama, NIS, atau kelas" aria-label="Cari siswa">
  <button type="submit">Cari</button>
</form>

<?php if ($total === 0): ?>
  <p class="kosong">Belum ada siswa yang cocok. Tambahkan siswa baru atau ubah kata kunci.</p>
<?php else: ?>
  <p class="sub"><?= $total ?> siswa</p>
  <div class="tabel-bungkus">
  <table class="tabel">
    <thead><tr><th>Nama</th><th>NIS</th><th>Kelas</th><th>Dipinjam</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php while ($u = $hasil->fetch_assoc()): ?>
      <tr>
        <td><?= h($u["nama"]) ?></td>
        <td><?= h($u["nis"]) ?></td>
        <td><?= h($u["kelas"] ?? "-") ?></td>
        <td><?= (int)$u["aktif"] ?></td>
        <td class="aksi">
          <a href="pinjam_form.php?nis=<?= urlencode($u["nis"]) ?>">Pinjamkan</a>
          <a href="siswa_form.php?id=<?= (int)$u["id"] ?>">Ubah</a>
          <form method="post" action="siswa_hapus.php" onsubmit="return confirm('Hapus siswa ini? Tindakan ini tidak bisa dibatalkan.')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= (int)$u["id"] ?>">
            <button class="hapus" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  </div>
  <?= paginasi($total, $per, $hal, ["q" => $q]) ?>
<?php endif; ?>
<?php require "../includes/footer_admin.php"; ?>
