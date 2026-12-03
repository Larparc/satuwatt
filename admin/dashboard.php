<?php
/** Dashboard operasional (FR-KAR-01 → halaman utama). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('dashboard');

$today = date('Y-m-d');
$adalahKasir = can('pesanan');

if ($adalahKasir) {
    // ---------- Dashboard Kasir: ringkasan pesanan ----------
    $cnt = fn(string $st) => (int)q_val('SELECT COUNT(*) FROM orders WHERE status = ? AND dihapus = 0', [$st]);
    $menunggu = $cnt('menunggu_pembayaran');
    $diproses = $cnt('diproses');
    $selesaiHariIni = (int)q_val('SELECT COUNT(*) FROM orders WHERE status = "selesai" AND dihapus = 0 AND DATE(selesai_at) = ?', [$today]);
    $batalHariIni   = (int)q_val('SELECT COUNT(*) FROM orders WHERE status = "dibatalkan" AND dihapus = 0 AND DATE(created_at) = ?', [$today]);
    $terbaru = q_all('SELECT * FROM orders WHERE dihapus = 0 ORDER BY id DESC LIMIT 8');
} else {
    // ---------- Dashboard Admin: ringkasan penjualan & data master ----------
    $omzet = (int)q_val('SELECT COALESCE(SUM(total),0) FROM orders WHERE dibayar_at IS NOT NULL AND status <> "dibatalkan" AND DATE(dibayar_at) = ?', [$today]);
    $trx   = (int)q_val('SELECT COUNT(*) FROM orders WHERE dibayar_at IS NOT NULL AND status <> "dibatalkan" AND DATE(dibayar_at) = ?', [$today]);
    $menuAktif = (int)q_val('SELECT COUNT(*) FROM products WHERE dihapus = 0');
    $habis = (int)q_val('SELECT COUNT(*) FROM products WHERE tersedia = 0 AND dihapus = 0');
    $karyawanAktif = (int)q_val('SELECT COUNT(*) FROM employees WHERE aktif = 1');
    $terbaru = q_all('SELECT * FROM orders WHERE dibayar_at IS NOT NULL AND status <> "dibatalkan" ORDER BY dibayar_at DESC LIMIT 8');
}

admin_top('dashboard', 'Dashboard', 'layout-dashboard');
if ($adalahKasir): ?>
<div class="stats">
  <a class="stat glass accent" href="<?= e(url('admin/pesanan.php?status=menunggu_pembayaran')) ?>"><div class="lbl"><?= icon('hourglass') ?>Menunggu pembayaran</div><div class="val"><?= $menunggu ?></div><div class="sub">perlu dikonfirmasi kasir</div></a>
  <a class="stat glass" href="<?= e(url('admin/pesanan.php?status=diproses')) ?>"><div class="lbl"><?= icon('chef-hat') ?>Sedang diproses</div><div class="val"><?= $diproses ?></div><div class="sub">sedang dibuat / diantar</div></a>
  <a class="stat glass" href="<?= e(url('admin/pesanan.php?status=selesai')) ?>"><div class="lbl"><?= icon('circle-check') ?>Selesai hari ini</div><div class="val"><?= $selesaiHariIni ?></div><div class="sub"><?= e(tgl($today, 'd M Y')) ?></div></a>
  <a class="stat glass" href="<?= e(url('admin/riwayat.php?status=dibatalkan')) ?>"><div class="lbl"><?= icon('x-circle') ?>Dibatalkan hari ini</div><div class="val"><?= $batalHariIni ?></div><div class="sub">lihat di riwayat</div></a>
</div>

<section class="glass panel">
  <h2><?= icon('receipt') ?>Pesanan terbaru</h2>
  <?php if (!$terbaru): ?><div class="empty"><?= icon('clipboard-list') ?><div>Belum ada pesanan.</div></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>No. Pesanan</th><th>Atas Nama</th><th>Jenis</th><th>Bayar</th><th class="num">Total</th><th>Status</th><th>Waktu</th></tr></thead>
    <tbody>
    <?php foreach ($terbaru as $o): ?>
      <tr onclick="location.href='<?= e(url('admin/pesanan.php?id=' . $o['id'])) ?>'" style="cursor:pointer">
        <td><b><?= e($o['nomor']) ?></b></td><td><?= e($o['atas_nama']) ?></td><td><?= e(ORDER_TYPES[$o['jenis']]) ?></td>
        <td><?= e(PAYMENT_METHODS[$o['metode']]) ?></td><td class="num"><?= e(rupiah($o['total'])) ?></td>
        <td><?= status_badge($o['status']) ?></td><td class="muted"><?= e(tgl($o['created_at'], 'd M, H:i')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>
<?php else: ?>
<div class="stats">
  <a class="stat glass accent" href="<?= e(url('admin/laporan.php')) ?>"><div class="lbl"><?= icon('banknote') ?>Penjualan hari ini</div><div class="val" style="font-size:1.5rem"><?= e(rupiah($omzet)) ?></div><div class="sub"><?= $trx ?> transaksi terkonfirmasi</div></a>
  <a class="stat glass" href="<?= e(url('admin/menu.php')) ?>"><div class="lbl"><?= icon('coffee') ?>Menu aktif</div><div class="val"><?= $menuAktif ?></div><div class="sub"><?= $habis ?> ditandai habis</div></a>
  <a class="stat glass" href="<?= e(url('admin/karyawan.php')) ?>"><div class="lbl"><?= icon('users') ?>Karyawan aktif</div><div class="val"><?= $karyawanAktif ?></div><div class="sub">akun yang bisa login</div></a>
  <a class="stat glass" href="<?= e(url('admin/variasi.php')) ?>"><div class="lbl"><?= icon('sliders-horizontal') ?>Variasi produk</div><div class="val"><?= (int)q_val('SELECT COUNT(*) FROM option_groups') ?></div><div class="sub">grup pilihan (ukuran, es, topping…)</div></a>
</div>

<?php if ($habis): ?>
<div class="alert alert-info"><?= icon('triangle-alert') ?><div><?= $habis ?> produk ditandai <b>tidak tersedia</b>. <a href="<?= e(url('admin/menu.php')) ?>" style="text-decoration:underline">Periksa Data Menu</a></div></div>
<?php endif; ?>

<section class="glass panel">
  <h2><?= icon('receipt') ?>Transaksi terbaru</h2>
  <?php if (!$terbaru): ?><div class="empty"><?= icon('receipt') ?><div>Belum ada transaksi terkonfirmasi.</div></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>No. Pesanan</th><th>Atas Nama</th><th>Bayar</th><th class="num">Total</th><th>Waktu bayar</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($terbaru as $o): ?>
      <tr class="trx-row" data-trx="<?= (int)$o['id'] ?>" tabindex="0" title="Lihat detail" style="cursor:pointer"><td><b><?= e($o['nomor']) ?></b></td><td><?= e($o['atas_nama']) ?></td><td><?= e(PAYMENT_METHODS[$o['metode']]) ?></td>
        <td class="num"><?= e(rupiah($o['total'])) ?></td><td class="muted"><?= e(tgl($o['dibayar_at'], 'd M, H:i')) ?></td>
        <td class="actions"><button type="button" class="btn btn-sm btn-icon" data-trx-btn="<?= (int)$o['id'] ?>" title="Lihat detail" aria-label="Lihat detail"><?= icon('eye') ?></button></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php if (!$adalahKasir): ?>
<div class="modal-back" id="trxModal"><div class="modal glass">
  <h2><?= icon('receipt') ?> Detail Transaksi</h2>
  <div id="trxBody" class="trx-body"><div class="muted">Memuat…</div></div>
  <div class="modal-actions"><button class="btn" data-close>Tutup</button></div>
</div></div>
<script>
(function () {
  const url = <?= json_encode(url('admin/transaksi-detail.php')) ?>, body = document.getElementById('trxBody');
  async function buka(id) {
    body.innerHTML = '<div class="muted">Memuat…</div>'; SW.open('trxModal');
    try { const r = await fetch(url + '?id=' + encodeURIComponent(id), { credentials: 'same-origin' }); body.innerHTML = await r.text(); }
    catch (_) { body.innerHTML = '<div class="alert alert-info">Detail tidak bisa dimuat. Coba lagi.</div>'; }
  }
  document.addEventListener('click', e => { const r = e.target.closest('[data-trx]'); if (r) buka(r.dataset.trx); });
  document.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-trx]')) buka(e.target.dataset.trx); });
})();
</script>
<?php endif; ?>
<?php admin_bottom();
