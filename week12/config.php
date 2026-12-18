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
    'berkas_wajib' => ['pas_foto', 'kartu_keluarga', 'rapor'],

    // Aturan unggah: ukuran maksimal dan tipe file (dicek dari isi file, bukan dari nama).
    'berkas' => [
        'maks_byte' => 2 * 1024 * 1024,     // 2 MB per file
        'folder'    => __DIR__ . '/storage/dokumen',
        'tipe'      => [
            'pas_foto'       => ['image/jpeg' => 'jpg', 'image/png' => 'png'],
            'kartu_keluarga' => ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'],
            'rapor'          => ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'],
        ],
    ],
];
