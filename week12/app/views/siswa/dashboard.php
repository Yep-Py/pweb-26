<?php
$status = $p['status'];
$sudahKirim = $p['nomor'] !== null;
$namaDepan = explode(' ', $p['nama'])[0];
$wajib = config('berkas_wajib');
$terunggah = count(array_intersect_key($dokumen, array_flip($wajib)));
$diganti = array_filter($dokumen, fn($d) => $d['status'] === 'perlu_perbaikan');
?>
<div class="card-page">
  <h1 class="mb-1">Halo, <?= e($namaDepan) ?></h1>
  <p class="text-muted-2 mb-4">
    <?= $sudahKirim ? 'Nomor pendaftaran ' . e($p['nomor']) : 'Pendaftaran belum dikirim' ?>
  </p>

  <div class="steps mb-4">
    <div class="step <?= $status !== null && !$kurang ? 'done' : '' ?>">Formulir
      <small><?= $status === null ? 'Belum diisi' : ($kurang ? count($kurang) . ' kolom kosong' : 'Lengkap') ?></small>
    </div>
    <div class="step <?= $terunggah === count($wajib) && !$diganti ? 'done' : '' ?>">Berkas
      <small><?= $diganti ? count($diganti) . ' perlu diganti' : $terunggah . '/' . count($wajib) . ' terunggah' ?></small>
    </div>
    <div class="step <?= $status === 'terverifikasi' ? 'done' : '' ?>">Verifikasi
      <small><?= $status === 'terverifikasi' ? 'Selesai' : ($sudahKirim ? 'Diproses' : 'Menunggu pengiriman') ?></small>
    </div>
    <div class="step">Hasil <small>Belum diumumkan</small></div>
  </div>

  <div class="panel mb-3">
    <?php if ($status === null): ?>
      <h2 class="h5">Mulai pendaftaran</h2>
      <p class="mb-3">Isi biodata, asal sekolah, data orang tua atau wali, dan pilihan jurusan.</p>
      <a class="btn btn-primary" href="<?= e(url('/pendaftaran')) ?>">Isi formulir</a>
    <?php else: ?>
      <div class="mb-2"><?= status_badge($status) ?></div>
      <?php if ($status === 'draf'): ?>
        <h2 class="h5">Pendaftaran masih berupa draf</h2>
        <?php if ($kurang): ?>
          <p class="mb-3">Lengkapi: <?= e(implode(', ', $kurang)) ?>.</p>
          <a class="btn btn-primary" href="<?= e(url('/pendaftaran')) ?>">Lanjutkan formulir</a>
        <?php elseif ($terunggah < count($wajib)): ?>
          <p class="mb-3">Formulir sudah lengkap. Unggah berkas yang masih kurang (<?= $terunggah ?>/<?= count($wajib) ?>).</p>
          <a class="btn btn-primary" href="<?= e(url('/pendaftaran/berkas')) ?>">Unggah berkas</a>
        <?php else: ?>
          <p class="mb-3">Formulir dan berkas sudah lengkap. Tinjau data lalu kirim pendaftaran.</p>
          <a class="btn btn-primary" href="<?= e(url('/pendaftaran/tinjau')) ?>">Tinjau &amp; kirim</a>
        <?php endif; ?>
      <?php elseif ($status === 'diajukan'): ?>
        <h2 class="h5">Pendaftaran menunggu verifikasi</h2>
        <p class="mb-0">Status akan diperbarui setelah petugas memeriksa data dan berkas.</p>
      <?php elseif ($status === 'perlu_perbaikan'): ?>
        <h2 class="h5">Pendaftaran perlu diperbaiki</h2>
        <div class="bg-white border rounded p-3 my-3"><?= nl2br(e($p['catatan'])) ?></div>
        <?php foreach ($diganti as $jenis => $d): ?>
          <div class="bg-white border rounded p-3 mb-3">
            <strong><?= e(BERKAS_LABEL[$jenis]) ?></strong>
            <div class="small"><?= e($d['catatan']) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if ($diganti): ?>
          <a class="btn btn-primary" href="<?= e(url('/pendaftaran/berkas')) ?>">Ganti Berkas</a>
          <a class="btn btn-link btn-link-teal" href="<?= e(url('/pendaftaran')) ?>">Ubah data</a>
        <?php else: ?>
          <a class="btn btn-primary" href="<?= e(url('/pendaftaran')) ?>">Perbaiki data</a>
        <?php endif; ?>
        <p class="small text-muted-2 mt-2 mb-0">Kirim ulang dari halaman tinjau setelah diperbaiki. Nomor pendaftaran tidak berubah.</p>
      <?php elseif ($status === 'terverifikasi'): ?>
        <h2 class="h5">Pendaftaran terverifikasi</h2>
        <p class="mb-0">Data Anda sudah diperiksa. Tunggu pengumuman hasil seleksi.</p>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <?php if ($sudahKirim): ?>
    <a class="btn-link-teal" href="<?= e(url('/pendaftaran/bukti')) ?>">Lihat bukti pendaftaran</a>
    <span class="text-muted-2 mx-2">·</span>
    <a class="btn-link-teal" href="<?= e(url('/pendaftaran/tinjau')) ?>">Lihat data pendaftaran</a>
  <?php endif; ?>
</div>
