<?php
/**
 * Pembaruan skema otomatis (aman dijalankan berulang).
 * Dipakai supaya database yang sudah terlanjur dipasang versi lama ikut diperbarui
 * tanpa harus Pasang Ulang (data tetap utuh). Hanya dicek sekali per sesi browser.
 */
const SCHEMA_VERSI = 6;

function schema_migrate(): void
{
    if (($_SESSION['sw_schema'] ?? 0) === SCHEMA_VERSI) return;
    try {
        $db = DB_NAME;
        $kolom = fn(string $t, string $k) => q_one('SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$db, $t, $k]);

        // 1) status "dibatalkan" pada pesanan dan riwayat status
        $c = $kolom('orders', 'status');
        if ($c && !str_contains($c['t'], 'dibatalkan'))
            q("ALTER TABLE orders MODIFY status ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL DEFAULT 'menunggu_pembayaran'");
        $c = $kolom('order_status_log', 'status');
        if ($c && !str_contains($c['t'], 'dibatalkan'))
            q("ALTER TABLE order_status_log MODIFY status ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL");

        // 2) kolom "dihapus" (hapus pesanan = disembunyikan dari kasir, laporan tetap akurat)
        if (!$kolom('orders', 'dihapus'))
            q('ALTER TABLE orders ADD dihapus TINYINT(1) NOT NULL DEFAULT 0');

        // 3) penghitung nomor pesanan yang tidak pernah mundur
        q('CREATE TABLE IF NOT EXISTS order_counter (tanggal CHAR(6) NOT NULL PRIMARY KEY, terakhir INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        // 4) email pelanggan (opsional) untuk notifikasi status pesanan
        if (!$kolom('orders', 'email'))
            q('ALTER TABLE orders ADD email VARCHAR(120) NULL AFTER atas_nama');

        // 5) harga modal produk + salinan modal pada item pesanan (untuk laporan profit)
        if (!$kolom('products', 'harga_modal')) {
            q('ALTER TABLE products ADD harga_modal INT NOT NULL DEFAULT 0 AFTER harga');
            // nilai awal ESTIMASI 60% dari harga jual (dibulatkan 500) — admin bisa mengubahnya di Data Menu
            q('UPDATE products SET harga_modal = ROUND(harga * 0.6 / 500) * 500');
        }
        if (!$kolom('order_items', 'modal_satuan')) {
            q('ALTER TABLE order_items ADD modal_satuan INT NOT NULL DEFAULT 0 AFTER harga_satuan');
            q('UPDATE order_items oi JOIN products p ON p.id = oi.product_id SET oi.modal_satuan = p.harga_modal');
        }

        // 6) poin & status member, poin per pesanan, biaya operasional (menu Profit)
        if (!$kolom('members', 'aktif'))
            q('ALTER TABLE members ADD aktif TINYINT(1) NOT NULL DEFAULT 1');
        $baruPoin = !$kolom('members', 'poin');
        if ($baruPoin) q('ALTER TABLE members ADD poin INT NOT NULL DEFAULT 0');
        if (!$kolom('orders', 'poin')) q('ALTER TABLE orders ADD poin INT NOT NULL DEFAULT 0');
        if ($baruPoin) member_hitung_ulang_poin();   // pesanan selesai yang sudah ada ikut dihitung
        q('CREATE TABLE IF NOT EXISTS expenses (id INT AUTO_INCREMENT PRIMARY KEY, tanggal DATE NOT NULL, kategori VARCHAR(40) NOT NULL, nama VARCHAR(120) NOT NULL, jumlah INT NOT NULL, created_by INT NULL, created_at DATETIME NOT NULL, INDEX idx_tanggal (tanggal), FOREIGN KEY (created_by) REFERENCES employees(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $_SESSION['sw_schema'] = SCHEMA_VERSI;
    } catch (Throwable $ex) {
        // database belum dipasang / hak akses kurang: abaikan, halaman tetap jalan
    }
}
