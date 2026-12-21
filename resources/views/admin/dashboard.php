<?php
$title = 'Dashboard Admin';
$extraCss = ['css/admindata.css'];
$extraJs  = ['js/scriptdashboard.js'];
include resource_path('views/partials/dash_header.php');
?>
<script>
  window.API = { list: "<?= route('barang.index') ?>" };
</script>

<div class="adm">
  <section class="adm-stats">
    <div class="st naik"><b id="sNaik">0</b></div>
    <div class="st stabil"><b id="sStabil">0</b></div>
    <div class="st turun"><b id="sTurun">0</b></div>
  </section>

  <section class="adm-blok">
    <label for="pilihPengamatan" class="adm-label">Pasar Yang Diamati</label>
    <select id="pilihPengamatan" class="adm-pilih"></select>
    <p class="adm-info" id="infoPengamatan"></p>
  </section>

  <div class="adm-wrap">
    <table class="adm-tabel">
      <thead>
        <tr>
          <th>NO</th>
          <th>Barang</th>
          <th>Kategori</th>
          <th>Harga Kemarin</th>
          <th>Harga Sekarang</th>
          <th>Perubahan (Rp)</th>
          <th>Perubahan (%)</th>
          <th>Status</th>
          <th>Keterangan</th>
          <th>Visual</th>
        </tr>
      </thead>
      <tbody id="isi"></tbody>
    </table>
  </div>
</div>
<?php include resource_path('views/partials/dash_footer.php'); ?>