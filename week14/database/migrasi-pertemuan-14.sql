-- Menaikkan database Pertemuan 13 ke Pertemuan 14 tanpa menghapus data.
-- (Dari Pertemuan 11/12: jalankan migrasi-pertemuan-13.sql terlebih dahulu.)
-- Jalankan satu kali lewat phpMyAdmin (tab SQL) atau: mysql -u root < database/migrasi-pertemuan-14.sql
USE ppdb_smk_nusantara;

-- Jenis kelamin dibutuhkan laporan data pendaftar. Kolom boleh kosong agar data lama tetap sah;
-- pendaftaran baru wajib mengisinya sebelum dikirim.
ALTER TABLE siswa ADD COLUMN jenis_kelamin ENUM('L','P') NULL AFTER tanggal_lahir;
