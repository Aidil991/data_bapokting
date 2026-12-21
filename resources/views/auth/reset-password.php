<?php
/** @var \Illuminate\Support\ViewErrorBag $errors */
/** @var string $token */
/** @var string|null $email */
$title = 'Reset Password';
include resource_path('views/partials/auth_header.php');
?>
<h1>Reset Password</h1>

<?php if ($errors->any()): ?>
    <div class="alert error"><?= e($errors->first()) ?></div>
<?php endif; ?>

<form method="POST" action="<?= route('password.update') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <label>Email</label>
    <input type="email" name="email" value="<?= e(old('email', $email)) ?>" required>

    <label>Password Baru</label>
    <div class="pw-wrap">
        <input type="password" name="password" minlength="8" required>
        <button type="button" class="toggle-pw">Lihat</button>
    </div>

    <label>Konfirmasi Password</label>
    <input type="password" name="password_confirmation" required>

    <button type="submit">Simpan Password</button>
</form>
<?php include resource_path('views/partials/auth_footer.php'); ?>