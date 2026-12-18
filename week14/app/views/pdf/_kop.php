<?php // Kop sekolah. Butuh $judul dan $keterangan. ?>
<table class="kop" width="100%">
  <tr>
    <td width="46"><div class="logo">SN</div></td>
    <td>
      <div class="sekolah">SMK NUSANTARA</div>
      <div class="alamat">Panitia Penerimaan Peserta Didik Baru · <?= e(config('periode.nama')) ?></div>
    </td>
    <td style="text-align:right" class="alamat">Dicetak <?= e(tanggal_id(date('Y-m-d H:i:s'), true)) ?> WIB</td>
  </tr>
</table>
<h1><?= e($judul) ?></h1>
<div class="sub"><?= e($keterangan) ?></div>
