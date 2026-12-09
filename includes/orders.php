<?php
/**
 * Pembuatan pesanan (CUS-03), pengelolaan member (CUS-04, CUS-05), dan status pesanan (KAR-06).
 */

// ---------------- Member ----------------

/**
 * Verifikasi member terdaftar (CUS-04).
 * $kode boleh berupa NOMOR HP LENGKAP atau 4 ANGKA BELAKANG nomor HP.
 *  - nomor HP lengkap  → cukup nomor itu (nama boleh dikosongkan)
 *  - 4 angka belakang  → nama wajib diisi supaya tidak tertukar dengan member lain
 * @return array [member|null, error|null]
 */
function member_verify(string $nama, string $kode): array
{
    $nama   = trim($nama);
    $digits = preg_replace('/\D/', '', $kode);
    if ($digits === '') return [null, 'Isi nomor HP atau 4 angka belakang nomor HP.'];

    if (strlen($digits) === 4) {
        if ($nama === '') return [null, 'Isi nama kamu, lalu 4 angka belakang nomor HP.'];
        $m = q_one('SELECT * FROM members WHERE LOWER(nama) = LOWER(?) AND RIGHT(telepon, 4) = ? AND aktif = 1 LIMIT 1', [$nama, $digits]);
    } elseif (strlen($digits) >= 9) {
        $m = q_one('SELECT * FROM members WHERE telepon = ? AND aktif = 1 LIMIT 1', [normalisasi_telepon($kode)]);
    } else {
        return [null, 'Isi nomor HP lengkap, atau tepat 4 angka belakang nomor HP.'];
    }
    return $m ? [$m, null] : [null, 'Member tidak ditemukan. Periksa nomor HP / 4 angka belakang (dan nama), atau pilih "Belum punya member".'];
}

/** @return array [member|null, error|null] */
function member_register(string $nama, string $telepon): array
{
    $nama = trim(preg_replace('/\s+/', ' ', $nama));
    $tel  = normalisasi_telepon($telepon);
    if (mb_strlen($nama) < 2) return [null, 'Nama minimal 2 karakter.'];
    if (!preg_match(MEMBER_PHONE_REGEX, $tel)) return [null, 'Format nomor telepon tidak valid. Contoh: 081234567890.'];
    $ada = q_one('SELECT aktif FROM members WHERE telepon = ?', [$tel]);
    if ($ada && !(int)$ada['aktif']) return [null, 'Nomor telepon tersebut terdaftar tetapi keanggotaannya sedang dinonaktifkan. Silakan hubungi kasir.'];
    if ($ada) {
        return [null, 'Nomor telepon tersebut sudah terdaftar sebagai member. Gunakan opsi "Sudah Punya Member".'];
    }
    q('INSERT INTO members (nama, telepon, created_at) VALUES (?,?,?)', [mb_substr($nama, 0, 100), $tel, date('Y-m-d H:i:s')]);
    return [q_one('SELECT * FROM members WHERE id = ?', [db()->lastInsertId()]), null];
}

/** Poin yang didapat dari sebuah total belanja (1 poin per kelipatan POIN_PER_RUPIAH). */
function poin_dari_total(int $total): int
{
    return POIN_PER_RUPIAH > 0 ? intdiv(max(0, $total), POIN_PER_RUPIAH) : 0;
}

/** Hitung ulang poin semua member dari pesanan SELESAI (dipakai migrasi & data contoh). */
function member_hitung_ulang_poin(): void
{
    if (POIN_PER_RUPIAH <= 0) return;
    q('UPDATE orders SET poin = FLOOR(total / ?) WHERE status = "selesai" AND member_id IS NOT NULL', [POIN_PER_RUPIAH]);
    q('UPDATE members m SET m.poin = COALESCE((SELECT SUM(o.poin) FROM orders o WHERE o.member_id = m.id AND o.status = "selesai"), 0)');
}

/**
 * Penanda member untuk kasir. $o = baris pesanan (butuh member_id & member_status).
 *  - member BARU      -> biru menyala (highlight)
 *  - member TERDAFTAR -> ungu tersendiri
 *  - tanpa member     -> abu-abu
 * $lengkap = true: kartu besar (halaman detail); false: lencana kecil (daftar).
 */
function member_badge(array $o, bool $lengkap = false): string
{
    if (empty($o['member_id'])) {
        return $lengkap ? '<div class="mem-card mem-none">' . icon('user') . '<div><b>Tanpa member</b><small>Pelanggan tidak memakai member</small></div></div>'
                        : '<span class="mem-chip mem-none">Tanpa member</span>';
    }
    $baru = ($o['member_status'] ?? '') === 'baru';
    if (!$lengkap) {
        return $baru ? '<span class="mem-chip mem-baru">' . icon('sparkles') . 'MEMBER BARU</span>'
                     : '<span class="mem-chip mem-lama">' . icon('badge-check') . 'Member</span>';
    }
    $tel = isset($o['member_telepon']) ? mask_telepon((string)$o['member_telepon']) : '';
    $poin = isset($o['member_poin']) ? ' • <b>' . number_format((int)$o['member_poin'], 0, ',', '.') . ' poin</b>' : '';
    return '<div class="mem-card ' . ($baru ? 'mem-baru' : 'mem-lama') . '">' . icon($baru ? 'user-plus' : 'badge-check')
        . '<div><span class="mem-tag">' . ($baru ? 'MEMBER BARU — baru mendaftar di pesanan ini' : 'MEMBER SUDAH TERDAFTAR') . '</span>'
        . '<b>' . e($o['member_nama'] ?? '') . '</b><small>' . e($tel) . $poin . '</small></div></div>';
}

// ---------------- Pesanan ----------------

/**
 * Nomor pesanan: SW-yymmdd-NNN. Penghitung disimpan di tabel order_counter dan HANYA naik,
 * jadi nomor yang sudah diperlihatkan ke customer tidak pernah dipakai ulang
 * (walau pesanan dibatalkan / disembunyikan). Panggil di dalam transaksi.
 */
function order_number(): string
{
    $tgl    = date('ymd');
    $prefix = ORDER_PREFIX . '-' . $tgl . '-';
    $last   = q_val('SELECT MAX(CAST(SUBSTRING_INDEX(nomor, "-", -1) AS UNSIGNED)) FROM orders WHERE nomor LIKE ?', [$prefix . '%']);
    // baris baru dimulai dari nomor terbesar yang ada; baris lama cukup ditambah 1
    q('INSERT INTO order_counter (tanggal, terakhir) VALUES (?, ?) ON DUPLICATE KEY UPDATE terakhir = terakhir + 1', [$tgl, (int)$last + 1]);
    $n = (int)q_val('SELECT terakhir FROM order_counter WHERE tanggal = ?', [$tgl]);
    return $prefix . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
}

/**
 * Simpan pesanan dari keranjang. Status awal: menunggu pembayaran.
 * @return array [orderId|null, error|null]
 */
function order_create(string $atasNama, string $metode, string $email = ''): array
{
    $c = cart();
    $atasNama = mb_substr(trim($atasNama), 0, 80);
    if ($atasNama === '') return [null, 'Nama pemesan ("Atas Nama") wajib diisi.'];
    $email = trim($email);
    if ($email === '') return [null, 'Email wajib diisi (nomor pesanan & status pesanan dikirim ke email).'];
    if (mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return [null, 'Format email tidak valid. Contoh: nama@gmail.com.'];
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
            q('INSERT INTO orders (nomor, jenis, atas_nama, email, member_id, member_status, metode, total, status, created_at)
               VALUES (?,?,?,?,?,?,?,?,?,?)',
              [$nomor, $c['jenis'], $atasNama, $email !== '' ? $email : null, $memberId, $mStatus, $metode, $sum['total'], 'menunggu_pembayaran', $now]);
            $orderId = (int)$pdo->lastInsertId();
            foreach ($sum['items'] as $it) {
                q('INSERT INTO order_items (order_id, product_id, nama_produk, opsi_text, catatan, harga_satuan, modal_satuan, qty, subtotal)
                   VALUES (?,?,?,?,?,?,?,?,?)',
                  [$orderId, $it['product_id'], $it['nama'], $it['opsi_text'] ?: null, $it['catatan'] ?: null, $it['harga_satuan'], (int)q_val('SELECT harga_modal FROM products WHERE id = ?', [$it['product_id']]), $it['qty'], $it['subtotal']]);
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
    $o = q_one('SELECT o.*, m.nama AS member_nama, m.telepon AS member_telepon, m.poin AS member_poin, e.nama AS kasir_nama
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
    // poin member: diberikan sekali saat pesanan selesai (pesanan selesai tidak bisa dibatalkan, jadi tidak perlu ditarik kembali)
    $o = q_one('SELECT member_id, total FROM orders WHERE id = ?', [$id]);
    if ($o && $o['member_id'] && ($poin = poin_dari_total((int)$o['total'])) > 0) {
        q('UPDATE orders SET poin = ? WHERE id = ?', [$poin, $id]);
        q('UPDATE members SET poin = poin + ? WHERE id = ?', [$poin, $o['member_id']]);
    }
    return null;
}

/** Batalkan pesanan (oleh kasir atau customer). Tidak bisa jika sudah selesai/dibatalkan. $empId null = customer. */
function order_cancel(int $id, ?int $empId): ?string
{
    $o = q_one('SELECT status FROM orders WHERE id = ?', [$id]);
    if (!$o) return 'Pesanan tidak ditemukan.';
    if ($o['status'] === 'selesai') return 'Pesanan yang sudah selesai tidak bisa dibatalkan.';
    if ($o['status'] === 'dibatalkan') return 'Pesanan sudah dibatalkan sebelumnya.';
    $now = date('Y-m-d H:i:s');
    q('UPDATE orders SET status = "dibatalkan" WHERE id = ? AND status IN ("menunggu_pembayaran","diproses")', [$id]);
    q('INSERT INTO order_status_log (order_id, status, employee_id, created_at) VALUES (?, "dibatalkan", ?, ?)', [$id, $empId, $now]);
    return null;
}

/**
 * "Hapus" pesanan selesai dari tampilan kasir. Barisnya TIDAK dibuang dari database
 * (dihapus = 1) supaya laporan penjualan tetap akurat dan nomor pesanan tidak terpakai ulang.
 */
function order_hide(int $id): ?string
{
    $n = q('UPDATE orders SET dihapus = 1 WHERE id = ? AND status IN ("selesai","dibatalkan")', [$id])->rowCount();
    return $n ? null : 'Hanya pesanan yang sudah selesai / dibatalkan yang bisa dihapus.';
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
