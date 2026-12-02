<?php
/** Dashboard operasional (FR-KAR-01 → halaman utama). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('dashboard');

$today = date('Y-m-d');
$cnt = fn(string $st) => (int)q_val('SELECT COUNT(*) FROM orders WHERE status = ?', [$st]);
$menunggu = $cnt('menunggu_pembayaran');
$diproses = $cnt('diproses');
$selesaiHariIni = (int)q_val('SELECT COUNT(*) FROM orders WHERE status = "selesai" AND DATE(selesai_at) = ?', [$today]);
$omzet = (int)q_val('SELECT COALESCE(SUM(total),0) FROM orders WHERE dibayar_at IS NOT NULL AND DATE(dibayar_at) = ?', [$today]);
$trx   = (int)q_val('SELECT COUNT(*) FROM orders WHERE dibayar_at IS NOT NULL AND DATE(dibayar_at) = ?', [$today]);
$habis = (int)q_val('SELECT COUNT(*) FROM products WHERE tersedia = 0 AND dihapus = 0');
$terbaru = q_all('SELECT * FROM orders ORDER BY id DESC LIMIT 8');

admin_top('dashboard', 'Dashboard', 'layout-dashboard');
?>
<div class="stats">
  <a class="stat glass accent" href="<?= e(url('admin/pesanan.php?status=menunggu_pembayaran')) ?>"><div class="lbl"><?= icon('hourglass') ?>Menunggu pembayaran</div><div class="val"><?= $menunggu ?></div><div class="sub">perlu dikonfirmasi kasir</div></a>
  <a class="stat glass" href="<?= e(url('admin/pesanan.php?status=diproses')) ?>"><div class="lbl"><?= icon('chef-hat') ?>Sedang diproses</div><div class="val"><?= $diproses ?></div><div class="sub">sedang dibuat / diantar</div></a>
  <div class="stat glass"><div class="lbl"><?= icon('circle-check') ?>Selesai hari ini</div><div class="val"><?= $selesaiHariIni ?></div><div class="sub"><?= e(tgl($today, 'd M Y')) ?></div></div>
  <div class="stat glass"><div class="lbl"><?= icon('banknote') ?>Penjualan hari ini</div><div class="val" style="font-size:1.5rem"><?= e(rupiah($omzet)) ?></div><div class="sub"><?= $trx ?> transaksi terkonfirmasi</div></div>
</div>

<?php if ($habis && can('menu')): ?>
<div class="alert alert-info"><?= icon('triangle-alert') ?><div><?= $habis ?> produk ditandai <b>tidak tersedia</b>. <a href="<?= e(url('admin/menu.php')) ?>" style="text-decoration:underline">Periksa Data Menu</a></div></div>
<?php endif; ?>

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
<?php admin_bottom();
