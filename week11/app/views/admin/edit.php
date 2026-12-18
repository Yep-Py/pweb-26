<div class="card-page">
  <h1 class="mb-1">Ubah data pendaftar</h1>
  <p class="text-muted-2 mb-4"><?= e($p['nomor'] ?? 'Draf') ?> · <?= status_badge($p['status']) ?> · status tidak berubah saat data disimpan</p>

  <?php if ($errors): ?>
    <div class="alert alert-danger">Periksa kembali isian yang ditandai.</div>
  <?php endif; ?>

  <form method="post" action="<?= e(url("/admin/pendaftar/{$p['id']}/edit")) ?>" novalidate>
    <?= csrf_field() ?>
    <?php require __DIR__ . '/../_form-pendaftaran.php'; ?>
    <div class="d-flex justify-content-end gap-3">
      <a class="btn btn-link btn-link-teal" href="<?= e(url("/admin/pendaftar/{$p['id']}")) ?>">Batal</a>
      <button class="btn btn-primary">Simpan perubahan</button>
    </div>
  </form>
</div>
