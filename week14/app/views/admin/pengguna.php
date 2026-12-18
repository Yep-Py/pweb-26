<div class="card-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
    <h1 class="mb-0">Manajemen pengguna</h1>
    <a class="btn btn-primary" href="<?= e(url('/admin/pengguna/tambah')) ?>">Tambah pengguna</a>
  </div>
  <p class="text-muted-2 mb-4">Kelola akun petugas dan calon siswa berdasarkan role.</p>

  <div class="row g-3 mb-4">
    <?php foreach (ROLE_LABEL as $r => $label): ?>
      <div class="col-6 col-lg-3">
        <a class="stat d-block text-decoration-none text-reset" href="<?= e(url('/admin/pengguna?role=' . $r)) ?>">
          <div class="angka"><?= (int) $perRole[$r] ?></div><?= e($label) ?> aktif
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <form method="get" action="<?= e(url('/admin/pengguna')) ?>" class="row g-2 align-items-end mb-3">
    <div class="col-md-5">
      <label class="form-label" for="q">Pencarian</label>
      <input class="form-control" id="q" name="q" placeholder="Nama, email, atau ID" value="<?= e($filter['q']) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label" for="role">Role</label>
      <select class="form-select" id="role" name="role">
        <option value="">Semua role</option>
        <?php foreach (ROLE_LABEL as $r => $label): ?>
          <option value="<?= e($r) ?>"<?= selected($filter['role'], $r) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status">
        <option value="">Semua</option>
        <option value="aktif"<?= selected($filter['status'], 'aktif') ?>>Aktif</option>
        <option value="nonaktif"<?= selected($filter['status'], 'nonaktif') ?>>Nonaktif</option>
      </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Terapkan</button></div>
  </form>

  <div class="table-responsive">
    <table class="table table-ppdb table-striped table-hover mb-2">
      <thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $sendiri = (int) $r['id'] === (int) $saya['id']; ?>
        <tr class="<?= $r['is_active'] ? '' : 'baris-nonaktif' ?>">
          <td><?= (int) $r['id'] ?></td>
          <td><?= e($r['nama']) ?><?= $sendiri ? ' <small class="text-muted-2">(Anda)</small>' : '' ?></td>
          <td><?= e($r['email']) ?></td>
          <td><?= role_badge($r['role']) ?></td>
          <td><?= $r['is_active'] ? 'Aktif' : '<span class="text-danger">Nonaktif</span>' ?></td>
          <td class="text-nowrap"><?= e(tanggal_id($r['created_at'])) ?></td>
          <td>
            <div class="d-flex gap-3 align-items-center">
              <a class="btn-link-teal" href="<?= e(url("/admin/pengguna/{$r['id']}/edit")) ?>">Edit</a>
              <?php if (!$sendiri): ?>
                <form method="post" action="<?= e(url("/admin/pengguna/{$r['id']}/status")) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aktif" value="<?= $r['is_active'] ? '0' : '1' ?>">
                  <button class="btn btn-link p-0 text-decoration-none btn-link-teal"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
                <?php if ($r['jumlah_pendaftaran'] > 0): ?>
                  <span class="small text-muted-2 text-nowrap" title="Akun dengan riwayat pendaftaran tidak dapat dihapus permanen; nonaktifkan sebagai gantinya.">Ada riwayat</span>
                <?php else: ?>
                <form method="post" action="<?= e(url("/admin/pengguna/{$r['id']}/hapus")) ?>"
                      onsubmit="return confirm(<?= e(json_encode('Hapus permanen akun ' . $r['email'] . '?', JSON_UNESCAPED_UNICODE)) ?>)">
                  <?= csrf_field() ?>
                  <button class="btn btn-link p-0 text-danger text-decoration-none">Hapus</button>
                </form>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="text-center text-muted-2 py-4">Tidak ada pengguna yang cocok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4">
    <small class="text-muted-2"><?= $total ?> pengguna</small>
    <?php if ($jumlahHalaman > 1): ?>
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for ($i = 1; $i <= $jumlahHalaman; $i++): ?>
          <li class="page-item<?= $i === $halaman ? ' active' : '' ?>">
            <a class="page-link" href="<?= e(url('/admin/pengguna') . '?' . http_build_query($filter + ['hal' => $i])) ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
      </ul></nav>
    <?php endif; ?>
  </div>

  <details class="panel">
    <summary class="fw-bold">Security matrix (hak akses per role)</summary>
    <div class="table-responsive mt-3">
      <table class="table table-sm mb-0 matrix">
        <thead><tr><th>Izin</th><?php foreach (ROLE_LABEL as $label): ?><th class="text-center"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach (IZIN as $izin => $roles): ?>
          <tr>
            <td><?= e(IZIN_LABEL[$izin]) ?></td>
            <?php foreach (array_keys(ROLE_LABEL) as $r): ?>
              <td class="text-center"><?= in_array($r, $roles, true) ? '<span class="text-success fw-bold">✓</span>' : '<span class="text-muted-2">—</span>' ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="small text-muted-2 mt-2 mb-0">Diperiksa di server untuk setiap halaman dan aksi (<code>app/rbac.php</code>).</p>
  </details>
</div>
