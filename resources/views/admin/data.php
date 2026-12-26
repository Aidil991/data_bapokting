<?php
$title = 'Data Barang';
$extraCss = ['css/admindata.css'];
$extraJs  = ['js/scriptdata.js'];
include resource_path('views/partials/dash_header.php');
?>
<script>
  window.API = {
    list:       "<?= route('barang.index') ?>",
    semua:      "<?= route('pengamatan.semua') ?>",
    store:      "<?= route('admin.barang.store') ?>",
    base:       "<?= url('admin/barang') ?>",
    pengamatan: "<?= route('admin.pengamatan.store') ?>",
    pbase:      "<?= url('admin/pengamatan') ?>",
    impor: "<?= route('admin.impor') ?>"
  };
</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>


<div class="adm">
  <section class="adm-stats">
    <div class="st naik"><span>NAIK</span><b id="sNaik">0</b></div>
    <div class="st stabil"><span>STABIL</span><b id="sStabil">0</b></div>
    <div class="st turun"><span>TURUN</span><b id="sTurun">0</b></div>
  </section>

  <section class="adm-blok noprint">
    <button type="button" class="btn-kotak" id="btnPengBaru">Isi Pengamatan</button>

    <div class="adm-filter">
      <div class="fp-box">
        <label for="fTahun">Tahun</label>
        <select id="fTahun"></select>
      </div>
      <div class="fp-box">
        <label for="fBulan">Bulan</label>
        <select id="fBulan"></select>
      </div>
      <div class="fp-box">
        <label for="fTanggal">Tanggal (pasar)</label>
        <select id="fTanggal"></select>
      </div>
      <div class="fp-box">
        <label for="fKategoriFilter">Kategori barang</label>
        <select id="fKategoriFilter"></select>
      </div>
    </div>
    <!-- dipakai script, tidak ditampilkan -->
    <select id="pilihPengamatan" class="adm-pilih" hidden></select>
    <p class="adm-info" id="infoPengamatan"></p>

    <div class="adm-baris">
      <button type="button" class="btn-kotak" id="btnIsi">Isi Tabel</button>
      <button type="button" class="ghost" id="btnImpor">Impor Excel</button>
<input type="file" id="fileImpor" accept=".xlsx,.xls,.csv" hidden>
      <button type="button" class="ghost" id="btnEditPeng">Edit pengamatan</button>
      <button type="button" class="ghost danger" id="btnHapusPengamatan">Hapus pengamatan ini</button>
    </div>
    <div class="status" id="status" role="status"></div>
  </section>

  <section class="adm-tools noprint">
    <div class="adm-cari">
      <i data-feather="search"></i>
      <input id="cari" type="search" placeholder="Cari Barang" aria-label="Cari" />
    </div>
    <select id="urut" aria-label="Urutkan">
      <option value="kategori">Urutkan : kategori</option>
      <option value="nama">Urutkan : nama</option>
      <option value="hari">Urutkan : harga sekarang</option>
      <option value="persen">Urutkan : perubahan terbesar</option>
    </select>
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
          <th class="noprint">Opsi</th>
        </tr>
      </thead>
      <tbody id="isi"></tbody>
    </table>
  </div>

  <div class="adm-baris noprint">
    <button type="button" class="ghost" id="btnCetak">Cetak</button>
    <button type="button" class="ghost" id="btnCsv">Unduh CSV</button>
    <button type="button" class="ghost danger" id="btnHapusSemua">Hapus semua barang</button>
    <span class="adm-jml">Jumlah barang: <b id="sJenis">0</b></span>
  </div>
</div>

<!-- Popup: isi barang -->
<div class="modal" id="modalBarang" hidden>
  <div class="modal-box">
    <button type="button" class="modal-x" data-tutup="modalBarang" aria-label="Tutup">&times;</button>
    <h2 id="judulBarang">Isi Tabel</h2>
    <label for="fKat">Kategori</label>
    <input id="fKat" placeholder="mis. Beras" />
    <label for="fNama">Nama Barang</label>
    <input id="fNama" placeholder="mis. Premium" />
    <label for="fSat">Satuan</label>
    <input id="fSat" placeholder="mis. Rp/Kg" />
    <label for="fKem">Harga Kemarin (Rp)</label>
    <input id="fKem" inputmode="numeric" placeholder="0" />
    <label for="fHari">Harga Sekarang (Rp)</label>
    <input id="fHari" inputmode="numeric" placeholder="0" />
    <label for="fStatus">Status harga</label>
    <select id="fStatus">
      <option value="">Otomatis (dari harga)</option>
      <option value="naik">Naik</option>
      <option value="stabil">Stabil</option>
      <option value="turun">Turun</option>
    </select>
    <label for="fKet">Keterangan</label>
    <input id="fKet" placeholder="mis. 1 L" />
    <label for="fGambar">Visual / foto barang (opsional, maks 2 MB)</label>
    <input id="fGambar" type="file" accept="image/*" />
    <div class="modal-aksi">
      <button type="button" id="btnTambah">Tambah barang</button>
      <button type="button" class="ghost" id="btnBatal">Tutup</button>
    </div>
  </div>
</div>

<!-- Popup: isi pengamatan -->
<div class="modal" id="modalPeng" hidden>
  <div class="modal-box">
    <button type="button" class="modal-x" data-tutup="modalPeng" aria-label="Tutup">&times;</button>
    <h2 id="judulPeng">Isi Pengamatan</h2>
    <label for="tanggal">Tanggal Pengamatan</label>
    <input type="date" id="tanggal" />
    <label for="pasar">Nama Pasar</label>
    <input id="pasar" placeholder="Pasar Jatiwangi" />
    <label for="alamat">Alamat</label>
    <input id="alamat" placeholder="Jl. Raya Cikampek - Cilamaya" />
    <div class="modal-aksi">
      <button type="button" id="btnPengamatan">Simpan pengamatan</button>
      <button type="button" class="ghost" id="btnPengBatal">Batal</button>
    </div>
  </div>
</div>
<div class="modal" id="modalImpor" hidden>
  <div class="modal-box">
    <button type="button" class="modal-x" data-tutup="modalImpor" aria-label="Tutup">&times;</button>
    <h2>Impor Data Excel</h2>
    <label for="imPasar">Nama Pasar</label>
    <input id="imPasar" />
    <label for="imAlamat">Alamat</label>
    <input id="imAlamat" placeholder="Jl. ..." />
    <label>Bulan dan Tahun</label>
    <input id="imBulan" disabled />
    <p id="imInfo" style="margin:14px 0 0;font-size:14px;color:#475569"></p>
    <div class="modal-aksi">
      <button type="button" id="btnImporSimpan">Simpan ke tabel</button>
      <button type="button" class="ghost" id="btnImporBatal">Batal</button>
    </div>
  </div>
</div>
<?php include resource_path('views/partials/dash_footer.php'); ?>