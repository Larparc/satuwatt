<?php
/**
 * Pemasangan database otomatis.
 *  - Dibuka otomatis jika database "satuwatt" belum ada.
 *  - Untuk mengulang dari nol: buka install.php lalu tekan "Pasang Ulang" (semua data dihapus).
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/seed.php';

function jalankan_instalasi(bool $reset): void
{
    $srv = db(false);
    if ($reset) $srv->exec('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
    $srv->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $srv->exec('USE `' . DB_NAME . '`');

    $sql = file_get_contents(ROOT_PATH . '/database/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $srv->exec($stmt);
}

$pesan = null; $error = null; $sudah = false;

try {
    $srv = db(false);
    $ada = $srv->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'")->fetchColumn();
    if ($ada) {
        $sudah = (bool)$srv->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'employees'")->fetchColumn();
        if ($sudah) $sudah = (int)db()->query('SELECT COUNT(*) FROM employees')->fetchColumn() > 0;
    }

    $reset = is_post() && ($_POST['aksi'] ?? '') === 'reset';
    if ($reset || !$sudah) {
        if ($reset) csrf_check();
        jalankan_instalasi($reset);
        seed_all();
        $pesan = $reset ? 'Database berhasil dipasang ulang dari nol.' : 'Database berhasil dipasang.';
        $sudah = true;
    }
} catch (Throwable $ex) {
    $error = $ex->getMessage();
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pemasangan — <?= e(APP_NAME) ?></title>
<link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
<script>document.documentElement.classList.add('js')</script>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/anim.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-card glass">
  <div class="brand-mark" style="width:84px;height:84px"><?= logo() ?></div>
  <h1>Pemasangan <?= e(APP_NAME) ?></h1>
  <?php if ($error): ?>
    <div class="alert alert-error"><?= icon('triangle-alert') ?><div><b>Gagal.</b> <?= e($error) ?><br>Pastikan MySQL di Laragon sudah <b>Start</b>, lalu cek <code>config.php</code>.</div></div>
  <?php else: ?>
    <?php if ($pesan): ?><div class="alert alert-ok"><?= icon('circle-check') ?><div><?= e($pesan) ?></div></div><?php endif; ?>
    <p class="muted">Database <code><?= e(DB_NAME) ?></code> sudah siap. Akun contoh:</p>
    <table class="tbl compact">
      <tr><th>Peran</th><th>Username</th><th>Password</th></tr>
      <tr><td>Admin Cafe</td><td><code>admin</code></td><td><code>admin123</code></td></tr>
      <tr><td>Kasir</td><td><code>kasir</code></td><td><code>kasir123</code></td></tr>
    </table>
    <div class="row gap wrap mt">
      <a class="btn btn-primary" href="<?= e(url('index.php')) ?>"><?= icon('sparkles') ?>Buka Halaman Beranda</a>
      <a class="btn" href="<?= e(url('pesan.php')) ?>"><?= icon('store') ?>Layar Customer</a>
      <a class="btn" href="<?= e(url('admin/login.php')) ?>"><?= icon('log-in') ?>Login Karyawan</a>
    </div>
    <details class="mt">
      <summary class="muted">Pasang ulang database (hapus semua data)</summary>
      <form method="post" class="mt" onsubmit="return confirm('Semua data akan dihapus dan dikembalikan ke data contoh. Lanjutkan?')">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="reset">
        <button class="btn btn-danger" type="submit"><?= icon('refresh-cw') ?>Pasang Ulang</button>
      </form>
    </details>
  <?php endif; ?>
</main>
<script src="<?= e(asset('js/fx.js')) ?>"></script>
</body>
</html>
