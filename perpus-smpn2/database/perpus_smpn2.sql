-- Database Perpustakaan SMP Negeri 2 Gorontalo
-- Cara pakai: phpMyAdmin > tab SQL (atau Import) > jalankan seluruh isi file ini.

DROP DATABASE IF EXISTS perpus_smpn2;
CREATE DATABASE perpus_smpn2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpus_smpn2;

-- 1. Kategori buku
CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 2. Pengguna (admin/pustakawan dan siswa)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nis VARCHAR(20) NOT NULL UNIQUE,      -- siswa: NIS; admin: ID petugas
  kelas VARCHAR(10) DEFAULT NULL,       -- contoh: 7A (kosong untuk admin)
  password VARCHAR(255) NOT NULL,       -- isi dengan hasil password_hash() dari PHP
  role ENUM('admin','siswa') NOT NULL DEFAULT 'siswa',
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Buku
CREATE TABLE buku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_buku VARCHAR(20) DEFAULT NULL,
  judul VARCHAR(200) NOT NULL,
  penulis VARCHAR(120) DEFAULT NULL,
  kategori_id INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,        -- total eksemplar dimiliki
  stok INT NOT NULL DEFAULT 1,          -- eksemplar yang sedang tersedia
  dapat_dipinjam TINYINT(1) NOT NULL DEFAULT 1,  -- 0 = baca di tempat
  gambar VARCHAR(255) DEFAULT NULL,     -- nama file sampul di folder uploads/sampul
  FOREIGN KEY (kategori_id) REFERENCES kategori(id),
  CHECK (stok >= 0 AND stok <= jumlah)
) ENGINE=InnoDB;

-- 4. Peminjaman
CREATE TABLE peminjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  buku_id INT NOT NULL,
  tgl_pinjam DATE NOT NULL,
  tgl_jatuh_tempo DATE NOT NULL,
  tgl_kembali DATE DEFAULT NULL,
  status ENUM('dipinjam','kembali') NOT NULL DEFAULT 'dipinjam',
  denda INT NOT NULL DEFAULT 0,          -- denda yang dicatat saat buku dikembalikan (rupiah)
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (buku_id) REFERENCES buku(id),
  INDEX (user_id, status),
  INDEX (buku_id)
) ENGINE=InnoDB;

-- ===== DATA AWAL =====
-- Akun admin dibuat lewat PHP agar password-nya ter-hash (dibuat di langkah login).

INSERT INTO kategori (nama_kategori) VALUES
('Buku Paket Kelas VII'),
('Agama dan Akhlak'),
('Kisah Nabi dan Tokoh Islam'),
('Pengembangan Diri dan Karakter'),
('Novel dan Bacaan Umum'),
('Sains, Kesehatan, dan Keterampilan'),
('Referensi Pendidikan');

-- Buku paket siswa (306 eks tiap judul). Buku panduan guru sengaja tidak dimasukkan.
INSERT INTO buku (judul, penulis, kategori_id, jumlah, stok) VALUES
('Bahasa Indonesia untuk SMP/MTs Kelas VII (Kurikulum Merdeka)', 'Kemendikbudristek', 1, 306, 306),
('Ilmu Pengetahuan Alam untuk SMP/MTs Kelas VII (Kurikulum Merdeka)', 'Kemendikbudristek', 1, 306, 306),
('Ilmu Pengetahuan Sosial untuk SMP/MTs Kelas VII (Kurikulum Merdeka)', 'Kemendikbudristek', 1, 306, 306),
('Informatika untuk SMP/MTs Kelas VII (Kurikulum Merdeka)', 'Kemendikbudristek', 1, 306, 306),
('English for Nusantara untuk SMP/MTs Kelas VII', 'Kemendikbudristek', 1, 306, 306),
('Matematika untuk SMP/MTs Kelas VII', 'Kemendikbudristek', 1, 306, 306);

-- Buku pengayaan (contoh dari surat pesanan; mayoritas 4 eks). Periksa ulang dengan buku fisik.
INSERT INTO buku (judul, penulis, kategori_id, jumlah, stok) VALUES
('Cinta Bertabur di Langit Mekah', 'Roidah', 2, 4, 4),
('Keajaiban Do''a', 'Roidah', 2, 4, 4),
('Himpunan Fatwa MUI', 'Erlangga', 2, 4, 4),
('Panduan Doa dan Zikir Terlengkap Sehari-hari', 'H. Ali Nursidi, Lc', 2, 4, 4),
('Yuk Belajar Shalat', 'Asyari', 2, 4, 4),
('Allah Bersamamu', 'Irwan Prayitno', 2, 4, 4),
('Gizi Spiritual', 'Faqih Syarif', 2, 4, 4),
('Ramadan Planner untuk Remaja', 'Fauziah Laily', 2, 4, 4),
('Seri Tokoh Islam: Tuanku Imam Bonjol', 'Tri Widayanto', 3, 4, 4),
('Seri Tokoh Islam: Sunan Kalijaga', 'Ashar Fauzi', 3, 4, 4),
('Seri Tokoh Islam: Sultanah Safiatudin', 'Endi Aulia Garadian, dkk', 3, 4, 4),
('Seri Tokoh Islam: Opu Daeng Risaju', 'Endi Aulia Garadian, dkk', 3, 4, 4),
('Imam Syafii: Pejuang Kebenaran', 'Abdul Latif Talib', 3, 4, 4),
('Imam Maliki: Pencinta Kebenaran', 'Abdul Latif Talib', 3, 4, 4),
('Imam Hanbali: Penegak Kebenaran', 'Abdul Latif Talib', 3, 4, 4),
('Menapak Jejak Amien Rais', 'Hanum Salsabiela Rais', 3, 2, 2),
('Inti Ajaran Zen', 'Thomas Cleary', 4, 4, 4),
('Wirausaha Sejak Dini: Berani Wujudkan Mimpi', 'Amir Machmud', 4, 4, 4),
('Seri Literasi Akademia: Presentasi dan Public Speaking', 'A.M. Lilik Agung', 4, 4, 4),
('Romansa Dua Benua', 'Pipiet Senja', 5, 4, 4),
('Para Pencari Keadilan', 'Pipiet Senja', 5, 4, 4),
('Rindu Tanah Jeruk: Palestina!', 'M. Toha Anwar', 5, 4, 4),
('Aku Peduli: Yuk, Mengonsumsi Makanan Sehat & Bergizi', 'Juwalita Surapsari', 6, 4, 4),
('Belajar Memahami Keuangan Pribadi Sejak Dini', 'Elvy Maria Manurung', 6, 4, 4),
('Belajar Mengelola Keuangan Pribadi Sejak Dini', 'Elvy Maria Manurung', 6, 4, 4),
('Seri Mikrobiologi: Mengenal Virus', 'Hebert Adriarto', 6, 4, 4),
('Seri Green Tech: Bongkar Turbin Angin I', 'Soeripno Martosaputro', 6, 4, 4),
('Seri Green Tech: Bongkar Turbin Angin II', 'Soeripno Martosaputro', 6, 4, 4),
('Seri Indonesia Kaya: Kriya Batik', 'Yayuk Sudarwati', 6, 4, 4),
('Seri Indonesia Kaya: Keramik untuk Pemula', NULL, 6, 4, 4),
('Panduan Sekolah & Madrasah Ramah Anak', NULL, 7, 4, 4),
('PPK: Referensi Pembelajaran untuk Guru & Siswa SMP/MTs', NULL, 7, 4, 4);
