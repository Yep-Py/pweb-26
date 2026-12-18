<div class="card-page">
  <h1 class="mb-1">Bukti pendaftaran</h1>
  <p class="text-muted-2 mb-4">Simpan nomor pendaftaran untuk melihat status.</p>

  <div class="panel mx-auto mb-4" style="max-width: 560px">
    <div class="h3 mb-3"><?= e($p['nomor']) ?></div>
    <dl class="data row mb-0">
      <dt class="col-5">Calon siswa</dt><dd class="col-7"><?= e($p['nama']) ?></dd>
      <dt class="col-5">NISN</dt><dd class="col-7"><?= e($p['nisn']) ?></dd>
      <dt class="col-5">Jurusan</dt><dd class="col-7"><?= e($p['jurusan_nama']) ?></dd>
      <dt class="col-5">Dikirim</dt><dd class="col-7"><?= e(tanggal_id($p['submitted_at'], true)) ?></dd>
      <dt class="col-5">Status saat ini</dt><dd class="col-7"><?= status_badge($p['status']) ?></dd>
    </dl>
  </div>

  <div class="d-flex gap-2">
    <a class="btn btn-primary" href="<?= e(url('/dashboard')) ?>">Kembali ke dashboard</a>
    <button class="btn btn-outline-primary" onclick="window.print()">Cetak</button>
  </div>
</div>
