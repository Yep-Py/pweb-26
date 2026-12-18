<div class="card-page">
  <section class="hero mb-4">
    <div class="eyebrow mb-2">Penerimaan siswa baru · <?= e(config('periode.nama')) ?></div>
    <h1 class="display-6 mb-2">Temukan jurusan pilihanmu</h1>
    <p class="mb-3">
      Pendaftaran dibuka <?= e(tanggal_id(config('periode.mulai'))) ?> – <?= e(tanggal_id(config('periode.selesai'))) ?>.
      Daftar, lengkapi formulir, lalu pantau hasilnya secara daring.
    </p>
    <a class="btn btn-primary" href="<?= e(url('/daftar')) ?>">Daftar Sekarang</a>
    <a class="btn btn-link btn-link-teal" href="<?= e(url('/masuk')) ?>">Sudah punya akun? Masuk</a>
  </section>

  <section id="jurusan" class="mb-4">
    <h2 class="h4 mb-3">Pilihan jurusan</h2>
    <div class="row g-3">
      <?php foreach ($jurusan as $j): ?>
        <div class="col-sm-6 col-lg-3">
          <div class="jurusan-card">
            <div class="kode"><?= e($j['kode']) ?></div>
            <div class="fw-bold"><?= e($j['nama']) ?></div>
            <small class="text-muted-2">Kuota <?= (int) $j['kuota'] ?> siswa</small>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$jurusan): ?>
        <p class="text-muted-2">Belum ada jurusan yang dibuka.</p>
      <?php endif; ?>
    </div>
  </section>

  <div class="row g-3">
    <section id="jadwal" class="col-md-6">
      <div class="panel h-100">
        <h2 class="h5">Jadwal</h2>
        <ol class="mb-0">
          <li>Pendaftaran akun dan pengisian formulir: <?= e(tanggal_id(config('periode.mulai'))) ?> – <?= e(tanggal_id(config('periode.selesai'))) ?></li>
          <li>Verifikasi data dan berkas oleh panitia</li>
          <li>Pengumuman hasil seleksi melalui dashboard calon siswa</li>
          <li>Daftar ulang bagi calon siswa yang diterima</li>
        </ol>
      </div>
    </section>
    <section id="persyaratan" class="col-md-6">
      <div class="panel h-100">
        <h2 class="h5">Persyaratan</h2>
        <ul class="mb-0">
          <li>Lulusan SMP/MTs atau sederajat</li>
          <li>NISN yang masih berlaku</li>
          <li>Pas foto 3×4, kartu keluarga, dan rapor semester 1–5</li>
          <li>Data orang tua atau wali yang dapat dihubungi</li>
        </ul>
      </div>
    </section>
  </div>
</div>
