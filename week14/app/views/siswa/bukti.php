<?php $foto = $dokumen['pas_foto'] ?? null; ?>
<div class="card-page bukti-page">
  <div class="no-print">
    <h1 class="mb-1">Bukti pendaftaran</h1>
    <p class="text-muted-2 mb-4">Simpan nomor pendaftaran untuk melihat status.</p>
  </div>

  <article class="bukti mx-auto mb-4">
    <header class="bukti-head">
      <div>
        <div class="fw-bold">SMK NUSANTARA</div>
        <div class="small">Penerimaan Peserta Didik Baru · <?= e(config('periode.nama')) ?></div>
      </div>
      <div class="text-end small fw-bold">BUKTI PENDAFTARAN</div>
    </header>
    <div class="bukti-body">
      <div class="small text-muted-2">Nomor pendaftaran</div>
      <div class="h3 mb-3"><?= e($p['nomor']) ?></div>
      <div class="d-flex gap-4 flex-wrap">
        <div class="pasfoto-frame pasfoto-lg">
          <?php if ($foto): ?>
            <img src="<?= e(url('/berkas/' . $foto['id'])) ?>" alt="Pas foto <?= e($p['nama']) ?>">
          <?php else: ?>
            <span>Pas foto</span>
          <?php endif; ?>
        </div>
        <div class="bukti-data">
        <dl class="data row mb-0">
          <dt class="col-5">Calon siswa</dt><dd class="col-7"><?= e($p['nama']) ?></dd>
          <dt class="col-5">NISN</dt><dd class="col-7"><?= e($p['nisn']) ?></dd>
          <dt class="col-5">Tanggal lahir</dt><dd class="col-7"><?= e(tanggal_id($p['tanggal_lahir'])) ?></dd>
          <dt class="col-5">Jenis kelamin</dt><dd class="col-7"><?= e(JENIS_KELAMIN[$p['jenis_kelamin'] ?? ''] ?? '—') ?></dd>
          <dt class="col-5">Asal sekolah</dt><dd class="col-7"><?= e($p['asal_sekolah']) ?></dd>
          <dt class="col-5">Jurusan</dt><dd class="col-7"><?= e($p['jurusan_nama']) ?></dd>
          <dt class="col-5">Dikirim</dt><dd class="col-7"><?= e(tanggal_id($p['submitted_at'], true)) ?></dd>
          <dt class="col-5">Status saat dicetak</dt><dd class="col-7"><?= status_badge($p['status']) ?></dd>
        </dl>
        </div>
      </div>
      <p class="small text-muted-2 mt-3 mb-0">
        Dicetak <?= e(tanggal_id(date('Y-m-d H:i:s'), true)) ?>. Status terbaru dapat dilihat di dashboard calon siswa.
      </p>
    </div>
  </article>

  <div class="d-flex gap-2 no-print">
    <a class="btn btn-primary" href="<?= e(url('/dashboard')) ?>">Kembali ke dashboard</a>
    <a class="btn btn-outline-primary" href="<?= e(url('/pendaftaran/bukti.pdf')) ?>">Unduh PDF</a>
    <button class="btn btn-link btn-link-teal" onclick="window.print()">Cetak</button>
  </div>
</div>
