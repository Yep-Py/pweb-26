<?php
$baru = $u === null;
$action = $baru ? url('/admin/pengguna') : url("/admin/pengguna/{$u['id']}/edit");
$roleSiswaTerkunci = !$baru && $u['role'] === 'calon_siswa';
$sendiri = !$baru && (int) $u['id'] === (int) ($saya['id'] ?? 0);
?>
<div class="card-page">
  <h1 class="mb-1"><?= $baru ? 'Tambah pengguna' : 'Ubah pengguna' ?></h1>
  <p class="text-muted-2 mb-4">
    <?php if ($baru): ?>
      Akun calon siswa yang dibuat di sini langsung mendapat profil kosong untuk diisi sendiri.
    <?php else: ?>
      ID <?= (int) $u['id'] ?> · dibuat <?= e(tanggal_id($u['created_at'], true)) ?> ·
      <?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?>
      <?php if ($u['jumlah_pendaftaran'] > 0): ?> · memiliki riwayat pendaftaran<?php endif; ?>
    <?php endif; ?>
  </p>

  <?php if ($errors): ?>
    <div class="alert alert-danger">Periksa kembali isian yang ditandai.</div>
  <?php endif; ?>

  <form method="post" action="<?= e($action) ?>" class="panel" style="max-width: 720px" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="nama">Nama lengkap</label>
        <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" maxlength="120" value="<?= e($v['nama'] ?? '') ?>" required>
        <?= field_error($errors, 'nama') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="email">Email</label>
        <input class="form-control<?= invalid($errors, 'email') ?>" id="email" name="email" type="email" maxlength="254"
               value="<?= e($v['email'] ?? '') ?>" required autocomplete="off">
        <?= field_error($errors, 'email') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="role">Role</label>
        <?php if ($roleSiswaTerkunci || $sendiri): ?>
          <input type="hidden" name="role" value="<?= e($u['role']) ?>">
          <div class="form-control-plaintext"><?= role_badge($u['role']) ?></div>
          <div class="form-text"><?= $sendiri ? 'Role akun Anda sendiri tidak dapat diubah.' : 'Akun calon siswa tetap berperan calon siswa.' ?></div>
        <?php else: ?>
          <select class="form-select<?= invalid($errors, 'role') ?>" id="role" name="role">
            <?php foreach (ROLE_LABEL as $r => $label): ?>
              <?php if (!$baru && $r === 'calon_siswa') continue; // petugas tidak dapat diubah menjadi calon siswa ?>
              <option value="<?= e($r) ?>"<?= selected($v['role'] ?? '', $r) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'role') ?>
          <div class="form-text" id="role-ket"></div>
        <?php endif; ?>
      </div>
      <div class="col-12"></div>
      <div class="col-md-6">
        <label class="form-label" for="password"><?= $baru ? 'Kata sandi' : 'Kata sandi baru' ?></label>
        <input class="form-control<?= invalid($errors, 'password') ?>" id="password" name="password" type="password"
               minlength="8" maxlength="72" autocomplete="new-password" <?= $baru ? 'required' : '' ?>>
        <div class="form-text"><?= $baru ? 'Minimal 8 karakter.' : 'Kosongkan bila tidak ingin mengganti kata sandi.' ?></div>
        <?= field_error($errors, 'password') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="password_ulang">Ulangi kata sandi</label>
        <input class="form-control<?= invalid($errors, 'password_ulang') ?>" id="password_ulang" name="password_ulang" type="password"
               maxlength="72" autocomplete="new-password">
        <?= field_error($errors, 'password_ulang') ?>
      </div>
    </div>
    <div class="d-flex gap-3 mt-4">
      <button class="btn btn-primary"><?= $baru ? 'Buat akun' : 'Simpan perubahan' ?></button>
      <a class="btn btn-link btn-link-teal" href="<?= e(url('/admin/pengguna')) ?>">Batal</a>
    </div>
  </form>
</div>

<script>
  // Tampilkan keterangan singkat role yang dipilih.
  (function () {
    var ket = <?= json_encode(ROLE_KETERANGAN, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    var sel = document.getElementById('role'), out = document.getElementById('role-ket');
    if (!sel || !out) return;
    var show = function () { out.textContent = ket[sel.value] || ''; };
    sel.addEventListener('change', show); show();
  })();
</script>
