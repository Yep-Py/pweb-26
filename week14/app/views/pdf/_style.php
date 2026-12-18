<style>
  /* Gaya bersama laporan PDF (Dompdf mendukung CSS 2.1 dan sebagian CSS3). */
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #14293d; }
  .kop { border-bottom: 2px solid #14293d; padding-bottom: 6px; margin-bottom: 10px; }
  .kop td { border: 0; padding: 0; vertical-align: middle; }
  .kop .sekolah { font-size: 15px; font-weight: bold; letter-spacing: .5px; }
  .kop .alamat { font-size: 8px; color: #4b6070; }
  .kop .logo { width: 38px; height: 27px; padding-top: 11px; border-radius: 19px; background: #0b6b5d; color: #fff;
               text-align: center; font-weight: bold; font-size: 13px; line-height: 15px; }
  h1 { font-size: 14px; margin: 4px 0 2px; text-align: center; }
  .sub { text-align: center; color: #4b6070; margin-bottom: 8px; }
  table.data { width: 100%; border-collapse: collapse; }
  table.data th { background: #dff1ec; color: #14293d; font-weight: bold; text-align: left; }
  table.data th, table.data td { border: 1px solid #9fb3bf; padding: 4px 5px; }
  table.data thead { display: table-header-group; }   /* judul kolom diulang di setiap halaman */
  table.data tr { page-break-inside: avoid; }
  table.data .angka { text-align: right; }
  table.data tfoot td { font-weight: bold; background: #f0f5f7; }
  .ringkas td { border: 0; padding: 1px 10px 1px 0; }
  .kosong { border: 1px dashed #9fb3bf; padding: 18px; text-align: center; color: #4b6070; margin: 10px 0; }
  .catatan { font-size: 8px; color: #4b6070; margin-top: 8px; }
  .pengesahan { width: 100%; margin-top: 20px; page-break-inside: avoid; }
  .pengesahan td { border: 0; vertical-align: top; }
  .minus { color: #b42318; font-weight: bold; }
</style>
