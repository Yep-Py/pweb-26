<?php
// Pertemuan 13: Role-Based Access Control (RBAC).
// Security matrix: setiap izin (aksi) dipetakan ke role yang boleh melakukannya.
// Semua pemeriksaan hak akses di server memakai tabel ini; tombol yang disembunyikan
// di tampilan hanya untuk kenyamanan, bukan pengaman.

declare(strict_types=1);

const ROLE_LABEL = [
    'admin'       => 'Admin',
    'panitia'     => 'Panitia',
    'verifikator' => 'Verifikator',
    'calon_siswa' => 'Calon siswa',
];

const ROLE_KETERANGAN = [
    'admin'       => 'Mengelola sistem: pengguna, jurusan, data pendaftar, dan verifikasi.',
    'panitia'     => 'Memantau pendaftaran dan laporan (hanya baca).',
    'verifikator' => 'Memeriksa berkas, meminta perbaikan, dan memverifikasi pendaftaran.',
    'calon_siswa' => 'Mengelola data dan pendaftarannya sendiri.',
];

// Role petugas sekolah (bukan calon siswa) yang masuk ke panel /admin.
const ROLE_PETUGAS = ['admin', 'panitia', 'verifikator'];

const IZIN = [
    'panel.lihat'          => ['admin', 'panitia', 'verifikator'],   // dasbor petugas
    'pendaftar.lihat'      => ['admin', 'panitia', 'verifikator'],   // daftar, detail, dan berkas pendaftar
    'pendaftar.verifikasi' => ['admin', 'verifikator'],              // periksa berkas, minta perbaikan, verifikasi
    'pendaftar.ubah'       => ['admin'],                             // ubah data pendaftar
    'jurusan.kelola'       => ['admin'],
    'pengguna.kelola'      => ['admin'],
    'aktivitas.lihat'      => ['admin'],
    'laporan.lihat'        => ['admin', 'panitia'],                  // Pertemuan 14: laporan PDF
    'pendaftaran.milik'    => ['calon_siswa'],                       // formulir, berkas, kirim milik sendiri
];

// Penjelasan izin untuk tabel security matrix di halaman Pengguna.
const IZIN_LABEL = [
    'panel.lihat'          => 'Dasbor petugas',
    'pendaftar.lihat'      => 'Lihat pendaftar & berkas',
    'pendaftar.verifikasi' => 'Periksa berkas & verifikasi',
    'pendaftar.ubah'       => 'Ubah data pendaftar',
    'jurusan.kelola'       => 'Kelola jurusan',
    'pengguna.kelola'      => 'Kelola pengguna',
    'aktivitas.lihat'      => 'Riwayat aktivitas',
    'laporan.lihat'        => 'Laporan PDF pendaftar',
    'pendaftaran.milik'    => 'Isi & kirim pendaftaran sendiri',
];

function boleh(?array $user, string $izin): bool
{
    return $user !== null && in_array($user['role'], IZIN[$izin], true);
}

/**
 * Wajib masuk dan punya izin tertentu. Pengunjung diarahkan ke halaman masuk,
 * pengguna tanpa izin mendapat 403.
 */
function require_izin(string $izin): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Silakan masuk terlebih dahulu.');
        redirect('/masuk');
    }
    if (!boleh($user, $izin)) {
        abort(403, 'Akses ditolak: peran ' . ROLE_LABEL[$user['role']] . ' tidak memiliki izin untuk halaman ini.');
    }
    return $user;
}

function role_badge(string $role): string
{
    return '<span class="badge-status badge-role-' . e($role) . '">' . e(ROLE_LABEL[$role]) . '</span>';
}

// Catat aktivitas petugas. Dipanggil setelah perubahan berhasil disimpan.
function catat_aktivitas(string $aktivitas, ?int $userId = null): void
{
    $userId ??= current_user()['id'] ?? null;
    db()->prepare('INSERT INTO activity_logs (user_id, aktivitas) VALUES (?, ?)')
        ->execute([$userId, mb_substr($aktivitas, 0, 255)]);
}
