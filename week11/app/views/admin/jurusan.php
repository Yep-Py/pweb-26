<div class="card-page">
  <h1 class="mb-1">Jurusan</h1>
  <p class="text-muted-2 mb-4">Jurusan nonaktif tidak dapat dipilih calon siswa baru.</p>

  <div class="table-responsive mb-4">
    <table class="table table-ppdb table-striped mb-0">
      <thead><tr><th>Kode</th><th>Nama</th><th>Kuota</th><th>Pendaftar</th><th>Terverifikasi</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $j): ?>
        <tr>
          <td class="fw-bold"><?= e($j['kode']) ?></td>
          <td><?= e($j['nama']) ?></td>
          <td><?= (int) $j['kuota'] ?></td>
          <td><?= (int) $j['pendaftar'] ?></td>
          <td><?= (int) $j['terverifikasi'] ?></td>
          <td><?= $j['aktif'] ? 'Aktif' : '<span class="text-muted-2">Nonaktif</span>' ?></td>
          <td class="d-flex gap-3">
            <a class="btn-link-teal" href="<?= e(url("/admin/jurusan/{$j['id']}/edit")) ?>">Ubah</a>
            <form method="post" action="<?= e(url("/admin/jurusan/{$j['id']}/hapus")) ?>"
                  onsubmit="return confirm('Hapus jurusan <?= e($j['kode']) ?>?')">
              <?= csrf_field() ?>
              <button class="btn btn-link p-0 text-danger text-decoration-none">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <form method="post" action="<?= e(url('/admin/jurusan')) ?>" class="panel" novalidate>
    <?= csrf_field() ?>
    <h2 class="h5 mb-3">Tambah jurusan</h2>
    <?php require __DIR__ . '/_form-jurusan.php'; ?>
    <button class="btn btn-primary mt-3">Tambah</button>
  </form>
</div>
