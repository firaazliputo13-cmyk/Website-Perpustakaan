<?php
require "../includes/auth.php";
wajib_login("siswa");
require "../config/koneksi.php";

$judul_halaman = "Pinjaman saya";
$uid = (int)$_SESSION["user_id"];

$a = $koneksi->prepare(
  "SELECT b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo,
          GREATEST(DATEDIFF(CURDATE(), p.tgl_jatuh_tempo), 0) AS hari_telat
   FROM peminjaman p JOIN buku b ON b.id = p.buku_id
   WHERE p.user_id = ? AND p.status = 'dipinjam'
   ORDER BY p.tgl_jatuh_tempo"
);
$a->bind_param("i", $uid);
$a->execute();
$aktif = $a->get_result();

$r = $koneksi->prepare(
  "SELECT b.judul, p.tgl_pinjam, p.tgl_kembali, p.denda,
          GREATEST(DATEDIFF(p.tgl_kembali, p.tgl_jatuh_tempo), 0) AS hari_telat
   FROM peminjaman p JOIN buku b ON b.id = p.buku_id
   WHERE p.user_id = ? AND p.status = 'kembali'
   ORDER BY p.tgl_kembali DESC, p.id DESC LIMIT 30"
);
$r->bind_param("i", $uid);
$r->execute();
$riwayat = $r->get_result();

require "../includes/header_siswa.php";
?>
<h1>Pinjaman saya</h1>
<p class="sub">Masa pinjam <?= MASA_PINJAM ?> hari. Denda <?= rupiah(DENDA_PER_HARI) ?> per hari per buku, dihitung otomatis sejak lewat jatuh tempo.</p>

<h2>Sedang dipinjam</h2>
<?php if ($aktif->num_rows === 0): ?>
  <p class="kosong">Kamu belum meminjam buku. Buka Katalog, klik judul buku, lalu tekan Pinjam.</p>
<?php else: ?>
  <div class="tabel-bungkus">
  <table class="tabel">
    <thead><tr><th>Buku</th><th>Dipinjam</th><th>Jatuh tempo</th><th>Keterangan</th><th>Denda</th></tr></thead>
    <tbody>
    <?php while ($p = $aktif->fetch_assoc()): $telat = (int)$p["hari_telat"]; ?>
      <tr class="<?= $telat > 0 ? "baris-telat" : "" ?>">
        <td><?= h($p["judul"]) ?></td>
        <td><?= tgl($p["tgl_pinjam"]) ?></td>
        <td><?= tgl($p["tgl_jatuh_tempo"]) ?></td>
        <td>
          <?php if ($telat > 0): ?>
            <span class="merah">Terlambat <?= $telat ?> hari</span>
          <?php else: ?>
            <span class="hijau">Sesuai jadwal</span>
          <?php endif; ?>
        </td>
        <td><?= $telat > 0 ? '<span class="merah">' . rupiah($telat * DENDA_PER_HARI) . "</span>" : "-" ?></td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>

<h2>Riwayat</h2>
<?php if ($riwayat->num_rows === 0): ?>
  <p class="kosong">Belum ada riwayat peminjaman.</p>
<?php else: ?>
  <div class="tabel-bungkus">
  <table class="tabel">
    <thead><tr><th>Buku</th><th>Dipinjam</th><th>Dikembalikan</th><th>Keterangan</th><th>Denda</th></tr></thead>
    <tbody>
    <?php while ($p = $riwayat->fetch_assoc()): $telat = (int)$p["hari_telat"]; ?>
      <tr>
        <td><?= h($p["judul"]) ?></td>
        <td><?= tgl($p["tgl_pinjam"]) ?></td>
        <td><?= tgl($p["tgl_kembali"]) ?></td>
        <td><?= $telat > 0 ? '<span class="merah">Terlambat ' . $telat . " hari</span>" : '<span class="hijau">Tepat waktu</span>' ?></td>
        <td><?= (int)$p["denda"] > 0 ? '<span class="merah">' . rupiah($p["denda"]) . "</span>" : "-" ?></td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
<?php require "../includes/footer_siswa.php"; ?>
