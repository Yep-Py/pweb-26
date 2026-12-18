<div class="card-page">
  <h1 class="mb-1">Data calon siswa</h1>
  <div class="breadcrumb-steps mb-4">Biodata / Sekolah / Orang tua atau wali / Jurusan</div>

  <?php if ($p['status'] === 'perlu_perbaikan'): ?>
    <div class="alert alert-warning">
      <strong>Perlu perbaikan:</strong> <?= e($p['catatan']) ?><br>
      Perbaiki data lalu kirim ulang dari halaman tinjau. Nomor pendaftaran tetap <?= e($p['nomor']) ?>.
    </div>
  <?php endif; ?>
  <?php if ($errors): ?>
    <div class="alert alert-danger">Periksa kembali isian yang ditandai.</div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/pendaftaran/simpan')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php require __DIR__ . '/../_form-pendaftaran.php'; ?>
    <p class="text-muted-2 small">Draf boleh disimpan sebelum semua kolom terisi. Semua kolom wajib diisi sebelum pendaftaran dikirim.</p>
    <div class="d-flex justify-content-end gap-3">
      <button class="btn btn-link btn-link-teal" name="aksi" value="draf">Simpan draf</button>
      <button class="btn btn-primary" name="aksi" value="lanjut">Simpan &amp; lanjutkan</button>
    </div>
  </form>
</div>
