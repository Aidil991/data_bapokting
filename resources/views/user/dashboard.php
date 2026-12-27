<?php
use Illuminate\Support\Facades\Auth;

/** @var \App\Models\User $user */
$user = Auth::user();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="<?= csrf_token() ?>" />
  <title>Dashboard User</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/userdash.css') ?>" />
  <link rel="stylesheet" href="<?= asset('css/notif.css') ?>" />
</head>
<body class="pb">
  <header class="pb-bar">
    <div class="pb-brand">
      <img src="<?= asset('img/logo_karawang.png') ?>" alt="" onerror="this.style.display='none'">
      <div>
        <b>Disperindagkop &amp; UKM Kabupaten Karawang</b>
        <small>Jl. Jend. A. Yani No.10, Tanjungpura, Karawang Barat 41315</small>
      </div>
    </div>
    <nav class="pb-nav">
      <!-- PEDAGANG: ganti route ke 'pedagang.dashboard' -->
      <a href="<?= route('user.dashboard') ?>" class="aktif">Beranda</a>
      <a href="<?= route('kontak') ?>">Kontak</a>
      <?php include resource_path('views/partials/notif.php'); ?>
      <a href="<?= route('kontak') ?>" class="pb-profil" aria-label="Profil">
        <?php if (!empty($user->foto)): ?>
          <img src="<?= asset('uploads/profil/' . $user->foto) ?>" alt="">
        <?php else: ?>&#9679;<?php endif; ?>
      </a>
    </nav>
  </header>

  <main class="pb-wrap">
    <section class="pb-banner">
      <div>
        <span class="pb-tag">INFORMASI HARGA HARIAN</span>
        <h1>Daftar Harga Rata-rata Komoditas Barang Pokok</h1>
        <p>Hasil rata-rata pasar pantauan di Kabupaten Karawang</p>
      </div>
      <div class="pb-filter">
        <div>
          <label for="pilihPasar">Pasar yang diamati</label>
          <select id="pilihPasar"></select>
        </div>
      </div>
    </section>

    <section class="pb-kepala">
      <div>
        <h2>Komoditas Barang Pokok</h2>
        <p>Harga dalam rupiah, dibandingkan dengan hari sebelumnya.</p>
      </div>
      <div class="pb-ket">
        Keterangan:
        <span class="pil naik">&#8599; Naik</span>
        <span class="pil stabil">&#8212; Stabil</span>
        <span class="pil turun">&#8600; Turun</span>
      </div>
    </section>

    <div class="pb-lokasi">
      <div class="pb-nama">
        <b id="namaPasar">-</b>
        <time id="tglAktif"></time>
      </div>
      <span id="alamatPasar"></span>
      <em id="infoKategori"></em>
    </div>

    <section class="pb-slider">
      <button type="button" class="pb-panah" id="gPrev" aria-label="Sebelumnya">&#10094;</button>
      <div class="pb-view" id="gView"><div class="pb-track" id="track"></div></div>
      <button type="button" class="pb-panah" id="gNext" aria-label="Berikutnya">&#10095;</button>
    </section>
    <div class="pb-dots" id="dots"></div>
  </main>

  <script>window.API = { semua: "<?= route('pengamatan.semua') ?>" };</script>
  <script src="<?= asset('js/userdash.js') ?>"></script>
</body>
</html>