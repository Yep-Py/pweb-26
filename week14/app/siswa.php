<?php
// Halaman dan aksi calon siswa: dashboard, formulir (draf), tinjau, kirim, dan bukti pendaftaran.

declare(strict_types=1);

function siswa_dashboard(): void
{
    $user = require_izin('pendaftaran.milik');
    $p = pendaftaran_milik((int) $user['id']);
    $pid = $p['pendaftaran_id'] !== null ? (int) $p['pendaftaran_id'] : null;
    view('siswa/dashboard', [
        'title'   => 'Dashboard',
        'p'       => $p,
        'kurang'  => kolom_belum_lengkap($p),
        'dokumen' => dokumen_pendaftaran($pid),
    ]);
}

function siswa_formulir(): void
{
    $user = require_izin('pendaftaran.milik');
    $p = pendaftaran_milik((int) $user['id']);
    if ($p['status'] !== null && !in_array($p['status'], STATUS_DAPAT_DIEDIT, true)) {
        flash('info', 'Formulir terkunci karena pendaftaran sudah dikirim.');
        redirect('/pendaftaran/tinjau');
    }
    [$errors, $old] = take_form_state();
    view('siswa/formulir', [
        'title'   => 'Data calon siswa',
        'p'       => $p,
        'v'       => $old ?? $p,
        'errors'  => $errors,
        'jurusan' => jurusan_aktif(),
    ]);
}

// POST /pendaftaran/simpan — simpan draf atau perbaikan milik calon siswa yang sedang masuk.
function siswa_simpan(): void
{
    $user = require_izin('pendaftaran.milik');
    [$data, $errors] = validasi_formulir($_POST);
    if ($errors) {
        back_with_errors('/pendaftaran', $errors, $_POST);
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        // Kunci profil dan pendaftaran milik akun ini selama penyimpanan.
        $stmt = $pdo->prepare(
            'SELECT s.id AS siswa_id, p.id AS pendaftaran_id, p.status
               FROM siswa s LEFT JOIN pendaftaran p ON p.siswa_id = s.id
              WHERE s.user_id = ? FOR UPDATE'
        );
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            abort(404, 'Profil calon siswa tidak ditemukan.');
        }
        if ($row['status'] !== null && !in_array($row['status'], STATUS_DAPAT_DIEDIT, true)) {
            $pdo->rollBack();
            flash('warning', 'Pendaftaran sudah dikirim sehingga formulir tidak dapat diubah.');
            redirect('/pendaftaran/tinjau');
        }

        $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$data['nama'], $user['id']]);
        $pdo->prepare(
            'UPDATE siswa SET nisn = ?, tanggal_lahir = ?, jenis_kelamin = ?, alamat = ?, asal_sekolah = ?,
                              nama_wali = ?, telepon_wali = ?
              WHERE id = ?'
        )->execute([
            $data['nisn'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['alamat'], $data['asal_sekolah'],
            $data['nama_wali'], $data['telepon_wali'], $row['siswa_id'],
        ]);

        if ($row['pendaftaran_id'] === null) {
            $pdo->prepare('INSERT INTO pendaftaran (siswa_id, jurusan_id, status) VALUES (?, ?, ?)')
                ->execute([$row['siswa_id'], $data['jurusan_id'], 'draf']);
        } else {
            $pdo->prepare('UPDATE pendaftaran SET jurusan_id = ? WHERE id = ?')
                ->execute([$data['jurusan_id'], $row['pendaftaran_id']]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (is_duplicate_key($e)) {
            back_with_errors('/pendaftaran', ['nisn' => 'NISN ini sudah dipakai pendaftar lain.'], $_POST);
        }
        throw $e;
    }

    if (($_POST['aksi'] ?? '') === 'lanjut') {
        redirect('/pendaftaran/berkas');
    }
    flash('success', 'Draf tersimpan.');
    redirect('/pendaftaran');
}

function siswa_tinjau(): void
{
    $user = require_izin('pendaftaran.milik');
    $p = pendaftaran_milik((int) $user['id']);
    if ($p['pendaftaran_id'] === null) {
        flash('info', 'Isi formulir pendaftaran terlebih dahulu.');
        redirect('/pendaftaran');
    }
    view('siswa/tinjau', [
        'title'         => 'Tinjau pendaftaran',
        'p'             => $p,
        'kurang'        => kolom_belum_lengkap($p),
        'berkasKurang'  => berkas_belum_lengkap((int) $p['pendaftaran_id']),
        'perluDiganti'  => berkas_perlu_diganti((int) $p['pendaftaran_id']),
        'dokumen'       => dokumen_pendaftaran((int) $p['pendaftaran_id']),
        'dapatDiedit'   => in_array($p['status'], STATUS_DAPAT_DIEDIT, true),
        'periodeDibuka' => periode_dibuka(),
    ]);
}

// POST /pendaftaran/kirim — kirim atau kirim ulang. Nomor terbit hanya pada pengiriman pertama.
function siswa_kirim(): void
{
    $user = require_izin('pendaftaran.milik');
    if (!periode_dibuka()) {
        flash('danger', 'Pendaftaran hanya dapat dikirim selama periode penerimaan.');
        redirect('/pendaftaran/tinjau');
    }

    $pdo = db();
    $pdo->beginTransaction();

    // Kunci baris pendaftaran agar dua permintaan bersamaan tidak menimpa status.
    $stmt = $pdo->prepare(
        'SELECT u.nama, s.nisn, s.tanggal_lahir, s.jenis_kelamin, s.alamat, s.asal_sekolah, s.nama_wali, s.telepon_wali,
                p.id AS pendaftaran_id, p.jurusan_id, p.nomor, p.status, j.aktif AS jurusan_aktif
           FROM users u
           JOIN siswa s ON s.user_id = u.id
           JOIN pendaftaran p ON p.siswa_id = s.id
      LEFT JOIN jurusan j ON j.id = p.jurusan_id
          WHERE u.id = ?
            FOR UPDATE'
    );
    $stmt->execute([$user['id']]);
    $p = $stmt->fetch();

    $gagal = null;
    if (!$p) {
        $gagal = 'Isi formulir pendaftaran terlebih dahulu.';
    } elseif (!in_array($p['status'], STATUS_DAPAT_DIEDIT, true)) {
        $gagal = 'Pendaftaran ini sudah dikirim.';
    } elseif ($kurang = kolom_belum_lengkap($p)) {
        $gagal = 'Lengkapi dulu: ' . implode(', ', $kurang) . '.';
    } elseif (!$p['jurusan_aktif']) {
        $gagal = 'Jurusan pilihan Anda sudah tidak dibuka. Pilih jurusan lain.';
    } elseif ($berkas = berkas_belum_lengkap((int) $p['pendaftaran_id'])) {
        $gagal = 'Unggah dulu berkas: ' . implode(', ', $berkas) . '.';
    } elseif ($ganti = berkas_perlu_diganti((int) $p['pendaftaran_id'])) {
        $gagal = 'Ganti dulu berkas yang perlu diperbaiki: ' . implode(', ', $ganti) . '.';
    }
    if ($gagal !== null) {
        $pdo->rollBack();
        flash('danger', $gagal);
        redirect($p ? '/pendaftaran/tinjau' : '/pendaftaran');
    }

    $pertamaKali = $p['nomor'] === null;
    $nomor = $p['nomor'] ?? sprintf('PPDB-%s-%04d', config('periode.tahun'), $p['pendaftaran_id']);
    $pdo->prepare(
        "UPDATE pendaftaran SET status = 'diajukan', nomor = ?, submitted_at = NOW() WHERE id = ?"
    )->execute([$nomor, $p['pendaftaran_id']]);
    $pdo->commit();

    flash('success', $pertamaKali
        ? "Pendaftaran terkirim. Nomor pendaftaran Anda: $nomor."
        : 'Perbaikan terkirim. Pendaftaran akan diperiksa kembali.');
    redirect('/pendaftaran/bukti');
}

function siswa_bukti(): void
{
    $user = require_izin('pendaftaran.milik');
    $p = pendaftaran_milik((int) $user['id']);
    if ($p['nomor'] === null) {
        flash('info', 'Bukti pendaftaran terbit setelah pendaftaran dikirim.');
        redirect('/dashboard');
    }
    view('siswa/bukti', [
        'title'   => 'Bukti pendaftaran',
        'p'       => $p,
        'dokumen' => dokumen_pendaftaran((int) $p['pendaftaran_id']),
    ]);
}
