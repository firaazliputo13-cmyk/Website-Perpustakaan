<?php
// Satu-satunya tempat aturan peminjaman. Dipakai oleh halaman admin dan halaman siswa.
// Mengembalikan: ["ok" => true/false, "pesan" => "...", "judul" => "...", "nama" => "...", "tempo" => "dd/mm/yyyy"]
function proses_pinjam(mysqli $koneksi, int $user_id, int $buku_id): array {
    $gagal = function ($pesan) use ($koneksi) {
        $koneksi->rollback();
        return ["ok" => false, "pesan" => $pesan];
    };

    $koneksi->begin_transaction();
    try {
        // 1. Siswa
        $s = $koneksi->prepare("SELECT id, nama FROM users WHERE id = ? AND role = 'siswa'");
        $s->bind_param("i", $user_id);
        $s->execute();
        $siswa = $s->get_result()->fetch_assoc();
        if (!$siswa) return $gagal("Akun siswa tidak ditemukan.");

        // 2. Buku (dikunci agar stok tidak ganda kalau dua orang meminjam bersamaan)
        $b = $koneksi->prepare("SELECT id, judul, stok, dapat_dipinjam FROM buku WHERE id = ? FOR UPDATE");
        $b->bind_param("i", $buku_id);
        $b->execute();
        $buku = $b->get_result()->fetch_assoc();
        if (!$buku) return $gagal("Buku tidak ditemukan.");
        if (!$buku["dapat_dipinjam"]) return $gagal("Buku ini hanya boleh dibaca di tempat.");
        if ((int)$buku["stok"] < 1) return $gagal("Stok buku ini sedang habis.");

        // 3. Aturan peminjam
        $a = $koneksi->prepare(
            "SELECT COUNT(*) AS aktif,
                    COALESCE(SUM(tgl_jatuh_tempo < CURDATE()), 0) AS telat,
                    COALESCE(SUM(buku_id = ?), 0) AS sama
             FROM peminjaman WHERE user_id = ? AND status = 'dipinjam'"
        );
        $a->bind_param("ii", $buku_id, $user_id);
        $a->execute();
        $r = $a->get_result()->fetch_assoc();
        if ((int)$r["aktif"] >= MAKS_PINJAM) return $gagal("Batas peminjaman tercapai: maksimal " . MAKS_PINJAM . " buku sekaligus.");
        if ((int)$r["telat"] > 0) return $gagal("Ada buku terlambat yang belum dikembalikan, jadi belum bisa meminjam lagi.");
        if ((int)$r["sama"] > 0) return $gagal("Buku yang sama sedang dipinjam.");

        // 4. Simpan
        $hari = MASA_PINJAM;
        $i = $koneksi->prepare(
            "INSERT INTO peminjaman (user_id, buku_id, tgl_pinjam, tgl_jatuh_tempo, status)
             VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY), 'dipinjam')"
        );
        $i->bind_param("iii", $user_id, $buku_id, $hari);
        $i->execute();

        $u = $koneksi->prepare("UPDATE buku SET stok = stok - 1 WHERE id = ?");
        $u->bind_param("i", $buku_id);
        $u->execute();

        $koneksi->commit();
        return [
            "ok" => true, "pesan" => "Berhasil.",
            "judul" => $buku["judul"], "nama" => $siswa["nama"],
            "tempo" => date("d/m/Y", strtotime("+" . MASA_PINJAM . " days")),
        ];
    } catch (Throwable $e) {
        $koneksi->rollback();
        return ["ok" => false, "pesan" => "Terjadi kesalahan saat menyimpan. Coba lagi."];
    }
}
