<?php
/**
 * DEBUG FORM - Untuk cek apakah data POST masuk dan query berhasil
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('menu');

echo "<h1>DEBUG FORM TAMBAH PRODUK</h1>";
echo "<hr>";

// Test 1: Cek koneksi database
echo "<h2>Test 1: Koneksi Database</h2>";
try {
    $pdo = db();
    echo "✅ Koneksi database BERHASIL<br>";
    echo "Database: " . DB_NAME . "<br>";
} catch (Exception $e) {
    echo "❌ Koneksi GAGAL: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Cek kategori
echo "<hr><h2>Test 2: Kategori Tersedia</h2>";
$cats = q_all('SELECT * FROM categories ORDER BY urutan');
echo "Total kategori: " . count($cats) . "<br>";
if (count($cats) > 0) {
    echo "✅ Kategori tersedia<br>";
    foreach ($cats as $c) {
        echo "- ID: {$c['id']}, Nama: {$c['nama']}<br>";
    }
} else {
    echo "❌ TIDAK ADA KATEGORI! Jalankan install.php dulu<br>";
}

// Test 3: Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<hr><h2>Test 3: Data POST Diterima</h2>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // Test 4: Proses Insert
    echo "<hr><h2>Test 4: Proses Insert</h2>";
    
    $nama = $_POST['nama'] ?? '';
    $harga_raw = $_POST['harga'] ?? '';
    $harga = preg_replace('/[^\d]/', '', $harga_raw);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $deskripsi = $_POST['deskripsi'] ?? '';
    
    echo "Nama: $nama<br>";
    echo "Harga Input: $harga_raw<br>";
    echo "Harga Clean: $harga<br>";
    echo "Kategori ID: $category_id<br>";
    echo "Deskripsi: $deskripsi<br>";
    echo "<br>";
    
    // Validasi
    $errors = [];
    if ($nama === '') $errors[] = "Nama kosong";
    if ($harga === '' || !ctype_digit($harga)) $errors[] = "Harga invalid: '$harga'";
    if ($category_id <= 0) $errors[] = "Kategori invalid";
    
    if (!empty($errors)) {
        echo "❌ VALIDASI GAGAL:<br>";
        foreach ($errors as $err) {
            echo "- $err<br>";
        }
    } else {
        echo "✅ Validasi BERHASIL<br><br>";
        
        // Generate kode
        $n = (int)q_val('SELECT COALESCE(MAX(id),0) + 1 FROM products');
        $kode = sprintf('PRD-%03d', $n);
        
        echo "Kode produk: $kode<br>";
        
        // Try INSERT
        try {
            echo "<br><strong>Mencoba INSERT ke database...</strong><br>";
            
            $sql = 'INSERT INTO products (kode, category_id, nama, deskripsi, harga, foto, tersedia, dihapus, created_at) VALUES (?,?,?,?,?,?,?,0,?)';
            $params = [$kode, $category_id, $nama, $deskripsi ?: null, (int)$harga, null, 1, date('Y-m-d H:i:s')];
            
            echo "SQL: " . htmlspecialchars($sql) . "<br>";
            echo "Params: " . htmlspecialchars(json_encode($params)) . "<br><br>";
            
            q($sql, $params);
            $new_id = db()->lastInsertId();
            
            echo "<div style='background:#c6f6d5;padding:1rem;border-radius:8px;margin:1rem 0'>";
            echo "✅✅✅ <strong>INSERT BERHASIL!</strong><br>";
            echo "ID Produk Baru: <strong>$new_id</strong><br>";
            echo "</div>";
            
            // Verifikasi
            $check = q_one('SELECT * FROM products WHERE id = ?', [$new_id]);
            if ($check) {
                echo "<h3>✅ Verifikasi: Data ADA di database!</h3>";
                echo "<pre>";
                print_r($check);
                echo "</pre>";
                
                echo "<p><strong>Buka phpMyAdmin untuk melihat:</strong><br>";
                echo "<code>SELECT * FROM products WHERE id = $new_id;</code></p>";
            } else {
                echo "⚠️ WARNING: Insert berhasil tapi data tidak ditemukan!<br>";
            }
            
        } catch (Exception $e) {
            echo "<div style='background:#fed7d7;padding:1rem;border-radius:8px'>";
            echo "❌❌❌ <strong>INSERT GAGAL!</strong><br>";
            echo "Error: " . htmlspecialchars($e->getMessage()) . "<br>";
            echo "SQL State: " . htmlspecialchars($e->getCode()) . "<br>";
            echo "</div>";
            
            echo "<pre>";
            echo $e->getTraceAsString();
            echo "</pre>";
        }
    }
} else {
    // Show form
    echo "<hr><h2>Form Tambah Produk (DEBUG)</h2>";
    echo "<form method='post' style='max-width:600px;margin:2rem 0'>";
    echo "<div style='margin:1rem 0'>";
    echo "<label><strong>Nama Produk:</strong></label><br>";
    echo "<input type='text' name='nama' value='Test Produk Debug' style='width:100%;padding:0.5rem;font-size:1rem' required>";
    echo "</div>";
    
    echo "<div style='margin:1rem 0'>";
    echo "<label><strong>Kategori:</strong></label><br>";
    echo "<select name='category_id' style='width:100%;padding:0.5rem;font-size:1rem'>";
    foreach ($cats as $c) {
        echo "<option value='{$c['id']}'>{$c['nama']}</option>";
    }
    echo "</select>";
    echo "</div>";
    
    echo "<div style='margin:1rem 0'>";
    echo "<label><strong>Harga:</strong></label><br>";
    echo "<input type='text' name='harga' value='25000' style='width:100%;padding:0.5rem;font-size:1rem' required>";
    echo "</div>";
    
    echo "<div style='margin:1rem 0'>";
    echo "<label><strong>Deskripsi:</strong></label><br>";
    echo "<textarea name='deskripsi' style='width:100%;padding:0.5rem;font-size:1rem' rows='3'>Produk test untuk debug koneksi database</textarea>";
    echo "</div>";
    
    echo "<button type='submit' style='background:#4299e1;color:white;padding:1rem 2rem;font-size:1rem;border:none;border-radius:6px;cursor:pointer'>TEST INSERT</button>";
    echo "</form>";
    
    echo "<p style='background:#fef3c7;padding:1rem;border-radius:6px'>";
    echo "<strong>📌 Instruksi:</strong><br>";
    echo "1. Klik tombol 'TEST INSERT'<br>";
    echo "2. Lihat hasilnya di bawah form<br>";
    echo "3. Jika berhasil, buka phpMyAdmin dan cek tabel 'products'<br>";
    echo "4. Jika gagal, screenshot error dan kirim ke saya";
    echo "</p>";
}

echo "<hr>";
echo "<p><a href='menu.php'>← Kembali ke Data Menu</a></p>";
