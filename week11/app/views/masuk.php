<div class="card-page">
  <div class="panel mx-auto" style="max-width: 460px">
    <h1 class="h3 mb-3">Masuk</h1>
    <?php if (isset($errors['login'])): ?>
      <div class="alert alert-danger py-2"><?= e($errors['login']) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/masuk')) ?>">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>"
               required autocomplete="username" autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Kata sandi</label>
        <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-primary">Masuk</button>
        <a class="btn-link-teal" href="<?= e(url('/daftar')) ?>">Belum punya akun? Daftar</a>
      </div>
    </form>
  </div>
</div>
