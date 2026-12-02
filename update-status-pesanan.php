<?php
/**
 * UPDATE STATUS PESANAN - Tambah Status "Dibatalkan"
 * 
 * Script ini akan mengupdate database untuk menambah status baru "dibatalkan"
 * Jalankan SEKALI saja: http://localhost/satuwatt/update-status-pesanan.php
 */

require_once __DIR__ . '/includes/bootstrap.php';

// Cek apakah sudah login sebagai admin
if (!emp() || emp()['peran'] !== 'admin') {
    die('<h1 style="color:red">❌ Hanya Admin yang bisa menjalankan script ini!</h1><a href="admin/login.php">Login Admin</a>');
}

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Update Status Pesanan</title>";
echo "<style>
body{font-family:sans-serif;padding:2rem;background:#f5f5f5;max-width:800px;margin:0 auto}
.box{background:white;padding:1.5rem;margin:1rem 0;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
.success{background:#d4edda;border-left:4px solid #28a745;color:#155724}
.error{background:#f8d7da;border-left:4px solid #dc3545;color:#721c24}
.warning{background:#fff3cd;border-left:4px solid #ffc107;color:#856404}
.info{background:#d1ecf1;border-left:4px solid #17a2b8;color:#0c5460}
h1{color:#333;border-bottom:3px solid #667eea;padding-bottom:1rem}
pre{background:#f8f9fa;padding:1rem;border-radius:4px;overflow-x:auto}
.btn{display:inline-block;padding:0.75rem 1.5rem;background:#667eea;color:white;text-decoration:none;border-radius:4px;margin-top:1rem}
.btn:hover{background:#5568d3}
</style></head><body>";

echo "<h1>🔄 Update Status Pesanan</h1>";

echo "<div class='box info'>";
echo "<strong>ℹ️ Perubahan yang akan dilakukan:</strong><br>";
echo "Status pesanan akan diubah dari 3 status menjadi 4 status:<br><br>";
echo "<strong>Sebelum:</strong><br>";
echo "1. Menunggu Pembayaran<br>";
echo "2. Diproses<br>";
echo "3. Selesai<br><br>";
echo "<strong>Sesudah:</strong><br>";
echo "1. <strong style='color:#dc3545'>Dibatalkan</strong> (BARU)<br>";
echo "2. Menunggu Pembayaran<br>";
echo "3. Diproses<br>";
echo "4. Selesai";
echo "</div>";

$errors = [];
$success = [];

try {
    // Step 1: Alter table orders - tambah 'dibatalkan' ke ENUM
    echo "<div class='box'>";
    echo "<h2>Step 1: Update Kolom Status di Tabel Orders</h2>";
    
    // Cek current ENUM values
    $result = q_one("SHOW COLUMNS FROM orders WHERE Field = 'status'");
    $current_type = $result['Type'] ?? '';
    
    echo "<p><strong>Tipe data saat ini:</strong> <code>$current_type</code></p>";
    
    if (strpos($current_type, 'dibatalkan') !== false) {
        echo "<div class='warning'>⚠️ Status 'dibatalkan' sudah ada! Skip update.</div>";
    } else {
        // Alter table
        $sql = "ALTER TABLE orders MODIFY COLUMN status ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL DEFAULT 'menunggu_pembayaran'";
        q($sql);
        
        echo "<div class='success'>✅ Berhasil update kolom status!</div>";
        $success[] = 'Update kolom status';
        
        // Verify
        $verify = q_one("SHOW COLUMNS FROM orders WHERE Field = 'status'");
        echo "<p><strong>Tipe data baru:</strong> <code>" . $verify['Type'] . "</code></p>";
    }
    echo "</div>";
    
    // Step 2: Update order_status_log table (optional, jika ada)
    echo "<div class='box'>";
    echo "<h2>Step 2: Update Tabel order_status_log</h2>";
    
    $log_result = q_one("SHOW COLUMNS FROM order_status_log WHERE Field = 'status'");
    $log_type = $log_result['Type'] ?? '';
    
    echo "<p><strong>Tipe data saat ini:</strong> <code>$log_type</code></p>";
    
    if (strpos($log_type, 'dibatalkan') !== false) {
        echo "<div class='warning'>⚠️ Status 'dibatalkan' sudah ada di log! Skip update.</div>";
    } else {
        $sql = "ALTER TABLE order_status_log MODIFY COLUMN status ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL";
        q($sql);
        
        echo "<div class='success'>✅ Berhasil update kolom status di order_status_log!</div>";
        $success[] = 'Update order_status_log';
        
        $verify = q_one("SHOW COLUMNS FROM order_status_log WHERE Field = 'status'");
        echo "<p><strong>Tipe data baru:</strong> <code>" . $verify['Type'] . "</code></p>";
    }
    echo "</div>";
    
    // Step 3: Statistik pesanan
    echo "<div class='box'>";
    echo "<h2>Step 3: Statistik Pesanan</h2>";
    
    $stats = [
        'dibatalkan' => (int)q_val("SELECT COUNT(*) FROM orders WHERE status = 'dibatalkan'"),
        'menunggu_pembayaran' => (int)q_val("SELECT COUNT(*) FROM orders WHERE status = 'menunggu_pembayaran'"),
        'diproses' => (int)q_val("SELECT COUNT(*) FROM orders WHERE status = 'diproses'"),
        'selesai' => (int)q_val("SELECT COUNT(*) FROM orders WHERE status = 'selesai'"),
    ];
    $total = array_sum($stats);
    
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%;margin-top:1rem'>";
    echo "<tr style='background:#667eea;color:white'><th>Status</th><th>Jumlah</th></tr>";
    foreach ($stats as $status => $count) {
        $label = ORDER_STATUS[$status] ?? $status;
        echo "<tr><td>$label</td><td><strong>$count</strong></td></tr>";
    }
    echo "<tr style='background:#f8f9fa;font-weight:bold'><td>TOTAL</td><td>$total</td></tr>";
    echo "</table>";
    echo "</div>";
    
    // Summary
    echo "<div class='box success'>";
    echo "<h2>✅ Update Berhasil!</h2>";
    echo "<p>Status pesanan baru sudah diterapkan ke database:</p>";
    echo "<ol>";
    echo "<li>Kolom <code>orders.status</code> sudah diupdate</li>";
    echo "<li>Kolom <code>order_status_log.status</code> sudah diupdate</li>";
    echo "<li>Total pesanan: <strong>$total</strong></li>";
    echo "</ol>";
    echo "<p><strong>Status yang tersedia sekarang:</strong></p>";
    echo "<ul>";
    foreach (ORDER_STATUS as $key => $label) {
        echo "<li><strong>$label</strong> ($key)</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    echo "<div class='box info'>";
    echo "<h3>📋 Langkah Selanjutnya:</h3>";
    echo "<ol>";
    echo "<li>Halaman admin pesanan sekarang bisa membatalkan pesanan</li>";
    echo "<li>Filter di halaman pesanan akan menampilkan tab 'Dibatalkan'</li>";
    echo "<li>Statistik dashboard sudah include status dibatalkan</li>";
    echo "</ol>";
    echo "<a href='admin/pesanan.php' class='btn'>Lihat Halaman Pesanan</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='box error'>";
    echo "<h2>❌ Error!</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

echo "<div style='margin-top:2rem;text-align:center;color:#666'>";
echo "<p>Script ini hanya perlu dijalankan <strong>SEKALI</strong>.</p>";
echo "<p><a href='admin/dashboard.php'>← Kembali ke Dashboard</a></p>";
echo "</div>";

echo "</body></html>";
?>
