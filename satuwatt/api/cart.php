<?php
/** API keranjang (JSON). Semua aksi lewat POST + token CSRF. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!is_post()) json_out(['ok' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
csrf_check();

$aksi = input('aksi');
$c = cart();
$pesan = null;

switch ($aksi) {
    case 'tambah':
        $opsi = array_map('intval', (array)($_POST['opsi'] ?? []));
        $pesan = cart_add((int)input('product_id'), (int)input('qty', '1'), $opsi, input('catatan'));
        break;

    case 'ubah':   // ubah jumlah
        $uid = input('uid'); $qty = (int)input('qty');
        if (isset($c['items'][$uid])) {
            if ($qty < 1) unset($c['items'][$uid]);
            else $c['items'][$uid]['qty'] = min(MAX_QTY_PER_ITEM, $qty);
            cart_save($c);
        }
        break;

    case 'hapus':
        unset($c['items'][input('uid')]);
        cart_save($c);
        break;

    case 'tanpa_member':
        $c['member'] = null; $c['checkout'] = true; cart_save($c);
        break;

    case 'lepas_member':
        $c['member'] = null; $c['checkout'] = false; cart_save($c);
        break;

    default:
        $pesan = 'Aksi tidak dikenal.';
}

$sum = cart_summary();
json_out(['ok' => $pesan === null, 'pesan' => $pesan, 'count' => $sum['count'], 'total' => $sum['total']], $pesan === null ? 200 : 422);
