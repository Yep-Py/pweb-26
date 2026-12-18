<div class="card-page">
  <h1 class="mb-1">Dasbor PPDB</h1>
  <p class="text-muted-2 mb-4">Ringkasan periode <?= e(config('periode.nama')) ?></p>

  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="stat">
      <div class="angka"><?= $hitung['diajukan'] + $hitung['perlu_perbaikan'] + $hitung['terverifikasi'] ?></div>Pendaftaran dikirim
    </div></div>
    <div class="col-6 col-lg-3"><div class="stat">
      <div class="angka"><?= $hitung['diajukan'] ?></div>Perlu ditinjau
    </div></div>
    <div class="col-6 col-lg-3"><div class="stat">
      <div class="angka"><?= $hitung['perlu_perbaikan'] ?></div>Menunggu perbaikan
    </div></div>
    <div class="col-6 col-lg-3"><div class="stat">
      <div class="angka"><?= $hitung['terverifikasi'] ?></div>Terverifikasi
    </div></div>
  </div>

  <h2 class="h5 mb-3">Perlu ditinjau</h2>
  <?php if (!$perluDitinjau): ?>
    <p class="text-muted-2">Tidak ada pendaftaran yang menunggu verifikasi.</p>
  <?php endif; ?>
  <?php foreach ($perluDitinjau as $r): ?>
    <div class="panel d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 py-2">
      <span><strong><?= e($r['nomor']) ?></strong> &nbsp; <?= e($r['nama']) ?> · <?= e($r['jurusan_kode']) ?>
        <small class="text-muted-2 ms-2">dikirim <?= e(tanggal_id($r['submitted_at'], true)) ?></small></span>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/pendaftar/' . $r['id'])) ?>"><?= boleh(current_user(), 'pendaftar.verifikasi') ? 'Tinjau' : 'Lihat' ?></a>
    </div>
  <?php endforeach; ?>

  <p class="mt-4 mb-0 text-muted-2 small">
    <?= (int) $hitung['draf'] ?> akun masih menyusun draf ·
    <a href="<?= e(url('/admin/pendaftar')) ?>">Pendaftar</a>
    <?php if (boleh(current_user(), 'jurusan.kelola')): ?> / <a href="<?= e(url('/admin/jurusan')) ?>">Jurusan</a><?php endif; ?>
    <?php if (boleh(current_user(), 'pengguna.kelola')): ?> / <a href="<?= e(url('/admin/pengguna')) ?>">Pengguna</a><?php endif; ?>
  </p>
</div>
