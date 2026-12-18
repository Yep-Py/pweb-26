<?php
// Pertemuan 13: manajemen pengguna dan role (CRUD, pencarian, filter, aktif/nonaktif, riwayat aktivitas).
// Semua halaman di sini hanya untuk role yang punya izin 'pengguna.kelola' (admin).

declare(strict_types=1);

function admin_pengguna(): void
{
    require_izin('pengguna.kelola');
    $q = trim((string) ($_GET['q'] ?? ''));
    $role = (string) ($_GET['role'] ?? '');
    $status = (string) ($_GET['status'] ?? '');
    $halaman = max(1, (int) ($_GET['hal'] ?? 1));
    $perHalaman = 15;

    $where = [];
    $args = [];
    if ($q !== '') {
        // Cari berdasarkan nama atau email; angka murni juga dicocokkan dengan ID.
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $cond = '(nama LIKE ? OR email LIKE ?';
        array_push($args, $like, $like);
        if (ctype_digit($q)) {
            $cond .= ' OR id = ?';
            $args[] = (int) $q;
        }
        $where[] = $cond . ')';
    }
    if (isset(ROLE_LABEL[$role])) {
        $where[] = 'role = ?';
        $args[] = $role;
    }
    if ($status === 'aktif' || $status === 'nonaktif') {
        $where[] = 'is_active = ?';
        $args[] = $status === 'aktif' ? 1 : 0;
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = db()->prepare("SELECT COUNT(*) FROM users $sqlWhere");
    $stmt->execute($args);
    $total = (int) $stmt->fetchColumn();
    $jumlahHalaman = max(1, (int) ceil($total / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;

    $stmt = db()->prepare(
        "SELECT id, nama, email, role, is_active, created_at,
                (SELECT COUNT(*) FROM siswa s JOIN pendaftaran p ON p.siswa_id = s.id WHERE s.user_id = users.id) AS jumlah_pendaftaran
           FROM users $sqlWhere
         ORDER BY id DESC LIMIT $perHalaman OFFSET $offset"
    );
    $stmt->execute($args);

    // Statistik pengguna per role (aktif saja), untuk kartu ringkasan.
    $perRole = db()->query('SELECT role, COUNT(*) FROM users WHERE is_active = 1 GROUP BY role')
                   ->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys(array_keys(ROLE_LABEL), 0);

    view('admin/pengguna', [
        'title'         => 'Manajemen pengguna',
        'rows'          => $stmt->fetchAll(),
        'perRole'       => $perRole,
        'filter'        => ['q' => $q, 'role' => $role, 'status' => $status],
        'total'         => $total,
        'halaman'       => $halaman,
        'jumlahHalaman' => $jumlahHalaman,
        'saya'          => current_user(),
    ]);
}

function cari_pengguna(int $id): array
{
    $stmt = db()->prepare(
        'SELECT u.id, u.nama, u.email, u.role, u.is_active, u.created_at, u.updated_at,
                (SELECT COUNT(*) FROM siswa s JOIN pendaftaran p ON p.siswa_id = s.id WHERE s.user_id = u.id) AS jumlah_pendaftaran
           FROM users u WHERE u.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: abort(404, 'Pengguna tidak ditemukan.');
}

function jumlah_admin_aktif(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
}

/**
 * Validasi isian akun. Kata sandi wajib saat membuat akun dan opsional saat mengubah
 * (kosong = kata sandi lama dipertahankan).
 */
function validasi_pengguna(array $input, bool $akunBaru, ?int $abaikanId = null): array
{
    $data = [
        'nama'     => preg_replace('/\s+/', ' ', trim((string) ($input['nama'] ?? ''))),
        'email'    => mb_strtolower(trim((string) ($input['email'] ?? ''))),
        'role'     => (string) ($input['role'] ?? ''),
        'password' => (string) ($input['password'] ?? ''),
    ];
    $errors = [];
    if ($data['nama'] === '' || mb_strlen($data['nama']) > 120) {
        $errors['nama'] = 'Nama lengkap wajib diisi (maksimal 120 karakter).';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 254) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$data['email'], $abaikanId ?? 0]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email ini sudah dipakai akun lain.';
        }
    }
    if (!isset(ROLE_LABEL[$data['role']])) {
        $errors['role'] = 'Pilih role yang tersedia.';
    }
    if ($akunBaru || $data['password'] !== '') {
        if (strlen($data['password']) < 8) {
            $errors['password'] = 'Kata sandi minimal 8 karakter.';
        } elseif (strlen($data['password']) > 72) {
            $errors['password'] = 'Kata sandi maksimal 72 karakter.';
        } elseif (($input['password_ulang'] ?? '') !== $data['password']) {
            $errors['password_ulang'] = 'Konfirmasi kata sandi tidak sama.';
        }
    }
    return [$data, $errors];
}

// Data formulir yang dikembalikan setelah error (tanpa kata sandi).
function old_pengguna(): array
{
    return array_intersect_key($_POST, array_flip(['nama', 'email', 'role']));
}

function admin_form_tambah_pengguna(): void
{
    require_izin('pengguna.kelola');
    [$errors, $old] = take_form_state();
    view('admin/pengguna-form', [
        'title'  => 'Tambah pengguna',
        'u'      => null,
        'v'      => $old ?? ['role' => 'panitia'],
        'errors' => $errors,
    ]);
}

// POST /admin/pengguna — buat akun baru. Akun calon siswa sekaligus dibuatkan profil siswa.
function admin_tambah_pengguna(): void
{
    require_izin('pengguna.kelola');
    [$data, $errors] = validasi_pengguna($_POST, true);
    if ($errors) {
        back_with_errors('/admin/pengguna/tambah', $errors, old_pengguna());
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, ?)')
            ->execute([$data['nama'], $data['email'], password_hash($data['password'], PASSWORD_DEFAULT), $data['role']]);
        $id = (int) $pdo->lastInsertId();
        if ($data['role'] === 'calon_siswa') {
            $pdo->prepare('INSERT INTO siswa (user_id) VALUES (?)')->execute([$id]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (is_duplicate_key($e)) {
            back_with_errors('/admin/pengguna/tambah', ['email' => 'Email ini sudah dipakai akun lain.'], old_pengguna());
        }
        throw $e;
    }
    catat_aktivitas("Menambah pengguna {$data['email']} sebagai " . ROLE_LABEL[$data['role']]);
    flash('success', "Akun {$data['email']} dibuat.");
    redirect('/admin/pengguna');
}

function admin_form_edit_pengguna(int $id): void
{
    require_izin('pengguna.kelola');
    $u = cari_pengguna($id);
    [$errors, $old] = take_form_state();
    view('admin/pengguna-form', [
        'title'  => 'Ubah pengguna',
        'u'      => $u,
        'v'      => $old ?? $u,
        'errors' => $errors,
        'saya'   => current_user(),
    ]);
}

// POST /admin/pengguna/{id}/edit — ubah nama, email, role, dan (opsional) kata sandi.
function admin_update_pengguna(int $id): void
{
    $saya = require_izin('pengguna.kelola');
    $u = cari_pengguna($id);
    [$data, $errors] = validasi_pengguna($_POST, false, $id);

    if (!isset($errors['role']) && $data['role'] !== $u['role']) {
        // Akun calon siswa terikat ke profil dan pendaftaran, akun petugas tidak punya profil.
        if ($u['role'] === 'calon_siswa' || $data['role'] === 'calon_siswa') {
            $errors['role'] = 'Role calon siswa tidak dapat ditukar dengan role petugas. Buat akun baru bila perlu.';
        } elseif ((int) $u['id'] === (int) $saya['id']) {
            $errors['role'] = 'Anda tidak dapat mengubah role akun Anda sendiri.';
        } elseif ($u['role'] === 'admin' && $u['is_active'] && jumlah_admin_aktif() <= 1) {
            $errors['role'] = 'Ini satu-satunya admin aktif. Tambahkan admin lain sebelum mengubah role-nya.';
        }
    }
    if ($errors) {
        back_with_errors("/admin/pengguna/$id/edit", $errors, old_pengguna());
    }

    $sql = 'UPDATE users SET nama = ?, email = ?, role = ?';
    $args = [$data['nama'], $data['email'], $data['role']];
    if ($data['password'] !== '') {
        $sql .= ', password_hash = ?';
        $args[] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    $args[] = $id;
    try {
        db()->prepare("$sql WHERE id = ?")->execute($args);
    } catch (PDOException $e) {
        if (is_duplicate_key($e)) {
            back_with_errors("/admin/pengguna/$id/edit", ['email' => 'Email ini sudah dipakai akun lain.'], old_pengguna());
        }
        throw $e;
    }

    $perubahan = [];
    if ($data['role'] !== $u['role']) {
        $perubahan[] = 'role ' . ROLE_LABEL[$u['role']] . ' → ' . ROLE_LABEL[$data['role']];
    }
    if ($data['password'] !== '') {
        $perubahan[] = 'kata sandi diganti';
    }
    catat_aktivitas("Mengubah pengguna {$data['email']}" . ($perubahan ? ' (' . implode(', ', $perubahan) . ')' : ''));
    flash('success', "Akun {$data['email']} diperbarui.");
    redirect('/admin/pengguna');
}

// POST /admin/pengguna/{id}/status — aktifkan atau nonaktifkan akun.
function admin_status_pengguna(int $id): void
{
    $saya = require_izin('pengguna.kelola');
    $u = cari_pengguna($id);
    $aktif = ($_POST['aktif'] ?? '') === '1';

    if (!$aktif && (int) $u['id'] === (int) $saya['id']) {
        flash('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        redirect('/admin/pengguna');
    }
    if (!$aktif && $u['role'] === 'admin' && $u['is_active'] && jumlah_admin_aktif() <= 1) {
        flash('danger', 'Ini satu-satunya admin aktif dan tidak dapat dinonaktifkan.');
        redirect('/admin/pengguna');
    }
    db()->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$aktif ? 1 : 0, $id]);
    catat_aktivitas(($aktif ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$u['email']}");
    flash('success', "Akun {$u['email']} " . ($aktif ? 'diaktifkan.' : 'dinonaktifkan. Pengguna ini tidak dapat masuk sampai diaktifkan kembali.'));
    redirect('/admin/pengguna');
}

// POST /admin/pengguna/{id}/hapus — hapus permanen akun tanpa riwayat pendaftaran.
function admin_hapus_pengguna(int $id): void
{
    $saya = require_izin('pengguna.kelola');
    $u = cari_pengguna($id);

    $gagal = null;
    if ((int) $u['id'] === (int) $saya['id']) {
        $gagal = 'Anda tidak dapat menghapus akun Anda sendiri.';
    } elseif ($u['role'] === 'admin' && $u['is_active'] && jumlah_admin_aktif() <= 1) {
        $gagal = 'Admin terakhir tidak dapat dihapus.';
    } elseif ($u['jumlah_pendaftaran'] > 0) {
        $gagal = "Akun {$u['email']} memiliki riwayat pendaftaran sehingga tidak dapat dihapus permanen. Nonaktifkan akun ini sebagai gantinya.";
    }
    if ($gagal !== null) {
        flash('danger', $gagal);
        redirect('/admin/pengguna');
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        // Profil siswa (tanpa pendaftaran) dihapus dulu; foreign key RESTRICT menolak
        // penghapusan bila ternyata sudah ada pendaftaran yang dibuat bersamaan.
        $pdo->prepare('DELETE FROM siswa WHERE user_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (($e->errorInfo[1] ?? null) === 1451) {
            flash('danger', "Akun {$u['email']} memiliki data terkait sehingga tidak dapat dihapus. Nonaktifkan akun ini sebagai gantinya.");
            redirect('/admin/pengguna');
        }
        throw $e;
    }
    catat_aktivitas("Menghapus pengguna {$u['email']} (" . ROLE_LABEL[$u['role']] . ')');
    flash('success', "Akun {$u['email']} dihapus.");
    redirect('/admin/pengguna');
}

function admin_aktivitas(): void
{
    require_izin('aktivitas.lihat');
    $halaman = max(1, (int) ($_GET['hal'] ?? 1));
    $perHalaman = 30;
    $total = (int) db()->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
    $jumlahHalaman = max(1, (int) ceil($total / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;
    $rows = db()->query(
        "SELECT a.aktivitas, a.created_at, u.nama, u.email, u.role
           FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
       ORDER BY a.id DESC LIMIT $perHalaman OFFSET $offset"
    )->fetchAll();
    view('admin/aktivitas', [
        'title'         => 'Riwayat aktivitas',
        'rows'          => $rows,
        'halaman'       => $halaman,
        'jumlahHalaman' => $jumlahHalaman,
        'total'         => $total,
    ]);
}
