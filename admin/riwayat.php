<?php
/**
 * Riwayat pesanan (khusus kasir): pesanan yang sudah SELESAI maupun DIBATALKAN.
 * Pesanan yang masih berjalan ada di Display Pesanan Masuk.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('riwayat');

// ---------- Filter ----------
$st   = in_array(input('status'), ['selesai', 'dibatalkan'], true) ? input('status') : 'semua';
$dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('dari')) ? input('dari') : '';
$sd   = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('sampai')) ? input('sampai') : '';
$q    = input('q');

$where = 'dihapus = 0 AND status IN ("selesai","dibatalkan")'; $params = [];
if ($st !== 'semua') { $where .= ' AND status = ?'; $params[] = $st; }
if ($dari !== '')    { $where .= ' AND created_at >= ?'; $params[] = $dari . ' 00:00:00'; }
if ($sd !== '')      { $where .= ' AND created_at < ?';  $params[] = date('Y-m-d', strtotime($sd . ' +1 day')) . ' 00:00:00'; }
if ($q !== '')       { $where .= ' AND (nomor LIKE ? OR atas_nama LIKE ? OR member_id IN (SELECT id FROM members WHERE nama LIKE ? OR telepon LIKE ?))'; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($params, $like, $like, $like, $like); }

$rows = q_all("SELECT * FROM orders WHERE $where ORDER BY id DESC LIMIT 300", $params);
$sum  = ['selesai' => 0, 'dibatalkan' => 0, 'nilai' => 0];
foreach ($rows as $r) { $sum[$r['status']]++; if ($r['status'] === 'selesai') $sum['nilai'] += (int)$r['total']; }

admin_top('riwayat', 'Riwayat Pesanan', 'history',
    '<a class="btn" href="' . e(url('admin/pesanan.php')) . '">' . icon('clipboard-list') . 'Display pesanan masuk</a>');
?>
<div class="stats" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="stat glass"><div class="lbl"><?= icon('circle-check') ?>Selesai</div><div class="val"><?= $sum['selesai'] ?></div><div class="sub"><?= e(rupiah($sum['nilai'])) ?></div></div>
  <div class="stat glass"><div class="lbl"><?= icon('x-circle') ?>Dibatalkan</div><div class="val"><?= $sum['dibatalkan'] ?></div><div class="sub">tidak jadi memesan / dibatalkan kasir</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('receipt') ?>Ditampilkan</div><div class="val"><?= count($rows) ?></div><div class="sub">pesanan (maks. 300)</div></div>
</div>

<section class="glass panel">
  <form method="get" class="row gap wrap" style="margin-bottom:1rem">
    <input class="input" name="q" placeholder="Cari nomor pesanan / nama pemesan / member…" value="<?= e($q) ?>" style="flex:1;min-width:240px" autofocus>
    <select class="input" name="status" style="max-width:190px">
      <option value="semua" <?= $st === 'semua' ? 'selected' : '' ?>>Selesai + Dibatalkan</option>
      <option value="selesai" <?= $st === 'selesai' ? 'selected' : '' ?>>Hanya selesai</option>
      <option value="dibatalkan" <?= $st === 'dibatalkan' ? 'selected' : '' ?>>Hanya dibatalkan</option>
    </select>
    <input class="input" type="date" name="dari" value="<?= e($dari) ?>" style="max-width:170px" title="Dari tanggal">
    <input class="input" type="date" name="sampai" value="<?= e($sd) ?>" style="max-width:170px" title="Sampai tanggal">
    <button class="btn btn-primary"><?= icon('search') ?>Tampilkan</button>
    <?php if ($st !== 'semua' || $dari || $sd || $q): ?><a class="btn" href="riwayat.php"><?= icon('x') ?>Reset</a><?php endif; ?>
  </form>
  <?php if (!$rows): ?><div class="empty"><?= icon('history') ?><div>Belum ada riwayat pesanan<?= ($st !== 'semua' || $dari || $sd || $q) ? ' dengan filter ini' : '' ?>.</div></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>No. Pesanan</th><th>Atas Nama</th><th>Jenis</th><th>Member</th><th>Bayar</th><th class="num">Total</th><th>Status</th><th>Waktu</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $o): ?>
      <tr onclick="location.href='pesanan.php?id=<?= $o['id'] ?>&amp;dari=riwayat'" style="cursor:pointer">
        <td><b><?= e($o['nomor']) ?></b></td><td><?= e($o['atas_nama']) ?></td><td><?= e(ORDER_TYPES[$o['jenis']]) ?></td>
        <td><?= $o['member_id'] ? '<span class="badge badge-ok">' . icon('badge-check') . 'Member</span>' : '<span class="muted">—</span>' ?></td>
        <td><?= e(PAYMENT_METHODS[$o['metode']]) ?></td><td class="num"><?= e(rupiah($o['total'])) ?></td>
        <td><?= status_badge($o['status']) ?></td>
        <td class="muted"><?= e(tgl($o['status'] === 'selesai' ? ($o['selesai_at'] ?: $o['created_at']) : $o['created_at'], 'd M Y, H:i')) ?></td>
        <td class="actions" onclick="event.stopPropagation()"><a class="btn btn-sm" href="pesanan.php?id=<?= $o['id'] ?>&amp;dari=riwayat"><?= icon('eye') ?>Detail</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>
<?php admin_bottom();
