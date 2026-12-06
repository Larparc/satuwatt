<?php
/** Simpan pesanan (CUS-03 langkah 11). Hanya menerima POST dari halaman keranjang. */
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_post()) redirect('keranjang.php');
csrf_check();

$atas = input('atas_nama'); $metode = input('metode'); $email = input('email');
[$orderId, $error] = order_create($atas, $metode, $email);

if ($error) {
    $_SESSION['checkout_old'] = ['atas_nama' => $atas, 'metode' => $metode, 'email' => $email];
    flash('error', $error);
    redirect('keranjang.php');
}

$_SESSION['last_order_id'] = $orderId;
cart_reset();
redirect('pesanan-berhasil.php');
