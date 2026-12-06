<?php
/** Status pesanan terakhir milik sesi ini (dipakai halaman "Pesanan Berhasil" & chip nomor pesanan). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$id = (int)($_SESSION['last_order_id'] ?? 0);
$st = $id ? q_val('SELECT status FROM orders WHERE id = ?', [$id]) : null;
json_out(['ok' => (bool)$st, 'status' => $st ?: null]);
