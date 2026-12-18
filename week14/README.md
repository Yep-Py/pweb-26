# Pertemuan 14 — Laporan PDF (Dompdf)
- Nama: Yudhistira Eka Pratama
- NRP: 5025251136
- Spesifikasi: [Spesifikasi Proyek Website PPDB Online SMK Nusantara](https://yep-py-pweb.blogspot.com/2026/12/spesifikasi-proyek-website-ppdb-online.html)
- Materi: [Membuat Laporan PDF](https://fajarbaskoro.blogspot.com/2022/11/membuat-laporan-pdf.html),
  [Membuat Laporan dengan DOM PDF](https://fajarbaskoro.blogspot.com/2026/12/membuat-laporan-dengan-dom-pdf.html),
  dan Hands-On Lab *Pembuatan Laporan PDF PPDB Online*

Pertemuan ini melanjutkan aplikasi PPDB Online SMK Nusantara dari [Pertemuan 13](../week13/README.md)
dengan modul laporan PDF memakai **Dompdf**: data diambil dari MySQL dengan JOIN dan agregasi SQL,
disaring sesuai filter, disusun sebagai template HTML/CSS, lalu diubah menjadi PDF.

## Laporan yang dibuat

| Laporan | Kertas | Isi |
|---|---|---|
| **Data Seluruh Pendaftar** | A4 landscape | Nomor pendaftaran, nama, NISN, asal sekolah, jenis kelamin, jurusan, tanggal kirim, status; ringkasan jumlah per status dan jenis kelamin |
| **Rekap Pendaftar per Jurusan** | A4 portrait | Kuota, pendaftar, terverifikasi, dalam seleksi, diterima, cadangan, ditolak, sisa kuota, persentase pendaftar terhadap kuota, dan grafik batang |
| **Bukti Pendaftaran** (calon siswa) | A4 portrait | Nomor pendaftaran, pas foto, biodata, jurusan, waktu kirim, status |

Setiap laporan memiliki kop sekolah, keterangan filter, tanggal cetak, nomor halaman ("Halaman 1 dari 3"),
nama petugas pencetak, dan area pengesahan. Judul kolom diulang di setiap halaman untuk tabel yang panjang.

- **Filter:** periode (tanggal kirim), jurusan, dan status. Semua filter divalidasi di server dengan daftar nilai yang
  diizinkan; filter tidak valid ditolak dengan pesan, tanpa membuat PDF. Rekap per jurusan memakai filter periode.
- **Data kosong:** PDF menampilkan "Tidak ada data pada filter yang dipilih".
- **Pratinjau dan unduh dipisah:** *Pratinjau PDF* membuka PDF di tab browser, *Unduh PDF* menyimpan file.
  Halaman `/admin/laporan` juga menampilkan pratinjau tabel sebelum PDF dibuat.
- **Sisa kuota** = kuota − diterima. Bila negatif ditandai **(kelebihan)**, tidak diubah diam-diam menjadi nol.
- **Diterima / cadangan / ditolak** diambil dari tabel `hasil_seleksi`. Tahap seleksi belum dibuat, sehingga
  saat ini semua pendaftar yang sudah dikirim terhitung *dalam seleksi*.

## Hak akses

| Role | Laporan admin | Bukti pendaftaran PDF |
|---|:-:|:-:|
| Admin | ✓ | — |
| Panitia | ✓ | — |
| Verifikator | — (403) | — |
| Calon siswa | — (403) | ✓ milik sendiri |

Izin baru `laporan.lihat` ditambahkan ke security matrix di `app/rbac.php`. Setiap pembuatan laporan dicatat di
riwayat aktivitas (misalnya "Mengunduh laporan data pendaftar (Periode …, Semua jurusan, Semua status, 3 data)").

## Keamanan
- Nilai filter dikirim lewat prepared statement PDO; filter tanggal, jurusan, dan status divalidasi terlebih dahulu.
- Semua nilai di template di-escape dengan `htmlspecialchars()`, sehingga nama seperti `O'Neil & <b>…</b>` tampil apa adanya.
- Dompdf dijalankan dengan `isRemoteEnabled = false` (tidak mengambil file dari URL) dan `isPhpEnabled = false`.
  Pas foto pada bukti disisipkan langsung sebagai data gambar setelah cek kepemilikan.
- Font DejaVu Sans agar huruf dan simbol non-ASCII tampil benar.

## Perubahan database

`siswa.jenis_kelamin` (`ENUM('L','P')`) ditambahkan karena dibutuhkan laporan data pendaftar. Kolom ini wajib diisi
sebelum pendaftaran dikirim. Pendaftaran lama yang belum punya data jenis kelamin tetap sah dan tampil sebagai "—"
serta dihitung "jenis kelamin belum diisi" pada ringkasan.

- **Instalasi baru:** impor `database/schema.sql`.
- **Database Pertemuan 13:** jalankan `database/migrasi-pertemuan-14.sql` (dari Pertemuan 11/12: jalankan dulu `migrasi-pertemuan-13.sql`).

## Cara menjalankan (XAMPP)

1. Salin folder `week14` ke `C:\xampp\htdocs\`.
2. Buka terminal di folder `C:\xampp\htdocs\week14` lalu pasang Dompdf (butuh [Composer](https://getcomposer.org/)):
   ```
   composer install
   ```
   Perintah ini membaca `composer.json`/`composer.lock` dan membuat folder `vendor/` (tidak ikut di-commit).
3. Jalankan **Apache** dan **MySQL**, lalu impor `database/schema.sql` (atau jalankan migrasi di atas).
4. Buka <http://localhost/week14/> dan masuk sebagai admin atau panitia, lalu buka menu **Laporan**.

| Role | Email | Kata sandi |
|---|---|---|
| Admin | `admin@smknusantara.sch.id` | `admin12345` |
| Panitia | `panitia@smknusantara.sch.id` | `panitia12345` |
| Verifikator | `verifikator@smknusantara.sch.id` | `verifikator12345` |

## File yang ditambahkan atau diubah

| File | Keterangan |
|---|---|
| `app/laporan.php` | **Baru.** Filter dan validasi, query JOIN dan agregasi, render Dompdf, endpoint laporan dan bukti PDF |
| `app/views/admin/laporan.php` | **Baru.** Halaman filter dan pratinjau |
| `app/views/pdf/` | **Baru.** Template PDF: `laporan-pendaftar.php`, `laporan-rekap.php`, `bukti.php`, kop, gaya, pengesahan |
| `composer.json`, `composer.lock` | **Baru.** Dependensi `dompdf/dompdf` |
| `database/migrasi-pertemuan-14.sql` | **Baru.** Menambah `siswa.jenis_kelamin` |
| `app/rbac.php` | Izin `laporan.lihat` untuk admin dan panitia |
| `app/lib.php`, `app/siswa.php`, `app/admin.php`, `app/views/_form-pendaftaran.php` | Jenis kelamin di formulir, validasi, dan kolom wajib |
| `app/views/layout.php` | Menu Laporan; variabel pesan flash diganti nama agar tidak menimpa variabel halaman |
| `app/views/siswa/bukti.php` | Tombol **Unduh PDF** |

## Tangkapan layar

| Halaman laporan (filter & pratinjau) | PDF Data Seluruh Pendaftar |
|---|---|
| ![Halaman laporan](docs/01-halaman-laporan.png) | ![PDF data pendaftar](docs/02-pdf-data-pendaftar.png) |

| PDF Rekap per Jurusan | PDF Bukti Pendaftaran |
|---|---|
| ![PDF rekap](docs/03-pdf-rekap-jurusan.png) | ![PDF bukti](docs/04-pdf-bukti-pendaftaran.png) |

## Pengujian

Diuji lewat HTTP pada Apache + MariaDB: **168 skenario lulus** (alur lengkap Pertemuan 11–13 ditambah skenario
Pertemuan 14). Isi PDF diperiksa dengan `pdftotext`/`pdfinfo`. Tabel pengujian dari Hands-On Lab:

| No. | Skenario | Diharapkan | Hasil |
|---|---|---|---|
| 1 | Generate tanpa filter | Data sesuai cakupan default | Lulus |
| 2 | Filter periode | Hanya data dalam periode tampil | Lulus |
| 3 | Filter jurusan | Hanya jurusan terpilih tampil | Lulus |
| 4 | Filter status | Status sesuai pilihan | Lulus |
| 5 | Rekap per jurusan | Agregat sesuai query (termasuk sisa kuota negatif) | Lulus |
| 6 | Hasil data kosong | PDF menampilkan pesan kosong | Lulus |
| 7 | Role tidak berwenang | Akses ditolak (403) | Lulus |
| 8 | Karakter khusus pada nama | Tampil aman | Lulus |
| 9 | Data lebih dari satu halaman (70+ baris) | Halaman berlanjut, judul kolom diulang | Lulus |
| 10 | Unduh PDF | File dapat dibuka (A4) | Lulus |

Skenario tambahan: filter tidak valid (tanggal salah, tanggal akhir sebelum mulai, status/jurusan di luar daftar,
percobaan SQL injection) ditolak; total rekap sama dengan jumlah pendaftaran terkirim; panitia boleh mengunduh,
verifikator tidak; pembuatan laporan tercatat di riwayat aktivitas; bukti PDF berisi nomor dan pas foto, hanya untuk
pemiliknya dan hanya setelah pendaftaran dikirim; jenis kelamin wajib sebelum kirim; migrasi dari database
Pertemuan 13 tanpa kehilangan data.
