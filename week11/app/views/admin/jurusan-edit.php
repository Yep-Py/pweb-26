<div class="card-page">
  <h1 class="mb-4">Ubah jurusan <?= e($j['kode']) ?></h1>
  <form method="post" action="<?= e(url("/admin/jurusan/{$j['id']}/edit")) ?>" class="panel" novalidate>
    <?= csrf_field() ?>
    <?php require __DIR__ . '/_form-jurusan.php'; ?>
    <div class="d-flex gap-3 mt-3">
      <button class="btn btn-primary">Simpan</button>
      <a class="btn btn-link btn-link-teal" href="<?= e(url('/admin/jurusan')) ?>">Batal</a>
    </div>
  </form>
</div>
