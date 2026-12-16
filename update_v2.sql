-- PEMBARUAN untuk database yang SUDAH berisi data (tidak menghapus apa pun).
-- Jalankan SEKALI: phpMyAdmin > pilih database perpus_smpn2 > tab SQL > tempel > Go.
-- Jika muncul "Duplicate column name", berarti pembaruan sudah pernah dijalankan.
USE perpus_smpn2;

ALTER TABLE buku ADD COLUMN gambar VARCHAR(255) DEFAULT NULL AFTER dapat_dipinjam;
ALTER TABLE peminjaman ADD COLUMN denda INT NOT NULL DEFAULT 0 AFTER status;

-- Isi denda untuk peminjaman lama yang sudah dikembalikan (Rp500 per hari terlambat)
UPDATE peminjaman
SET denda = GREATEST(DATEDIFF(tgl_kembali, tgl_jatuh_tempo), 0) * 500
WHERE status = 'kembali';
