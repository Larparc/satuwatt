<?php
/** Mulai ulang pemesanan: kosongkan keranjang dan kembali ke layar awal. */
require_once __DIR__ . '/includes/bootstrap.php';
cart_reset();
unset($_SESSION['last_order_id']);
redirect('pesan.php');
