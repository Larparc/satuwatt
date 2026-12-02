<?php
/**
 * DEBUG INSERT - Test apakah INSERT berfungsi
 * Buka: http://localhost/satuwatt/debug-insert.php
 */

require_once __DIR__ . '/includes/bootstrap.php';

// Cek koneksi
echo "<h1>🔍 Debug Insert Test</h1>";
echo "<style>body{font-family:sans-serif;padding:2rem;background:#f5f5f5}
      .box{background:white;padding:1.5rem;margin:1rem 0;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
      .success{background:#d4edda;border-left:4px solid #28a745}
      .error{background:#f8d7da;border-left:4px solid #dc3545}
      .info{background:#d1ecf1;border-left:4px solid #17a2b8}
      pre{background:#f8f9fa;padding:1rem;border-radius:4px;overflow-x:auto}
      </style>";

echo "<div class='box info'>";
echo "<strong>📋 Test Configuration:</strong><br>";
echo "Database: <code>" . DB_NAME . "</code><br>";
echo "Host: <code>" . DB_HOST . "</code><br>";
echo "User: <code>" . DB_USER . "</code>";
echo "</div>";

// Test 1: Koneksi
echo "<div class='box'>";
echo "<h2>Test 1: Koneksi Database</h2>";
try {
    $pdo = db();
    echo "<div class='success'>✅ Koneksi berhasil!</div>";
    
    // Cek database yang sedang digunakan
    $current_db = q_val('SELECT DATABASE()');
    echo "Database aktif: <strong>$current_db</strong><br>";
    
    if ($current_db !== DB_NAME) {
        echo "<div class='error'>⚠️ WARNING: Database aktif berbeda dengan config!</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Koneksi gagal: " . htmlspecialchars($e->getMessage()) . "</div>";
    exit;
}
echo "</div>";

// Test 2: Cek Tabel Products
echo "<div class='box'>";
echo "<h2>Test 2: Tabel Products</h2>";
try {
    $count = q_val('SELECT COUNT(*) FROM products');
    echo "<div class='success'>✅ Tabel products ditemukan!</div>";
    echo "Total produk saat ini: <strong>$count</strong><br>";
    
    // Tampilkan 5 produk terakhir
    $recent = q_all('SELECT id, kode, nama, harga, created_at FROM products ORDER BY id DESC LIMIT 5');
    if ($recent) {
        echo "<h3>5 Produk Terakhir:</h3>";
        echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%'>";
        echo "<tr><th>ID</th><th>Kode</th><th>Nama</th><th>Harga</th><th>Created At</th></tr>";
        foreach ($recent as $p) {
            echo "<tr>";
            echo "<td>{$p['id']}</td>";
            echo "<td>{$p['kode']}</td>";
            echo "<td>" . htmlspecialchars($p['nama']) . "</td>";
            echo "<td>" . number_format($p['harga']) . "</td>";
            echo "<td>{$p['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='info'>ℹ️ Belum ada produk di database.</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
echo "</div>";

// Test 3: INSERT Test
echo "<div class='box'>";
echo "<h2>Test 3: Test INSERT Produk Baru</h2>";

try {
    $test_nama = 'TEST INSERT - ' . date('H:i:s');
    $test_kode = 'TEST-' . time();
    $test_harga = 99999;
    
    echo "<div class='info'>";
    echo "📝 Akan insert produk test:<br>";
    echo "Nama: <strong>$test_nama</strong><br>";
    echo "Kode: <strong>$test_kode</strong><br>";
    echo "Harga: <strong>$test_harga</strong>";
    echo "</div>";
    
    // Get kategori pertama
    $kategori_id = q_val('SELECT id FROM categories LIMIT 1');
    
    if (!$kategori_id) {
        echo "<div class='error'>❌ Tidak ada kategori! Jalankan install.php dulu.</div>";
    } else {
        // INSERT
        q('INSERT INTO products (kode, category_id, nama, deskripsi, harga, foto, tersedia, dihapus, created_at) 
           VALUES (?, ?, ?, ?, ?, NULL, 1, 0, ?)',
          [$test_kode, $kategori_id, $test_nama, 'Produk test otomatis', $test_harga, date('Y-m-d H:i:s')]);
        
        $new_id = db()->lastInsertId();
        
        echo "<div class='success'>✅ INSERT BERHASIL! ID baru: <strong>$new_id</strong></div>";
        
        // Verifikasi
        $verify = q_one('SELECT * FROM products WHERE id = ?', [$new_id]);
        
        if ($verify) {
            echo "<h3>✅ Verifikasi Data Tersimpan:</h3>";
            echo "<pre>";
            print_r($verify);
            echo "</pre>";
            
            echo "<div class='success'>";
            echo "<strong>🎉 KESIMPULAN: INSERT KE DATABASE BERFUNGSI 100%!</strong><br>";
            echo "Data berhasil masuk ke tabel products.";
            echo "</div>";
            
            // Cleanup
            q('DELETE FROM products WHERE id = ?', [$new_id]);
            echo "<div class='info'>🧹 Data test sudah dihapus (cleanup)</div>";
        } else {
            echo "<div class='error'>❌ ANOMALI: INSERT sukses tapi data tidak ditemukan!</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ INSERT GAGAL: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<pre>Stack trace:\n" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
echo "</div>";

// Test 4: Cek Produk yang baru ditambahkan via admin
echo "<div class='box'>";
echo "<h2>Test 4: Produk Ditambahkan dalam 1 Jam Terakhir</h2>";
try {
    $recent_hour = q_all('SELECT id, kode, nama, harga, created_at FROM products WHERE created_at >= NOW() - INTERVAL 1 HOUR ORDER BY id DESC');
    
    if ($recent_hour) {
        echo "<div class='success'>✅ Ditemukan " . count($recent_hour) . " produk dalam 1 jam terakhir:</div>";
        echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%'>";
        echo "<tr><th>ID</th><th>Kode</th><th>Nama</th><th>Harga</th><th>Waktu</th></tr>";
        foreach ($recent_hour as $p) {
            echo "<tr>";
            echo "<td>{$p['id']}</td>";
            echo "<td>{$p['kode']}</td>";
            echo "<td>" . htmlspecialchars($p['nama']) . "</td>";
            echo "<td>" . number_format($p['harga']) . "</td>";
            echo "<td>{$p['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='error'>⚠️ TIDAK ADA produk yang ditambahkan dalam 1 jam terakhir!</div>";
        echo "<p>Jika Anda baru saja menambah produk via admin dan tidak muncul di sini, berarti:</p>";
        echo "<ol>";
        echo "<li>INSERT tidak berhasil (ada error yang tidak terlihat)</li>";
        echo "<li>Database yang berbeda</li>";
        echo "<li>Transaction rollback (ada error di tengah proses)</li>";
        echo "</ol>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
echo "</div>";

echo "<hr>";
echo "<div class='box info'>";
echo "<h2>🎯 Langkah Selanjutnya:</h2>";
echo "<ol>";
echo "<li><strong>Test INSERT di atas BERHASIL?</strong> Jika ya, berarti sistem database OK.</li>";
echo "<li><strong>Coba tambah produk via admin</strong>: <a href='admin/menu-form.php'>Tambah Produk</a></li>";
echo "<li><strong>Setelah save, kembali ke halaman ini dan refresh</strong> untuk melihat apakah masuk.</li>";
echo "<li><strong>Jika test INSERT sukses tapi admin form tidak masuk</strong>, berarti ada masalah di form/validation.</li>";
echo "</ol>";
echo "</div>";
?>
