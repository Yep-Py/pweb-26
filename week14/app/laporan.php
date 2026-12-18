<?php
// Pertemuan 14: laporan PDF dengan Dompdf.
//  - Laporan Data Seluruh Pendaftar (A4 landscape) dengan filter periode, jurusan, dan status.
//  - Laporan Rekap Pendaftar per Jurusan (A4 portrait) dengan kuota, jumlah, dan persentase.
//  - Bukti pendaftaran calon siswa sebagai file PDF.

declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

// Status yang boleh dipakai sebagai filter laporan (draf tidak masuk laporan).
const STATUS_LAPORAN = ['diajukan', 'perlu_perbaikan', 'terverifikasi'];

/**
 * Baca dan validasi filter laporan dari query string.
 * Mengembalikan [filter, error]. Filter berisi tanggal Y-m-d, id jurusan (atau ''), dan status (atau '').
 */
function filter_laporan(array $input): array
{
    $hariIni = date('Y-m-d');
    $f = [
        'mulai'   => trim((string) ($input['mulai'] ?? '')) ?: substr(config('periode.mulai'), 0, 10),
        'sampai'  => trim((string) ($input['sampai'] ?? '')) ?: $hariIni,
        'jurusan' => trim((string) ($input['jurusan'] ?? '')),
        'status'  => trim((string) ($input['status'] ?? '')),
    ];
    $errors = [];
    foreach (['mulai' => 'Tanggal mulai', 'sampai' => 'Tanggal akhir'] as $k => $label) {
        $d = DateTime::createFromFormat('!Y-m-d', $f[$k]);
        if (!$d || $d->format('Y-m-d') !== $f[$k]) {
            $errors[$k] = "$label tidak valid.";
        }
    }
    if (!$errors) {
        if ($f['mulai'] > $f['sampai']) {
            $errors['sampai'] = 'Tanggal akhir tidak boleh sebelum tanggal mulai.';
        } elseif ((new DateTime($f['mulai']))->diff(new DateTime($f['sampai']))->days > 731) {
            $errors['sampai'] = 'Rentang periode paling lama 2 tahun.';
        }
    }
    if ($f['jurusan'] !== '') {
        $stmt = db()->prepare('SELECT 1 FROM jurusan WHERE id = ?');
        if (!ctype_digit($f['jurusan']) || !$stmt->execute([(int) $f['jurusan']]) || !$stmt->fetchColumn()) {
            $errors['jurusan'] = 'Pilih jurusan yang tersedia.';
        }
    }
    if ($f['status'] !== '' && !in_array($f['status'], STATUS_LAPORAN, true)) {
        $errors['status'] = 'Pilih status yang tersedia.';
    }
    return [$f, $errors];
}

// Filter untuk PDF: bila tidak valid, kembali ke halaman laporan dengan pesan error.
function filter_laporan_atau_kembali(): array
{
    [$f, $errors] = filter_laporan($_GET);
    if ($errors) {
        flash('danger', 'Filter laporan tidak valid: ' . implode(' ', $errors));
        redirect('/admin/laporan');
    }
    return $f;
}

// Kondisi WHERE bersama untuk pendaftaran yang sudah dikirim dalam periode filter.
function where_periode(array $f, array &$params): string
{
    $params[':mulai'] = $f['mulai'] . ' 00:00:00';
    $params[':sampai'] = $f['sampai'] . ' 23:59:59';
    return 'p.nomor IS NOT NULL AND p.submitted_at BETWEEN :mulai AND :sampai';
}

// Data seluruh pendaftar: JOIN pendaftaran, siswa, users, jurusan, dan hasil seleksi.
function data_pendaftar(array $f): array
{
    $params = [];
    $where = [where_periode($f, $params)];
    if ($f['jurusan'] !== '') {
        $where[] = 'p.jurusan_id = :jurusan';
        $params[':jurusan'] = (int) $f['jurusan'];
    }
    if ($f['status'] !== '') {
        $where[] = 'p.status = :status';
        $params[':status'] = $f['status'];
    }
    $stmt = db()->prepare(
        'SELECT p.nomor, u.nama, s.nisn, s.asal_sekolah, s.jenis_kelamin,
                j.kode AS jurusan_kode, j.nama AS jurusan_nama, p.submitted_at, p.status
           FROM pendaftaran p
           JOIN siswa s   ON s.id = p.siswa_id
           JOIN users u   ON u.id = s.user_id
      LEFT JOIN jurusan j ON j.id = p.jurusan_id
          WHERE ' . implode(' AND ', $where) . '
       ORDER BY p.submitted_at DESC, p.id DESC'
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Ringkasan dihitung dari baris yang sama dengan tabel, sehingga jumlah per status selalu sama dengan total.
function ringkasan_pendaftar(array $rows): array
{
    $r = ['total' => count($rows), 'status' => array_fill_keys(STATUS_LAPORAN, 0), 'L' => 0, 'P' => 0, 'jk_kosong' => 0];
    foreach ($rows as $row) {
        $r['status'][$row['status']]++;
        $row['jenis_kelamin'] ? $r[$row['jenis_kelamin']]++ : $r['jk_kosong']++;
    }
    return $r;
}

/**
 * Rekap per jurusan dengan agregasi SQL. Hasil seleksi (diterima/cadangan/ditolak) diambil dari
 * tabel hasil_seleksi; pendaftaran yang belum punya hasil dihitung "dalam seleksi".
 */
function rekap_jurusan(array $f): array
{
    $params = [];
    $periode = where_periode($f, $params);
    $stmt = db()->prepare(
        "SELECT j.id, j.kode, j.nama, j.kuota, j.aktif,
                COUNT(p.id)                                         AS pendaftar,
                COALESCE(SUM(p.status = 'terverifikasi'), 0)        AS terverifikasi,
                COALESCE(SUM(h.hasil = 'diterima'), 0)              AS diterima,
                COALESCE(SUM(h.hasil = 'cadangan'), 0)              AS cadangan,
                COALESCE(SUM(h.hasil = 'ditolak'), 0)               AS ditolak,
                COALESCE(SUM(p.id IS NOT NULL AND h.id IS NULL), 0) AS dalam_seleksi
           FROM jurusan j
      LEFT JOIN pendaftaran p   ON p.jurusan_id = j.id AND $periode
      LEFT JOIN hasil_seleksi h ON h.pendaftaran_id = p.id
       GROUP BY j.id, j.kode, j.nama, j.kuota, j.aktif
         HAVING j.aktif = 1 OR pendaftar > 0
       ORDER BY j.kode"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $total = array_fill_keys(['kuota', 'pendaftar', 'terverifikasi', 'diterima', 'cadangan', 'ditolak', 'dalam_seleksi'], 0);
    foreach ($rows as &$r) {
        foreach ($total as $k => $_) {
            $r[$k] = (int) $r[$k];
            $total[$k] += $r[$k];
        }
        // Sisa kuota boleh negatif: ditandai sebagai kelebihan kuota, tidak diubah menjadi nol.
        $r['sisa'] = $r['kuota'] - $r['diterima'];
        $r['persen'] = $r['kuota'] > 0 ? round($r['pendaftar'] / $r['kuota'] * 100, 1) : null;
    }
    unset($r);
    $total['sisa'] = $total['kuota'] - $total['diterima'];
    $total['persen'] = $total['kuota'] > 0 ? round($total['pendaftar'] / $total['kuota'] * 100, 1) : null;
    return [$rows, $total];
}

function nama_jurusan_filter(array $f): string
{
    if ($f['jurusan'] === '') {
        return 'Semua jurusan';
    }
    $stmt = db()->prepare('SELECT CONCAT(kode, " — ", nama) FROM jurusan WHERE id = ?');
    $stmt->execute([(int) $f['jurusan']]);
    return (string) $stmt->fetchColumn();
}

function keterangan_filter(array $f): string
{
    return 'Periode ' . tanggal_id($f['mulai']) . ' – ' . tanggal_id($f['sampai'])
        . ' · ' . nama_jurusan_filter($f)
        . ' · ' . ($f['status'] === '' ? 'Semua status' : STATUS_LABEL[$f['status']]);
}

// Render template HTML di app/views/pdf/ menjadi string.
function render_html(string $template, array $data): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . "/views/pdf/$template.php";
    return (string) ob_get_clean();
}

/**
 * Ubah HTML menjadi PDF dengan Dompdf lalu kirim ke browser.
 * $unduh = true: file diunduh; false: ditampilkan (pratinjau) di tab browser.
 */
function kirim_pdf(string $html, string $namaFile, string $orientasi, bool $unduh): never
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        abort(500, 'Library Dompdf belum terpasang. Jalankan "composer install" di folder aplikasi.');
    }
    require_once $autoload;

    $options = new Options();
    $options->set('isRemoteEnabled', false);      // jangan ambil file dari internet / URL luar
    $options->set('isPhpEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');  // mendukung huruf dan simbol non-ASCII
    $options->set('chroot', realpath(__DIR__ . '/..'));

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', $orientasi);
    $dompdf->render();

    // Nomor halaman di kanan bawah setiap halaman.
    $canvas = $dompdf->getCanvas();
    $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
    $x = $orientasi === 'landscape' ? 735 : 490;
    $y = $orientasi === 'landscape' ? 570 : 815;
    $canvas->page_text($x, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, [0.35, 0.42, 0.5]);

    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    $dompdf->stream($namaFile, ['Attachment' => $unduh]);
    exit;
}

// ---- Halaman dan endpoint -----------------------------------------------------

// GET /admin/laporan — filter dan pratinjau data sebelum membuat PDF.
function admin_laporan(): void
{
    require_izin('laporan.lihat');
    [$f, $errors] = filter_laporan($_GET);
    $rows = $errors ? [] : data_pendaftar($f);
    [$rekap, $total] = $errors ? [[], []] : rekap_jurusan($f);
    view('admin/laporan', [
        'title'      => 'Laporan',
        'f'          => $f,
        'errors'     => $errors,
        'rows'       => $rows,
        'ringkasan'  => ringkasan_pendaftar($rows),
        'rekap'      => $rekap,
        'totalRekap' => $total,
        'jurusan'    => semua_jurusan(),
        'query'      => http_build_query($f),
    ]);
}

// GET /admin/laporan/pendaftar.pdf — Laporan Data Seluruh Pendaftar (A4 landscape).
function admin_laporan_pendaftar_pdf(): void
{
    $user = require_izin('laporan.lihat');
    $f = filter_laporan_atau_kembali();
    $rows = data_pendaftar($f);
    $unduh = ($_GET['unduh'] ?? '') === '1';
    catat_aktivitas(($unduh ? 'Mengunduh' : 'Melihat') . ' laporan data pendaftar (' . keterangan_filter($f) . ', ' . count($rows) . ' data)');
    $html = render_html('laporan-pendaftar', [
        'rows'      => $rows,
        'ringkasan' => ringkasan_pendaftar($rows),
        'filter'    => keterangan_filter($f),
        'petugas'   => $user,
    ]);
    kirim_pdf($html, 'laporan-data-pendaftar-' . $f['mulai'] . '-sd-' . $f['sampai'] . '.pdf', 'landscape', $unduh);
}

// GET /admin/laporan/rekap-jurusan.pdf — Laporan Rekap Pendaftar per Jurusan (A4 portrait).
function admin_laporan_rekap_pdf(): void
{
    $user = require_izin('laporan.lihat');
    $f = filter_laporan_atau_kembali();
    [$rows, $total] = rekap_jurusan($f);
    $unduh = ($_GET['unduh'] ?? '') === '1';
    catat_aktivitas(($unduh ? 'Mengunduh' : 'Melihat') . ' laporan rekap per jurusan (periode ' . tanggal_id($f['mulai']) . ' – ' . tanggal_id($f['sampai']) . ')');
    $html = render_html('laporan-rekap', [
        'rows'    => $rows,
        'total'   => $total,
        'filter'  => 'Periode ' . tanggal_id($f['mulai']) . ' – ' . tanggal_id($f['sampai']),
        'petugas' => $user,
    ]);
    kirim_pdf($html, 'laporan-rekap-jurusan-' . $f['mulai'] . '-sd-' . $f['sampai'] . '.pdf', 'portrait', $unduh);
}

// GET /pendaftaran/bukti.pdf — bukti pendaftaran milik calon siswa sebagai file PDF.
function siswa_bukti_pdf(): void
{
    $user = require_izin('pendaftaran.milik');
    $p = pendaftaran_milik((int) $user['id']);
    if ($p['nomor'] === null) {
        flash('info', 'Bukti pendaftaran terbit setelah pendaftaran dikirim.');
        redirect('/dashboard');
    }
    // Foto disisipkan langsung (data URI) karena Dompdf tidak diizinkan membuka URL.
    $foto = dokumen_pendaftaran((int) $p['pendaftaran_id'])['pas_foto'] ?? null;
    $fotoUri = null;
    if ($foto && is_file(path_berkas($foto['storage_key'])) && in_array($foto['mime_type'], ['image/jpeg', 'image/png'], true)) {
        $fotoUri = 'data:' . $foto['mime_type'] . ';base64,' . base64_encode((string) file_get_contents(path_berkas($foto['storage_key'])));
    }
    $html = render_html('bukti', ['p' => $p, 'fotoUri' => $fotoUri]);
    kirim_pdf($html, 'bukti-pendaftaran-' . $p['nomor'] . '.pdf', 'portrait', true);
}
