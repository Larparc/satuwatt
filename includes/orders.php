<?php
/**
 * Pembuatan pesanan (CUS-03), pengelolaan member (CUS-04, CUS-05), dan status pesanan (KAR-06).
 */

// ---------------- Member ----------------

/** @return array [member|null, error|null] */
function member_verify(string $nama, string $last4): array
{
    $nama = trim($nama);
    if ($nama === '' || !preg_match('/^\d{4}$/', $last4)) {
        return [null, 'Lengkapi nama dan 4 digit terakhir nomor telepon.'];
    }
    $m = q_one('SELECT * FROM members WHERE LOWER(nama) = LOWER(?) AND RIGHT(telepon, 4) = ? LIMIT 1', [$nama, $last4]);
    return $m ? [$m, null] : [null, 'Data member tidak ditemukan. Periksa nama dan 4 digit terakhir nomor telepon.'];
}

/** @return array [member|null, error|null] */
function member_register(string $nama, string $telepon): array
{
    $nama = trim(preg_replace('/\s+/', ' ', $nama));
    $tel  = normalisasi_telepon($telepon);
    if (mb_strlen($nama) < 2) return [null, 'Nama minimal 2 karakter.'];
    if (!preg_match(MEMBER_PHONE_REGEX, $tel)) return [null, 'Format nomor telepon tidak valid. Contoh: 081234567890.'];
    if (q_val('SELECT 1 FROM members WHERE telepon = ?', [$tel])) {
        return [null, 'Nomor telepon tersebut sudah terdaftar sebagai member. Gunakan opsi "Sudah Punya Member".'];
    }
    q('INSERT INTO members (nama, telepon, created_at) VALUES (?,?,?)', [mb_substr($nama, 0, 100), $tel, date('Y-m-d H:i:s')]);
    return [q_one('SELECT * FROM members WHERE id = ?', [db()->lastInsertId()]), null];
}

// ---------------- Pesanan ----------------

function order_number(): string
{
    $prefix = ORDER_PREFIX . '-' . date('ymd') . '-';
    $last = q_val('SELECT nomor FROM orders WHERE nomor LIKE ? ORDER BY nomor DESC LIMIT 1', [$prefix . '%']);
    $n = $last ? ((int)substr($last, -3)) + 1 : 1;
    return $prefix . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
}

/**
 * Simpan pesanan dari keranjang. Status awal: menunggu pembayaran.
 * @return array [orderId|null, error|null]
 */
function order_create(string $atasNama, string $metode): array
{
    $c = cart();
    $atasNama = mb_substr(trim($atasNama), 0, 80);
    if ($atasNama === '') return [null, 'Nama pemesan ("Atas Nama") wajib diisi.'];
    if (!isset(PAYMENT_METHODS[$metode])) return [null, 'Pilih metode pembayaran: tunai atau QRIS.'];
    if (!$c['jenis'] || !isset(ORDER_TYPES[$c['jenis']])) return [null, 'Jenis pesanan belum dipilih.'];

    $sum = cart_summary();
    if (!$sum['items']) return [null, 'Keranjang masih kosong.'];
    foreach ($sum['items'] as $it) {
        if (!$it['tersedia']) return [null, ($it['error'] ?? 'Ada produk yang tidak tersedia') . ' Hapus dari keranjang untuk melanjutkan.'];
    }

    $pdo = db();
    $now = date('Y-m-d H:i:s');
    for ($try = 0; $try < 5; $try++) {
        try {
            $pdo->beginTransaction();
            $nomor = order_number();
            $memberId = $c['member']['id'] ?? null;
            $mStatus  = $memberId ? ($c['member']['status'] ?? 'terdaftar') : 'tanpa';
            q('INSERT INTO orders (nomor, jenis, atas_nama, member_id, member_status, metode, total, status, created_at)
               VALUES (?,?,?,?,?,?,?,?,?)',
              [$nomor, $c['jenis'], $atasNama, $memberId, $mStatus, $metode, $sum['total'], 'menunggu_pembayaran', $now]);
            $orderId = (int)$pdo->lastInsertId();
            foreach ($sum['items'] as $it) {
                q('INSERT INTO order_items (order_id, product_id, nama_produk, opsi_text, catatan, harga_satuan, qty, subtotal)
                   VALUES (?,?,?,?,?,?,?,?)',
                  [$orderId, $it['product_id'], $it['nama'], $it['opsi_text'] ?: null, $it['catatan'] ?: null, $it['harga_satuan'], $it['qty'], $it['subtotal']]);
            }
            q('INSERT INTO order_status_log (order_id, status, employee_id, created_at) VALUES (?,?,NULL,?)', [$orderId, 'menunggu_pembayaran', $now]);
            $pdo->commit();
            return [$orderId, null];
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ((int)$ex->errorInfo[1] === 1062) continue;   // nomor bentrok → coba lagi
            return [null, 'Pesanan gagal disimpan. Silakan coba lagi atau hubungi karyawan.'];
        }
    }
    return [null, 'Pesanan gagal disimpan. Silakan coba lagi atau hubungi karyawan.'];
}

function order_get(int $id): ?array
{
    $o = q_one('SELECT o.*, m.nama AS member_nama, m.telepon AS member_telepon, e.nama AS kasir_nama
                FROM orders o LEFT JOIN members m ON m.id = o.member_id LEFT JOIN employees e ON e.id = o.dikonfirmasi_oleh
                WHERE o.id = ?', [$id]);
    if (!$o) return null;
    $o['items'] = q_all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$id]);
    $o['log']   = q_all('SELECT l.*, e.nama AS pegawai FROM order_status_log l LEFT JOIN employees e ON e.id = l.employee_id
                         WHERE l.order_id = ? ORDER BY l.id', [$id]);
    return $o;
}

/** Konfirmasi pembayaran → status diproses. Hanya dari menunggu_pembayaran. */
function order_confirm_payment(int $id, int $empId): ?string
{
    $now = date('Y-m-d H:i:s');
    $n = q('UPDATE orders SET status = "diproses", dibayar_at = ?, dikonfirmasi_oleh = ? WHERE id = ? AND status = "menunggu_pembayaran"', [$now, $empId, $id])->rowCount();
    if (!$n) return 'Pesanan tidak bisa dikonfirmasi (status sudah berubah).';
    q('INSERT INTO order_status_log (order_id, status, employee_id, created_at) VALUES (?, "diproses", ?, ?)', [$id, $empId, $now]);
    return null;
}

/** Tandai selesai. Hanya dari diproses. */
function order_complete(int $id, int $empId): ?string
{
    $now = date('Y-m-d H:i:s');
    $n = q('UPDATE orders SET status = "selesai", selesai_at = ? WHERE id = ? AND status = "diproses"', [$now, $id])->rowCount();
    if (!$n) return 'Pesanan tidak bisa diselesaikan (pembayaran belum dikonfirmasi atau sudah selesai).';
    q('INSERT INTO order_status_log (order_id, status, employee_id, created_at) VALUES (?, "selesai", ?, ?)', [$id, $empId, $now]);
    return null;
}

function status_badge(string $s): string
{
    $icons = [
        'dibatalkan' => 'x-circle',
        'menunggu_pembayaran' => 'hourglass',
        'diproses' => 'chef-hat',
        'selesai' => 'circle-check'
    ];
    return '<span class="badge st-' . e($s) . '">' . icon($icons[$s] ?? 'clock') . e(ORDER_STATUS[$s] ?? $s) . '</span>';
}
