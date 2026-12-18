<?php $user = current_user(); $isPetugas = $user && in_array($user['role'], ROLE_PETUGAS, true); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'PPDB SMK Nusantara') ?> · PPDB SMK Nusantara</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark site-nav">
  <div class="container">
    <a class="navbar-brand" href="<?= e(url($user ? home_for($user) : '/')) ?>">PPDB <span class="sep">/</span> SMK Nusantara</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav ms-auto align-items-md-center">
        <?php if ($isPetugas): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin')) ?>">Dasbor</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/pendaftar')) ?>">Pendaftar</a></li>
          <?php if (boleh($user, 'laporan.lihat')): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/laporan')) ?>">Laporan</a></li>
          <?php endif; ?>
          <?php if (boleh($user, 'jurusan.kelola')): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/jurusan')) ?>">Jurusan</a></li>
          <?php endif; ?>
          <?php if (boleh($user, 'pengguna.kelola')): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/pengguna')) ?>">Pengguna</a></li>
          <?php endif; ?>
          <?php if (boleh($user, 'aktivitas.lihat')): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/aktivitas')) ?>">Aktivitas</a></li>
          <?php endif; ?>
        <?php elseif ($user): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/dashboard')) ?>">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/pendaftaran')) ?>">Formulir</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/pendaftaran/berkas')) ?>">Berkas</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/#jadwal')) ?>">Jadwal</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/#jurusan')) ?>">Jurusan</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('/masuk')) ?>">Masuk</a></li>
        <?php endif; ?>
        <?php if ($user): ?>
          <li class="nav-item nav-user ms-md-2">
            <span class="nav-link pe-0"><?= e($user['nama']) ?> · <?= e(ROLE_LABEL[$user['role']]) ?></span>
          </li>
          <li class="nav-item">
            <form method="post" action="<?= e(url('/keluar')) ?>" class="d-inline">
              <?= csrf_field() ?>
              <button class="btn btn-link nav-link">Keluar</button>
            </form>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php foreach (take_flash() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endforeach; ?>

  <?php require $page; ?>
</main>

<footer class="site-footer">
  <div class="container">SMK Nusantara · Penerimaan Peserta Didik Baru <?= e(config('periode.nama')) ?></div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
