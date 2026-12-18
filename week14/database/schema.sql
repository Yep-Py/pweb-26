-- PPDB Online SMK Nusantara — skema database (Pertemuan 14)
-- Mengikuti ERD pada spesifikasi proyek (users, siswa, jurusan, pendaftaran, dokumen, hasil_seleksi),
-- ditambah untuk manajemen pengguna dan role: role panitia & verifikator, users.is_active,
-- users.updated_at, tabel activity_logs, dan ON DELETE RESTRICT agar akun dengan riwayat
-- pendaftaran tidak terhapus permanen. Database lama dari Pertemuan 11/12 dapat dinaikkan
-- tanpa kehilangan data dengan database/migrasi-pertemuan-13.sql.
-- Pertemuan 14 menambah siswa.jenis_kelamin (database Pertemuan 13: migrasi-pertemuan-14.sql).
-- Tabel dokumen dan hasil_seleksi sudah dibuat sekarang agar pertemuan berikutnya
-- (unggah berkas, seleksi, pengumuman) cukup menambah kode tanpa mengubah struktur.
--
-- Impor lewat phpMyAdmin (tab Import) atau terminal:
--   mysql -u root < database/schema.sql

DROP DATABASE IF EXISTS ppdb_smk_nusantara;
CREATE DATABASE ppdb_smk_nusantara CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ppdb_smk_nusantara;

CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(120) NOT NULL,
  email         VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','panitia','verifikator','calon_siswa') NOT NULL DEFAULT 'calon_siswa',
  is_active     BOOLEAN NOT NULL DEFAULT TRUE,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE jurusan (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode  VARCHAR(12) NOT NULL,
  nama  VARCHAR(120) NOT NULL,
  kuota SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aktif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jurusan_kode (kode)
) ENGINE=InnoDB;

-- Satu akun calon siswa memiliki satu profil. Akun admin tidak punya profil.
CREATE TABLE siswa (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  nisn          CHAR(10) NULL,
  tanggal_lahir DATE NULL,
  jenis_kelamin ENUM('L','P') NULL,       -- Pertemuan 14: dibutuhkan laporan data pendaftar
  alamat        VARCHAR(255) NULL,
  asal_sekolah  VARCHAR(150) NULL,
  nama_wali     VARCHAR(120) NULL,
  telepon_wali  VARCHAR(20) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_siswa_user (user_id),
  UNIQUE KEY uq_siswa_nisn (nisn),
  CONSTRAINT fk_siswa_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Draf boleh belum punya jurusan, nomor, atau waktu pengiriman.
CREATE TABLE pendaftaran (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  siswa_id     INT UNSIGNED NOT NULL,
  jurusan_id   INT UNSIGNED NULL,
  nomor        VARCHAR(24) NULL,
  status       ENUM('draf','diajukan','perlu_perbaikan','terverifikasi') NOT NULL DEFAULT 'draf',
  catatan      VARCHAR(500) NULL,
  submitted_at DATETIME NULL,
  reviewed_at  DATETIME NULL,
  reviewed_by  INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pendaftaran_siswa (siswa_id),
  UNIQUE KEY uq_pendaftaran_nomor (nomor),
  KEY idx_pendaftaran_status (status),
  CONSTRAINT fk_pendaftaran_siswa    FOREIGN KEY (siswa_id)    REFERENCES siswa (id)   ON DELETE RESTRICT,
  CONSTRAINT fk_pendaftaran_jurusan  FOREIGN KEY (jurusan_id)  REFERENCES jurusan (id) ON DELETE RESTRICT,
  CONSTRAINT fk_pendaftaran_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- Dipakai mulai Pertemuan 12 (unggah berkas). Satu versi aktif per jenis berkas.
CREATE TABLE dokumen (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendaftaran_id INT UNSIGNED NOT NULL,
  jenis          ENUM('pas_foto','kartu_keluarga','rapor') NOT NULL,
  storage_key    VARCHAR(255) NOT NULL,
  mime_type      VARCHAR(100) NOT NULL,
  ukuran_byte    INT UNSIGNED NOT NULL,
  status         ENUM('menunggu','sesuai','perlu_perbaikan') NOT NULL DEFAULT 'menunggu',
  catatan        VARCHAR(500) NULL,
  uploaded_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dokumen_jenis (pendaftaran_id, jenis),
  UNIQUE KEY uq_dokumen_storage (storage_key),
  CONSTRAINT fk_dokumen_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Dipakai pada tahap seleksi dan pengumuman. Nol atau satu hasil per pendaftaran.
CREATE TABLE hasil_seleksi (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendaftaran_id INT UNSIGNED NOT NULL,
  hasil          ENUM('diterima','cadangan','ditolak') NOT NULL,
  decided_by     INT UNSIGNED NULL,
  decided_at     DATETIME NOT NULL,
  published_at   DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hasil_pendaftaran (pendaftaran_id),
  CONSTRAINT fk_hasil_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran (id) ON DELETE CASCADE,
  CONSTRAINT fk_hasil_admin       FOREIGN KEY (decided_by)     REFERENCES users (id)       ON DELETE SET NULL
) ENGINE=InnoDB;

-- Riwayat aktivitas petugas (masuk, kelola pengguna, verifikasi, dan sebagainya).
CREATE TABLE activity_logs (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  aktivitas  VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_activity_created (created_at),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Data awal -----------------------------------------------------------------

INSERT INTO jurusan (kode, nama, kuota, aktif) VALUES
  ('RPL', 'Rekayasa Perangkat Lunak',         36, TRUE),
  ('TKJ', 'Teknik Komputer dan Jaringan',     36, TRUE),
  ('AKL', 'Akuntansi dan Keuangan Lembaga',   32, TRUE),
  ('DKV', 'Desain Komunikasi Visual',         32, TRUE);

-- Akun awal untuk mencoba setiap role. Ganti kata sandinya (atau nonaktifkan akun contoh)
-- sebelum dipakai di luar komputer sendiri.
--   admin@smknusantara.sch.id       / admin12345
--   panitia@smknusantara.sch.id     / panitia12345
--   verifikator@smknusantara.sch.id / verifikator12345
INSERT INTO users (nama, email, password_hash, role) VALUES
  ('Admin PPDB', 'admin@smknusantara.sch.id',
   '$2y$10$BaLNKydVnAO5lJecz5kBZupTCV.gDGwtsYdVH81kWtpwWWTsWs42K', 'admin'),
  ('Panitia PPDB', 'panitia@smknusantara.sch.id',
   '$2y$10$TsHkYgCRNJEQfp3jGNz2oeU4OLwKJlEDS0ZmuKk3RYGbfrgCfa/ea', 'panitia'),
  ('Verifikator Berkas', 'verifikator@smknusantara.sch.id',
   '$2y$10$OgxUJYGO9iHuuwhAg8lt3uIsIL/4XWafY4MIKreIyVnI4BiGbhUm6', 'verifikator');
