<?php
/** Beranda (layar awal kiosk Customer): pilih jenis pesanan Dine-in / Take-away (CUS-01 langkah 2–3). */
require_once __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    csrf_check();
    $j = input('jenis');
    if (isset(ORDER_TYPES[$j])) {
        $c = cart(); $c['jenis'] = $j; cart_save($c);
        redirect('menu.php');
    }
    flash('error', 'Pilih salah satu: Dine-in atau Take-away.');
}

html_head('Beranda', 'kiosk');
?>
<?php kiosk_top(false, true); ?>
<main class="welcome">
  <div class="welcome-inner">
    <div class="welcome-logo" data-mouse-parallax>
      <span class="ring r1"></span><span class="ring r2"></span>
      <img class="logo" data-depth="10" src="<?= e(asset('img/logo.png')) ?>" alt="Logo SatuWATT" width="512" height="512">
    </div>
    <h1 class="reveal" style="--i:1">Selamat datang di <span class="grad-text"><?= e(APP_NAME) ?></span></h1>
    <p class="reveal" style="--i:2">Pesan sendiri dari layar ini — pilih cara menikmati pesananmu.</p>
    <form method="post" class="type-grid">
      <?= csrf_field() ?>
      <button class="type-card glass reveal" style="--i:3" name="jenis" value="dine-in">
        <span class="big"><?= icon('utensils') ?></span>
        <h2>Dine-in</h2><span class="sub">Makan &amp; minum di tempat</span>
      </button>
      <button class="type-card glass reveal" style="--i:4" name="jenis" value="take-away">
        <span class="big"><?= icon('shopping-bag') ?></span>
        <h2>Take-away</h2><span class="sub">Dibawa pulang</span>
      </button>
    </form>
    <div class="jam reveal" style="--i:5"><?= icon('clock') ?> <?= e(JAM_OPERASIONAL) ?></div>
    <a class="staff-link reveal" style="--i:6" href="<?= e(url('admin/login.php')) ?>"><?= icon('log-in') ?>Login Karyawan</a>
  </div>
</main>
<style>.type-card{font:inherit;color:inherit;background:var(--glass)}
.staff-link{display:inline-flex;align-items:center;gap:.4rem;margin-top:1.1rem;font-size:.85rem;color:var(--muted,#9aa3c7);opacity:.7;text-decoration:none;padding:.35rem .8rem;border-radius:999px;border:1px solid rgba(255,255,255,.12)}
.staff-link:hover{opacity:1;color:#fff;border-color:rgba(255,255,255,.35)}</style>
<?php html_foot();
