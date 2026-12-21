<?php
/** @var \Illuminate\Support\ViewErrorBag $errors */
$title = 'Lupa Password';
$extraCss = ['css/auth.css'];
include resource_path('views/partials/auth_header.php');
?>
<header class="brand">
  <p class="brand-name">DISPERIDAG BAPOKTING</p>
  <p class="brand-desc">Sistem informasi Bahan Pokok dan Barang Penting</p>
</header>

<h1>Lupa Password</h1>

<?php if (session('status')): ?>
    <div class="alert success"><?= e(session('status')) ?></div>
<?php endif; ?>
<?php if ($errors->any()): ?>
    <div class="alert error"><?= e($errors->first()) ?></div>
<?php endif; ?>

<form method="POST" action="<?= route('password.email') ?>">
    <?= csrf_field() ?>
    <label>Email terdaftar</label>
    <input type="email" name="email" value="<?= e(old('email')) ?>" required>
    <button type="submit">Kirim Link Reset</button>
</form>
<p class="links"><a href="<?= route('login') ?>">Kembali ke login</a></p>
<?php include resource_path('views/partials/auth_footer.php'); ?>