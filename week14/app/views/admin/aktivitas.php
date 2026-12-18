<div class="card-page">
  <h1 class="mb-1">Riwayat aktivitas</h1>
  <p class="text-muted-2 mb-4">Catatan tindakan petugas: masuk, kelola pengguna, jurusan, pemeriksaan berkas, dan verifikasi.</p>

  <div class="table-responsive">
    <table class="table table-ppdb table-striped mb-2">
      <thead><tr><th>Waktu</th><th>Petugas</th><th>Aktivitas</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="text-nowrap"><?= e(tanggal_id($r['created_at'], true)) ?></td>
          <td>
            <?php if ($r['email']): ?>
              <?= e($r['nama']) ?> <?= role_badge($r['role']) ?>
            <?php else: ?>
              <span class="text-muted-2">Akun sudah dihapus</span>
            <?php endif; ?>
          </td>
          <td><?= e($r['aktivitas']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="3" class="text-center text-muted-2 py-4">Belum ada aktivitas.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-between align-items-center">
    <small class="text-muted-2"><?= $total ?> aktivitas</small>
    <?php if ($jumlahHalaman > 1): ?>
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for ($i = 1; $i <= $jumlahHalaman; $i++): ?>
          <li class="page-item<?= $i === $halaman ? ' active' : '' ?>">
            <a class="page-link" href="<?= e(url('/admin/aktivitas?hal=' . $i)) ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
      </ul></nav>
    <?php endif; ?>
  </div>
</div>
