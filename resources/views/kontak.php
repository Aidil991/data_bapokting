<?php
use Illuminate\Support\Facades\Auth;

/** @var \App\Models\User $user */
$user = Auth::user();
/** @var \Illuminate\Support\ViewErrorBag $errors */

$title = 'Profil Akun';
$extraCss = ['css/profil.css'];
$extraJs  = ['js/profil.js'];
$labelRole = ['admin' => 'Administrator', 'user' => 'Kecamatan', 'pedagang' => 'Pedagang'][$user->role] ?? ucfirst($user->role);
include resource_path('views/partials/dash_header.php');
?>
<main class="pf">
  <h1>Profil Akun</h1>
  <p class="pf-sub">Kelola informasi akun dan keamanan login Anda.</p>

  <?php if (session('status')): ?>
    <div class="pf-alert ok"><?= e(session('status')) ?></div>
  <?php endif; ?>
  <?php if ($errors->any()): ?>
    <div class="pf-alert err">
      <?php foreach ($errors->all() as $pesan): ?><div><?= e($pesan) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="pf-grid">
    <!-- Kartu kiri -->
    <aside class="pf-kiri">
      <form method="POST" action="<?= route('profil.foto') ?>" enctype="multipart/form-data" id="formFoto">
        <?= csrf_field() ?>
        <div class="pf-foto">
          <div class="pf-avatar">
            <?php if ($user->foto): ?>
              <img src="<?= asset('uploads/profil/' . $user->foto) ?>" alt="Foto profil">
            <?php else: ?>
              <i data-feather="user"></i>
            <?php endif; ?>
          </div>
          <label class="pf-kamera" for="inputFoto" title="Ganti foto"><i data-feather="camera"></i></label>
        </div>
        <input type="file" id="inputFoto" name="foto" accept="image/png,image/jpeg,image/webp" hidden>
      </form>

      <h2><?= e($user->name) ?></h2>
      <p class="pf-email"><?= e($user->email) ?></p>
      <span class="pf-role"><i data-feather="shield"></i> <?= e($labelRole) ?></span>

      <dl class="pf-info">
        <div><dt><i data-feather="clock"></i> Login terakhir</dt>
          <dd><?= e(isset($user->last_login_at) && $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->translatedFormat('d M Y, H.i') : '-') ?></dd></div>
        <div><dt><i data-feather="briefcase"></i> Unit kerja</dt>
          <dd><?= e($labelRole) ?></dd></div>
      </dl>
    </aside>

    <!-- Kartu kanan -->
    <section class="pf-kanan">
      <div class="pf-kepala">
        <h2>Informasi Akun</h2>
        <p>Pastikan data di bawah ini selalu terbaru.</p>
      </div>

      <form method="POST" action="<?= route('profil.update') ?>" id="formProfil">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="pf-badan">
          <label for="pfNama">Nama lengkap</label>
          <div class="pf-input"><i data-feather="user"></i>
            <input type="text" name="name" id="pfNama" value="<?= e(old('name', $user->name)) ?>" required disabled></div>

          <label for="pfEmail">Email</label>
          <div class="pf-input"><i data-feather="mail"></i>
            <input type="email" name="email" id="pfEmail" value="<?= e(old('email', $user->email)) ?>" required disabled></div>

          <label for="pfPass">Password</label>
          <div class="pf-input"><i data-feather="lock"></i>
            <input type="password" name="password" id="pfPass" value="" placeholder="&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;" autocomplete="new-password" disabled>
            <button type="button" class="pf-mata" id="btnMata" aria-label="Lihat password"><i data-feather="eye"></i></button></div>

          <div id="blokPass2" hidden>
            <label for="pfPass2">Ulangi password baru</label>
            <div class="pf-input"><i data-feather="lock"></i>
              <input type="password" name="password_confirmation" id="pfPass2" autocomplete="new-password" disabled></div>
            <p class="pf-catatan">Kosongkan kolom password bila tidak ingin menggantinya (minimal 8 karakter).</p>
          </div>
        </div>

        <div class="pf-kaki">
          <button type="button" class="pf-btn" id="btnBatal" hidden>Batal</button>
          <button type="button" class="pf-btn pf-logout-btn" id="btnLogoutKartu"><i data-feather="log-out"></i> Logout</button>
          <button type="button" class="pf-btn hijau" id="btnEdit"><i data-feather="edit-2"></i> Edit Profil</button>
          <button type="submit" class="pf-btn hijau" id="btnSimpan" hidden><i data-feather="check"></i> Simpan</button>
        </div>
      </form>

      <form method="POST" action="<?= route('logout') ?>" id="formLogout" hidden><?= csrf_field() ?></form>
    </section>
  </div>
</main>
<?php include resource_path('views/partials/dash_footer.php'); ?>