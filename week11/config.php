<?php
// Konfigurasi aplikasi. Nilai bawaan cocok untuk XAMPP (user root tanpa kata sandi).
return [
    'db' => [
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('DB_PORT') ?: '3306',
        'name'     => getenv('DB_NAME') ?: 'ppdb_smk_nusantara',
        'user'     => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    ],

    // Satu periode penerimaan. Pengiriman pendaftaran hanya diterima di antara dua waktu ini.
    'periode' => [
        'nama'    => 'PPDB 2027/2028',
        'tahun'   => '2027',               // dipakai pada nomor pendaftaran: PPDB-2027-0001
        'mulai'   => '2026-12-01 00:00:00',
        'selesai' => '2027-06-20 23:59:59',
    ],

    // Berkas wajib sebelum pendaftaran boleh dikirim dan diverifikasi.
    // Masih kosong di Pertemuan 11; diisi ['pas_foto', 'kartu_keluarga', 'rapor']
    // ketika fitur unggah berkas dibuat di Pertemuan 12.
    'berkas_wajib' => [],
];
