<div class="card-page">
  <h1 class="mb-1">Daftar pendaftar</h1>
  <p class="text-muted-2 mb-3">Pilih pendaftaran untuk memeriksa data dan berkas.</p>

  <form method="get" action="<?= e(url('/admin/pendaftar')) ?>" class="row g-2 align-items-end mb-3">
    <div class="col-md-5">
      <label class="form-label" for="q">Pencarian</label>
      <input class="form-control" id="q" name="q" placeholder="Nama, NISN, atau nomor pendaftaran" value="<?= e($filter['q']) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label" for="jurusan">Jurusan</label>
      <select class="form-select" id="jurusan" name="jurusan">
        <option value="">Semua jurusan</option>
        <?php foreach ($jurusan as $j): ?>
          <option value="<?= (int) $j['id'] ?>"<?= selected($filter['jurusan'], $j['id']) ?>><?= e($j['kode']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status">
        <option value="">Semua status</option>
        <?php foreach (STATUS_LABEL as $k => $label): ?>
          <option value="<?= e($k) ?>"<?= selected($filter['status'], $k) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Terapkan</button></div>
  </form>

  <div class="table-responsive">
    <table class="table table-ppdb table-striped table-hover mb-2">
      <thead><tr><th>Nomor</th><th>Nama</th><th>NISN</th><th>Jurusan</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['nomor'] ?? '—') ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['nisn'] ?? '—') ?></td>
          <td><?= e($r['jurusan_kode'] ?? '—') ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td><a class="btn-link-teal" href="<?= e(url('/admin/pendaftar/' . $r['id'])) ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="text-center text-muted-2 py-4">Tidak ada pendaftaran yang cocok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-between align-items-center">
    <small class="text-muted-2"><?= $total ?> pendaftaran</small>
    <?php if ($jumlahHalaman > 1): ?>
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for ($i = 1; $i <= $jumlahHalaman; $i++): ?>
          <li class="page-item<?= $i === $halaman ? ' active' : '' ?>">
            <a class="page-link" href="<?= e(url('/admin/pendaftar') . '?' . http_build_query($filter + ['hal' => $i])) ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
      </ul></nav>
    <?php endif; ?>
  </div>
</div>
