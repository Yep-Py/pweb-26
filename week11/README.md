# Pertemuan 11 — CRUD 2: Backend PPDB Online SMK Nusantara
- Nama: Yudhistira Eka Pratama
- NRP: 5025251136
- Spesifikasi: [Spesifikasi Proyek Website PPDB Online SMK Nusantara](https://yep-py-pweb.blogspot.com/2026/12/spesifikasi-proyek-website-ppdb-online.html)

Pertemuan ini mengubah spesifikasi PPDB Online SMK Nusantara menjadi aplikasi PHP + MySQL yang berjalan.
Calon siswa dapat membuat akun, mengisi formulir sebagai draf, lalu mengirim pendaftaran dan mendapat nomor.
Admin dapat melihat, mencari, mengubah, dan menghapus data pendaftar, memverifikasi atau meminta perbaikan,
serta mengelola jurusan.

Teknologi: PHP 8 (tanpa framework), PDO + MySQL/MariaDB, Bootstrap 5, Apache (XAMPP).

## Cakupan

| Bagian spesifikasi | Status di Pertemuan 11 |
|---|---|
| Daftar akun `POST /daftar` | Selesai — email unik, kata sandi di-hash, akun + profil dibuat dalam satu transaksi |
| Masuk `POST /masuk` | Selesai — `password_verify`, ID sesi diperbarui, diarahkan sesuai peran |
| Simpan formulir `POST /pendaftaran/simpan` | Selesai — cek kepemilikan & status, validasi format, simpan draf atau perbaikan |
| Kirim / kirim ulang `POST /pendaftaran/kirim` | Selesai — cek periode, kolom wajib, jurusan aktif; nomor terbit sekali; baris dikunci |
| Verifikasi `POST /admin/pendaftar/{id}/verifikasi` | Selesai — hanya status *diajukan*; permintaan perbaikan wajib catatan |
| CRUD pendaftar oleh admin | Selesai — daftar + pencarian + filter, detail, ubah, hapus |
| CRUD jurusan | Selesai — tambah, ubah (kuota, aktif), hapus bila belum dipilih pendaftar |
| Unggah berkas `POST /pendaftaran/berkas` | Pertemuan 12 — tabel `dokumen` sudah dibuat; isi `berkas_wajib` di `config.php` |
| Hasil seleksi & publikasi | Tahap berikutnya — tabel `hasil_seleksi` sudah dibuat |
| Bukti pendaftaran PDF | Pertemuan 14 — saat ini bukti berupa halaman HTML yang bisa dicetak |

## Cara menjalankan (XAMPP)

1. Salin folder `week11` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka phpMyAdmin → tab **Import** → pilih `database/schema.sql` → **Go**.
   Skrip ini membuat database `ppdb_smk_nusantara`, enam tabel, empat jurusan, dan satu akun admin.
4. Buka <http://localhost/week11/>.

Jika MySQL memakai kata sandi, ubah bagian `db` di `config.php`.

Alternatif tanpa Apache: `php -S localhost:8000 index.php` dari dalam folder `week11`, lalu buka <http://localhost:8000/>.

**Akun admin awal:** `admin@smknusantara.sch.id` / `admin12345` (ganti sebelum dipakai di luar komputer sendiri).

**Periode pendaftaran** diatur di `config.php` (`periode.mulai` dan `periode.selesai`). Di luar periode, tombol Kirim nonaktif.

## Struktur folder

```
week11/
├── index.php              # front controller + daftar rute
├── .htaccess              # semua URL diarahkan ke index.php
├── config.php             # koneksi database, periode, berkas wajib
├── app/
│   ├── lib.php            # koneksi PDO, sesi, CSRF, flash, validasi, helper
│   ├── auth.php           # beranda, daftar akun, masuk, keluar
│   ├── siswa.php          # dashboard, formulir, tinjau, kirim, bukti
│   ├── admin.php          # dasbor, CRUD pendaftar, verifikasi, CRUD jurusan
│   └── views/             # template HTML (layout, halaman siswa, halaman admin)
├── assets/style.css       # warna dan gaya mengikuti mockup
├── database/schema.sql    # skema sesuai ERD + data awal
└── docs/                  # tangkapan layar
```

Folder `app/` dan `database/` serta `config.php` ditolak bila dibuka langsung dari browser.

## Rute

| Metode | Rute | Pelaku | Keterangan |
|---|---|---|---|
| GET | `/` | Pengunjung | Beranda: jadwal, persyaratan, jurusan aktif |
| GET, POST | `/daftar` | Pengunjung | Buat akun calon siswa |
| GET, POST | `/masuk` | Pengunjung | Masuk |
| POST | `/keluar` | Semua | Keluar |
| GET | `/dashboard` | Calon siswa | Status pendaftaran dan catatan perbaikan |
| GET | `/pendaftaran` | Calon siswa | Formulir (hanya status draf / perlu perbaikan) |
| POST | `/pendaftaran/simpan` | Calon siswa | Simpan draf atau simpan & lanjutkan |
| GET | `/pendaftaran/tinjau` | Calon siswa | Tinjau data sebelum kirim |
| POST | `/pendaftaran/kirim` | Calon siswa | Kirim atau kirim ulang |
| GET | `/pendaftaran/bukti` | Calon siswa | Bukti pendaftaran |
| GET | `/admin` | Admin | Dasbor: jumlah per status, antrean perlu ditinjau |
| GET | `/admin/pendaftar` | Admin | Daftar + pencarian (nama, NISN, nomor) + filter jurusan & status |
| GET | `/admin/pendaftar/{id}` | Admin | Detail dan form verifikasi |
| GET, POST | `/admin/pendaftar/{id}/edit` | Admin | Ubah data pendaftar (status tidak berubah) |
| POST | `/admin/pendaftar/{id}/hapus` | Admin | Hapus pendaftar beserta akunnya |
| POST | `/admin/pendaftar/{id}/verifikasi` | Admin | Verifikasi atau minta perbaikan |
| GET, POST | `/admin/jurusan` | Admin | Daftar dan tambah jurusan |
| GET, POST | `/admin/jurusan/{id}/edit` | Admin | Ubah jurusan |
| POST | `/admin/jurusan/{id}/hapus` | Admin | Hapus jurusan |

## Alur status

```
draf ──kirim──▶ diajukan ──verifikasi──▶ terverifikasi
                  ▲   │
       kirim ulang│   │minta perbaikan (wajib catatan)
                  │   ▼
              perlu_perbaikan
```

- Formulir hanya bisa diubah pada status **draf** dan **perlu_perbaikan**. Setelah dikirim, formulir terkunci.
- Nomor pendaftaran (`PPDB-2027-0001`) terbit pada pengiriman pertama dan tidak berubah saat kirim ulang.
- Draf boleh belum lengkap; semua kolom wajib dan jurusan aktif diperiksa saat kirim.

## Keamanan

- Semua query memakai **prepared statement** PDO (`ATTR_EMULATE_PREPARES = false`).
- Kata sandi disimpan dengan `password_hash`, diperiksa dengan `password_verify`.
- ID sesi diganti saat masuk (`session_regenerate_id`); cookie sesi `HttpOnly` dan `SameSite=Lax`.
- Setiap `POST` wajib membawa **token CSRF**; tanpa token permintaan ditolak (403).
- Setiap halaman memeriksa peran: calon siswa tidak bisa membuka `/admin`, dan hanya bisa mengakses pendaftaran miliknya sendiri.
- Kirim dan verifikasi memakai `SELECT ... FOR UPDATE` dalam transaksi sehingga dua permintaan bersamaan tidak menimpa status.
- Semua keluaran HTML di-escape dengan `htmlspecialchars`.

## Tangkapan layar

| Beranda | Formulir pendaftaran |
|---|---|
| ![Beranda](docs/01-beranda.png) | ![Formulir](docs/04-formulir.png) |

| Dashboard calon siswa | Perlu perbaikan (mobile) | Bukti pendaftaran |
|---|---|---|
| ![Dashboard](docs/03-dashboard-siswa.png) | ![Perlu perbaikan](docs/06-perlu-perbaikan-mobile.png) | ![Bukti](docs/05-bukti.png) |

| Dasbor admin | Daftar pendaftar |
|---|---|
| ![Dasbor admin](docs/07-dasbor-admin.png) | ![Daftar pendaftar](docs/08-daftar-pendaftar.png) |

| Verifikasi | Jurusan |
|---|---|
| ![Verifikasi](docs/09-verifikasi.png) | ![Jurusan](docs/10-jurusan.png) |

## Pengujian

Alur lengkap diuji lewat HTTP pada Apache + MariaDB (49 skenario lulus), antara lain: validasi daftar akun,
email dan NISN duplikat, draf parsial, kirim saat belum lengkap, dua permintaan kirim bersamaan (nomor tetap
satu), formulir terkunci setelah kirim, minta perbaikan tanpa catatan ditolak, kirim ulang dengan nomor yang sama,
verifikasi, admin mengubah dan menghapus pendaftar, CRUD jurusan, jurusan yang sudah dipilih tidak bisa dihapus,
POST tanpa token CSRF ditolak, calon siswa tidak bisa membuka panel admin, dan input pencarian di-escape.
