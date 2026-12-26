<?php
/** @var \Illuminate\Support\ViewErrorBag $errors */
$title = 'Login';
$extraCss = ['css/auth.css'];
include resource_path('views/partials/auth_header.php');
?>
<header class="brand">
  <p class="brand-name">DISPERIDAG BAPOKTING</p>
  <p class="brand-desc">Sistem informasi Bahan Pokok dan Barang Penting</p>
</header>

<h1>Login</h1>

<?php if (session('status')): ?>
    <div class="alert success"><?= e(session('status')) ?></div>
<?php endif; ?>
<?php if ($errors->any()): ?>
    <div class="alert error"><?= e($errors->first()) ?></div>
<?php endif; ?>

<form method="POST" action="<?= route('login') ?>">
    <?= csrf_field() ?>
   <label>Email atau Username</label>
   <input type="text" name="login" value="<?= e(old('login')) ?>" required autofocus>

    <label>Password</label>
    <div class="pw-wrap">
        <input type="password" name="password" required>
        <button type="button" class="toggle-pw">Lihat</button>
    </div>

    <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
    <button type="submit">Masuk</button>
</form>

<p class="links">
    <a href="<?= route('password.request') ?>">Lupa password?</a> |
    <a href="<?= route('register') ?>">Daftar sebagai pedagang</a>
</p>
<?php include resource_path('views/partials/auth_footer.php'); ?>