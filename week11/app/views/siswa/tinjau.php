<?php $siapKirim = $dapatDiedit && !$kurang && !$berkasKurang && $periodeDibuka; ?>
<div class="card-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h1 class="mb-1">Tinjau pendaftaran</h1>
      <p class="text-muted-2 mb-0"><?= $p['nomor'] ? e($p['nomor']) . ' · ' : '' ?><?= status_badge($p['status']) ?></p>
    </div>
    <?php if ($dapatDiedit): ?>
      <a class="btn btn-outline-primary" href="<?= e(url('/pendaftaran')) ?>">Ubah data</a>
    <?php endif; ?>
  </div>

  <?php if ($p['status'] === 'perlu_perbaikan'): ?>
    <div class="alert alert-warning"><strong>Catatan petugas:</strong> <?= e($p['catatan']) ?></div>
  <?php endif; ?>

  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="panel h-100">
        <dl class="data row mb-0">
          <dt class="col-5">Nama lengkap</dt><dd class="col-7"><?= e($p['nama']) ?></dd>
          <dt class="col-5">NISN</dt><dd class="col-7"><?= e($p['nisn'] ?? '—') ?></dd>
          <dt class="col-5">Tanggal lahir</dt><dd class="col-7"><?= e(tanggal_id($p['tanggal_lahir'])) ?></dd>
          <dt class="col-5">Alamat</dt><dd class="col-7"><?= e($p['alamat'] ?? '—') ?></dd>
          <dt class="col-5">Asal sekolah</dt><dd class="col-7"><?= e($p['asal_sekolah'] ?? '—') ?></dd>
        </dl>
      </div>
    </div>
    <div class="col-md-6">
      <div class="panel h-100">
        <dl class="data row mb-0">
          <dt class="col-5">Orang tua/wali</dt><dd class="col-7"><?= e($p['nama_wali'] ?? '—') ?></dd>
          <dt class="col-5">Telepon wali</dt><dd class="col-7"><?= e($p['telepon_wali'] ?? '—') ?></dd>
          <dt class="col-5">Jurusan</dt><dd class="col-7"><?= e($p['jurusan_nama'] ?? '—') ?></dd>
          <dt class="col-5">Dikirim</dt><dd class="col-7"><?= e(tanggal_id($p['submitted_at'], true)) ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="panel mb-4">
    <h2 class="h6 mb-1">Berkas pendaftaran</h2>
    <p class="text-muted-2 small mb-0">
      Unggah pas foto, kartu keluarga, dan rapor akan tersedia pada tahap berikutnya.
      <?php if ($berkasKurang): ?>Berkas yang belum diunggah: <?= e(implode(', ', $berkasKurang)) ?>.<?php endif; ?>
    </p>
  </div>

  <?php if ($dapatDiedit): ?>
    <?php if ($kurang): ?>
      <div class="alert alert-warning">Lengkapi dulu: <?= e(implode(', ', $kurang)) ?>.</div>
    <?php endif; ?>
    <?php if (!$periodeDibuka): ?>
      <div class="alert alert-secondary">Periode pendaftaran sedang ditutup.</div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/pendaftaran/kirim')) ?>" class="d-flex justify-content-between align-items-center flex-wrap gap-2 panel panel-mint">
      <?= csrf_field() ?>
      <span class="fw-bold">Tinjau · <?= e($p['nama']) ?> · <?= e($p['jurusan_nama'] ?? 'Jurusan belum dipilih') ?></span>
      <button class="btn btn-primary" <?= $siapKirim ? '' : 'disabled' ?>
              onclick="return confirm('Kirim pendaftaran? Formulir akan terkunci sampai diperiksa petugas.')">
        <?= $p['status'] === 'perlu_perbaikan' ? 'Kirim Ulang' : 'Kirim Pendaftaran' ?>
      </button>
    </form>
  <?php else: ?>
    <a class="btn btn-primary" href="<?= e(url('/dashboard')) ?>">Kembali ke dashboard</a>
  <?php endif; ?>
</div>
