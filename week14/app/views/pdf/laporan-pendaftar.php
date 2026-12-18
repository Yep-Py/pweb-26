<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Laporan Data Seluruh Pendaftar</title>
<?php require __DIR__ . '/_style.php'; ?>
<style>@page { size: A4 landscape; margin: 14mm 12mm 16mm; }</style>
</head><body>
<?php $judul = 'LAPORAN DATA SELURUH PENDAFTAR'; $keterangan = $filter; require __DIR__ . '/_kop.php'; ?>

<table class="ringkas" style="margin-bottom:8px">
  <tr>
    <td><b>Total pendaftar: <?= $ringkasan['total'] ?></b></td>
    <?php foreach (STATUS_LAPORAN as $s): ?><td><?= e(STATUS_LABEL[$s]) ?>: <?= $ringkasan['status'][$s] ?></td><?php endforeach; ?>
    <td>Laki-laki: <?= $ringkasan['L'] ?></td>
    <td>Perempuan: <?= $ringkasan['P'] ?></td>
    <?php if ($ringkasan['jk_kosong']): ?><td>Jenis kelamin belum diisi: <?= $ringkasan['jk_kosong'] ?></td><?php endif; ?>
  </tr>
</table>

<?php if (!$rows): ?>
  <div class="kosong">Tidak ada data pada filter yang dipilih.</div>
<?php else: ?>
  <table class="data">
    <thead>
      <tr>
        <th width="22">No</th><th width="88">Nomor pendaftaran</th><th>Nama lengkap</th><th width="62">NISN</th>
        <th>Asal sekolah</th><th width="58">Jenis kelamin</th><th>Jurusan</th><th width="70">Tgl. kirim</th><th width="70">Status</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td class="angka"><?= $i + 1 ?></td>
          <td><?= e($r['nomor']) ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['nisn'] ?? '—') ?></td>
          <td><?= e($r['asal_sekolah'] ?? '—') ?></td>
          <td><?= e(JENIS_KELAMIN[$r['jenis_kelamin'] ?? ''] ?? '—') ?></td>
          <td><?= e($r['jurusan_kode'] ? $r['jurusan_kode'] . ' — ' . $r['jurusan_nama'] : '—') ?></td>
          <td><?= e(date('d-m-Y H:i', strtotime($r['submitted_at']))) ?></td>
          <td><?= e(STATUS_LABEL[$r['status']]) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="9">Jumlah: <?= $ringkasan['total'] ?> pendaftar</td></tr>
    </tfoot>
  </table>
<?php endif; ?>

<div class="catatan">
  Keterangan: laporan memuat pendaftaran yang sudah dikirim (memiliki nomor pendaftaran). Draf tidak termasuk.
  "Tgl. kirim" adalah waktu pengiriman terakhir; pendaftaran yang dikirim ulang setelah perbaikan memakai waktu kirim ulang.
</div>
<?php require __DIR__ . '/_pengesahan.php'; ?>
</body></html>
