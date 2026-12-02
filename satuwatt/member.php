<?php
/** Pengisian data member terdaftar (CUS-04) dan pendaftaran member baru (CUS-05). */
require_once __DIR__ . '/includes/bootstrap.php';

$c = cart();
if (!$c['jenis']) redirect('pesan.php');
if (!cart_summary()['items']) redirect('keranjang.php');

$mode = input('mode') === 'daftar' ? 'daftar' : 'masuk';
$error = null;
$nama = $telepon = $kode = '';

if (is_post()) {
    csrf_check();
    $nama = input('nama');
    if ($mode === 'masuk') {
        $kode = input('kode');
        [$m, $error] = member_verify($nama, $kode);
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
      <?php if ($mode === 'masuk'): ?>
        <div class="field"><label for="kode">Nomor HP / 4 angka belakang</label>
          <input class="input" id="kode" name="kode" inputmode="numeric" maxlength="16" placeholder="08xxxxxxxxxx atau 7890" value="<?= e($kode ?? '') ?>" required autofocus autocomplete="off">
          <span class="hint">Pakai <b>nomor HP lengkap</b>, atau cukup <b>4 angka belakang</b> (contoh: 0812-3456-<b>7890</b> → isi 7890).</span></div>
        <div class="field"><label for="nama">Nama <em class="muted">(wajib jika hanya 4 angka belakang)</em></label>
          <input class="input" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" placeholder="Nama saat mendaftar member"></div>
        <button class="btn btn-primary btn-lg btn-block"><?= icon('check') ?>Selesai</button>
      <?php else: ?>
        <div class="field"><label for="nama">Nama lengkap</label>
          <input class="input" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required autofocus></div>
        <div class="field"><label for="telepon">Nomor telepon aktif</label>
          <input class="input" id="telepon" name="telepon" inputmode="tel" maxlength="16" placeholder="08xxxxxxxxxx" value="<?= e($telepon) ?>" required>
          <span class="hint">Nomor ini dipakai sebagai data member dan tidak bisa didaftarkan dua kali.</span></div>
        <button class="btn btn-primary btn-lg btn-block"><?= icon('check') ?>Oke</button>
      <?php endif; ?>
    </form>
    <p class="center muted mt">
      <?php if ($mode === 'masuk'): ?>Belum punya member? <a href="keranjang.php" style="color:var(--accent)">Kembali ke pilihan member</a>
      <?php else: ?>Sudah punya member? <a href="?mode=masuk" style="color:var(--accent)">Pakai nomor HP</a><?php endif; ?>
    </p>
  </section>
</main>
<?php html_foot();
