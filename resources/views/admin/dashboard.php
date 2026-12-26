<?php
$title = 'Dashboard Admin';
$extraCss = ['css/admindata.css'];
$extraJs  = ['js/scriptdashboard.js'];
include resource_path('views/partials/dash_header.php');
?>
<script>
  window.API = { list: "<?= route('barang.index') ?>" };
</script>

<style>
  .flt-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
  .flt-item { border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 14px; }
  .flt-item .adm-pilih { width: 100%; }
  @media (max-width: 900px) { .flt-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 560px) { .flt-grid { grid-template-columns: 1fr; } }
</style>

<div class="adm">
  <section class="adm-stats">
    <div class="st naik"><b id="sNaik">0</b></div>
    <div class="st stabil"><b id="sStabil">0</b></div>
    <div class="st turun"><b id="sTurun">0</b></div>
  </section>

  <section class="adm-blok">
    <div class="flt-grid">
      <div class="flt-item">
        <label for="fTahun" class="adm-label">Tahun</label>
        <select id="fTahun" class="adm-pilih"></select>
      </div>
      <div class="flt-item">
        <label for="fBulan" class="adm-label">Bulan</label>
        <select id="fBulan" class="adm-pilih"></select>
      </div>
      <div class="flt-item">
        <label for="fTanggal" class="adm-label">Tanggal (pasar)</label>
        <select id="fTanggal" class="adm-pilih"></select>
      </div>
      <div class="flt-item">
        <label for="fKategori" class="adm-label">Kategori barang</label>
        <select id="fKategori" class="adm-pilih">
          <option value="">Semua kategori</option>
        </select>
      </div>
    </div>

    <!-- Dropdown asli: disembunyikan, tetap dipakai scriptdashboard.js -->
    <select id="pilihPengamatan" hidden style="display:none"></select>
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

<script>
(function () {
  const $ = id => document.getElementById(id);
  const asli = $('pilihPengamatan');
  const tahun = $('fTahun'), bulan = $('fBulan'), tanggal = $('fTanggal');
  const kategori = $('fKategori'), isi = $('isi');
  const NAMA_BULAN = ['Januari','Februari','Maret','April','Mei','Juni',
                      'Juli','Agustus','September','Oktober','November','Desember'];

  // Baca teks opsi, contoh: "Pasar Baru Karawang (2024-01-31)"
  function daftar() {
    return Array.from(asli.options).map(o => {
      const m = o.text.match(/^(.*?)\s*\((\d{4})-(\d{2})-(\d{2})/);
      return m && { value: o.value, pasar: m[1], y: m[2], m: m[3], d: m[4] };
    }).filter(Boolean);
  }

  function isiPilihan(el, pasangan, terpilih) {
    el.innerHTML = '';
    pasangan.forEach(([value, teks]) => el.add(new Option(teks, value)));
    if (pasangan.some(p => p[0] === terpilih)) el.value = terpilih;
  }

  function susun(y, m, v) {
    const data = daftar();
    const thn = [...new Set(data.map(x => x.y))].sort();
    isiPilihan(tahun, thn.map(t => [t, t]), y);
    const diTahun = data.filter(x => x.y === tahun.value);
    const bln = [...new Set(diTahun.map(x => x.m))].sort();
    isiPilihan(bulan, bln.map(b => [b, NAMA_BULAN[b - 1]]), m);
    const diBulan = diTahun.filter(x => x.m === bulan.value);
    isiPilihan(tanggal, diBulan.map(x => [x.value, Number(x.d) + ' - ' + x.pasar]), v);
  }

  function ikutiAsli() {
    const x = daftar().find(i => i.value === asli.value);
    if (x) susun(x.y, x.m, x.value);
  }

  function muatPengamatan() {
    if (!tanggal.value) return;
    asli.value = tanggal.value;
    asli.dispatchEvent(new Event('change', { bubbles: true }));
  }

  tahun.onchange = () => { susun(tahun.value, bulan.value); muatPengamatan(); };
  bulan.onchange = () => { susun(tahun.value, bulan.value); muatPengamatan(); };
  tanggal.onchange = muatPengamatan;
  asli.addEventListener('change', ikutiAsli);
  new MutationObserver(ikutiAsli).observe(asli, { childList: true, subtree: true });

  // Filter kategori (kolom ke-3 tabel)
  function saring() {
    let no = 0;
    Array.from(isi.rows).forEach(r => {
      if (r.cells.length < 3) return;
      const cocok = !kategori.value || r.cells[2].textContent.trim() === kategori.value;
      r.style.display = cocok ? '' : 'none';
      if (cocok) r.cells[0].textContent = ++no;
    });
  }

  function susunKategori() {
    const lama = kategori.value;
    const list = [...new Set(Array.from(isi.rows)
      .filter(r => r.cells.length > 2)
      .map(r => r.cells[2].textContent.trim()))].sort();
    isiPilihan(kategori, [['', 'Semua kategori'], ...list.map(k => [k, k])], lama);
    saring();
  }

  kategori.onchange = saring;
  new MutationObserver(susunKategori).observe(isi, { childList: true });
})();
</script>
<?php include resource_path('views/partials/dash_footer.php'); ?>
