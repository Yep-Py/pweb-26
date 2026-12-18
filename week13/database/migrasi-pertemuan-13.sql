-- Menaikkan database Pertemuan 11/12 ke Pertemuan 13 tanpa menghapus data.
-- Jalankan satu kali lewat phpMyAdmin (tab SQL) atau: mysql -u root < database/migrasi-pertemuan-13.sql
USE ppdb_smk_nusantara;

-- Role baru dan status aktif akun.
ALTER TABLE users
  MODIFY role ENUM('admin','panitia','verifikator','calon_siswa') NOT NULL DEFAULT 'calon_siswa',
  ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE AFTER role,
  ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Akun yang punya riwayat pendaftaran tidak boleh ikut terhapus (CASCADE -> RESTRICT).
ALTER TABLE siswa DROP FOREIGN KEY fk_siswa_user;
ALTER TABLE siswa ADD CONSTRAINT fk_siswa_user
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT;
ALTER TABLE pendaftaran DROP FOREIGN KEY fk_pendaftaran_siswa;
ALTER TABLE pendaftaran ADD CONSTRAINT fk_pendaftaran_siswa
  FOREIGN KEY (siswa_id) REFERENCES siswa (id) ON DELETE RESTRICT;

CREATE TABLE IF NOT EXISTS activity_logs (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  aktivitas  VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_activity_created (created_at),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Akun contoh panitia dan verifikator (kata sandi: panitia12345 / verifikator12345).
INSERT IGNORE INTO users (nama, email, password_hash, role) VALUES
  ('Panitia PPDB', 'panitia@smknusantara.sch.id', '$2y$10$TsHkYgCRNJEQfp3jGNz2oeU4OLwKJlEDS0ZmuKk3RYGbfrgCfa/ea', 'panitia'),
  ('Verifikator Berkas', 'verifikator@smknusantara.sch.id', '$2y$10$OgxUJYGO9iHuuwhAg8lt3uIsIL/4XWafY4MIKreIyVnI4BiGbhUm6', 'verifikator');
