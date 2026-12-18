<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Bukti Pendaftaran <?= e($p['nomor']) ?></title>
<?php require __DIR__ . '/_style.php'; ?>
<style>
  @page { size: A4 portrait; margin: 18mm 16mm; }
  body { font-size: 10px; }
  .nomor { border: 1px solid #9fb3bf; background: #f0f5f7; padding: 8px; text-align: center; margin: 6px 0 12px; }
  .nomor b { font-size: 18px; letter-spacing: 1px; }
  .foto { width: 113px; height: 151px; border: 1px solid #9fb3bf; }
  .foto-kosong { width: 113px; height: 151px; border: 1px dashed #9fb3bf; text-align: center; line-height: 151px; color: #4b6070; }
  table.biodata td { border: 0; border-bottom: 1px solid #e3eaee; padding: 5px 4px; }
  table.biodata td.label { color: #4b6070; width: 150px; }
</style>
</head><body>
<?php $judul = 'BUKTI PENDAFTARAN'; $keterangan = 'Penerimaan Peserta Didik Baru ' . config('periode.nama'); require __DIR__ . '/_kop.php'; ?>

<div class="nomor">Nomor pendaftaran<br><b><?= e($p['nomor']) ?></b></div>

<table width="100%">
  <tr>
    <td width="130" style="vertical-align:top">
      <?php if ($fotoUri): ?>
        <img class="foto" src="<?= e($fotoUri) ?>" alt="Pas foto">
      <?php else: ?>
        <div class="foto-kosong">Pas foto 3×4</div>
      <?php endif; ?>
    </td>
    <td style="vertical-align:top">
      <table class="biodata" width="100%">
        <tr><td class="label">Nama lengkap</td><td><b><?= e($p['nama']) ?></b></td></tr>
        <tr><td class="label">NISN</td><td><?= e($p['nisn']) ?></td></tr>
        <tr><td class="label">Tanggal lahir</td><td><?= e(tanggal_id($p['tanggal_lahir'])) ?></td></tr>
        <tr><td class="label">Jenis kelamin</td><td><?= e(JENIS_KELAMIN[$p['jenis_kelamin'] ?? ''] ?? '—') ?></td></tr>
        <tr><td class="label">Asal sekolah</td><td><?= e($p['asal_sekolah']) ?></td></tr>
        <tr><td class="label">Orang tua / wali</td><td><?= e($p['nama_wali']) ?></td></tr>
        <tr><td class="label">Pilihan jurusan</td><td><b><?= e($p['jurusan_kode'] . ' — ' . $p['jurusan_nama']) ?></b></td></tr>
        <tr><td class="label">Waktu kirim</td><td><?= e(tanggal_id($p['submitted_at'], true)) ?> WIB</td></tr>
        <tr><td class="label">Status saat dicetak</td><td><b><?= e(STATUS_LABEL[$p['status']]) ?></b></td></tr>
      </table>
    </td>
  </tr>
</table>

<div class="catatan" style="margin-top:14px">
  Simpan bukti ini. Status terbaru dapat dilihat di dashboard calon siswa.
  Dokumen ini dibuat otomatis oleh PPDB Online SMK Nusantara.
</div>

<table class="pengesahan">
  <tr>
    <td width="60%"></td>
    <td width="40%" style="text-align:center">Calon siswa,<br><br><br><br>( <?= e($p['nama']) ?> )</td>
  </tr>
</table>
</body></html>
