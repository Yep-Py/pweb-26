<?php // Area pengesahan dan petugas pencetak. Butuh $petugas. ?>
<table class="pengesahan">
  <tr>
    <td width="60%" class="catatan">
      Dicetak oleh <?= e($petugas['nama']) ?> (<?= e(ROLE_LABEL[$petugas['role']]) ?>) melalui PPDB Online SMK Nusantara.<br>
      Laporan ini dibuat otomatis dari data aplikasi pada waktu pencetakan.
    </td>
    <td width="40%" style="text-align:center">
      Mengetahui,<br>Ketua Panitia PPDB<br><br><br><br>
      ( ______________________________ )
    </td>
  </tr>
</table>
