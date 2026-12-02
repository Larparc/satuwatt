<?php
/** Pengisian data member terdaftar (CUS-04) dan pendaftaran member baru (CUS-05). */
require_once __DIR__ . '/includes/bootstrap.php';

$c = cart();
if (!$c['jenis']) redirect('pesan.php');
if (!cart_summary()['items']) redirect('keranjang.php');

$mode = input('mode') === 'daftar' ? 'daftar' : 'masuk';
$error = null;
$nama = $telepon = '';

if (is_post()) {
    csrf_check();
    $nama = input('nama');
    if ($mode === 'masuk') {
        [$m, $error] = member_verify($nama, input('last4'));
        $status = 'terdaftar';
    } else {
        $telepon = input('telepon');
        [$m, $error] = member_register($nama, $telepon);
        $status = 'baru';
    }
    if (!$error) {
        $c['member'] = ['id' => (int)$m['id'], 'nama' => $m['nama'], 'status' => $status];
        $c['checkout'] = true;
        cart_save($c);
        flash('ok', $status === 'baru' ? 'Pendaftaran member berhasil.' : 'Member terverifikasi. Selamat datang, ' . $m['nama'] . '!');
        redirect('keranjang.php');
    }
}

html_head($mode === 'daftar' ? 'Daftar Member' : 'Data Member', 'kiosk');
kiosk_top();
?>
<main class="kiosk-main">
  <div class="page-title">
    <a class="btn btn-icon" href="<?= e(url('keranjang.php')) ?>" aria-label="Kembali"><?= icon('arrow-left') ?></a>
    <h1><?= $mode === 'daftar' ? 'Daftar Member Baru' : 'Sudah Punya Member' ?></h1>
  </div>
  <section class="glass card" style="max-width:560px;margin:0 auto">
    <?php if ($error): ?><div class="alert alert-error"><?= icon('circle-alert') ?><div><?= e($error) ?></div></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="field"><label for="nama"><?= $mode === 'daftar' ? 'Nama lengkap' : 'Nama (sesuai saat mendaftar)' ?></label>
        <input class="input" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required autofocus></div>
      <?php if ($mode === 'masuk'): ?>
        <div class="field"><label for="last4">4 digit terakhir nomor telepon</label>
          <input class="input" id="last4" name="last4" inputmode="numeric" pattern="\d{4}" maxlength="4" placeholder="••••" required>
          <span class="hint">Contoh: untuk 0812-3456-7890 isi <b>7890</b>.</span></div>
        <button class="btn btn-primary btn-lg btn-block"><?= icon('check') ?>Selesai</button>
      <?php else: ?>
        <div class="field"><label for="telepon">Nomor telepon aktif</label>
          <input class="input" id="telepon" name="telepon" inputmode="tel" maxlength="16" placeholder="08xxxxxxxxxx" value="<?= e($telepon) ?>" required>
          <span class="hint">Nomor ini dipakai sebagai data member dan tidak bisa didaftarkan dua kali.</span></div>
        <button class="btn btn-primary btn-lg btn-block"><?= icon('check') ?>Oke</button>
      <?php endif; ?>
    </form>
    <p class="center muted mt">
      <?php if ($mode === 'masuk'): ?>Belum punya member? <a href="?mode=daftar" style="color:var(--accent)">Daftar sekarang</a>
      <?php else: ?>Sudah punya member? <a href="?mode=masuk" style="color:var(--accent)">Masuk di sini</a><?php endif; ?>
    </p>
  </section>
</main>
<?php html_foot();
