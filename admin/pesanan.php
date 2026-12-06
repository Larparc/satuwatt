<?php
/** Pesanan masuk: daftar, detail, konfirmasi pembayaran, status selesai (KAR-06). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('pesanan');

// ---- Aksi (khusus kasir) ----
if (is_post()) {
    csrf_check();
    $id = (int)input('id');
    $aksi = input('aksi');
    $dari = input('dari') === 'riwayat' ? 'riwayat' : 'pesanan';

    if ($aksi === 'hapus_semua') {
        $tab = input('tab') === 'dibatalkan' ? 'dibatalkan' : 'selesai';
        $n = q('UPDATE orders SET dihapus = 1 WHERE status = ? AND dihapus = 0', [$tab])->rowCount();
        flash('ok', $n . ' pesanan ' . strtolower(ORDER_STATUS[$tab]) . ' dihapus dari daftar.');
        redirect('admin/pesanan.php?status=' . $tab);
    }
    if ($aksi === 'hapus') {
        $tabAsal = q_val('SELECT status FROM orders WHERE id = ?', [$id]) === 'dibatalkan' ? 'dibatalkan' : 'selesai';
        $err = order_hide($id);
        if ($err) { flash('error', $err); redirect('admin/pesanan.php?id=' . $id); }
        flash('ok', 'Pesanan dihapus dari daftar.');
        redirect($dari === 'riwayat' ? 'admin/riwayat.php' : 'admin/pesanan.php?status=' . $tabAsal);
    }
    $err = match ($aksi) {
        'bayar'    => order_confirm_payment($id, $e['id']),
        'selesai'  => order_complete($id, $e['id']),
        'batalkan' => order_cancel($id, $e['id']),
        default    => 'Aksi tidak dikenal.',
    };
    $infoMail = null;
    if (!$err && in_array($aksi, ['bayar', 'selesai'], true)) $infoMail = order_notify($id, $aksi === 'bayar' ? 'diproses' : 'selesai');
    if ($err) flash('error', $err);
    else flash('ok', match ($aksi) { 'bayar' => 'Pembayaran dikonfirmasi. Pesanan sedang diproses.', 'selesai' => 'Pesanan ditandai selesai.', default => 'Pesanan dibatalkan.' } . ($infoMail ? ' ' . $infoMail : ''));
    redirect('admin/pesanan.php?id=' . $id . ($dari === 'riwayat' ? '&dari=riwayat' : ''));
}

// ---- Detail ----
if ($id = (int)input('id')) {
    $o = order_get($id);
    if (!$o || !empty(q_val('SELECT dihapus FROM orders WHERE id = ?', [$id]))) { flash('error', 'Pesanan tidak ditemukan.'); redirect('admin/pesanan.php'); }
    $dari = input('dari') === 'riwayat' ? 'riwayat' : 'pesanan';
    $order = ['menunggu_pembayaran', 'diproses', 'selesai'];
    $idx = array_search($o['status'], $order, true);
    if ($idx === false) $idx = -1;   // dibatalkan
    $ic = ['hourglass', 'chef-hat', 'circle-check'];

    admin_top($dari === 'riwayat' ? 'riwayat' : 'pesanan', 'Pesanan ' . $o['nomor'], 'clipboard-list',
        '<a class="btn" href="' . e(url($dari === 'riwayat' ? 'admin/riwayat.php' : 'admin/pesanan.php')) . '">' . icon('arrow-left') . ($dari === 'riwayat' ? 'Riwayat pesanan' : 'Semua pesanan') . '</a>');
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
            <span class="badge badge-off"><?= icon('x-circle') ?>Pesanan dibatalkan</span>
          <?php elseif ($o['status'] === 'menunggu_pembayaran'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="aksi" value="bayar">
              <button class="btn btn-primary btn-lg" data-confirm="Pembayaran <?= e(PAYMENT_METHODS[$o['metode']]) ?> sebesar <?= e(rupiah($o['total'])) ?> sudah diterima / terverifikasi?" data-title="Konfirmasi pembayaran" data-ok="Ya, sudah dibayar"><?= icon('hand-coins') ?>Konfirmasi Pembayaran</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="aksi" value="batalkan">
              <button class="btn btn-lg btn-danger" data-confirm="Batalkan pesanan <?= e($o['nomor']) ?>? Customer tidak jadi memesan atau ada masalah lain." data-title="Batalkan pesanan" data-ok="Batalkan" data-cancel="Kembali"><?= icon('x-circle') ?>Batalkan Pesanan</button></form>
          <?php elseif ($o['status'] === 'diproses'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="aksi" value="selesai">
              <button class="btn btn-ok btn-lg" data-confirm="Pesanan sudah disiapkan dan diserahkan kepada Customer?" data-title="Tandai selesai" data-ok="Ya, selesai"><?= icon('circle-check') ?>Tandai Selesai</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="aksi" value="batalkan">
              <button class="btn btn-lg btn-danger" data-confirm="Batalkan pesanan yang sedang diproses? Pastikan sudah koordinasi dengan dapur." data-title="Batalkan pesanan" data-ok="Batalkan" data-cancel="Kembali"><?= icon('x-circle') ?>Batalkan Pesanan</button></form>
          <?php elseif ($o['status'] === 'selesai'): ?>
            <span class="badge badge-ok"><?= icon('circle-check') ?>Pesanan selesai</span>
          <?php endif; ?>
          
          <?php if (in_array($o['status'], ['selesai', 'dibatalkan'], true)): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="aksi" value="hapus">
              <button class="btn btn-lg" data-danger data-confirm="Hapus pesanan <?= e($o['nomor']) ?> dari daftar kasir? Datanya tetap tersimpan untuk laporan penjualan." data-title="Hapus pesanan" data-ok="Ya, hapus"><?= icon('trash') ?>Hapus Pesanan</button></form>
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

// ---- Daftar (pesanan yang perlu ditindaklanjuti kasir) ----
const TAB_PESANAN = ['menunggu_pembayaran', 'diproses', 'selesai', 'dibatalkan'];
$filter = in_array(input('status'), TAB_PESANAN, true) ? input('status') : 'menunggu_pembayaran';
$counts = [];
foreach (q_all('SELECT status, COUNT(*) n FROM orders WHERE dihapus = 0 GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];

$where = 'dihapus = 0 AND status = ?'; $params = [$filter];
$q = input('q');
if ($q !== '') { $where .= ' AND (nomor LIKE ? OR atas_nama LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
$orders = q_all("SELECT * FROM orders WHERE $where ORDER BY " . (in_array($filter, ['selesai', 'dibatalkan'], true) ? 'id DESC' : 'id ASC') . " LIMIT 100", $params);
$sig = q_val('SELECT CONCAT(COALESCE(MAX(id),0), "-", COUNT(*), "-", COALESCE(SUM(status="menunggu_pembayaran"),0)) FROM orders');

admin_top('pesanan', 'Display Pesanan Masuk', 'clipboard-list',
    '<a class="btn" href="' . e(url('admin/riwayat.php')) . '">' . icon('history') . 'Riwayat pesanan</a>');
?>
<div class="tabs">
  <?php foreach (TAB_PESANAN as $k): ?>
    <a class="tab <?= $filter === $k ? 'active' : '' ?>" href="?status=<?= e($k) ?>"><?= e(ORDER_STATUS[$k]) ?> <span class="n"><?= (int)($counts[$k] ?? 0) ?></span></a>
  <?php endforeach; ?>
</div>
<section class="glass panel">
  <form class="row gap mb" method="get" style="margin-bottom:1rem"><input type="hidden" name="status" value="<?= e($filter) ?>">
    <input class="input" name="q" placeholder="Cari nomor pesanan atau nama…" value="<?= e($q) ?>" style="max-width:340px"><button class="btn"><?= icon('search') ?>Cari</button>
    <span class="hint grow right" id="liveHint"><?= icon('refresh-cw') ?> otomatis memeriksa pesanan baru</span></form>
  <?php if (!$orders): ?><div class="empty"><?= icon('clipboard-list') ?><div>Tidak ada pesanan <?= e(strtolower(ORDER_STATUS[$filter])) ?>.</div></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>No. Pesanan</th><th>Atas Nama</th><th>Jenis</th><th>Member</th><th>Bayar</th><th class="num">Total</th><th>Status</th><th>Waktu</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr onclick="location.href='?id=<?= $o['id'] ?>'" style="cursor:pointer">
        <td><b><?= e($o['nomor']) ?></b></td><td><?= e($o['atas_nama']) ?></td><td><?= e(ORDER_TYPES[$o['jenis']]) ?></td>
        <td><?= $o['member_id'] ? '<span class="badge badge-ok">' . icon('badge-check') . 'Member</span>' : '<span class="muted">—</span>' ?></td>
        <td><?= e(PAYMENT_METHODS[$o['metode']]) ?></td><td class="num"><?= e(rupiah($o['total'])) ?></td>
        <td><?= status_badge($o['status']) ?></td><td class="muted"><?= e(tgl($o['created_at'], 'd M, H:i')) ?></td>
        <td class="actions" onclick="event.stopPropagation()">
          <a class="btn btn-sm" href="?id=<?= $o['id'] ?>"><?= icon('eye') ?>Buka</a>
          <?php if (in_array($filter, ['selesai', 'dibatalkan'], true)): ?>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="aksi" value="hapus">
              <button class="btn btn-sm btn-danger" data-danger data-confirm="Hapus pesanan <?= e($o['nomor']) ?> dari daftar kasir? Datanya tetap tersimpan untuk laporan penjualan." data-title="Hapus pesanan" data-ok="Ya, hapus"><?= icon('trash') ?>Hapus</button></form>
          <?php endif; ?>
        </td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
  <?php if (in_array($filter, ['selesai', 'dibatalkan'], true) && ($counts[$filter] ?? 0) > 0): ?>
    <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_semua"><input type="hidden" name="tab" value="<?= e($filter) ?>">
      <button class="btn btn-danger" data-danger data-confirm="Hapus semua <?= (int)$counts[$filter] ?> pesanan <?= e(strtolower(ORDER_STATUS[$filter])) ?> dari daftar kasir? Datanya tetap tersimpan untuk laporan penjualan." data-title="Hapus semua pesanan <?= e(strtolower(ORDER_STATUS[$filter])) ?>" data-ok="Ya, hapus semua"><?= icon('trash') ?>Hapus semua pesanan selesai</button></form>
  <?php endif; ?>
</section>
<script>window.ORDER_SIG = <?= json_encode($sig) ?>; window.ORDER_MENUNGGU = <?= (int)($counts['menunggu_pembayaran'] ?? 0) ?>;</script>
<?php admin_bottom(['js/admin.js']);
