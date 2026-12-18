<?php $pratinjau = 50; // baris pratinjau di layar; PDF memuat semua baris ?>
<div class="card-page">
  <h1 class="mb-1">Laporan</h1>
  <p class="text-muted-2 mb-4">Pilih filter, periksa pratinjau, lalu buat PDF. Laporan memuat pendaftaran yang sudah dikirim.</p>

  <form method="get" action="<?= e(url('/admin/laporan')) ?>" class="panel row g-2 align-items-end mx-0 mb-4" novalidate>
    <div class="col-md-2">
      <label class="form-label" for="mulai">Dari tanggal</label>
      <input class="form-control<?= invalid($errors, 'mulai') ?>" type="date" id="mulai" name="mulai" value="<?= e($f['mulai']) ?>">
      <?= field_error($errors, 'mulai') ?>
    </div>
    <div class="col-md-2">
      <label class="form-label" for="sampai">Sampai tanggal</label>
      <input class="form-control<?= invalid($errors, 'sampai') ?>" type="date" id="sampai" name="sampai" value="<?= e($f['sampai']) ?>">
      <?= field_error($errors, 'sampai') ?>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="jurusan">Jurusan</label>
      <select class="form-select<?= invalid($errors, 'jurusan') ?>" id="jurusan" name="jurusan">
        <option value="">Semua jurusan</option>
        <?php foreach ($jurusan as $j): ?>
          <option value="<?= (int) $j['id'] ?>"<?= selected($f['jurusan'], $j['id']) ?>><?= e($j['kode'] . ' — ' . $j['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'jurusan') ?>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="status">Status</label>
      <select class="form-select<?= invalid($errors, 'status') ?>" id="status" name="status">
        <option value="">Semua status</option>
        <?php foreach (STATUS_LAPORAN as $s): ?>
          <option value="<?= e($s) ?>"<?= selected($f['status'], $s) ?>><?= e(STATUS_LABEL[$s]) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'status') ?>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Terapkan</button></div>
  </form>

  <?php if (!$errors): ?>
    <!-- Laporan 1 -->
    <section class="mb-5">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <h2 class="h5 mb-0">Laporan Data Seluruh Pendaftar <small class="text-muted-2 fw-normal">(A4 landscape)</small></h2>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="<?= e(url('/admin/laporan/pendaftar.pdf') . '?' . $query) ?>">Pratinjau PDF</a>
          <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/laporan/pendaftar.pdf') . '?' . $query . '&unduh=1') ?>">Unduh PDF</a>
        </div>
      </div>
      <p class="small text-muted-2 mb-2">
        <?= $ringkasan['total'] ?> pendaftar ·
        <?php foreach (STATUS_LAPORAN as $s): ?><?= e(STATUS_LABEL[$s]) ?> <?= $ringkasan['status'][$s] ?> · <?php endforeach; ?>
        Laki-laki <?= $ringkasan['L'] ?> · Perempuan <?= $ringkasan['P'] ?>
        <?= $ringkasan['jk_kosong'] ? ' · jenis kelamin belum diisi ' . $ringkasan['jk_kosong'] : '' ?>
      </p>
      <?php if (!$rows): ?>
        <div class="panel text-center text-muted-2">Tidak ada data pada filter yang dipilih.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-ppdb table-striped table-sm mb-1">
            <thead><tr><th>No</th><th>Nomor</th><th>Nama</th><th>NISN</th><th>Asal sekolah</th><th>JK</th><th>Jurusan</th><th>Tgl. kirim</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($rows, 0, $pratinjau) as $i => $r): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td class="text-nowrap"><?= e($r['nomor']) ?></td>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['nisn'] ?? '—') ?></td>
                <td><?= e($r['asal_sekolah'] ?? '—') ?></td>
                <td><?= e($r['jenis_kelamin'] ?? '—') ?></td>
                <td><?= e($r['jurusan_kode'] ?? '—') ?></td>
                <td class="text-nowrap"><?= e(date('d-m-Y H:i', strtotime($r['submitted_at']))) ?></td>
                <td><?= status_badge($r['status']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if (count($rows) > $pratinjau): ?>
          <p class="small text-muted-2">Pratinjau menampilkan <?= $pratinjau ?> baris pertama; PDF memuat semua <?= count($rows) ?> baris.</p>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <!-- Laporan 2 -->
    <section>
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <h2 class="h5 mb-0">Laporan Rekap Pendaftar per Jurusan <small class="text-muted-2 fw-normal">(A4 portrait, filter periode)</small></h2>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="<?= e(url('/admin/laporan/rekap-jurusan.pdf') . '?' . $query) ?>">Pratinjau PDF</a>
          <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/laporan/rekap-jurusan.pdf') . '?' . $query . '&unduh=1') ?>">Unduh PDF</a>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-ppdb table-striped table-sm mb-1">
          <thead><tr><th>Jurusan</th><th>Kuota</th><th>Pendaftar</th><th>Terverifikasi</th><th>Dalam seleksi</th><th>Diterima</th><th>Ditolak</th><th>Sisa kuota</th><th>Pendaftar/kuota</th></tr></thead>
          <tbody>
          <?php foreach ($rekap as $r): ?>
            <tr>
              <td><strong><?= e($r['kode']) ?></strong> <?= e($r['nama']) ?></td>
              <td><?= $r['kuota'] ?></td><td><?= $r['pendaftar'] ?></td><td><?= $r['terverifikasi'] ?></td>
              <td><?= $r['dalam_seleksi'] ?></td><td><?= $r['diterima'] ?></td><td><?= $r['ditolak'] ?></td>
              <td class="<?= $r['sisa'] < 0 ? 'text-danger fw-bold' : '' ?>"><?= $r['sisa'] ?></td>
              <td><?= $r['persen'] === null ? '—' : e(number_format($r['persen'], 1, ',', '.')) . '%' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="fw-bold">
              <td>Total</td><td><?= $totalRekap['kuota'] ?></td><td><?= $totalRekap['pendaftar'] ?></td><td><?= $totalRekap['terverifikasi'] ?></td>
              <td><?= $totalRekap['dalam_seleksi'] ?></td><td><?= $totalRekap['diterima'] ?></td><td><?= $totalRekap['ditolak'] ?></td>
              <td><?= $totalRekap['sisa'] ?></td>
              <td><?= $totalRekap['persen'] === null ? '—' : e(number_format($totalRekap['persen'], 1, ',', '.')) . '%' ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <p class="small text-muted-2">Diterima dan ditolak terisi setelah tahap seleksi dan pengumuman dibuat; sampai saat itu semua pendaftar dihitung "dalam seleksi".</p>
    </section>
  <?php endif; ?>
</div>
