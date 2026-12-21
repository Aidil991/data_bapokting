<?php
/** @var \Illuminate\Support\ViewErrorBag $errors */
$title = 'Register';
$extraCss = ['css/auth.css'];
include resource_path('views/partials/auth_header.php');
?>
<header class="brand">
  <p class="brand-name">DISPERIDAG BAPOKTING</p>
  <p class="brand-desc">Sistem informasi Bahan Pokok dan Barang Penting</p>
</header>

<h1>Daftar Akun</h1>

<?php if ($errors->any()): ?>
    <div class="alert error">
        <?php foreach ($errors->all() as $pesan): ?>
            <div><?= e($pesan) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="<?= route('register') ?>">
    <?= csrf_field() ?>
    <label>Nama</label>
    <input type="text" name="name" value="<?= e(old('name')) ?>" required>

    <label>Email</label>
    <input type="email" name="email" value="<?= e(old('email')) ?>" required>

    <label>Password</label>
    <div class="pw-wrap">
        <input type="password" name="password" minlength="8" required>
        <button type="button" class="toggle-pw">Lihat</button>
    </div>

    <label>Konfirmasi Password</label>
    <input type="password" name="password_confirmation" required>

    <button type="submit">Daftar</button>
</form>
<p class="links">Sudah punya akun? <a href="<?= route('login') ?>">Login</a></p>
<?php include resource_path('views/partials/auth_footer.php'); ?>