<?php
/**
 * Detail satu transaksi (hanya baca) — dipanggil dari Dashboard Admin & Laporan.
 * Mengembalikan potongan HTML yang ditampilkan di pop-up. Khusus yang punya akses Laporan (Admin).
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
if (!emp() || !can('laporan')) { http_response_code(403); echo '<div class="alert alert-info">Tidak punya akses.</div>'; exit; }
$o = order_get((int)input('id'));
if (!$o || !$o['dibayar_at']) { http_response_code(404); echo '<div class="alert alert-info">Transaksi tidak ditemukan.</div>'; exit; }
?>
<div class="trx-head">
  <div><b class="trx-no"><?= e($o['nomor']) ?></b> <?= status_badge($o['status']) ?></div>
  <div class="muted"><?= e(ORDER_TYPES[$o['jenis']]) ?> &middot; <?= e(PAYMENT_METHODS[$o['metode']]) ?></div>
</div>
<dl class="kv trx-kv">
  <dt>Atas nama</dt><dd><?= e($o['atas_nama']) ?></dd>
  <dt>Member</dt><dd><?= $o['member_id'] ? e($o['member_nama']) . ' <small class="muted">(' . e(mask_telepon($o['member_telepon'])) . ')</small>' : 'Tanpa member' ?></dd>
  <dt>Dibuat</dt><dd><?= e(tgl($o['created_at'])) ?></dd>
  <dt>Dibayar</dt><dd><?= e(tgl($o['dibayar_at'])) ?> <small class="muted">oleh <?= e($o['kasir_nama'] ?? '-') ?></small></dd>
  <?php if ($o['selesai_at']): ?><dt>Selesai</dt><dd><?= e(tgl($o['selesai_at'])) ?></dd><?php endif; ?>
</dl>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Produk</th><th class="num">Harga</th><th class="num">Jml</th><th class="num">Subtotal</th></tr></thead>
  <tbody>
  <?php foreach ($o['items'] as $it): ?>
    <tr><td><b><?= e($it['nama_produk']) ?></b>
      <?php if ($it['opsi_text']): ?><br><small class="muted"><?= e($it['opsi_text']) ?></small><?php endif; ?>
      <?php if ($it['catatan']): ?><br><small style="color:var(--accent-soft)"><?= e($it['catatan']) ?></small><?php endif; ?></td>
      <td class="num"><?= e(rupiah($it['harga_satuan'])) ?></td><td class="num"><?= (int)$it['qty'] ?></td><td class="num"><?= e(rupiah($it['subtotal'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><td colspan="3" class="right"><b>Total</b></td><td class="num"><b style="color:var(--accent)"><?= e(rupiah($o['total'])) ?></b></td></tr></tfoot>
</table></div>
