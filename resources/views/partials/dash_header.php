<?php
use Illuminate\Support\Facades\Auth;

/** @var \App\Models\User $user */
$user = Auth::user();

$labelRole = ['admin' => 'Administrator', 'user' => 'Kecamatan', 'pedagang' => 'Pedagang'][$user->role] ?? ucfirst($user->role);

$kata = preg_split('/\s+/', trim($user->name));
$inisial = mb_strtoupper(mb_substr($kata[0] ?? '', 0, 1) . (isset($kata[1]) ? mb_substr($kata[1], 0, 1) : mb_substr($kata[0] ?? '', 1, 1)));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="<?= csrf_token() ?>" />
    <title><?= e($title ?? 'Pendataan') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>" />
    <link rel="stylesheet" href="<?= asset('css/header.css') ?>" />
    <link rel="stylesheet" href="<?= asset('css/notif.css') ?>" />
    <?php foreach (($extraCss ?? []) as $css): ?>
        <link rel="stylesheet" href="<?= asset($css) ?>" />
    <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<header class="hd">
  <div class="hd-in">
    <div class="hd-brand">
      <img src="<?= asset('img/logo_karawang.png') ?>" alt="" onerror="this.style.display='none'">
      <div>
        <b>Disperindagkop &amp; UKM Kabupaten Karawang</b>
        <small>Jl. Jend. A. Yani No.10, Tanjungpura, Karawang Barat 41315</small>
      </div>
    </div>

    <button type="button" class="hd-burger" id="burger" aria-label="Menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

    <div class="hd-menu" id="admNav">
      <nav class="hd-nav">
        <?php if ($user->isAdmin()): ?>
          <a href="<?= route('admin.dashboard') ?>" class="<?= request()->routeIs('admin.dashboard') ? 'aktif' : '' ?>">Dashboard</a>
          <a href="<?= route('admin.data') ?>" class="<?= request()->routeIs('admin.data') ? 'aktif' : '' ?>">Data</a>
        <?php elseif ($user->role === 'pedagang'): ?>
          <a href="<?= route('pedagang.dashboard') ?>" class="<?= request()->routeIs('pedagang.dashboard') ? 'aktif' : '' ?>">Dashboard</a>
          <a href="<?= route('kontak') ?>" class="<?= request()->routeIs('kontak') ? 'aktif' : '' ?>">Kontak</a>
        <?php else: ?>
          <a href="<?= route('user.dashboard') ?>" class="<?= request()->routeIs('user.dashboard') ? 'aktif' : '' ?>">Dashboard</a>
          <a href="<?= route('kontak') ?>" class="<?= request()->routeIs('kontak') ? 'aktif' : '' ?>">Kontak</a>
        <?php endif; ?>
      </nav>
      
      <?php include resource_path('views/partials/notif.php'); ?>
      <a href="<?= route('kontak') ?>" class="hd-profil" aria-label="Profil">
        <span class="hd-avatar">
          <?php if (!empty($user->foto)): ?>
            <img src="<?= asset('uploads/profil/' . $user->foto) ?>" alt="">
          <?php else: ?>
            <?= e($inisial) ?>
          <?php endif; ?>
        </span>
        <span class="hd-nama">
          <b><?= e($user->name) ?></b>
          <small><?= e($labelRole) ?></small>
        </span>
      </a>

      <form method="POST" action="<?= route('logout') ?>" class="hd-logout">
        <?= csrf_field() ?>
        <button type="submit"><i data-feather="log-out"></i> Logout</button>
      </form>
    </div>
  </div>
</header>