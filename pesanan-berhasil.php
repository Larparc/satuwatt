<?php
/** Konfirmasi: nomor pesanan + rincian (CUS-03 langkah 12). */
require_once __DIR__ . '/includes/bootstrap.php';

$id = (int)($_SESSION['last_order_id'] ?? 0);
$o = $id ? order_get($id) : null;
if (!$o) redirect('index.php');

// Customer membatalkan pesanannya sendiri (hanya selama belum dibayar)
if (is_post() && input('aksi') === 'batalkan') {
    csrf_check();
    if ($o['status'] !== 'menunggu_pembayaran') flash('error', 'Pesanan sudah diproses kasir. Hubungi kasir bila ingin membatalkan.');
    elseif ($err = order_cancel($id, null)) flash('error', $err);
    else flash('ok', 'Pesanan ' . $o['nomor'] . ' dibatalkan.');
    redirect('pesanan-berhasil.php');
}

html_head('Pesanan Diterima', 'kiosk');
kiosk_top(false);
?>
<main class="kiosk-main">
  <section class="glass success">
    <div class="tick"><div class="done-ring"><svg class="rg" viewBox="0 0 88 88"><circle class="rg-bg" cx="44" cy="44" r="38"/><circle class="rg-fg" cx="44" cy="44" r="38"/></svg><?= icon('check') ?><?php for ($k = 0; $k < 14; $k++): $a = $k / 14 * M_PI * 2; ?><span class="sp" style="--x:<?= round(cos($a) * 62) ?>px;--y:<?= round(sin($a) * 62) ?>px"></span><?php endfor; ?></div></div>
    <h1><?= $o['status'] === 'dibatalkan' ? 'Pesanan dibatalkan' : 'Pesanan Berhasil Disimpan!' ?></h1>
    <div class="muted">Nomor pesanan kamu</div>
    <div class="order-no"><?= e($o['nomor']) ?></div>
    <?= status_badge($o['status']) ?>

    <?php if ($o['status'] !== 'dibatalkan' && $o['metode'] === 'qris'): ?>
    <div class="qris-note big mt"><?= icon('qr-code') ?><div><b>Pembayaran QRIS — kode ada di kasir.</b><br>Kode QRIS <u>tidak ditampilkan di layar ini</u>. <b>Datang ke kasir</b>, sebutkan nomor <b><?= e($o['nomor']) ?></b> / nama <b><?= e($o['atas_nama']) ?></b>, lalu scan kode QRIS yang diberikan kasir.</div></div>
    <?php endif; ?>
    <?php if ($o['status'] !== 'dibatalkan'): ?>
    <div class="alert alert-info mt" style="text-align:left">
      <?= icon('hand-coins') ?>
      <div><b>Langkah selanjutnya:</b> menuju kasir dan sebutkan nama <b><?= e($o['atas_nama']) ?></b> untuk pembayaran <b><?= e(PAYMENT_METHODS[$o['metode']]) ?></b>.
      Minuman diambil sendiri di bar, makanan akan diantar ke mejamu.<?php if (!empty($o['email'])): ?><br>Kami kabari lewat email <b><?= e($o['email']) ?></b> saat pesanan diproses dan selesai.<?php endif; ?></div>
    </div>
    <?php endif; ?>

    <div class="box">
      <div class="sum-row"><span class="muted">Jenis</span><b><?= e(ORDER_TYPES[$o['jenis']]) ?></b></div>
      <div class="sum-row"><span class="muted">Member</span><b><?= e($o['member_nama'] ?? 'Tanpa member') ?></b></div>
      <?php foreach ($o['items'] as $it): ?>
        <div class="sum-row"><span><?= (int)$it['qty'] ?>× <?= e($it['nama_produk']) ?><?php if ($it['opsi_text']): ?><br><small class="muted"><?= e($it['opsi_text']) ?></small><?php endif; ?><?php if ($it['catatan']): ?><br><small style="color:var(--accent-soft)">“<?= e($it['catatan']) ?>”</small><?php endif; ?></span><b><?= e(rupiah($it['subtotal'])) ?></b></div>
      <?php endforeach; ?>
      <div class="sum-row total"><span>Total Tagihan</span><span><?= e(rupiah($o['total'])) ?></span></div>
    </div>

    <div class="row gap wrap" style="justify-content:center">
      <a class="btn btn-primary btn-lg" href="<?= e(url('reset.php')) ?>"><?= icon('store') ?>Selesai &amp; Pesan Lagi</a>
      <?php if ($o['status'] === 'menunggu_pembayaran'): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="batalkan">
          <button class="btn btn-lg btn-danger" data-danger data-confirm="Batalkan pesanan <?= e($o['nomor']) ?>? Pesanan tidak akan diproses." data-title="Batalkan pesanan" data-ok="Ya, batalkan"><?= icon('x-circle') ?>Batalkan Pesanan</button></form>
      <?php endif; ?>
    </div>
    <?php if (SUCCESS_AUTO_RESET_SECONDS > 0): ?><p class="hint mt" id="autoReset">Layar kembali ke awal otomatis dalam <b id="cd"><?= (int)SUCCESS_AUTO_RESET_SECONDS ?></b> detik. Nomor pesananmu tetap terlihat di bagian atas layar.</p>
    <?php else: ?><p class="hint mt">Nomor pesananmu tetap terlihat di bagian atas layar. Status di halaman ini ikut berubah otomatis.</p><?php endif; ?>
  </section>
</main>
<script>
(function(){
<?php if (SUCCESS_AUTO_RESET_SECONDS > 0): ?>
var n=<?= (int)SUCCESS_AUTO_RESET_SECONDS ?>,el=document.getElementById('cd');
setInterval(function(){n--;if(el)el.textContent=n;if(n<=0)location.href=<?= json_encode(url('reset.php')) ?>;},1000);
<?php endif; ?>
// status ikut berubah (diproses → selesai) tanpa menghilangkan nomor pesanan
var st=<?= json_encode($o['status']) ?>, api=<?= json_encode(url('api/status-pesanan.php')) ?>;
if (st !== 'selesai' && st !== 'dibatalkan') setInterval(function(){
  fetch(api,{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){ if(d && d.ok && d.status!==st) location.reload(); }).catch(function(){});
}, <?= (int)POLL_INTERVAL_MS ?>);
})();
</script>
<?php html_foot();
