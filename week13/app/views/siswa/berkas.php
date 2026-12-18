<?php
$maks = format_ukuran(config('berkas.maks_byte'));
$terunggah = count(array_intersect_key($dokumen, array_flip(config('berkas_wajib'))));
$jumlahWajib = count(config('berkas_wajib'));
?>
<div class="card-page">
  <h1 class="mb-1">Berkas pendaftaran</h1>
  <p class="text-muted-2 mb-4">
    Unggah seluruh berkas wajib sebelum mengirim formulir. Ukuran maksimal <?= e($maks) ?> per file.
    <span class="ms-1 fw-semibold"><?= $terunggah ?>/<?= $jumlahWajib ?> terunggah</span>
  </p>

  <?php if (!$dapatDiedit): ?>
    <div class="alert alert-secondary">Berkas terkunci karena pendaftaran sudah dikirim.</div>
  <?php endif; ?>

  <?php foreach (BERKAS_LABEL as $jenis => $label): ?>
    <?php $d = $dokumen[$jenis] ?? null; $format = strtoupper(implode(', ', array_unique(config("berkas.tipe.$jenis")))); ?>
    <div class="panel berkas-row mb-3" id="berkas-<?= e($jenis) ?>">
      <div class="d-flex flex-wrap gap-3 align-items-start">
        <?php if ($jenis === 'pas_foto'): ?>
          <div class="pasfoto-frame">
            <?php if ($d): ?>
              <img src="<?= e(url('/berkas/' . $d['id'])) ?>" alt="Pas foto">
            <?php else: ?>
              <span>3×4</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="flex-grow-1">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <strong><?= e($label) ?></strong>
            <?= $d ? dokumen_badge($d['status']) : '<span class="badge-status badge-draf">Belum diunggah</span>' ?>
          </div>
          <?php if ($d): ?>
            <div class="small text-muted-2 mb-1">
              <?= e(strtoupper(pathinfo($d['storage_key'], PATHINFO_EXTENSION))) ?> · <?= e(format_ukuran((int) $d['ukuran_byte'])) ?>
              · diunggah <?= e(tanggal_id($d['uploaded_at'], true)) ?>
              · <a href="<?= e(url('/berkas/' . $d['id'])) ?>" target="_blank" rel="noopener">Lihat</a>
            </div>
          <?php endif; ?>
          <div class="small text-muted-2">
            Format <?= e($format) ?>, maksimal <?= e($maks) ?>.
            <?= $jenis === 'pas_foto' ? 'Foto berwarna ukuran 3×4, wajah terlihat jelas.' : '' ?>
            <?= $jenis === 'rapor' ? 'Gabungkan halaman nilai semester 1–5 dalam satu PDF.' : '' ?>
          </div>
          <?php if ($d && $d['status'] === 'perlu_perbaikan'): ?>
            <div class="alert alert-warning py-2 px-3 mt-2 mb-0 small"><strong>Catatan petugas:</strong> <?= e($d['catatan']) ?></div>
          <?php endif; ?>
        </div>

        <?php if ($dapatDiedit): ?>
          <form method="post" action="<?= e(url('/pendaftaran/berkas')) ?>" enctype="multipart/form-data" class="berkas-form">
            <?= csrf_field() ?>
            <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
            <input class="form-control form-control-sm mb-2" type="file" name="berkas" required
                   accept="<?= e(implode(',', array_keys(config("berkas.tipe.$jenis")))) ?>"
                   aria-label="Pilih file <?= e($label) ?>">
            <button class="btn btn-sm <?= $d ? 'btn-outline-primary' : 'btn-primary' ?>"><?= $d ? 'Ganti' : 'Unggah' ?></button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="d-flex justify-content-between flex-wrap gap-2 mt-4">
    <a class="btn btn-link btn-link-teal px-0" href="<?= e(url($dapatDiedit ? '/pendaftaran' : '/dashboard')) ?>">
      ← <?= $dapatDiedit ? 'Kembali ke formulir' : 'Kembali ke dashboard' ?>
    </a>
    <a class="btn btn-primary" href="<?= e(url('/pendaftaran/tinjau')) ?>">Tinjau &amp; kirim</a>
  </div>
</div>

<script>
  // Tolak file yang terlalu besar sebelum dikirim (server tetap memeriksa ulang).
  document.querySelectorAll('.berkas-form input[type=file]').forEach(function (input) {
    input.addEventListener('change', function () {
      var f = input.files[0];
      input.setCustomValidity(f && f.size > <?= (int) config('berkas.maks_byte') ?> ? 'Ukuran file melebihi <?= e($maks) ?>.' : '');
      input.reportValidity();
    });
  });
</script>
