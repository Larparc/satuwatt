<?php
/** Dipanggil berkala oleh daftar pesanan untuk mengecek pesanan baru (JSON). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
if (!emp() || !can('pesanan')) json_out(['ok' => false], 401);
json_out([
    'ok' => true,
    'sig' => q_val('SELECT CONCAT(COALESCE(MAX(id),0), "-", COUNT(*), "-", COALESCE(SUM(status="menunggu_pembayaran"),0)) FROM orders'),
    'menunggu' => (int)q_val('SELECT COUNT(*) FROM orders WHERE status = "menunggu_pembayaran" AND dihapus = 0'),
]);
