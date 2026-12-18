<?php
// Panel admin: dasbor, CRUD pendaftar, verifikasi, dan CRUD jurusan.

declare(strict_types=1);

function admin_dasbor(): void
{
    require_izin('panel.lihat');
    $hitung = db()->query('SELECT status, COUNT(*) AS n FROM pendaftaran GROUP BY status')
                  ->fetchAll(PDO::FETCH_KEY_PAIR);
    $perluDitinjau = db()->query(
        "SELECT p.id, p.nomor, p.submitted_at, u.nama, j.kode AS jurusan_kode
           FROM pendaftaran p
           JOIN siswa s ON s.id = p.siswa_id
           JOIN users u ON u.id = s.user_id
      LEFT JOIN jurusan j ON j.id = p.jurusan_id
          WHERE p.status = 'diajukan'
       ORDER BY p.submitted_at
          LIMIT 10"
    )->fetchAll();

    view('admin/dasbor', [
        'title'         => 'Dasbor PPDB',
        'hitung'        => $hitung + array_fill_keys(array_keys(STATUS_LABEL), 0),
        'perluDitinjau' => $perluDitinjau,
    ]);
}

function admin_daftar_pendaftar(): void
{
    require_izin('pendaftar.lihat');
    $q = trim((string) ($_GET['q'] ?? ''));
    $jurusanId = (string) ($_GET['jurusan'] ?? '');
    $status = (string) ($_GET['status'] ?? '');
    $halaman = max(1, (int) ($_GET['hal'] ?? 1));
    $perHalaman = 20;

    $where = [];
    $args = [];
    if ($q !== '') {
        $where[] = '(u.nama LIKE ? OR p.nomor LIKE ? OR s.nisn LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($args, $like, $like, $like);
    }
    if (ctype_digit($jurusanId)) {
        $where[] = 'p.jurusan_id = ?';
        $args[] = (int) $jurusanId;
    }
    if (isset(STATUS_LABEL[$status])) {
        $where[] = 'p.status = ?';
        $args[] = $status;
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $from = "FROM pendaftaran p
             JOIN siswa s ON s.id = p.siswa_id
             JOIN users u ON u.id = s.user_id
        LEFT JOIN jurusan j ON j.id = p.jurusan_id
             $sqlWhere";

    $stmt = db()->prepare("SELECT COUNT(*) $from");
    $stmt->execute($args);
    $total = (int) $stmt->fetchColumn();
    $jumlahHalaman = max(1, (int) ceil($total / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;

    // Yang sudah dikirim tampil lebih dulu (urut nomor), draf di bagian akhir.
    $stmt = db()->prepare(
        "SELECT p.id, p.nomor, p.status, p.submitted_at, u.nama, s.nisn, j.kode AS jurusan_kode
         $from
         ORDER BY p.nomor IS NULL, p.nomor DESC, p.id DESC
         LIMIT $perHalaman OFFSET $offset"
    );
    $stmt->execute($args);

    view('admin/pendaftar', [
        'title'         => 'Daftar pendaftar',
        'rows'          => $stmt->fetchAll(),
        'jurusan'       => semua_jurusan(),
        'filter'        => ['q' => $q, 'jurusan' => $jurusanId, 'status' => $status],
        'total'         => $total,
        'halaman'       => $halaman,
        'jumlahHalaman' => $jumlahHalaman,
    ]);
}

function cari_pendaftar(int $id): array
{
    $stmt = db()->prepare(
        'SELECT p.id, p.nomor, p.status, p.catatan, p.submitted_at, p.reviewed_at, p.jurusan_id,
                u.id AS user_id, u.nama, u.email, u.created_at,
                s.nisn, s.tanggal_lahir, s.jenis_kelamin, s.alamat, s.asal_sekolah, s.nama_wali, s.telepon_wali,
                j.kode AS jurusan_kode, j.nama AS jurusan_nama,
                r.nama AS reviewer_nama
           FROM pendaftaran p
           JOIN siswa s ON s.id = p.siswa_id
           JOIN users u ON u.id = s.user_id
      LEFT JOIN jurusan j ON j.id = p.jurusan_id
      LEFT JOIN users r ON r.id = p.reviewed_by
          WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: abort(404, 'Pendaftaran tidak ditemukan.');
}

function admin_detail_pendaftar(int $id): void
{
    require_izin('pendaftar.lihat');
    $p = cari_pendaftar($id);
    [$errors, $old] = take_form_state();
    view('admin/detail', [
        'title'        => $p['nama'],
        'p'            => $p,
        'errors'       => $errors,
        'old'          => $old ?? [],
        'kurang'       => kolom_belum_lengkap($p),
        'berkasKurang' => berkas_belum_lengkap($id, true),
        'dokumen'      => dokumen_pendaftaran($id),
    ]);
}

function admin_form_edit_pendaftar(int $id): void
{
    require_izin('pendaftar.ubah');
    $p = cari_pendaftar($id);
    [$errors, $old] = take_form_state();
    view('admin/edit', [
        'title'   => 'Ubah data ' . $p['nama'],
        'p'       => $p,
        'v'       => $old ?? $p,
        'errors'  => $errors,
        'jurusan' => jurusan_aktif(),
    ]);
}

// Admin memperbaiki data pendaftar (misalnya salah ketik). Status pendaftaran tidak berubah.
function admin_update_pendaftar(int $id): void
{
    require_izin('pendaftar.ubah');
    $p = cari_pendaftar($id);
    [$data, $errors] = validasi_formulir($_POST);

    // Pendaftaran yang sudah dikirim tidak boleh kehilangan kolom wajib.
    if ($p['status'] !== 'draf') {
        foreach (KOLOM_WAJIB as $k => $label) {
            if ($data[$k] === null || $data[$k] === '') {
                $errors[$k] ??= "$label wajib diisi untuk pendaftaran yang sudah dikirim.";
            }
        }
    }
    if ($errors) {
        back_with_errors("/admin/pendaftar/$id/edit", $errors, $_POST);
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$data['nama'], $p['user_id']]);
        $pdo->prepare(
            'UPDATE siswa SET nisn = ?, tanggal_lahir = ?, jenis_kelamin = ?, alamat = ?, asal_sekolah = ?,
                              nama_wali = ?, telepon_wali = ?
              WHERE user_id = ?'
        )->execute([
            $data['nisn'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['alamat'], $data['asal_sekolah'],
            $data['nama_wali'], $data['telepon_wali'], $p['user_id'],
        ]);
        $pdo->prepare('UPDATE pendaftaran SET jurusan_id = ? WHERE id = ?')->execute([$data['jurusan_id'], $id]);
        $pdo->commit();
        catat_aktivitas('Mengubah data pendaftar ' . ($p['nomor'] ?? 'draf') . " ({$data['nama']})");
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (is_duplicate_key($e)) {
            back_with_errors("/admin/pendaftar/$id/edit", ['nisn' => 'NISN ini sudah dipakai pendaftar lain.'], $_POST);
        }
        throw $e;
    }
    flash('success', 'Data pendaftar diperbarui.');
    redirect("/admin/pendaftar/$id");
}

// POST /admin/pendaftar/{id}/verifikasi — verifikasi atau minta perbaikan.
function admin_verifikasi(int $id): void
{
    $admin = require_izin('pendaftar.verifikasi');
    $keputusan = (string) ($_POST['keputusan'] ?? '');
    $catatan = trim((string) ($_POST['catatan'] ?? ''));

    $errors = [];
    if (!in_array($keputusan, ['verifikasi', 'perbaikan'], true)) {
        $errors['keputusan'] = 'Pilih keputusan verifikasi.';
    }
    if ($keputusan === 'perbaikan' && $catatan === '') {
        $errors['catatan'] = 'Tuliskan catatan agar calon siswa tahu apa yang harus diperbaiki.';
    }
    if (mb_strlen($catatan) > 500) {
        $errors['catatan'] = 'Catatan paling banyak 500 karakter.';
    }
    if ($errors) {
        back_with_errors("/admin/pendaftar/$id", $errors, ['catatan' => $catatan]);
    }

    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT status FROM pendaftaran WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $status = $stmt->fetchColumn();

    if ($status === false) {
        $pdo->rollBack();
        abort(404, 'Pendaftaran tidak ditemukan.');
    }
    if ($status !== 'diajukan') {
        $pdo->rollBack();
        flash('warning', 'Hanya pendaftaran berstatus Diajukan yang dapat diverifikasi.');
        redirect("/admin/pendaftar/$id");
    }
    if ($keputusan === 'verifikasi' && ($kurang = berkas_belum_lengkap($id, true))) {
        $pdo->rollBack();
        flash('danger', 'Berkas berikut belum sesuai: ' . implode(', ', $kurang) . '.');
        redirect("/admin/pendaftar/$id");
    }

    $baru = $keputusan === 'verifikasi' ? 'terverifikasi' : 'perlu_perbaikan';
    $pdo->prepare(
        'UPDATE pendaftaran SET status = ?, catatan = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?'
    )->execute([$baru, $catatan !== '' ? $catatan : null, $admin['id'], $id]);
    $pdo->commit();
    $stmt = db()->prepare('SELECT nomor FROM pendaftaran WHERE id = ?');
    $stmt->execute([$id]);
    $nomor = $stmt->fetchColumn();
    catat_aktivitas(($baru === 'terverifikasi' ? 'Memverifikasi' : 'Meminta perbaikan') . " pendaftaran $nomor");

    flash('success', $baru === 'terverifikasi'
        ? 'Pendaftaran terverifikasi.'
        : 'Permintaan perbaikan dikirim ke calon siswa.');
    redirect("/admin/pendaftar/$id");
}

// ---- Jurusan ----------------------------------------------------------------

function validasi_jurusan(array $input): array
{
    $data = [
        'kode'  => strtoupper(trim((string) ($input['kode'] ?? ''))),
        'nama'  => preg_replace('/\s+/', ' ', trim((string) ($input['nama'] ?? ''))),
        'kuota' => trim((string) ($input['kuota'] ?? '')),
        'aktif' => isset($input['aktif']) ? 1 : 0,
    ];
    $errors = [];
    if (!preg_match('/^[A-Z0-9]{2,12}$/', $data['kode'])) {
        $errors['kode'] = 'Kode 2–12 huruf kapital atau angka, misalnya RPL.';
    }
    if ($data['nama'] === '' || mb_strlen($data['nama']) > 120) {
        $errors['nama'] = 'Nama jurusan wajib diisi (maksimal 120 karakter).';
    }
    if (!ctype_digit($data['kuota']) || (int) $data['kuota'] > 1000) {
        $errors['kuota'] = 'Kuota berupa angka 0–1000.';
    }
    $data['kuota'] = (int) $data['kuota'];
    return [$data, $errors];
}

function admin_jurusan(): void
{
    require_izin('jurusan.kelola');
    $rows = db()->query(
        "SELECT j.*, COUNT(p.id) AS pendaftar,
                SUM(p.status = 'terverifikasi') AS terverifikasi
           FROM jurusan j LEFT JOIN pendaftaran p ON p.jurusan_id = j.id
       GROUP BY j.id ORDER BY j.kode"
    )->fetchAll();
    [$errors, $old] = take_form_state();
    view('admin/jurusan', [
        'title'  => 'Jurusan',
        'rows'   => $rows,
        'errors' => $errors,
        'old'    => $old ?? ['aktif' => '1'],
    ]);
}

function admin_tambah_jurusan(): void
{
    require_izin('jurusan.kelola');
    [$data, $errors] = validasi_jurusan($_POST);
    if ($errors) {
        back_with_errors('/admin/jurusan', $errors, $_POST);
    }
    try {
        db()->prepare('INSERT INTO jurusan (kode, nama, kuota, aktif) VALUES (?, ?, ?, ?)')
            ->execute([$data['kode'], $data['nama'], $data['kuota'], $data['aktif']]);
    } catch (PDOException $e) {
        if (is_duplicate_key($e)) {
            back_with_errors('/admin/jurusan', ['kode' => 'Kode jurusan sudah dipakai.'], $_POST);
        }
        throw $e;
    }
    catat_aktivitas("Menambah jurusan {$data['kode']}");
    flash('success', "Jurusan {$data['kode']} ditambahkan.");
    redirect('/admin/jurusan');
}

function cari_jurusan(int $id): array
{
    $stmt = db()->prepare('SELECT * FROM jurusan WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: abort(404, 'Jurusan tidak ditemukan.');
}

function admin_form_edit_jurusan(int $id): void
{
    require_izin('jurusan.kelola');
    $j = cari_jurusan($id);
    [$errors, $old] = take_form_state();
    view('admin/jurusan-edit', ['title' => 'Ubah jurusan', 'j' => $j, 'v' => $old ?? $j, 'errors' => $errors]);
}

function admin_update_jurusan(int $id): void
{
    require_izin('jurusan.kelola');
    cari_jurusan($id);
    [$data, $errors] = validasi_jurusan($_POST);
    if ($errors) {
        back_with_errors("/admin/jurusan/$id/edit", $errors, $_POST);
    }
    try {
        db()->prepare('UPDATE jurusan SET kode = ?, nama = ?, kuota = ?, aktif = ? WHERE id = ?')
            ->execute([$data['kode'], $data['nama'], $data['kuota'], $data['aktif'], $id]);
    } catch (PDOException $e) {
        if (is_duplicate_key($e)) {
            back_with_errors("/admin/jurusan/$id/edit", ['kode' => 'Kode jurusan sudah dipakai.'], $_POST);
        }
        throw $e;
    }
    catat_aktivitas("Mengubah jurusan {$data['kode']} (kuota {$data['kuota']}, " . ($data['aktif'] ? 'aktif' : 'nonaktif') . ')');
    flash('success', "Jurusan {$data['kode']} diperbarui.");
    redirect('/admin/jurusan');
}

function admin_hapus_jurusan(int $id): void
{
    require_izin('jurusan.kelola');
    $j = cari_jurusan($id);
    try {
        db()->prepare('DELETE FROM jurusan WHERE id = ?')->execute([$id]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1451) {   // masih dirujuk oleh pendaftaran
            flash('danger', "Jurusan {$j['kode']} sudah dipilih pendaftar. Nonaktifkan saja agar tidak bisa dipilih lagi.");
            redirect('/admin/jurusan');
        }
        throw $e;
    }
    catat_aktivitas("Menghapus jurusan {$j['kode']}");
    flash('success', "Jurusan {$j['kode']} dihapus.");
    redirect('/admin/jurusan');
}
