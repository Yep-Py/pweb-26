<div class="card-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h1 class="mb-1"><?= e($p['nama']) ?></h1>
      <p class="text-muted-2 mb-0">
        <?= e($p['nomor'] ?? 'Belum dikirim') ?> · <?= e($p['jurusan_nama'] ?? 'Jurusan belum dipilih') ?> · <?= status_badge($p['status']) ?>
      </p>
    </div>
    <?php if (boleh(current_user(), 'pendaftar.ubah')): ?>
      <a class="btn btn-outline-primary" href="<?= e(url("/admin/pendaftar/{$p['id']}/edit")) ?>">Ubah data</a>
    <?php endif; ?>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="panel h-100">
        <h2 class="h6 mb-3">Data calon siswa</h2>
        <dl class="data row mb-0">
          <dt class="col-5">NISN</dt><dd class="col-7"><?= e($p['nisn'] ?? '—') ?></dd>
          <dt class="col-5">Tanggal lahir</dt><dd class="col-7"><?= e(tanggal_id($p['tanggal_lahir'])) ?></dd>
          <dt class="col-5">Jenis kelamin</dt><dd class="col-7"><?= e(JENIS_KELAMIN[$p['jenis_kelamin'] ?? ''] ?? '—') ?></dd>
          <dt class="col-5">Alamat</dt><dd class="col-7"><?= e($p['alamat'] ?? '—') ?></dd>
          <dt class="col-5">Asal sekolah</dt><dd class="col-7"><?= e($p['asal_sekolah'] ?? '—') ?></dd>
          <dt class="col-5">Orang tua/wali</dt><dd class="col-7"><?= e($p['nama_wali'] ?? '—') ?></dd>
          <dt class="col-5">Telepon wali</dt><dd class="col-7"><?= e($p['telepon_wali'] ?? '—') ?></dd>
          <dt class="col-5">Email akun</dt><dd class="col-7"><?= e($p['email']) ?></dd>
        </dl>
      </div>
    </div>
    <div class="col-md-6">
      <div class="panel h-100">
        <h2 class="h6 mb-3">Riwayat</h2>
        <dl class="data row mb-0">
          <dt class="col-5">Akun dibuat</dt><dd class="col-7"><?= e(tanggal_id($p['created_at'], true)) ?></dd>
          <dt class="col-5">Dikirim</dt><dd class="col-7"><?= e(tanggal_id($p['submitted_at'], true)) ?></dd>
          <dt class="col-5">Diperiksa</dt>
          <dd class="col-7"><?= e(tanggal_id($p['reviewed_at'], true)) ?><?= $p['reviewer_nama'] ? ' oleh ' . e($p['reviewer_nama']) : '' ?></dd>
          <dt class="col-5">Catatan terakhir</dt><dd class="col-7"><?= e($p['catatan'] ?? '—') ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <section id="berkas" class="mb-4">
    <h2 class="h5 mb-3">Daftar berkas</h2>
    <div class="row g-3">
      <?php foreach (BERKAS_LABEL as $jenis => $label): ?>
        <?php $d = $dokumen[$jenis] ?? null; ?>
        <div class="col-lg-4">
          <div class="panel h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
              <strong><?= e($label) ?></strong>
              <?= $d ? dokumen_badge($d['status']) : '<span class="badge-status badge-draf">Belum diunggah</span>' ?>
            </div>
            <?php if ($d): ?>
              <a class="berkas-preview mb-2" href="<?= e(url('/berkas/' . $d['id'])) ?>" target="_blank" rel="noopener">
                <?php if (str_starts_with($d['mime_type'], 'image/')): ?>
                  <img src="<?= e(url('/berkas/' . $d['id'])) ?>" alt="<?= e($label) ?>">
                <?php else: ?>
                  <span>PDF · buka di tab baru</span>
                <?php endif; ?>
              </a>
              <div class="small text-muted-2 mb-2">
                <?= e(format_ukuran((int) $d['ukuran_byte'])) ?> · <?= e(tanggal_id($d['uploaded_at'], true)) ?>
              </div>
              <?php if ($d['catatan']): ?>
                <div class="small mb-2"><strong>Catatan:</strong> <?= e($d['catatan']) ?></div>
              <?php endif; ?>
              <?php if ($p['status'] === 'diajukan' && boleh(current_user(), 'pendaftar.verifikasi')): ?>
                <form method="post" action="<?= e(url("/admin/pendaftar/{$p['id']}/berkas/{$d['id']}")) ?>" class="mt-auto">
                  <?= csrf_field() ?>
                  <input class="form-control form-control-sm mb-2<?= invalid($errors, 'berkas_' . $d['id']) ?>" name="catatan" maxlength="500"
                         placeholder="Catatan (wajib bila perlu perbaikan)" value="<?= e($old['catatan_' . $d['id']] ?? '') ?>">
                  <?= field_error($errors, 'berkas_' . $d['id']) ?>
                  <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-primary" name="keputusan" value="sesuai">Sesuai</button>
                    <button class="btn btn-sm btn-outline-primary" name="keputusan" value="perlu_perbaikan">Perlu perbaikan</button>
                  </div>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <p class="small text-muted-2 mb-0">Calon siswa belum mengunggah berkas ini.</p>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($p['status'] === 'diajukan' && !boleh(current_user(), 'pendaftar.verifikasi')): ?>
    <div class="panel text-muted-2">Menunggu pemeriksaan oleh verifikator. Peran Anda hanya dapat melihat data.</div>
  <?php elseif ($p['status'] === 'diajukan'): ?>
    <form method="post" action="<?= e(url("/admin/pendaftar/{$p['id']}/verifikasi")) ?>" class="panel">
      <?= csrf_field() ?>
      <h2 class="h5 mb-3">Verifikasi</h2>
      <?php if ($kurang): ?>
        <div class="alert alert-warning py-2">Kolom kosong: <?= e(implode(', ', $kurang)) ?>.</div>
      <?php endif; ?>
      <label class="form-label" for="catatan">Catatan untuk calon siswa</label>
      <textarea class="form-control<?= invalid($errors, 'catatan') ?>" id="catatan" name="catatan" rows="2" maxlength="500"
                placeholder="Wajib diisi bila meminta perbaikan"><?= e($old['catatan'] ?? '') ?></textarea>
      <?= field_error($errors, 'catatan') ?>
      <div class="d-flex justify-content-between mt-3">
        <button class="btn btn-outline-primary" name="keputusan" value="perbaikan">Minta Perbaikan</button>
        <button class="btn btn-primary" name="keputusan" value="verifikasi" <?= $berkasKurang ? 'disabled' : '' ?>>Verifikasi</button>
      </div>
      <?php if ($berkasKurang): ?>
        <p class="small text-muted-2 text-end mt-2 mb-0">Verifikasi aktif setelah semua berkas ditandai Sesuai. Belum: <?= e(implode(', ', $berkasKurang)) ?>.</p>
      <?php endif; ?>
    </form>
  <?php elseif ($p['status'] === 'draf'): ?>
    <div class="panel text-muted-2">Calon siswa belum mengirim pendaftaran.</div>
  <?php elseif ($p['status'] === 'perlu_perbaikan'): ?>
    <div class="panel text-muted-2">Menunggu calon siswa memperbaiki data dan mengirim ulang.</div>
  <?php endif; ?>

  <a class="btn-link-teal d-inline-block mt-3" href="<?= e(url('/admin/pendaftar')) ?>">← Kembali ke daftar pendaftar</a>
</div>
