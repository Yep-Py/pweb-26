<?php
// Front controller: semua permintaan masuk lewat file ini, lalu diarahkan ke fungsi sesuai rute.
// Di Apache (XAMPP), .htaccess meneruskan URL seperti /week11/masuk ke index.php.
// Untuk server bawaan PHP:  php -S localhost:8000 index.php

declare(strict_types=1);

// Server bawaan PHP: biarkan file statis (CSS, gambar) dilayani langsung.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && str_starts_with(realpath($file), __DIR__ . DIRECTORY_SEPARATOR . 'assets')) {
        return false;
    }
}

require __DIR__ . '/app/lib.php';
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/siswa.php';
require __DIR__ . '/app/admin.php';
require __DIR__ . '/app/berkas.php';
require __DIR__ . '/app/rbac.php';
require __DIR__ . '/app/pengguna.php';
require __DIR__ . '/app/laporan.php';

date_default_timezone_set('Asia/Jakarta');
start_session();

$routes = [
    ['GET',  '/',                                 'halaman_beranda'],
    ['GET',  '/daftar',                           'form_daftar'],
    ['POST', '/daftar',                           'proses_daftar'],
    ['GET',  '/masuk',                            'form_masuk'],
    ['POST', '/masuk',                            'proses_masuk'],
    ['POST', '/keluar',                           'proses_keluar'],

    // Calon siswa
    ['GET',  '/dashboard',                        'siswa_dashboard'],
    ['GET',  '/pendaftaran',                      'siswa_formulir'],
    ['POST', '/pendaftaran/simpan',               'siswa_simpan'],
    ['GET',  '/pendaftaran/tinjau',               'siswa_tinjau'],
    ['POST', '/pendaftaran/kirim',                'siswa_kirim'],
    ['GET',  '/pendaftaran/bukti',                'siswa_bukti'],
    ['GET',  '/pendaftaran/bukti.pdf',            'siswa_bukti_pdf'],
    ['GET',  '/pendaftaran/berkas',               'siswa_berkas'],
    ['POST', '/pendaftaran/berkas',               'siswa_unggah_berkas'],
    ['GET',  '/berkas/{id}',                      'lihat_berkas'],

    // Admin
    ['GET',  '/admin',                            'admin_dasbor'],
    ['GET',  '/admin/pendaftar',                  'admin_daftar_pendaftar'],
    ['GET',  '/admin/pendaftar/{id}',             'admin_detail_pendaftar'],
    ['GET',  '/admin/pendaftar/{id}/edit',        'admin_form_edit_pendaftar'],
    ['POST', '/admin/pendaftar/{id}/edit',        'admin_update_pendaftar'],
    ['POST', '/admin/pendaftar/{id}/verifikasi',  'admin_verifikasi'],
    ['POST', '/admin/pendaftar/{id}/berkas/{dokumen}', 'admin_periksa_berkas'],
    ['GET',  '/admin/jurusan',                    'admin_jurusan'],
    ['POST', '/admin/jurusan',                    'admin_tambah_jurusan'],
    ['GET',  '/admin/jurusan/{id}/edit',          'admin_form_edit_jurusan'],
    ['POST', '/admin/jurusan/{id}/edit',          'admin_update_jurusan'],
    ['POST', '/admin/jurusan/{id}/hapus',         'admin_hapus_jurusan'],

    // Manajemen pengguna dan role (Pertemuan 13)
    ['GET',  '/admin/pengguna',                   'admin_pengguna'],
    ['GET',  '/admin/pengguna/tambah',            'admin_form_tambah_pengguna'],
    ['POST', '/admin/pengguna',                   'admin_tambah_pengguna'],
    ['GET',  '/admin/pengguna/{id}/edit',         'admin_form_edit_pengguna'],
    ['POST', '/admin/pengguna/{id}/edit',         'admin_update_pengguna'],
    ['POST', '/admin/pengguna/{id}/status',       'admin_status_pengguna'],
    ['POST', '/admin/pengguna/{id}/hapus',        'admin_hapus_pengguna'],
    ['GET',  '/admin/aktivitas',                  'admin_aktivitas'],

    // Laporan PDF (Pertemuan 14)
    ['GET',  '/admin/laporan',                    'admin_laporan'],
    ['GET',  '/admin/laporan/pendaftar.pdf',      'admin_laporan_pendaftar_pdf'],
    ['GET',  '/admin/laporan/rekap-jurusan.pdf',  'admin_laporan_rekap_pdf'],
];

$method = $_SERVER['REQUEST_METHOD'];
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim(preg_replace('#/index\.php#', '', $path, 1), '/');

$methodAllowed = false;
foreach ($routes as [$routeMethod, $pattern, $handler]) {
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[1-9][0-9]{0,9})', $pattern) . '$#';
    if (!preg_match($regex, $path, $m)) {
        continue;
    }
    if ($routeMethod !== $method) {
        $methodAllowed = true;
        continue;
    }
    if ($method === 'POST') {
        // Kiriman yang melebihi post_max_size membuat PHP mengosongkan $_POST (termasuk token CSRF).
        if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('danger', 'File terlalu besar untuk diterima server. Batas per file ' . format_ukuran(config('berkas.maks_byte')) . '.');
            redirect($path);
        }
        verify_csrf();   // semua operasi tulis wajib membawa token CSRF
    }
    $params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
    $handler(...array_values($params));
    exit;
}

if ($methodAllowed) {
    abort(405, 'Metode permintaan tidak didukung untuk alamat ini.');
}
abort(404, 'Halaman tidak ditemukan.');
