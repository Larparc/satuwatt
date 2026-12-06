<?php
/** Mulai ulang pemesanan: kosongkan keranjang dan kembali ke layar awal. */
require_once __DIR__ . '/includes/bootstrap.php';
cart_reset();
// nomor pesanan terakhir SENGAJA tidak dihapus di sini: tetap tampil di header sampai customer memesan lagi
redirect('index.php');
