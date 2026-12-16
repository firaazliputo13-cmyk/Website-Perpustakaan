<?php
require "../includes/auth.php";
wajib_login("admin");
require "../config/koneksi.php";

$judul_halaman = "Peminjaman";
$tampil = $_GET["tampil"] ?? "aktif";
if (!in_array($tampil, ["aktif", "terlambat", "riwayat"], true)) $tampil = "aktif";

// Kondisi dipilih dari daftar tetap (bukan dari input pengguna)
$kondisi = [
    "aktif"     => "p.status = 'dipinjam'",
    "terlambat" => "p.status = 'dipinjam' AND p.tgl_jatuh_tempo < CURDATE()",
    "riwayat"   => "p.status = 'kembali'",
][$tampil];
$urut = $tampil === "riwayat" ? "p.tgl_kembali DESC, p.id DESC" : "p.tgl_jatuh_tempo ASC, p.id ASC";

$per = 25;
$hal = max(1, (int)($_GET["hal"] ?? 1));
$off = ($hal - 1) * $per;

$total = (int)$koneksi->query("SELECT COUNT(*) n FROM peminjaman p WHERE $kondisi")->fetch_assoc()["n"];

// Denda yang sedang berjalan untuk seluruh buku terlambat
$rt = $koneksi->query("SELECT COUNT(*) AS buku, COUNT(DISTINCT user_id) AS siswa,
                              COALESCE(SUM(DATEDIFF(CURDATE(), tgl_jatuh_tempo)), 0) AS hari
                       FROM peminjaman WHERE status = 'dipinjam' AND tgl_jatuh_tempo < CURDATE()")->fetch_assoc();
$total_denda = (int)$rt["hari"] * DENDA_PER_HARI;

$s = $koneksi->prepare(
  "SELECT p.id, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status, p.denda,
          u.nama, u.nis, u.kelas, b.judul,
          GREATEST(DATEDIFF(COALESCE(p.tgl_kembali, CURDATE()), p.tgl_jatuh_tempo), 0) AS hari_telat
   FROM peminjaman p
   JOIN users u ON u.id = p.user_id
   JOIN buku b ON b.id = p.buku_id
   WHERE $kondisi
   ORDER BY $urut
   LIMIT ? OFFSET ?"
);
$s->bind_param("ii", $per, $off);
$s->execute();
$hasil = $s->get_result();

require "../includes/header_admin.php";
?>
<div class="judul-baris">
  <h1>Peminjaman</h1>
  <span class="tidak-cetak">
    <button class="tombol-kecil" type="button" onclick="window.print()">Cetak</button>
    <a class="tombol" href="pinjam_form.php">Catat peminjaman</a>
  </span>
</div>

<?php if ((int)$rt["buku"] > 0 && $tampil !== "riwayat"): ?>
  <div class="banner-denda" role="alert">
    <b>Denda berjalan: <?= rupiah($total_denda) ?></b>
    <span><?= (int)$rt["buku"] ?> buku terlambat dari <?= (int)$rt["siswa"] ?> siswa. Denda dihitung otomatis dan bertambah setiap hari.</span>
    <?php if ($tampil !== "terlambat"): ?><a class="tidak-cetak" href="?tampil=terlambat">Lihat yang terlambat</a><?php endif; ?>
  </div>
<?php endif; ?>

<nav class="tab tidak-cetak" aria-label="Tampilan peminjaman">
  <a href="?tampil=aktif"     <?= $tampil === "aktif" ? 'aria-current="page"' : "" ?>>Sedang dipinjam</a>
  <a href="?tampil=terlambat" <?= $tampil === "terlambat" ? 'aria-current="page"' : "" ?>>Terlambat<?= (int)$rt["buku"] > 0 ? " (" . (int)$rt["buku"] . ")" : "" ?></a>
  <a href="?tampil=riwayat"   <?= $tampil === "riwayat" ? 'aria-current="page"' : "" ?>>Riwayat</a>
</nav>

<?php if ($total === 0): ?>
  <p class="kosong">
    <?= $tampil === "terlambat" ? "Tidak ada buku yang terlambat." : ($tampil === "riwayat" ? "Belum ada buku yang dikembalikan." : "Belum ada buku yang sedang dipinjam. Klik Catat peminjaman untuk memulai.") ?>
  </p>
<?php else: ?>
  <div class="tabel-bungkus">
  <table class="tabel">
    <thead><tr>
      <th>Siswa</th><th>Buku</th><th>Dipinjam</th>
      <th><?= $tampil === "riwayat" ? "Dikembalikan" : "Jatuh tempo" ?></th>
      <th>Keterangan</th><th>Denda</th>
      <?php if ($tampil !== "riwayat"): ?><th class="tidak-cetak">Aksi</th><?php endif; ?>
    </tr></thead>
    <tbody>
    <?php while ($p = $hasil->fetch_assoc()):
        $telat = (int)$p["hari_telat"];
        $denda = $tampil === "riwayat" ? (int)$p["denda"] : $telat * DENDA_PER_HARI;
    ?>
      <tr class="<?= $telat > 0 ? "baris-telat" : "" ?>">
        <td><?= h($p["nama"]) ?><br><small><?= h($p["kelas"] ?? "-") ?> · NIS <?= h($p["nis"]) ?></small></td>
        <td><?= h($p["judul"]) ?></td>
        <td><?= tgl($p["tgl_pinjam"]) ?></td>
        <td><?= $tampil === "riwayat" ? tgl($p["tgl_kembali"]) : tgl($p["tgl_jatuh_tempo"]) ?></td>
        <td>
          <?php if ($telat > 0): ?>
            <span class="merah">Terlambat <?= $telat ?> hari</span>
          <?php else: ?>
            <span class="hijau"><?= $tampil === "riwayat" ? "Tepat waktu" : "Sesuai jadwal" ?></span>
          <?php endif; ?>
        </td>
        <td><?= $denda > 0 ? '<span class="merah">' . rupiah($denda) . "</span>" : "-" ?></td>
        <?php if ($tampil !== "riwayat"): ?>
        <td class="aksi tidak-cetak">
          <form method="post" action="kembali_simpan.php" onsubmit="return confirm('Catat buku ini sudah dikembalikan?')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= (int)$p["id"] ?>">
            <input type="hidden" name="tampil" value="<?= h($tampil) ?>">
            <button class="tombol-kecil" type="submit">Kembalikan</button>
          </form>
        </td>
        <?php endif; ?>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  </div>
  <?= paginasi($total, $per, $hal, ["tampil" => $tampil]) ?>
<?php endif; ?>
<?php require "../includes/footer_admin.php"; ?>
