<?php $v = $v ?? $old; ?>
<div class="row g-3">
  <div class="col-md-2">
    <label class="form-label" for="kode">Kode</label>
    <input class="form-control text-uppercase<?= invalid($errors, 'kode') ?>" id="kode" name="kode" maxlength="12"
           value="<?= e($v['kode'] ?? '') ?>" placeholder="RPL">
    <?= field_error($errors, 'kode') ?>
  </div>
  <div class="col-md-6">
    <label class="form-label" for="nama">Nama jurusan</label>
    <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" maxlength="120"
           value="<?= e($v['nama'] ?? '') ?>">
    <?= field_error($errors, 'nama') ?>
  </div>
  <div class="col-md-2">
    <label class="form-label" for="kuota">Kuota</label>
    <input class="form-control<?= invalid($errors, 'kuota') ?>" id="kuota" name="kuota" type="number" min="0" max="1000"
           value="<?= e((string) ($v['kuota'] ?? '')) ?>">
    <?= field_error($errors, 'kuota') ?>
  </div>
  <div class="col-md-2 d-flex align-items-end">
    <div class="form-check mb-2">
      <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"<?= !empty($v['aktif']) ? ' checked' : '' ?>>
      <label class="form-check-label" for="aktif">Aktif</label>
    </div>
  </div>
</div>
