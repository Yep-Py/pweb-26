<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Laporan Rekap Pendaftar per Jurusan</title>
<?php require __DIR__ . '/_style.php'; ?>
<style>
  @page { size: A4 portrait; margin: 16mm 14mm 18mm; }
  .bar { height: 8px; background: #0b6b5d; }
  .bar-wrap { background: #e6edf0; width: 100%; }
  .bar-lebih { background: #b42318; }
</style>
</head><body>
<?php $judul = 'LAPORAN REKAP PENDAFTAR PER JURUSAN'; $keterangan = $filter; require __DIR__ . '/_kop.php'; ?>

<?php if ($total['pendaftar'] === 0): ?>
  <div class="kosong">Tidak ada data pada filter yang dipilih.</div>
<?php endif; ?>

<table class="data">
  <thead>
    <tr>
      <th>Jurusan</th><th class="angka">Kuota</th><th class="angka">Pendaftar</th><th class="angka">Terverifikasi</th>
      <th class="angka">Dalam seleksi</th><th class="angka">Diterima</th><th class="angka">Cadangan</th><th class="angka">Ditolak</th>
      <th class="angka">Sisa kuota</th><th class="angka">Pendaftar / kuota</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><b><?= e($r['kode']) ?></b> — <?= e($r['nama']) ?><?= $r['aktif'] ? '' : ' (nonaktif)' ?></td>
        <td class="angka"><?= $r['kuota'] ?></td>
        <td class="angka"><?= $r['pendaftar'] ?></td>
        <td class="angka"><?= $r['terverifikasi'] ?></td>
        <td class="angka"><?= $r['dalam_seleksi'] ?></td>
        <td class="angka"><?= $r['diterima'] ?></td>
        <td class="angka"><?= $r['cadangan'] ?></td>
        <td class="angka"><?= $r['ditolak'] ?></td>
        <td class="angka"><?= $r['sisa'] < 0 ? '<span class="minus">' . $r['sisa'] . ' (kelebihan)</span>' : $r['sisa'] ?></td>
        <td class="angka"><?= $r['persen'] === null ? '—' : e(number_format($r['persen'], 1, ',', '.')) . '%' ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td>Total</td>
      <td class="angka"><?= $total['kuota'] ?></td>
      <td class="angka"><?= $total['pendaftar'] ?></td>
      <td class="angka"><?= $total['terverifikasi'] ?></td>
      <td class="angka"><?= $total['dalam_seleksi'] ?></td>
      <td class="angka"><?= $total['diterima'] ?></td>
      <td class="angka"><?= $total['cadangan'] ?></td>
      <td class="angka"><?= $total['ditolak'] ?></td>
      <td class="angka"><?= $total['sisa'] < 0 ? '<span class="minus">' . $total['sisa'] . '</span>' : $total['sisa'] ?></td>
      <td class="angka"><?= $total['persen'] === null ? '—' : e(number_format($total['persen'], 1, ',', '.')) . '%' ?></td>
    </tr>
  </tfoot>
</table>

<h1 style="text-align:left; font-size:11px; margin-top:16px">Grafik pendaftar terhadap kuota</h1>
<table class="data" style="margin-top:4px">
  <?php foreach ($rows as $r): $p = $r['persen'] ?? 0; ?>
    <tr>
      <td width="60"><b><?= e($r['kode']) ?></b></td>
      <td>
        <div class="bar-wrap"><div class="bar<?= $p > 100 ? ' bar-lebih' : '' ?>" style="width: <?= min(100, $p) ?>%"></div></div>
      </td>
      <td width="110" class="angka"><?= $r['pendaftar'] ?> / <?= $r['kuota'] ?> (<?= e(number_format($p, 1, ',', '.')) ?>%)</td>
    </tr>
  <?php endforeach; ?>
</table>

<div class="catatan">
  Keterangan: dihitung dari pendaftaran yang sudah dikirim dalam periode laporan. "Dalam seleksi" = pendaftaran yang belum
  memiliki hasil seleksi. Diterima, cadangan, dan ditolak diambil dari hasil seleksi yang sudah disimpan.
  Sisa kuota = kuota − diterima; nilai negatif berarti kelebihan kuota.
</div>
<?php require __DIR__ . '/_pengesahan.php'; ?>
</body></html>
