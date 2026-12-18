<?php
// Fungsi bantu yang dipakai semua halaman: koneksi database, sesi, CSRF, flash, dan tampilan.

declare(strict_types=1);

function config(string $key = null)
{
    static $config;
    $config ??= require __DIR__ . '/../config.php';
    if ($key === null) {
        return $config;
    }
    $value = $config;
    foreach (explode('.', $key) as $part) {
        $value = $value[$part];
    }
    return $value;
}

function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $c = config('db');
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['password'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        // Samakan zona waktu MySQL (NOW()) dengan PHP (date()), misalnya +07:00 untuk WIB.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

function start_session(): void
{
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path'     => base_path() . '/',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_name('ppdb_sid');
    session_start();
}

// ---- URL ------------------------------------------------------------------

// Folder tempat aplikasi dipasang, misalnya "/week11" di XAMPP atau "" di php -S.
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($dir, '/');
}

function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

// ---- Tampilan -------------------------------------------------------------

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $page = __DIR__ . "/views/{$name}.php";
    require __DIR__ . '/views/layout.php';
}

function abort(int $code, string $message): never
{
    http_response_code($code);
    view('error', ['title' => "Error $code", 'code' => $code, 'message' => $message]);
    exit;
}

// ---- Flash, input lama, dan error validasi (pola Post/Redirect/Get) --------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function back_with_errors(string $path, array $errors, array $old = []): never
{
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $old;
    redirect($path);
}

// Ambil error dan input lama sekali pakai, lalu hapus dari sesi.
function take_form_state(): array
{
    $state = [$_SESSION['errors'] ?? [], $_SESSION['old'] ?? null];
    unset($_SESSION['errors'], $_SESSION['old']);
    return $state;
}

// ---- CSRF -----------------------------------------------------------------

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(403, 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

// ---- Autentikasi ----------------------------------------------------------

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            // Akun yang dinonaktifkan langsung dianggap keluar, termasuk sesi yang sedang berjalan.
            $stmt = db()->prepare('SELECT id, nama, email, role FROM users WHERE id = ? AND is_active = 1');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);       // ganti ID sesi agar tidak bisa dibajak (session fixation)
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['csrf']);
}

function home_for(array $user): string
{
    return in_array($user['role'], ROLE_PETUGAS, true) ? '/admin' : '/dashboard';
}

// ---- Data pendaftaran ------------------------------------------------------

const STATUS_LABEL = [
    'draf'            => 'Draf',
    'diajukan'        => 'Diajukan',
    'perlu_perbaikan' => 'Perlu perbaikan',
    'terverifikasi'   => 'Terverifikasi',
];

const STATUS_BADGE = [
    'draf'            => 'badge-draf',
    'diajukan'        => 'badge-diajukan',
    'perlu_perbaikan' => 'badge-perbaikan',
    'terverifikasi'   => 'badge-terverifikasi',
];

// Status yang masih boleh diubah oleh calon siswa. Status lain mengunci formulir.
const STATUS_DAPAT_DIEDIT = ['draf', 'perlu_perbaikan'];

function status_badge(string $status): string
{
    return '<span class="badge-status ' . STATUS_BADGE[$status] . '">' . e(STATUS_LABEL[$status]) . '</span>';
}

function jurusan_aktif(): array
{
    return db()->query('SELECT id, kode, nama, kuota FROM jurusan WHERE aktif = 1 ORDER BY kode')->fetchAll();
}

function semua_jurusan(): array
{
    return db()->query('SELECT id, kode, nama, kuota, aktif FROM jurusan ORDER BY kode')->fetchAll();
}

function periode_dibuka(): bool
{
    $now = date('Y-m-d H:i:s');
    return $now >= config('periode.mulai') && $now <= config('periode.selesai');
}

function tanggal_id(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '—';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($datetime);
    $text = date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
    return $withTime ? $text . ', ' . date('H:i', $t) : $text;
}

const JENIS_KELAMIN = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

// Kolom formulir calon siswa yang wajib terisi sebelum pendaftaran dikirim.
const KOLOM_WAJIB = [
    'nama'          => 'Nama lengkap',
    'nisn'          => 'NISN',
    'tanggal_lahir' => 'Tanggal lahir',
    'jenis_kelamin' => 'Jenis kelamin',
    'alamat'        => 'Alamat',
    'asal_sekolah'  => 'Asal sekolah',
    'nama_wali'     => 'Nama orang tua atau wali',
    'telepon_wali'  => 'Telepon orang tua atau wali',
    'jurusan_id'    => 'Pilihan jurusan',
];

/**
 * Validasi format data formulir pendaftaran. Kolom kosong boleh (draf),
 * tetapi kolom yang diisi harus benar formatnya.
 * Mengembalikan [data bersih, daftar error per kolom].
 */
function validasi_formulir(array $input): array
{
    $s = fn(string $k) => trim((string) ($input[$k] ?? ''));
    $data = [
        'nama'          => preg_replace('/\s+/', ' ', $s('nama')),
        'nisn'          => $s('nisn'),
        'tanggal_lahir' => $s('tanggal_lahir'),
        'jenis_kelamin' => $s('jenis_kelamin'),
        'alamat'        => $s('alamat'),
        'asal_sekolah'  => $s('asal_sekolah'),
        'nama_wali'     => preg_replace('/\s+/', ' ', $s('nama_wali')),
        'telepon_wali'  => preg_replace('/[\s-]/', '', $s('telepon_wali')),
        'jurusan_id'    => $s('jurusan_id'),
    ];
    $errors = [];

    if ($data['nama'] === '') {
        $errors['nama'] = 'Nama lengkap wajib diisi.';
    } elseif (mb_strlen($data['nama']) > 120) {
        $errors['nama'] = 'Nama lengkap paling banyak 120 karakter.';
    }

    if ($data['nisn'] !== '' && !preg_match('/^\d{10}$/', $data['nisn'])) {
        $errors['nisn'] = 'NISN terdiri dari 10 digit angka.';
    }

    if ($data['tanggal_lahir'] !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $data['tanggal_lahir']);
        if (!$d || $d->format('Y-m-d') !== $data['tanggal_lahir']) {
            $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
        } else {
            $umur = $d->diff(new DateTime('today'))->y;
            if ($d > new DateTime('today') || $umur < 10 || $umur > 25) {
                $errors['tanggal_lahir'] = 'Usia calon siswa harus antara 10 dan 25 tahun.';
            }
        }
    }

    if ($data['jenis_kelamin'] !== '' && !isset(JENIS_KELAMIN[$data['jenis_kelamin']])) {
        $errors['jenis_kelamin'] = 'Pilih jenis kelamin.';
    }

    foreach (['alamat' => 255, 'asal_sekolah' => 150, 'nama_wali' => 120] as $k => $max) {
        if (mb_strlen($data[$k]) > $max) {
            $errors[$k] = "Paling banyak $max karakter.";
        }
    }

    if ($data['telepon_wali'] !== '' && !preg_match('/^(\+62|0)\d{8,13}$/', $data['telepon_wali'])) {
        $errors['telepon_wali'] = 'Gunakan nomor telepon Indonesia, misalnya 081234567890.';
    }

    if ($data['jurusan_id'] !== '') {
        $stmt = db()->prepare('SELECT id FROM jurusan WHERE id = ? AND aktif = 1');
        $stmt->execute([$data['jurusan_id']]);
        if (!$stmt->fetch()) {
            $errors['jurusan_id'] = 'Pilih jurusan yang tersedia.';
        }
    }

    // Simpan NULL untuk kolom kosong agar UNIQUE pada NISN tidak bentrok antar draf.
    foreach ($data as $k => $v) {
        if ($v === '' && $k !== 'nama') {
            $data[$k] = null;
        }
    }
    return [$data, $errors];
}

// Daftar kolom wajib yang masih kosong pada data pendaftaran tersimpan.
function kolom_belum_lengkap(array $row): array
{
    $kosong = [];
    foreach (KOLOM_WAJIB as $k => $label) {
        if ($row[$k] === null || $row[$k] === '') {
            $kosong[] = $label;
        }
    }
    return $kosong;
}

// ---- Berkas (Pertemuan 12) ---------------------------------------------------

const BERKAS_LABEL = [
    'pas_foto'       => 'Pas foto',
    'kartu_keluarga' => 'Kartu keluarga',
    'rapor'          => 'Rapor',
];

const DOKUMEN_STATUS_LABEL = [
    'menunggu'        => 'Menunggu diperiksa',
    'sesuai'          => 'Sesuai',
    'perlu_perbaikan' => 'Perlu perbaikan',
];

const DOKUMEN_STATUS_BADGE = [
    'menunggu'        => 'badge-diajukan',
    'sesuai'          => 'badge-terverifikasi',
    'perlu_perbaikan' => 'badge-perbaikan',
];

function dokumen_badge(string $status): string
{
    return '<span class="badge-status ' . DOKUMEN_STATUS_BADGE[$status] . '">' . e(DOKUMEN_STATUS_LABEL[$status]) . '</span>';
}

// Semua berkas satu pendaftaran, dengan jenis berkas sebagai kunci.
function dokumen_pendaftaran(?int $pendaftaranId): array
{
    if ($pendaftaranId === null) {
        return [];
    }
    $stmt = db()->prepare(
        'SELECT id, jenis, storage_key, mime_type, ukuran_byte, status, catatan, uploaded_at
           FROM dokumen WHERE pendaftaran_id = ?'
    );
    $stmt->execute([$pendaftaranId]);
    $hasil = [];
    foreach ($stmt as $row) {
        $hasil[$row['jenis']] = $row;
    }
    return $hasil;
}

/**
 * Label berkas wajib yang belum ada. Dengan $harusSesuai = true, berkas yang ada tetapi
 * belum ditandai "sesuai" oleh admin juga dihitung belum lengkap (dipakai saat verifikasi).
 */
function berkas_belum_lengkap(int $pendaftaranId, bool $harusSesuai = false): array
{
    $dokumen = dokumen_pendaftaran($pendaftaranId);
    $kurang = [];
    foreach (config('berkas_wajib') as $jenis) {
        $d = $dokumen[$jenis] ?? null;
        if ($d === null || ($harusSesuai && $d['status'] !== 'sesuai')) {
            $kurang[] = BERKAS_LABEL[$jenis];
        }
    }
    return $kurang;
}

// Label berkas yang ditandai perlu perbaikan dan belum diganti calon siswa.
function berkas_perlu_diganti(int $pendaftaranId): array
{
    $kurang = [];
    foreach (dokumen_pendaftaran($pendaftaranId) as $jenis => $d) {
        if ($d['status'] === 'perlu_perbaikan') {
            $kurang[] = BERKAS_LABEL[$jenis];
        }
    }
    return $kurang;
}

function path_berkas(string $storageKey): string
{
    return config('berkas.folder') . '/' . basename($storageKey);
}

function hapus_file_berkas(array $storageKeys): void
{
    foreach ($storageKeys as $key) {
        $path = path_berkas($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function format_ukuran(int $byte): string
{
    return $byte >= 1048576
        ? number_format($byte / 1048576, 1, ',', '.') . ' MB'
        : max(1, (int) round($byte / 1024)) . ' KB';
}

// Pendaftaran lengkap milik satu akun calon siswa (atau null bila belum ada).
function pendaftaran_milik(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT u.nama, u.email, s.id AS siswa_id, s.nisn, s.tanggal_lahir, s.jenis_kelamin, s.alamat, s.asal_sekolah,
                s.nama_wali, s.telepon_wali,
                p.id AS pendaftaran_id, p.jurusan_id, p.nomor, p.status, p.catatan, p.submitted_at,
                j.kode AS jurusan_kode, j.nama AS jurusan_nama
           FROM users u
           JOIN siswa s ON s.user_id = u.id
      LEFT JOIN pendaftaran p ON p.siswa_id = s.id
      LEFT JOIN jurusan j ON j.id = p.jurusan_id
          WHERE u.id = ?'
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        abort(404, 'Profil calon siswa tidak ditemukan.');
    }
    return $row;
}

function is_duplicate_key(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}

// ---- Bantuan formulir ------------------------------------------------------

function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>' : '';
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}
