<?php
/**
 * Laporan penjualan harian / mingguan / bulanan (KAR-06 → FR-KAR-06, NFR-KAR-05).
 * Hanya menghitung transaksi yang SUDAH dikonfirmasi pembayarannya (dibayar_at terisi).
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('laporan');

// ---------- Periode ----------
$jenis = in_array(input('jenis'), ['harian', 'mingguan', 'bulanan'], true) ? input('jenis') : 'harian';
$tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('tanggal')) && strtotime(input('tanggal')) ? input('tanggal') : date('Y-m-d');
$bulan   = preg_match('/^\d{4}-\d{2}$/', input('bulan')) && strtotime(input('bulan') . '-01') ? input('bulan') : date('Y-m');

if ($jenis === 'harian') {
    $mulai = strtotime($tanggal);
    $akhir = strtotime('+1 day', $mulai);
    $label = tgl(date('Y-m-d', $mulai), 'd M Y');
} elseif ($jenis === 'mingguan') {
    $mulai = strtotime('monday this week', strtotime($tanggal . ' 12:00'));
    $akhir = strtotime('+7 days', $mulai);
    $label = tgl(date('Y-m-d', $mulai), 'd M') . ' – ' . tgl(date('Y-m-d', $akhir - 86400), 'd M Y');
} else {
    $mulai = strtotime($bulan . '-01');
    $akhir = strtotime('+1 month', $mulai);
    $label = tgl(date('Y-m-d', $mulai), 'M Y');
}
$p = [date('Y-m-d H:i:s', $mulai), date('Y-m-d H:i:s', $akhir)];

// ---------- Data ----------
$ring = q_one('SELECT COUNT(*) AS trx, COALESCE(SUM(total),0) AS omzet FROM orders WHERE dibayar_at >= ? AND dibayar_at < ?', $p);
$terjual = (int)q_val('SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.dibayar_at >= ? AND o.dibayar_at < ?', $p);
$rata = $ring['trx'] ? (int)round($ring['omzet'] / $ring['trx']) : 0;

$perMetode = [];
foreach (q_all('SELECT metode, COUNT(*) n, SUM(total) t FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? GROUP BY metode', $p) as $r) $perMetode[$r['metode']] = $r;

$produk = q_all('SELECT oi.nama_produk, SUM(oi.qty) AS qty, SUM(oi.subtotal) AS omzet
                 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE o.dibayar_at >= ? AND o.dibayar_at < ? GROUP BY oi.nama_produk ORDER BY qty DESC, omzet DESC', $p);

$transaksi = q_all('SELECT o.*, m.nama AS member_nama FROM orders o LEFT JOIN members m ON m.id = o.member_id
                    WHERE o.dibayar_at >= ? AND o.dibayar_at < ? ORDER BY o.dibayar_at DESC LIMIT 1000', $p);

// ---------- Ekspor CSV ----------
if (input('ekspor') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-satuwatt-' . $jenis . '-' . date('Ymd', $mulai) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
    fputcsv($out, ['No. Pesanan', 'Waktu Bayar', 'Atas Nama', 'Jenis', 'Member', 'Metode', 'Total', 'Status']);
    foreach ($transaksi as $t) {
        fputcsv($out, [$t['nomor'], $t['dibayar_at'], $t['atas_nama'], ORDER_TYPES[$t['jenis']], $t['member_nama'] ?? '-', PAYMENT_METHODS[$t['metode']], $t['total'], ORDER_STATUS[$t['status']]]);
    }
    exit;
}

// ---------- Grafik: per jam (harian) atau per hari (mingguan/bulanan) ----------
$bars = [];
if ($jenis === 'harian') {
    $map = array_column(q_all('SELECT HOUR(dibayar_at) h, SUM(total) t FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? GROUP BY h', $p), 't', 'h');
    for ($h = 7; $h <= 23; $h++) $bars[] = [sprintf('%02d.00', $h), (int)($map[$h] ?? 0)];
} else {
    $map = array_column(q_all('SELECT DATE(dibayar_at) d, SUM(total) t FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? GROUP BY d', $p), 't', 'd');
    for ($t = $mulai; $t < $akhir; $t = strtotime('+1 day', $t)) $bars[] = [date('j', $t), (int)($map[date('Y-m-d', $t)] ?? 0), tgl(date('Y-m-d', $t), 'd M')];
}
$maks = max(1, ...array_column($bars, 1));

admin_top('laporan', 'Laporan Penjualan', 'chart-column',
    '<button type="button" class="btn no-print" onclick="window.print()">' . icon('receipt') . 'Cetak</button>'
  . '<a class="btn no-print" href="?' . e(http_build_query(['jenis' => $jenis, 'tanggal' => $tanggal, 'bulan' => $bulan, 'ekspor' => 'csv'])) . '">' . icon('arrow-right') . 'Ekspor CSV</a>');
?>
<section class="glass panel no-print">
  <form method="get" class="row gap wrap" id="periodeForm">
    <div class="tabs" style="margin:0">
      <?php foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $k => $lbl): ?>
        <label class="tab <?= $jenis === $k ? 'active' : '' ?>" style="cursor:pointer"><input type="radio" name="jenis" value="<?= $k ?>" <?= $jenis === $k ? 'checked' : '' ?> style="display:none"><?= $lbl ?></label>
      <?php endforeach; ?>
    </div>
    <input class="input" type="date" name="tanggal" id="inTanggal" value="<?= e($tanggal) ?>" style="max-width:190px" max="<?= date('Y-m-d') ?>">
    <input class="input" type="month" name="bulan" id="inBulan" value="<?= e($bulan) ?>" style="max-width:190px" max="<?= date('Y-m') ?>">
    <button class="btn btn-primary"><?= icon('search') ?>Tampilkan Laporan</button>
  </form>
  <span class="hint" id="periodeHint"></span>
</section>

<div class="row between wrap" style="margin-bottom:.8rem"><h2 style="margin:0">Periode: <?= e($label) ?> <small class="muted">(<?= e(ucfirst($jenis)) ?>)</small></h2></div>

<div class="stats">
  <div class="stat glass accent"><div class="lbl"><?= icon('banknote') ?>Total pendapatan</div><div class="val" style="font-size:1.5rem"><?= e(rupiah($ring['omzet'])) ?></div><div class="sub">dari pembayaran terkonfirmasi</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('receipt') ?>Jumlah transaksi</div><div class="val"><?= (int)$ring['trx'] ?></div><div class="sub">rata-rata <?= e(rupiah($rata)) ?> / transaksi</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('package') ?>Produk terjual</div><div class="val"><?= $terjual ?></div><div class="sub"><?= count($produk) ?> jenis produk</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('wallet') ?>Tunai / QRIS</div><div class="val" style="font-size:1.35rem"><?= (int)($perMetode['tunai']['n'] ?? 0) ?> / <?= (int)($perMetode['qris']['n'] ?? 0) ?></div><div class="sub"><?= e(rupiah($perMetode['tunai']['t'] ?? 0)) ?> / <?= e(rupiah($perMetode['qris']['t'] ?? 0)) ?></div></div>
</div>

<section class="glass panel">
  <h2><?= icon('chart-column') ?>Pendapatan <?= $jenis === 'harian' ? 'per jam' : 'per hari' ?></h2>
  <?php if (!$ring['trx']): ?>
    <div class="empty"><?= icon('chart-column') ?><div>Belum ada transaksi terkonfirmasi pada periode ini.</div></div>
  <?php else: ?>
    <div class="bars">
      <?php foreach ($bars as $b): ?>
        <div class="bar" data-tip="<?= e(($b[2] ?? $b[0]) . ' • ' . rupiah($b[1])) ?>"><i style="height:<?= max(1, round($b[1] / $maks * 100)) ?>%"></i></div>
      <?php endforeach; ?>
    </div>
    <div class="bars-x"><span><?= e($bars[0][0]) ?></span><span><?= e($bars[intdiv(count($bars), 2)][0]) ?></span><span><?= e(end($bars)[0]) ?></span></div>
  <?php endif; ?>
</section>

<div class="detail-grid" style="grid-template-columns:minmax(0,5fr) minmax(0,7fr)">
  <section class="glass panel">
    <h2><?= icon('coffee') ?>Rincian produk terjual</h2>
    <?php if (!$produk): ?><div class="empty"><?= icon('package') ?><div>Tidak ada data.</div></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl compact">
      <thead><tr><th>Produk</th><th class="num">Terjual</th><th class="num">Pendapatan</th></tr></thead>
      <tbody><?php foreach ($produk as $r): ?>
        <tr><td><?= e($r['nama_produk']) ?></td><td class="num"><?= (int)$r['qty'] ?></td><td class="num"><?= e(rupiah($r['omzet'])) ?></td></tr>
      <?php endforeach; ?></tbody>
      <tfoot><tr><td><b>Total</b></td><td class="num"><b><?= $terjual ?></b></td><td class="num"><b><?= e(rupiah(array_sum(array_column($produk, 'omzet')))) ?></b></td></tr></tfoot>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="glass panel">
    <h2><?= icon('clipboard-list') ?>Rincian transaksi</h2>
    <?php if (!$transaksi): ?><div class="empty"><?= icon('receipt') ?><div>Tidak ada transaksi.</div></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl compact">
      <thead><tr><th>No. Pesanan</th><th>Waktu bayar</th><th>Atas nama</th><th>Bayar</th><th class="num">Total</th></tr></thead>
      <tbody><?php foreach ($transaksi as $t): ?>
        <tr onclick="location.href='<?= e(url('admin/pesanan.php?id=' . $t['id'])) ?>'" style="cursor:pointer">
          <td><b><?= e($t['nomor']) ?></b><?= $t['member_id'] ? ' <span class="badge badge-ok" title="Member">' . icon('badge-check') . '</span>' : '' ?></td>
          <td class="muted"><?= e(tgl($t['dibayar_at'], 'd M, H:i')) ?></td><td><?= e($t['atas_nama']) ?></td>
          <td><?= e(PAYMENT_METHODS[$t['metode']]) ?></td><td class="num"><?= e(rupiah($t['total'])) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>

<script>
(function () {
  const f = document.getElementById('periodeForm'), tg = document.getElementById('inTanggal'), bl = document.getElementById('inBulan'), hint = document.getElementById('periodeHint');
  function sync() {
    const j = f.querySelector('input[name=jenis]:checked').value;
    tg.style.display = j === 'bulanan' ? 'none' : ''; bl.style.display = j === 'bulanan' ? '' : 'none';
    hint.textContent = j === 'mingguan' ? 'Pilih tanggal mana saja — laporan mencakup minggu (Senin–Minggu) yang memuat tanggal tersebut.' : '';
    f.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.querySelector('input').checked));
  }
  f.querySelectorAll('input[name=jenis]').forEach(r => r.addEventListener('change', () => { sync(); f.submit(); }));
  sync();
})();
</script>
<?php admin_bottom();
