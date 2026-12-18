# Pertemuan 12 — Upload Pas Foto dan Berkas Pendaftaran
- Nama: Yudhistira Eka Pratama
- NRP: 5025251136
- Spesifikasi: [Spesifikasi Proyek Website PPDB Online SMK Nusantara](https://yep-py-pweb.blogspot.com/2026/12/spesifikasi-proyek-website-ppdb-online.html)
- Materi: [Membuat Upload Pas Foto Pelengkap Pendaftaran](https://fajarbaskoro.blogspot.com/2022/11/membuat-upload-pas-foto-pelengkap.html)

Pertemuan ini melanjutkan aplikasi PPDB Online SMK Nusantara dari [Pertemuan 11](../week11/README.md).
Calon siswa kini mengunggah **pas foto, kartu keluarga, dan rapor** sebelum mengirim pendaftaran.
Admin memeriksa setiap berkas dan hanya dapat memverifikasi pendaftaran setelah semua berkas ditandai *Sesuai*.
Bukti pendaftaran menampilkan pas foto dan dapat dicetak atau disimpan sebagai PDF.

## Yang baru dibanding Pertemuan 11

| Bagian | Perubahan |
|---|---|
| Unggah atau ganti berkas `POST /pendaftaran/berkas` | Baru. Cek kepemilikan, status, ukuran, dan tipe file. Penggantian mengembalikan status berkas ke *menunggu* |
| Halaman berkas `GET /pendaftaran/berkas` | Baru. Status per berkas, pratinjau pas foto 3×4, catatan petugas |
| Lihat berkas `GET /berkas/{id}` | Baru. File dikirim lewat PHP hanya kepada pemilik atau admin |
| Pemeriksaan berkas `POST /admin/pendaftar/{id}/berkas/{dokumen}` | Baru. Admin menandai berkas *Sesuai* atau *Perlu perbaikan* (wajib catatan) |
| Kirim / kirim ulang | Sekarang juga mewajibkan ketiga berkas, dan menolak kirim ulang bila ada berkas *perlu perbaikan* yang belum diganti |
| Verifikasi | Tombol aktif dan diterima server hanya bila semua berkas wajib berstatus *Sesuai* |
| Bukti pendaftaran | Menampilkan pas foto; tombol *Cetak / Simpan PDF* dengan tampilan cetak A4 |
| Hapus pendaftar | File berkas di disk ikut dihapus |
| Zona waktu | Koneksi MySQL memakai zona waktu yang sama dengan PHP (WIB), juga diperbaiki di Pertemuan 11 |

Skema database tidak berubah: tabel `dokumen` sudah disiapkan sejak Pertemuan 11.

## Aturan berkas

| Berkas | Format | Ukuran |
|---|---|---|
| Pas foto 3×4 | JPG, PNG | maks. 2 MB |
| Kartu keluarga | PDF, JPG, PNG | maks. 2 MB |
| Rapor semester 1–5 | PDF, JPG, PNG | maks. 2 MB |

Aturan ini diatur di `config.php` (`berkas_wajib` dan `berkas`).

- Tipe file ditentukan dari **isi file** (`finfo`), bukan dari nama atau ekstensi. Gambar juga dicek dengan `getimagesize`,
  sehingga file teks atau skrip PHP yang diberi nama `.jpg`/`.png` ditolak.
- File disimpan di `storage/dokumen/` dengan **nama acak** (`bin2hex(random_bytes(16))`), bukan nama asli dari pengguna.
- Folder `storage/` ditolak oleh `.htaccess`, jadi file tidak bisa dibuka lewat URL langsung.
  Berkas hanya dapat dibuka melalui `/berkas/{id}` setelah cek sesi dan hak akses; berkas milik orang lain menghasilkan 404.
- Satu versi aktif per jenis berkas (`UNIQUE (pendaftaran_id, jenis)`). Saat diganti, file lama dihapus **setelah**
  data file baru berhasil disimpan, sehingga tidak ada berkas yang hilang bila penyimpanan gagal.
- Berkas hanya bisa diubah saat status pendaftaran *draf* atau *perlu perbaikan*. Baris pendaftaran dikunci
  (`SELECT ... FOR UPDATE`) selama penyimpanan agar tidak bentrok dengan pengiriman.
- Kiriman yang melebihi `post_max_size` PHP diberi pesan "File terlalu besar", bukan error sesi.

## Alur perbaikan berkas

```
diajukan ─(admin: rapor "Perlu perbaikan" + catatan, lalu Minta Perbaikan)─▶ perlu_perbaikan
perlu_perbaikan ─(siswa mengganti rapor → status rapor kembali "menunggu")─▶ kirim ulang ─▶ diajukan
diajukan ─(admin: semua berkas "Sesuai")─▶ Verifikasi ─▶ terverifikasi
```

Berkas yang sudah *Sesuai* tetap *Sesuai* saat kirim ulang; hanya berkas yang diganti yang perlu diperiksa lagi.

## Cara menjalankan (XAMPP)

1. Salin folder `week12` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL**, lalu impor `database/schema.sql` lewat phpMyAdmin
   (database yang sama dengan Pertemuan 11; impor ulang akan mengosongkan data lama).
3. Buka <http://localhost/week12/>.
4. Pastikan folder `storage/dokumen` dapat ditulis oleh Apache dan ekstensi `fileinfo` aktif di `php.ini`
   (keduanya aktif secara bawaan di XAMPP Windows).

Akun admin awal: `admin@smknusantara.sch.id` / `admin12345`.

## File yang ditambahkan atau diubah

| File | Keterangan |
|---|---|
| `app/berkas.php` | **Baru.** Halaman berkas, unggah/ganti, lihat berkas, pemeriksaan berkas oleh admin |
| `app/views/siswa/berkas.php` | **Baru.** Tampilan unggah berkas |
| `storage/` | **Baru.** Penyimpanan privat (`.htaccess`: `Require all denied`) |
| `config.php` | Daftar berkas wajib, ukuran maksimal, tipe file yang diizinkan |
| `index.php` | Rute baru dan penanganan kiriman yang terlalu besar |
| `app/lib.php` | Fungsi bantu berkas; zona waktu MySQL |
| `app/siswa.php`, `app/admin.php` | Cek berkas saat kirim/verifikasi, hapus file saat pendaftar dihapus |
| `app/views/...` | Dashboard, tinjau, bukti (dengan foto), detail admin (daftar berkas) |

## Tangkapan layar

| Berkas pendaftaran | Rapor perlu diganti |
|---|---|
| ![Berkas](docs/02-berkas-siswa.png) | ![Ganti berkas](docs/01-ganti-berkas.png) |

| Pemeriksaan berkas oleh admin | Bukti pendaftaran dengan pas foto |
|---|---|
| ![Periksa berkas](docs/06-periksa-berkas-admin.png) | ![Bukti](docs/05-bukti.png) |

| Dashboard (mobile) — perlu perbaikan | Dashboard calon siswa |
|---|---|
| ![Perlu perbaikan](docs/04-perlu-perbaikan-mobile.png) | ![Dashboard](docs/03-dashboard-siswa.png) |

## Pengujian

Diuji lewat HTTP pada Apache + MariaDB: 78 skenario lulus (49 skenario Pertemuan 11 disesuaikan, ditambah 29 skenario berkas), antara lain:
teks dan skrip PHP yang menyamar sebagai gambar ditolak, pas foto PDF ditolak, file > 2 MB ditolak, kiriman
> `post_max_size` diberi pesan jelas, nama file acak, ganti foto menghapus file lama, URL langsung ke `storage/`
diblokir (403), calon siswa lain tidak bisa membuka berkas (404), berkas terkunci setelah kirim, verifikasi
ditolak sebelum semua berkas sesuai, kirim ulang ditolak sebelum rapor diganti, dan hapus pendaftar menghapus file di disk.
