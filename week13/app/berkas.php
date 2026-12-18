<?php
// Pertemuan 12: unggah berkas pendaftaran (pas foto, kartu keluarga, rapor),
// menampilkan berkas secara privat, dan pemeriksaan berkas oleh admin.

declare(strict_types=1);

function siswa_berkas(): void
{
    $user = require_izin('pendaftaran.milik');
    $p = pendaftaran_milik((int) $user['id']);
    if ($p['pendaftaran_id'] === null) {
        flash('info', 'Isi dan simpan formulir pendaftaran terlebih dahulu.');
        redirect('/pendaftaran');
    }
    view('siswa/berkas', [
        'title'       => 'Berkas pendaftaran',
        'p'           => $p,
        'dokumen'     => dokumen_pendaftaran((int) $p['pendaftaran_id']),
        'dapatDiedit' => in_array($p['status'], STATUS_DAPAT_DIEDIT, true),
    ]);
}

// Pesan untuk kode error unggah bawaan PHP.
function pesan_error_unggah(int $kode): string
{
    return match ($kode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas ' . format_ukuran(config('berkas.maks_byte')) . '.',
        UPLOAD_ERR_PARTIAL                        => 'File hanya terunggah sebagian. Coba lagi.',
        UPLOAD_ERR_NO_FILE                        => 'Pilih file yang akan diunggah.',
        default                                   => 'Server gagal menerima file. Coba lagi.',
    };
}

/**
 * Periksa file unggahan. Tipe file ditentukan dari isi file (finfo), bukan dari nama atau
 * ekstensi kiriman browser. Mengembalikan [mime, ekstensi] atau melempar pesan error.
 */
function periksa_file_unggahan(array $file, string $jenis): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new InvalidArgumentException('Pilih satu file untuk diunggah.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(pesan_error_unggah((int) $file['error']));
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Sumber file tidak valid.');
    }
    $maks = config('berkas.maks_byte');
    $ukuran = (int) $file['size'];
    if ($ukuran <= 0 || $ukuran > $maks) {
        throw new InvalidArgumentException('Ukuran file harus lebih dari 0 dan paling besar ' . format_ukuran($maks) . '.');
    }

    $izin = config("berkas.tipe.$jenis");
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!is_string($mime) || !isset($izin[$mime])) {
        $format = strtoupper(implode(', ', array_unique(array_values($izin))));
        throw new InvalidArgumentException(BERKAS_LABEL[$jenis] . " harus berformat $format.");
    }
    if (str_starts_with($mime, 'image/')) {
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new InvalidArgumentException('File tidak terbaca sebagai gambar JPG/PNG yang utuh.');
        }
    }
    return [$mime, $izin[$mime]];
}

// POST /pendaftaran/berkas — unggah atau ganti satu berkas milik calon siswa yang sedang masuk.
function siswa_unggah_berkas(): void
{
    $user = require_izin('pendaftaran.milik');
    $jenis = (string) ($_POST['jenis'] ?? '');
    if (!isset(BERKAS_LABEL[$jenis])) {
        flash('danger', 'Jenis berkas tidak dikenal.');
        redirect('/pendaftaran/berkas');
    }

    $p = pendaftaran_milik((int) $user['id']);
    if ($p['pendaftaran_id'] === null) {
        flash('info', 'Isi dan simpan formulir pendaftaran terlebih dahulu.');
        redirect('/pendaftaran');
    }
    $pendaftaranId = (int) $p['pendaftaran_id'];

    try {
        [$mime, $ekstensi] = periksa_file_unggahan($_FILES['berkas'] ?? [], $jenis);
    } catch (InvalidArgumentException $e) {
        flash('danger', $e->getMessage());
        redirect('/pendaftaran/berkas');
    }

    $folder = config('berkas.folder');
    if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) {
        throw new RuntimeException("Folder penyimpanan $folder tidak dapat dibuat.");
    }
    // Nama acak: tidak bisa ditebak dan tidak memakai nama file kiriman pengguna.
    $storageKey = bin2hex(random_bytes(16)) . '.' . $ekstensi;
    $tujuan = path_berkas($storageKey);
    if (!move_uploaded_file($_FILES['berkas']['tmp_name'], $tujuan)) {
        throw new RuntimeException('File gagal dipindahkan ke folder penyimpanan. Periksa izin tulis folder storage/dokumen.');
    }

    $pdo = db();
    $kunciLama = null;
    try {
        $pdo->beginTransaction();
        // Kunci baris pendaftaran: berkas hanya boleh berubah saat status draf atau perlu perbaikan.
        $stmt = $pdo->prepare('SELECT status FROM pendaftaran WHERE id = ? FOR UPDATE');
        $stmt->execute([$pendaftaranId]);
        if (!in_array($stmt->fetchColumn(), STATUS_DAPAT_DIEDIT, true)) {
            $pdo->rollBack();
            hapus_file_berkas([$storageKey]);
            flash('warning', 'Berkas tidak dapat diubah setelah pendaftaran dikirim.');
            redirect('/pendaftaran/berkas');
        }

        $stmt = $pdo->prepare('SELECT storage_key FROM dokumen WHERE pendaftaran_id = ? AND jenis = ?');
        $stmt->execute([$pendaftaranId, $jenis]);
        $kunciLama = $stmt->fetchColumn() ?: null;

        // Satu versi aktif per jenis berkas. Penggantian mengembalikan status ke "menunggu".
        $pdo->prepare(
            "INSERT INTO dokumen (pendaftaran_id, jenis, storage_key, mime_type, ukuran_byte, status, catatan, uploaded_at)
             VALUES (?, ?, ?, ?, ?, 'menunggu', NULL, NOW())
             ON DUPLICATE KEY UPDATE storage_key = VALUES(storage_key), mime_type = VALUES(mime_type),
                 ukuran_byte = VALUES(ukuran_byte), status = 'menunggu', catatan = NULL, uploaded_at = NOW()"
        )->execute([$pendaftaranId, $jenis, $storageKey, $mime, (int) $_FILES['berkas']['size']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        hapus_file_berkas([$storageKey]);
        throw $e;
    }

    // File lama dihapus hanya setelah data file baru tersimpan.
    if ($kunciLama !== null) {
        hapus_file_berkas([$kunciLama]);
    }
    flash('success', BERKAS_LABEL[$jenis] . ($kunciLama ? ' berhasil diganti.' : ' berhasil diunggah.'));
    redirect('/pendaftaran/berkas');
}

// GET /berkas/{id} — kirim isi berkas hanya kepada pemiliknya atau petugas yang boleh melihat pendaftar.
function lihat_berkas(int $id): void
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Silakan masuk terlebih dahulu.');
        redirect('/masuk');
    }
    $stmt = db()->prepare(
        'SELECT d.jenis, d.storage_key, d.mime_type, s.user_id
           FROM dokumen d
           JOIN pendaftaran p ON p.id = d.pendaftaran_id
           JOIN siswa s ON s.id = p.siswa_id
          WHERE d.id = ?'
    );
    $stmt->execute([$id]);
    $d = $stmt->fetch();

    $bolehLihat = $d && (boleh($user, 'pendaftar.lihat') || (int) $d['user_id'] === (int) $user['id']);
    $mimeDikenal = $d && in_array($d['mime_type'], ['image/jpeg', 'image/png', 'application/pdf'], true);
    $path = $d ? path_berkas($d['storage_key']) : '';
    if (!$bolehLihat || !$mimeDikenal || !is_file($path)) {
        abort(404, 'Berkas tidak ditemukan.');   // 404 juga untuk berkas milik orang lain
    }

    $ekstensi = pathinfo($d['storage_key'], PATHINFO_EXTENSION);
    header('Content-Type: ' . $d['mime_type']);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . $d['jenis'] . '.' . $ekstensi . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path);
}

// POST /admin/pendaftar/{id}/berkas/{dokumen} — admin menandai berkas sesuai atau perlu perbaikan.
function admin_periksa_berkas(int $id, int $dokumenId): void
{
    require_izin('pendaftar.verifikasi');
    $keputusan = (string) ($_POST['keputusan'] ?? '');
    $catatan = trim((string) ($_POST['catatan'] ?? ''));
    $kembali = "/admin/pendaftar/$id#berkas";

    if (!in_array($keputusan, ['sesuai', 'perlu_perbaikan'], true)) {
        flash('danger', 'Pilih hasil pemeriksaan berkas.');
        redirect($kembali);
    }
    if ($keputusan === 'perlu_perbaikan' && $catatan === '') {
        back_with_errors($kembali, ["berkas_$dokumenId" => 'Tuliskan apa yang perlu diperbaiki pada berkas ini.']);
    }
    if (mb_strlen($catatan) > 500) {
        back_with_errors($kembali, ["berkas_$dokumenId" => 'Catatan paling banyak 500 karakter.'], ["catatan_$dokumenId" => $catatan]);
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
        flash('warning', 'Berkas hanya dapat diperiksa saat pendaftaran berstatus Diajukan.');
        redirect($kembali);
    }
    $stmt = $pdo->prepare('UPDATE dokumen SET status = ?, catatan = ? WHERE id = ? AND pendaftaran_id = ?');
    $stmt->execute([$keputusan, $catatan !== '' ? $catatan : null, $dokumenId, $id]);
    $pdo->commit();

    if ($stmt->rowCount() === 0 && !dokumen_milik_pendaftaran($dokumenId, $id)) {
        abort(404, 'Berkas tidak ditemukan pada pendaftaran ini.');
    }
    $info = db()->prepare('SELECT d.jenis, p.nomor FROM dokumen d JOIN pendaftaran p ON p.id = d.pendaftaran_id WHERE d.id = ?');
    $info->execute([$dokumenId]);
    $i = $info->fetch();
    catat_aktivitas('Menandai ' . BERKAS_LABEL[$i['jenis']] . " {$i['nomor']} " . ($keputusan === 'sesuai' ? 'sesuai' : 'perlu perbaikan'));
    flash('success', 'Hasil pemeriksaan berkas disimpan.');
    redirect($kembali);
}

function dokumen_milik_pendaftaran(int $dokumenId, int $pendaftaranId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM dokumen WHERE id = ? AND pendaftaran_id = ?');
    $stmt->execute([$dokumenId, $pendaftaranId]);
    return (bool) $stmt->fetchColumn();
}
