<?php
// Beranda publik, daftar akun, masuk, dan keluar.

declare(strict_types=1);

function halaman_beranda(): void
{
    view('beranda', ['title' => 'PPDB SMK Nusantara', 'jurusan' => jurusan_aktif()]);
}

function form_daftar(): void
{
    if ($user = current_user()) {
        redirect(home_for($user));
    }
    [$errors, $old] = take_form_state();
    view('daftar', ['title' => 'Buat akun calon siswa', 'errors' => $errors, 'old' => $old ?? []]);
}

// POST /daftar — buat akun calon siswa beserta profilnya dalam satu transaksi.
function proses_daftar(): void
{
    $nama = preg_replace('/\s+/', ' ', trim((string) ($_POST['nama'] ?? '')));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $old = ['nama' => $nama, 'email' => $email];

    $errors = [];
    if ($nama === '' || mb_strlen($nama) > 120) {
        $errors['nama'] = 'Nama lengkap wajib diisi (maksimal 120 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Kata sandi maksimal 72 karakter.';
    }
    if ($errors) {
        back_with_errors('/daftar', $errors, $old);
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, ?)')
            ->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), 'calon_siswa']);
        $userId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO siswa (user_id) VALUES (?)')->execute([$userId]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (is_duplicate_key($e)) {
            back_with_errors('/daftar', ['email' => 'Email ini sudah terdaftar. Silakan masuk.'], $old);
        }
        throw $e;
    }

    login_user(['id' => $userId]);
    flash('success', 'Akun berhasil dibuat. Lengkapi formulir pendaftaran Anda.');
    redirect('/pendaftaran');
}

function form_masuk(): void
{
    if ($user = current_user()) {
        redirect(home_for($user));
    }
    [$errors, $old] = take_form_state();
    view('masuk', ['title' => 'Masuk', 'errors' => $errors, 'old' => $old ?? []]);
}

// POST /masuk — verifikasi hash, perbarui ID sesi, lalu arahkan sesuai peran.
function proses_masuk(): void
{
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, password_hash, role, is_active FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        // Pesan sama untuk email salah maupun kata sandi salah.
        back_with_errors('/masuk', ['login' => 'Email atau kata sandi salah.'], ['email' => $email]);
    }

    if (!$user['is_active']) {
        back_with_errors('/masuk', ['login' => 'Akun ini sedang dinonaktifkan. Hubungi panitia PPDB.'], ['email' => $email]);
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    login_user($user);
    if (in_array($user['role'], ROLE_PETUGAS, true)) {
        catat_aktivitas('Masuk ke panel petugas', (int) $user['id']);
    }
    redirect(home_for($user));
}

function proses_keluar(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    flash('success', 'Anda sudah keluar.');
    redirect('/masuk');
}
