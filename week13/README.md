# Pertemuan 13 — Manajemen Pengguna dan Role (RBAC)
- Nama: Yudhistira Eka Pratama
- NRP: 5025251136
- Spesifikasi: [Spesifikasi Proyek Website PPDB Online SMK Nusantara](https://yep-py-pweb.blogspot.com/2026/12/spesifikasi-proyek-website-ppdb-online.html)
- Materi: [Security dan Role User](https://fajarbaskoro.blogspot.com/2021/12/php-manajemen-user.html) dan Hands-On Lab *Implementasi CRUD Manajemen Pengguna dan Role*

Pertemuan ini melanjutkan aplikasi PPDB Online SMK Nusantara dari [Pertemuan 12](../week12/README.md).
Satu form login kini dipakai empat role. Setiap halaman dan aksi diperiksa di server berdasarkan
*security matrix*, dan admin dapat mengelola akun (CRUD, pencarian, filter role, aktif/nonaktif).

## Role dan security matrix

| Izin | Admin | Panitia | Verifikator | Calon siswa |
|---|:-:|:-:|:-:|:-:|
| Dasbor petugas | ✓ | ✓ | ✓ | — |
| Lihat pendaftar & berkas | ✓ | ✓ | ✓ | — |
| Periksa berkas & verifikasi | ✓ | — | ✓ | — |
| Ubah data pendaftar | ✓ | — | — | — |
| Kelola jurusan | ✓ | — | — | — |
| Kelola pengguna | ✓ | — | — | — |
| Riwayat aktivitas | ✓ | — | — | — |
| Isi & kirim pendaftaran sendiri | — | — | — | ✓ |

- **Admin** mengelola sistem: pengguna, jurusan, data pendaftar, dan verifikasi.
- **Panitia** memantau pendaftaran dan laporan (hanya baca).
- **Verifikator** memeriksa berkas, meminta perbaikan, dan memverifikasi pendaftaran.
- **Calon siswa** mengelola data dan pendaftarannya sendiri.

Matrix ini ada di `app/rbac.php` (konstanta `IZIN`) dan dipakai oleh `require_izin()` di setiap halaman.
Tombol yang tidak diizinkan juga disembunyikan, tetapi pengamannya tetap di server: permintaan langsung
(misalnya panitia mengirim POST verifikasi) ditolak dengan **403**.

## Yang baru dibanding Pertemuan 12

| Bagian | Keterangan |
|---|---|
| Role baru | `panitia` dan `verifikator`, di samping `admin` dan `calon_siswa` |
| `GET /admin/pengguna` | Daftar pengguna: pencarian nama/email/ID, filter role & status, pagination, jumlah pengguna aktif per role |
| `GET /admin/pengguna/tambah`, `POST /admin/pengguna` | Tambah akun (kata sandi di-hash). Akun calon siswa langsung dibuatkan profil |
| `GET/POST /admin/pengguna/{id}/edit` | Ubah nama, email, role; kata sandi opsional (kosong = tetap) |
| `POST /admin/pengguna/{id}/status` | Aktifkan / nonaktifkan akun |
| `POST /admin/pengguna/{id}/hapus` | Hapus permanen, dengan aturan di bawah |
| `GET /admin/aktivitas` | Riwayat aktivitas petugas (masuk, kelola pengguna & jurusan, periksa berkas, verifikasi) |
| Hapus pendaftar | Rute `POST /admin/pendaftar/{id}/hapus` dari Pertemuan 11 **dihapus**: akun dengan riwayat pendaftaran dinonaktifkan, bukan dihapus |

### Aturan keamanan akun (sesuai Hands-On Lab)
- Admin tidak dapat menghapus, menonaktifkan, atau mengubah role akunnya sendiri.
- Admin aktif terakhir tidak dapat dihapus, dinonaktifkan, atau diturunkan role-nya.
- Akun dengan riwayat pendaftaran tidak dapat dihapus permanen; gunakan **Nonaktifkan**.
  Database ikut menjaga aturan ini lewat `ON DELETE RESTRICT`.
- Akun calon siswa tidak dapat ditukar menjadi role petugas (dan sebaliknya), karena terikat ke profil dan pendaftaran.
- Akun nonaktif tidak bisa masuk, dan sesi yang sedang berjalan langsung berakhir.
- Semua aksi memakai POST + token CSRF, prepared statement, `password_hash`, dan escape HTML.

## Perubahan database

| Perubahan | Alasan |
|---|---|
| `users.role` menjadi `admin`, `panitia`, `verifikator`, `calon_siswa` | Role baru |
| `users.is_active`, `users.updated_at` | Aktif/nonaktif akun |
| Tabel `activity_logs` | Riwayat aktivitas petugas |
| `siswa.user_id` dan `pendaftaran.siswa_id` menjadi `ON DELETE RESTRICT` | Akun dengan riwayat pendaftaran tidak ikut terhapus |

- **Instalasi baru:** impor `database/schema.sql`.
- **Sudah punya database Pertemuan 11/12:** jalankan `database/migrasi-pertemuan-13.sql` satu kali; data lama tetap ada.

## Cara menjalankan (XAMPP)

1. Salin folder `week13` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL**, lalu impor `database/schema.sql` (atau jalankan migrasi di atas).
3. Buka <http://localhost/week13/>.

Akun awal untuk mencoba setiap role (ganti kata sandinya sebelum dipakai di luar komputer sendiri):

| Role | Email | Kata sandi |
|---|---|---|
| Admin | `admin@smknusantara.sch.id` | `admin12345` |
| Panitia | `panitia@smknusantara.sch.id` | `panitia12345` |
| Verifikator | `verifikator@smknusantara.sch.id` | `verifikator12345` |

Akun calon siswa dibuat lewat halaman **Daftar** atau oleh admin.

## File yang ditambahkan atau diubah

| File | Keterangan |
|---|---|
| `app/rbac.php` | **Baru.** Daftar role, security matrix, `require_izin()`, `catat_aktivitas()` |
| `app/pengguna.php` | **Baru.** CRUD pengguna, aktif/nonaktif, riwayat aktivitas |
| `app/views/admin/pengguna.php`, `pengguna-form.php`, `aktivitas.php` | **Baru.** Tampilan manajemen pengguna dan riwayat |
| `database/migrasi-pertemuan-13.sql` | **Baru.** Migrasi dari database Pertemuan 11/12 |
| `database/schema.sql` | Role baru, `is_active`, `activity_logs`, `RESTRICT`, akun contoh |
| `app/admin.php`, `app/berkas.php`, `app/siswa.php` | Cek izin per aksi, catat aktivitas, hapus pendaftar diganti nonaktif |
| `app/auth.php`, `app/lib.php` | Tolak akun nonaktif, arahkan petugas ke panel |
| `app/views/layout.php`, `admin/dasbor.php`, `admin/detail.php`, `error.php` | Menu dan tombol sesuai izin, nama & role di navbar |

## Tangkapan layar

| Manajemen pengguna & security matrix | Tambah pengguna |
|---|---|
| ![Manajemen pengguna](docs/01-manajemen-pengguna.png) | ![Tambah pengguna](docs/02-tambah-pengguna.png) |

| Verifikator: periksa berkas & verifikasi | Panitia: hanya baca |
|---|---|
| ![Verifikator](docs/04-verifikator-detail.png) | ![Panitia](docs/05-panitia-hanya-baca.png) |

| Panitia membuka manajemen pengguna (403) | Riwayat aktivitas |
|---|---|
| ![403](docs/06-panitia-ditolak-403.png) | ![Aktivitas](docs/03-riwayat-aktivitas.png) |

## Pengujian

Diuji lewat HTTP pada Apache + MariaDB: **132 skenario lulus**, yaitu alur lengkap Pertemuan 11–12 ditambah
skenario Pertemuan 13. Tabel pengujian dari Hands-On Lab:

| No. | Skenario | Diharapkan | Hasil |
|---|---|---|---|
| 1 | Admin login | Berhasil | Lulus |
| 2 | Admin membuka manajemen pengguna | Diizinkan | Lulus |
| 3 | Admin menambahkan pengguna | Berhasil | Lulus |
| 4 | Admin mengedit pengguna | Berhasil | Lulus |
| 5 | Admin menghapus akun tanpa riwayat | Berhasil | Lulus |
| 6 | Admin menghapus akun dengan riwayat pendaftaran | Ditolak | Lulus |
| 7 | Panitia membuka manajemen pengguna | Ditolak (403) | Lulus |
| 8 | Siswa membuka manajemen pengguna | Ditolak (403) | Lulus |
| 9 | Pencarian berdasarkan nama | Data ditemukan | Lulus |
| 10 | Filter berdasarkan role | Data sesuai filter | Lulus |

Skenario tambahan, antara lain: panitia dan verifikator ditolak (403) di halaman jurusan, ubah data
pendaftar, riwayat aktivitas, dan dashboard calon siswa, juga saat mengirim POST langsung; panitia tidak
dapat memeriksa berkas atau memverifikasi, sedangkan verifikator dapat dan tercatat sebagai pemeriksa;
akun nonaktif tidak bisa masuk dan sesinya berakhir; aturan admin sendiri dan admin terakhir; email berisi
tanda kutip tidak dapat menyisipkan JavaScript; serta migrasi dari database Pertemuan 12 tanpa kehilangan data.
