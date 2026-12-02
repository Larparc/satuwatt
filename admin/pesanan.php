<?php
/** Pesanan masuk: daftar, detail, konfirmasi pembayaran, status selesai (KAR-06). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('pesanan');

// ---- Aksi status ----
if (is_post()) {
    csrf_check();
    $id = (int)input('id');
    $aksi = input('aksi');

    // Hapus pesanan: khusus admin. order_items & order_status_log ikut terhapus (ON DELETE CASCADE).
    if ($aksi === 'hapus' || $aksi === 'hapus_semua') {
        if (($e['peran'] ?? '') !== 'admin') { flash('error', 'Hanya admin yang boleh menghapus pesanan.'); redirect('admin/pesanan.php'); }
        if ($aksi === 'hapus') {
            q('DELETE FROM orders WHERE id = ?', [$id]);
            flash('ok', 'Pesanan dihapus.');
        } else {
            q('DELETE FROM orders WHERE status = "selesai"');
            flash('ok', 'Semua pesanan berstatus selesai telah dihapus.');
        }
        redirect('admin/pesanan.php?status=selesai');
    }

    // Batalkan pesanan
    if ($aksi === 'batalkan') {
        $o = q_one('SELECT * FROM orders WHERE id = ?', [$id]);
        if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('admin/pesanan.php'); }
        
        if ($o['status'] === 'selesai') {
            flash('error', 'Pesanan yang sudah selesai tidak bisa dibatalkan.');
        } elseif ($o['status'] === 'dibatalkan') {
            flash('error', 'Pesanan sudah dibatalkan sebelumnya.');
        } else {
            q('UPDATE orders SET status = ? WHERE id = ?', ['dibatalkan', $id]);
            q('INSERT INTO order_status_log (order_id, status, employee_id, created_at) VALUES (?, ?, ?, ?)', 
              [$id, 'dibatalkan', $e['id'], date('Y-m-d H:i:s')]);
            flash('ok', 'Pesanan ' . $o['nomor'] . ' telah dibatalkan.');
        }
        redirect('admin/pesanan.php?id=' . $id);
    }

    $err = $aksi === 'bayar' ? order_confirm_payment($id, $e['id']) : ($aksi === 'selesai' ? order_complete($id, $e['id']) : 'Aksi tidak dikenal.');
    if ($err) flash('error', $err);
    else flash('ok', $aksi === 'bayar' ? 'Pembayaran dikonfirmasi. Pesanan sedang diproses.' : 'Pesanan ditandai selesai.');
    redirect('admin/pesanan.php?id=' . $id);
}

// ---- Detail ----
if ($id = (int)input('id')) {
    $o = order_get($id);
    if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('admin/pesanan.php'); }
    $order = ['menunggu_pembayaran', 'diproses', 'selesai'];
    $idx = array_search($o['status'], $order, true);
    $ic = ['hourglass', 'chef-hat', 'circle-check'];

    admin_top('pesanan', 'Pesanan ' . $o['nomor'], 'clipboard-list',
        '<a class="btn" href="' . e(url('admin/pesanan.php')) . '">' . icon('arrow-left') . 'Semua pesanan</a>');
    ?>
    <div class="timeline">
      <?php foreach ($order as $i => $s): ?>
        <div class="step <?= $i < $idx || ($i === $idx && $s === 'selesai') ? 'done' : ($i === $idx ? 'now' : '') ?>"><?= icon($ic[$i]) ?><?= e(ORDER_STATUS[$s]) ?></div>
      <?php endforeach; ?>
    </div>

    <div class="detail-grid">
      <section class="glass panel">
        <h2><?= icon('receipt') ?>Rincian pesanan</h2>
        <div class="tbl-wrap"><table class="tbl">
          <thead><tr><th>Produk</th><th class="num">Harga</th><th class="num">Jml</th><th class="num">Subtotal</th></tr></thead>
          <tbody>
          <?php foreach ($o['items'] as $it): ?>
            <tr><td><b><?= e($it['nama_produk']) ?></b>
              <?php if ($it['opsi_text']): ?><br><small class="muted"><?= e($it['opsi_text']) ?></small><?php endif; ?>
              <?php if ($it['catatan']): ?><br><small style="color:var(--accent-soft)"><?= icon('pencil') ?> <?= e($it['catatan']) ?></small><?php endif; ?></td>
              <td class="num"><?= e(rupiah($it['harga_satuan'])) ?></td><td class="num"><?= (int)$it['qty'] ?></td><td class="num"><?= e(rupiah($it['subtotal'])) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr><td colspan="3" class="right"><b>Total Tagihan</b></td><td class="num"><b style="color:var(--accent);font-size:1.15rem"><?= e(rupiah($o['total'])) ?></b></td></tr></tfoot>
        </table></div>

        <div class="alert alert-info mt"><?= icon('receipt') ?><div><b>Pengingat:</b> rincian pesanan ini perlu dimasukkan ke sistem POS <b>iSeller</b>, dan pembayaran <?= e(PAYMENT_METHODS[$o['metode']]) ?> diproses di iSeller. Sistem ini tidak memproses pembayaran.</div></div>

        <div class="row gap wrap mt">
          <?php if ($o['status'] === 'dibatalkan'): ?>
            <span class="badge badge-off" style="font-size:1.1rem;padding:0.5rem 1rem"><?= icon('x-circle') ?>Pesanan Dibatalkan</span>
          <?php elseif ($o['status'] === 'menunggu_pembayaran'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="aksi" value="bayar">
              <button class="btn btn-primary btn-lg" data-confirm="Pembayaran <?= e(PAYMENT_METHODS[$o['metode']]) ?> sebesar <?= e(rupiah($o['total'])) ?> sudah diterima / terverifikasi?" data-title="Konfirmasi pembayaran" data-ok="Ya, sudah dibayar"><?= icon('hand-coins') ?>Konfirmasi Pembayaran</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="aksi" value="batalkan">
              <button class="btn btn-lg" style="background:#dc3545;color:white" data-confirm="Batalkan pesanan <?= e($o['nomor']) ?>? Customer tidak jadi memesan atau ada masalah lain." data-title="Batalkan pesanan" data-ok="Ya, batalkan"><?= icon('x-circle') ?>Batalkan Pesanan</button></form>
          <?php elseif ($o['status'] === 'diproses'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="aksi" value="selesai">
              <button class="btn btn-ok btn-lg" data-confirm="Pesanan sudah disiapkan dan diserahkan kepada Customer?" data-title="Tandai selesai" data-ok="Ya, selesai"><?= icon('circle-check') ?>Tandai Selesai</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="aksi" value="batalkan">
              <button class="btn btn-lg" style="background:#dc3545;color:white" data-confirm="Batalkan pesanan yang sedang diproses? Pastikan sudah koordinasi dengan dapur." data-title="Batalkan pesanan" data-ok="Ya, batalkan"><?= icon('x-circle') ?>Batalkan Pesanan</button></form>
          <?php elseif ($o['status'] === 'selesai'): ?>
            <span class="badge badge-ok"><?= icon('circle-check') ?>Pesanan selesai</span>
          <?php endif; ?>
          
          <?php if (($e['peran'] ?? '') === 'admin' && $o['status'] !== 'dibatalkan'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="aksi" value="hapus">
              <button class="btn btn-lg" data-confirm="Hapus pesanan <?= e($o['nomor']) ?> beserta rinciannya secara permanen? Tindakan ini tidak bisa dibatalkan." data-title="Hapus pesanan" data-ok="Ya, hapus"><?= icon('trash') ?>Hapus Pesanan</button></form>
          <?php endif; ?>
        </div>
      </section>

      <div>
        <section class="glass panel">
          <h2><?= icon('user') ?>Informasi</h2>
          <dl class="kv">
            <dt>Status</dt><dd><?= status_badge($o['status']) ?></dd>
            <dt>Atas nama</dt><dd><?= e($o['atas_nama']) ?></dd>
            <dt>Jenis</dt><dd><?= e(ORDER_TYPES[$o['jenis']]) ?></dd>
            <dt>Pembayaran</dt><dd><?= e(PAYMENT_METHODS[$o['metode']]) ?></dd>
            <dt>Member</dt><dd><?php if ($o['member_id']): ?><?= e($o['member_nama']) ?><br><small class="muted"><?= e($o['member_status'] === 'baru' ? 'Member baru' : 'Member terverifikasi') ?> • <?= e(mask_telepon($o['member_telepon'])) ?></small><?php else: ?><span class="muted">Tanpa member</span><?php endif; ?></dd>
            <dt>Dibuat</dt><dd><?= e(tgl($o['created_at'])) ?></dd>
            <?php if ($o['dibayar_at']): ?><dt>Dibayar</dt><dd><?= e(tgl($o['dibayar_at'])) ?><br><small class="muted">oleh <?= e($o['kasir_nama'] ?? '-') ?></small></dd><?php endif; ?>
            <?php if ($o['selesai_at']): ?><dt>Selesai</dt><dd><?= e(tgl($o['selesai_at'])) ?></dd><?php endif; ?>
          </dl>
        </section>
        <section class="glass panel">
          <h2><?= icon('clock') ?>Riwayat status</h2>
          <?php foreach ($o['log'] as $l): ?>
            <div class="sum-row"><span><?= status_badge($l['status']) ?> <small class="muted"><?= e($l['pegawai'] ?? 'Customer') ?></small></span><small class="muted"><?= e(tgl($l['created_at'], 'd M, H:i')) ?></small></div>
          <?php endforeach; ?>
        </section>
      </div>
    </div>
    <?php admin_bottom(); exit;
}

// ---- Daftar ----
$filter = input('status', 'menunggu_pembayaran'); // Default ke "menunggu_pembayaran" bukan "aktif"
$counts = [];
foreach (q_all('SELECT status, COUNT(*) n FROM orders GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];

$where = '1=1'; $params = [];
if (isset(ORDER_STATUS[$filter])) { 
    $where = 'status = ?'; 
    $params[] = $filter; 
} else {
    $filter = 'semua';
}
$q = input('q');
if ($q !== '') { $where .= ' AND (nomor LIKE ? OR atas_nama LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
$orders = q_all("SELECT * FROM orders WHERE $where ORDER BY (status='menunggu_pembayaran') DESC, (status='diproses') DESC, id DESC LIMIT 100", $params);
$sig = q_val('SELECT CONCAT(COALESCE(MAX(id),0), "-", COUNT(*)) FROM orders');

admin_top('pesanan', 'Display Pesanan Masuk', 'clipboard-list');
?>
<div class="tabs">
  <?php foreach (ORDER_STATUS as $k => $lbl): ?>
    <a class="tab <?= $filter === $k ? 'active' : '' ?>" href="?status=<?= e($k) ?>"><?= e($lbl) ?> <span class="n"><?= (int)($counts[$k] ?? 0) ?></span></a>
  <?php endforeach; ?>
  <a class="tab <?= $filter === 'semua' ? 'active' : '' ?>" href="?status=semua">Semua</a>
</div>
<section class="glass panel">
  <form class="row gap mb" method="get" style="margin-bottom:1rem"><input type="hidden" name="status" value="<?= e($filter) ?>">
    <input class="input" name="q" placeholder="Cari nomor pesanan atau nama…" value="<?= e($q) ?>" style="max-width:340px"><button class="btn"><?= icon('search') ?>Cari</button>
    <span class="hint grow right" id="liveHint"><?= icon('refresh-cw') ?> otomatis memeriksa pesanan baru</span></form>
  <?php if (!$orders): ?><div class="empty"><?= icon('clipboard-list') ?><div>Tidak ada pesanan.</div></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>No. Pesanan</th><th>Atas Nama</th><th>Jenis</th><th>Member</th><th>Bayar</th><th class="num">Total</th><th>Status</th><th>Waktu</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr onclick="location.href='?id=<?= $o['id'] ?>'" style="cursor:pointer">
        <td><b><?= e($o['nomor']) ?></b></td><td><?= e($o['atas_nama']) ?></td><td><?= e(ORDER_TYPES[$o['jenis']]) ?></td>
        <td><?= $o['member_id'] ? '<span class="badge badge-ok">' . icon('badge-check') . 'Member</span>' : '<span class="muted">—</span>' ?></td>
        <td><?= e(PAYMENT_METHODS[$o['metode']]) ?></td><td class="num"><?= e(rupiah($o['total'])) ?></td>
        <td><?= status_badge($o['status']) ?></td><td class="muted"><?= e(tgl($o['created_at'], 'd M, H:i')) ?></td>
        <td class="actions"><a class="btn btn-sm" href="?id=<?= $o['id'] ?>"><?= icon('eye') ?>Buka</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
  <?php if ($filter === 'selesai' && ($counts['selesai'] ?? 0) > 0 && ($e['peran'] ?? '') === 'admin'): ?>
    <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_semua">
      <button class="btn" data-confirm="Hapus SEMUA <?= (int)$counts['selesai'] ?> pesanan berstatus selesai secara permanen? Laporan penjualan ikut berubah dan tidak bisa dibatalkan." data-title="Hapus semua pesanan selesai" data-ok="Ya, hapus semua"><?= icon('trash') ?>Hapus semua pesanan selesai</button></form>
  <?php endif; ?>
</section>
<script>window.ORDER_SIG = <?= json_encode($sig) ?>;</script>
<?php admin_bottom(['js/admin.js']);