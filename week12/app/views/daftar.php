<div class="card-page">
  <div class="panel mx-auto" style="max-width: 460px">
    <h1 class="h3 mb-3">Buat akun calon siswa</h1>
    <form method="post" action="<?= e(url('/daftar')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="nama">Nama lengkap</label>
        <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" maxlength="120"
               value="<?= e($old['nama'] ?? '') ?>" required autocomplete="name">
        <?= field_error($errors, 'nama') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control<?= invalid($errors, 'email') ?>" id="email" name="email" type="email" maxlength="254"
               value="<?= e($old['email'] ?? '') ?>" required autocomplete="email">
        <?= field_error($errors, 'email') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Kata sandi</label>
        <input class="form-control<?= invalid($errors, 'password') ?>" id="password" name="password" type="password"
               minlength="8" maxlength="72" required autocomplete="new-password">
        <div class="form-text">Minimal 8 karakter.</div>
        <?= field_error($errors, 'password') ?>
      </div>
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-primary">Buat akun</button>
        <a class="btn-link-teal" href="<?= e(url('/masuk')) ?>">Sudah punya akun? Masuk</a>
      </div>
    </form>
  </div>
</div>
