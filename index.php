<?php
require "includes/auth.php";     // memulai session + fungsi h()
require "config/koneksi.php";

// ===== Data yang mudah diubah (sesuaikan dengan keadaan sekolah) =====
$alamat = "Jl. Budi Utomo No. 298, Gorontalo";
$jam = [
    ["Senin – Kamis", "07.00 – 15.00"],
    ["Jumat",         "07.00 – 11.00"],
    ["Sabtu – Minggu", "Tutup"],
];

// Statistik dari database
$judul     = (int)$koneksi->query("SELECT COUNT(*) n FROM buku")->fetch_assoc()["n"];
$eksemplar = (int)$koneksi->query("SELECT COALESCE(SUM(jumlah),0) n FROM buku")->fetch_assoc()["n"];
$kategori  = (int)$koneksi->query("SELECT COUNT(*) n FROM kategori")->fetch_assoc()["n"];

// Tombol masuk berubah jika sudah login
$sudah = isset($_SESSION["role"]);
$tujuan = $sudah ? ($_SESSION["role"] === "admin" ? "admin/dashboard.php" : "siswa/dashboard.php") : "login.php";
$label  = $sudah ? "Ke Dashboard" : "Masuk";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Perpustakaan SMP Negeri 2 Gorontalo</title>
  <link rel="stylesheet" href="css/landing.css">
</head>
<body>
  <div class="strip">
    <div class="isi"><span>📍 SMP Negeri 2 Gorontalo</span><span>Layanan perpustakaan sekolah</span></div>
  </div>

  <header class="atas">
    <div class="isi">
      <a class="merek" href="#beranda">
        <span class="logo" aria-hidden="true">📖</span>
        <span><b>PERPUSTAKAAN</b><small>SMP Negeri 2 Gorontalo</small></span>
      </a>
      <nav aria-label="Menu utama">
        <a href="#beranda">Beranda</a>
        <a href="#tentang">Tentang</a>
        <a href="#layanan">Layanan</a>
        <a href="#info">Informasi</a>
        <a class="tombol-masuk" href="<?= h($tujuan) ?>"><?= h($label) ?></a>
      </nav>
    </div>
  </header>

  <main>
    <section class="hero" id="beranda">
      <div class="isi">
        <div class="hero-teks">
          <p class="eyebrow">Selamat datang di</p>
          <h1>Membaca.<br>Belajar. <em>Berprestasi.</em></h1>
          <p>Perpustakaan SMP Negeri 2 Gorontalo membantu siswa menemukan buku, memantau pinjaman, dan menumbuhkan budaya literasi.</p>
          <div class="tombol-baris">
            <a class="btn isi-merah" href="<?= h($tujuan) ?>"><?= $sudah ? "Ke Dashboard" : "Masuk Sekarang" ?></a>
            <a class="btn garis" href="#layanan">Lihat Layanan</a>
          </div>
          <ul class="fitur">
            <li><span aria-hidden="true">📚</span>Koleksi Buku</li>
            <li><span aria-hidden="true">🔍</span>Cari Mudah</li>
            <li><span aria-hidden="true">📅</span>Pinjaman Tercatat</li>
            <li><span aria-hidden="true">🔒</span>Akun Aman</li>
          </ul>
        </div>
      </div>
    </section>

    <section class="bagian" id="tentang">
      <div class="isi dua-kolom">
        <img class="foto" src="img/sekolah.jpg" alt="Gedung SMP Negeri 2 Gorontalo" loading="lazy">
        <div>
          <p class="eyebrow merah">Tentang perpustakaan</p>
          <h2>Tempat Setiap Siswa Tumbuh Lewat Buku</h2>
          <p>Sistem ini memudahkan siswa mencari buku dan melihat pinjaman, serta membantu petugas mengelola data buku, siswa, dan peminjaman dengan rapi.</p>
          <div class="statistik">
            <div><b><?= $judul ?></b><span>judul buku</span></div>
            <div><b><?= number_format($eksemplar, 0, ",", ".") ?></b><span>eksemplar</span></div>
            <div><b><?= $kategori ?></b><span>kategori</span></div>
            <div><b><?= MASA_PINJAM ?></b><span>hari masa pinjam</span></div>
          </div>
        </div>
      </div>
    </section>

    <section class="bagian krem" id="layanan">
      <div class="isi">
        <p class="eyebrow merah">Layanan</p>
        <h2>Apa yang bisa kamu lakukan</h2>
        <div class="kartu-grid">
          <article><span aria-hidden="true">📚</span><h3>Koleksi buku</h3><p>Buku paket Kelas VII, buku agama, novel, sains, hingga referensi untuk menunjang belajar.</p></article>
          <article><span aria-hidden="true">🔍</span><h3>Cari dan pinjam</h3><p>Siswa yang sudah masuk bisa mencari buku berdasarkan judul, penulis, atau kategori, lalu meminjamnya langsung dari katalog.</p></article>
          <article><span aria-hidden="true">📅</span><h3>Pinjaman tercatat</h3><p>Jatuh tempo dan riwayat pinjaman tersimpan, sehingga mudah dipantau siswa maupun petugas.</p></article>
          <article><span aria-hidden="true">🔒</span><h3>Akun aman</h3><p>Setiap siswa memiliki akun sendiri. Admin dan siswa masuk lewat satu halaman, dengan hak akses berbeda.</p></article>
        </div>

        <h3 class="sub-judul">Cara meminjam buku</h3>
        <ol class="langkah">
          <li><b>Masuk</b> dengan NIS dan password dari petugas, lalu cari buku di katalog.</li>
          <li><b>Klik judul buku</b>, lihat detailnya, lalu tekan <b>Pinjam</b>.</li>
          <li><b>Ambil bukunya</b> di meja layanan dengan kartu pelajar.</li>
          <li><b>Kembalikan tepat waktu</b> ke petugas supaya tidak terkena denda.</li>
        </ol>
      </div>
    </section>

    <section class="bagian" id="info">
      <div class="isi tiga-kolom">
        <div>
          <h3>Jam layanan</h3>
          <table class="jam">
            <?php foreach ($jam as $j): ?>
              <tr><td><?= h($j[0]) ?></td><td><?= h($j[1]) ?></td></tr>
            <?php endforeach; ?>
          </table>
        </div>
        <div>
          <h3>Aturan peminjaman</h3>
          <ul class="aturan">
            <li>Masa pinjam <?= MASA_PINJAM ?> hari.</li>
            <li>Maksimal <?= MAKS_PINJAM ?> buku per siswa.</li>
            <li>Denda <?= rupiah(DENDA_PER_HARI) ?> per hari per buku jika terlambat.</li>
            <li>Buku referensi hanya dibaca di tempat.</li>
            <li>Buku hilang diganti dengan judul yang sama.</li>
          </ul>
        </div>
        <div>
          <h3>Lokasi</h3>
          <p><?= h($alamat) ?></p>
          <p><a class="btn isi-merah" href="<?= h($tujuan) ?>"><?= $sudah ? "Ke Dashboard" : "Masuk ke akun" ?></a></p>
        </div>
      </div>
    </section>
  </main>

  <footer class="kaki">
    <div class="isi">© <?= date("Y") ?> Perpustakaan SMP Negeri 2 Gorontalo</div>
  </footer>
</body>
</html>
