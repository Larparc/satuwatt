<?php
/** Login Karyawan (KAR-01). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (emp()) redirect('admin/dashboard.php');
$error = null;

if (is_post()) {
    csrf_check();
    if (emp_login(input('username'), (string)($_POST['password'] ?? ''))) {
        flash('ok', 'Login berhasil. Selamat bekerja, ' . emp()['nama'] . '!');
        redirect('admin/dashboard.php');
    }
    $error = 'Login gagal. Username atau password salah, atau akun tidak aktif.';
}

html_head('Login Karyawan', 'auth-body');
?>
<header class="chrome chrome-top"><div class="chrome-in"><?= chrome_brand('Panel Karyawan', url('index.php')) ?><div class="grow"></div><a class="btn btn-sm" href="<?= e(url('index.php')) ?>"><?= icon('arrow-left') ?><span class="hide-sm">Layar Customer</span></a></div></header>
<main class="auth-card glass">
  <div class="brand-mark" style="width:84px;height:84px"><?= logo() ?></div>
  <h1>Login Karyawan</h1>
  <p class="muted">Masuk ke aplikasi operasional <?= e(APP_NAME) ?>.</p>
  <?php if ($error): ?><div class="alert alert-error"><?= icon('circle-alert') ?><div><?= e($error) ?></div></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="field"><label for="username">Username</label>
      <input class="input" id="username" name="username" required autofocus value="<?= e(input('username')) ?>"></div>
    <div class="field"><label for="password">Password</label>
      <input class="input" id="password" name="password" type="password" required></div>
    <button class="btn btn-primary btn-lg btn-block"><?= icon('log-in') ?>Login</button>
  </form>
</main>
<?php html_foot();
