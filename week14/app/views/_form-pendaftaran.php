<?php // Kolom formulir pendaftaran, dipakai oleh calon siswa dan admin. Butuh $v, $errors, $jurusan. ?>
<h2 class="h6 text-uppercase text-muted-2 mt-2">Biodata</h2>
<div class="row g-3 mb-3">
  <div class="col-md-6">
    <label class="form-label" for="nama">Nama lengkap</label>
    <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" maxlength="120"
           value="<?= e($v['nama'] ?? '') ?>" required>
    <?= field_error($errors, 'nama') ?>
  </div>
  <div class="col-md-6">
    <label class="form-label" for="nisn">NISN</label>
    <input class="form-control<?= invalid($errors, 'nisn') ?>" id="nisn" name="nisn" inputmode="numeric"
           pattern="\d{10}" maxlength="10" placeholder="10 digit" value="<?= e($v['nisn'] ?? '') ?>">
    <?= field_error($errors, 'nisn') ?>
  </div>
  <div class="col-md-6">
    <label class="form-label" for="tanggal_lahir">Tanggal lahir</label>
    <input class="form-control<?= invalid($errors, 'tanggal_lahir') ?>" id="tanggal_lahir" name="tanggal_lahir"
           type="date" value="<?= e($v['tanggal_lahir'] ?? '') ?>">
    <?= field_error($errors, 'tanggal_lahir') ?>
  </div>
  <div class="col-md-6">
    <span class="form-label d-block">Jenis kelamin</span>
    <?php foreach (JENIS_KELAMIN as $kode => $label): ?>
      <div class="form-check form-check-inline mt-1">
        <input class="form-check-input<?= invalid($errors, 'jenis_kelamin') ?>" type="radio" name="jenis_kelamin" id="jk-<?= e($kode) ?>"
               value="<?= e($kode) ?>"<?= ($v['jenis_kelamin'] ?? '') === $kode ? ' checked' : '' ?>>
        <label class="form-check-label" for="jk-<?= e($kode) ?>"><?= e($label) ?></label>
      </div>
    <?php endforeach; ?>
    <?php if (isset($errors['jenis_kelamin'])): ?><div class="small text-danger"><?= e($errors['jenis_kelamin']) ?></div><?php endif; ?>
  </div>
  <div class="col-md-6">
    <label class="form-label" for="alamat">Alamat</label>
    <input class="form-control<?= invalid($errors, 'alamat') ?>" id="alamat" name="alamat" maxlength="255"
           value="<?= e($v['alamat'] ?? '') ?>">
    <?= field_error($errors, 'alamat') ?>
  </div>
</div>

<h2 class="h6 text-uppercase text-muted-2">Sekolah</h2>
<div class="row g-3 mb-3">
  <div class="col-md-6">
    <label class="form-label" for="asal_sekolah">Asal sekolah</label>
    <input class="form-control<?= invalid($errors, 'asal_sekolah') ?>" id="asal_sekolah" name="asal_sekolah"
           maxlength="150" placeholder="Contoh: SMP Negeri 1 Surabaya" value="<?= e($v['asal_sekolah'] ?? '') ?>">
    <?= field_error($errors, 'asal_sekolah') ?>
  </div>
</div>

<h2 class="h6 text-uppercase text-muted-2">Orang tua atau wali</h2>
<div class="row g-3 mb-3">
  <div class="col-md-6">
    <label class="form-label" for="nama_wali">Nama orang tua atau wali</label>
    <input class="form-control<?= invalid($errors, 'nama_wali') ?>" id="nama_wali" name="nama_wali" maxlength="120"
           value="<?= e($v['nama_wali'] ?? '') ?>">
    <?= field_error($errors, 'nama_wali') ?>
  </div>
  <div class="col-md-6">
    <label class="form-label" for="telepon_wali">Telepon orang tua atau wali</label>
    <input class="form-control<?= invalid($errors, 'telepon_wali') ?>" id="telepon_wali" name="telepon_wali"
           type="tel" maxlength="20" placeholder="081234567890" value="<?= e($v['telepon_wali'] ?? '') ?>">
    <?= field_error($errors, 'telepon_wali') ?>
  </div>
</div>

<h2 class="h6 text-uppercase text-muted-2">Jurusan</h2>
<div class="row g-3 mb-4">
  <div class="col-md-6">
    <label class="form-label" for="jurusan_id">Pilihan jurusan</label>
    <select class="form-select<?= invalid($errors, 'jurusan_id') ?>" id="jurusan_id" name="jurusan_id">
      <option value="">— Pilih jurusan —</option>
      <?php foreach ($jurusan as $j): ?>
        <option value="<?= (int) $j['id'] ?>"<?= selected($v['jurusan_id'] ?? '', $j['id']) ?>>
          <?= e($j['kode'] . ' — ' . $j['nama']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'jurusan_id') ?>
  </div>
</div>
