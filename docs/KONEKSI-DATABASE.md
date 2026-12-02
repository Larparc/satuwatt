# 📚 Panduan Koneksi Database - SatuWATT

## 🎯 Ringkasan

Project SatuWATT menggunakan **2 jenis koneksi database**:
1. **PDO** (Recommended) - Koneksi modern dan aman via `includes/db.php`
2. **MySQLi** (Legacy) - Koneksi lama via `koneksi.php`

---

## ✅ Metode Rekomendasi: PDO via Bootstrap

### Cara Menggunakan

Setiap file PHP **wajib** include bootstrap di baris pertama:

```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Sekarang Anda bisa langsung pakai fungsi database
$products = q_all('SELECT * FROM products WHERE tersedia = 1');
```

### Fungsi Database yang Tersedia

#### 1. `db()` - Get PDO Connection
```php
$pdo = db(); // koneksi dengan database
$pdo = db(false); // koneksi tanpa select database (untuk install)
```

#### 2. `q()` - Execute Query
```php
// INSERT
q('INSERT INTO products (nama, harga) VALUES (?, ?)', ['Kopi Susu', 25000]);

// UPDATE
q('UPDATE products SET harga = ? WHERE id = ?', [30000, 1]);

// DELETE
q('DELETE FROM products WHERE id = ?', [1]);

// Get PDOStatement
$stmt = q('SELECT * FROM products');
```

#### 3. `q_all()` - Get All Rows
```php
// Ambil semua produk
$products = q_all('SELECT * FROM products');

// Dengan parameter
$products = q_all('SELECT * FROM products WHERE category_id = ?', [1]);

// Contoh output:
// [
//   ['id' => 1, 'nama' => 'Kopi Susu', 'harga' => 25000],
//   ['id' => 2, 'nama' => 'Thai Tea', 'harga' => 20000],
// ]
```

#### 4. `q_one()` - Get Single Row
```php
// Ambil satu produk
$product = q_one('SELECT * FROM products WHERE id = ?', [1]);

// Contoh output:
// ['id' => 1, 'nama' => 'Kopi Susu', 'harga' => 25000]

// Jika tidak ada: null
```

#### 5. `q_val()` - Get Single Value
```php
// Hitung total produk
$total = q_val('SELECT COUNT(*) FROM products');

// Ambil harga produk
$harga = q_val('SELECT harga FROM products WHERE id = ?', [1]);

// Contoh output: 25000 (integer/string tergantung tipe kolom)
// Jika tidak ada: null
```

### Contoh Penggunaan Lengkap

```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';

// 1. BACA DATA (SELECT)
// Ambil semua kategori
$categories = q_all('SELECT * FROM categories ORDER BY urutan');

// Ambil produk berdasarkan kategori
$products = q_all('SELECT * FROM products WHERE category_id = ? AND tersedia = 1', [1]);

// Ambil satu member
$member = q_one('SELECT * FROM members WHERE telepon = ?', ['081234567890']);

// Hitung total pesanan hari ini
$today = date('Y-m-d');
$total_orders = q_val('SELECT COUNT(*) FROM orders WHERE DATE(created_at) = ?', [$today]);

// 2. TULIS DATA (INSERT)
q('INSERT INTO categories (nama, ikon, urutan) VALUES (?, ?, ?)', 
  ['Minuman Dingin', 'cup-soda', 1]);

$new_id = db()->lastInsertId(); // ID yang baru dibuat

// 3. UPDATE DATA
q('UPDATE products SET harga = ?, tersedia = ? WHERE id = ?', 
  [30000, 1, 5]);

// 4. DELETE DATA
q('DELETE FROM products WHERE id = ?', [5]);

// 5. TRANSACTION (untuk operasi yang kompleks)
try {
    db()->beginTransaction();
    
    // Kurangi stok
    q('UPDATE products SET stok = stok - ? WHERE id = ?', [1, 10]);
    
    // Tambah pesanan
    q('INSERT INTO orders (nomor, total) VALUES (?, ?)', ['SW-001', 25000]);
    
    db()->commit(); // Simpan semua perubahan
} catch (Exception $e) {
    db()->rollBack(); // Batalkan semua perubahan jika error
    echo "Error: " . $e->getMessage();
}
```

---

## ⚠️ Metode Legacy: MySQLi via koneksi.php

### ⚠️ PERHATIAN
File `koneksi.php` hanya untuk **backward compatibility**. 
**TIDAK DISARANKAN** untuk kode baru!

### Cara Menggunakan (Jika Terpaksa)

```php
<?php
require_once __DIR__ . '/koneksi.php';

// Sekarang variabel $conn tersedia

// SELECT
$result = mysqli_query($conn, "SELECT * FROM products");
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);

// INSERT
mysqli_query($conn, "INSERT INTO products (nama, harga) VALUES ('Kopi', 25000)");

// UPDATE
mysqli_query($conn, "UPDATE products SET harga = 30000 WHERE id = 1");

// DELETE
mysqli_query($conn, "DELETE FROM products WHERE id = 1");

// JANGAN lupa escape untuk mencegah SQL Injection
$id = mysqli_real_escape_string($conn, $_GET['id']);
```

### Fungsi Helper mysqli_execute()

Untuk prepared statement (lebih aman):

```php
<?php
require_once __DIR__ . '/koneksi.php';

// SELECT dengan parameter
$result = mysqli_execute($conn, 
    "SELECT * FROM products WHERE category_id = ?", 
    [1], 
    'i' // i=integer, s=string, d=double
);

// INSERT dengan parameter
mysqli_execute($conn, 
    "INSERT INTO products (nama, harga, category_id) VALUES (?, ?, ?)", 
    ['Kopi Susu', 25000, 1],
    'sii' // string, integer, integer
);

// Auto-detect types (tidak perlu parameter ke-3)
mysqli_execute($conn, 
    "UPDATE products SET harga = ? WHERE id = ?", 
    [30000, 1]
);
```

---

## 🔄 Migrasi dari MySQLi ke PDO

### Before (MySQLi)
```php
<?php
require_once 'koneksi.php';

$result = mysqli_query($conn, "SELECT * FROM products WHERE id = " . $_GET['id']);
$product = mysqli_fetch_assoc($result);
```

### After (PDO)
```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$product = q_one('SELECT * FROM products WHERE id = ?', [(int)$_GET['id']]);
```

### Keuntungan PDO:
✅ Lebih aman (prepared statements default)  
✅ Lebih singkat dan mudah dibaca  
✅ Exception handling yang lebih baik  
✅ Support multiple database engines  
✅ Named parameters (:name)  

---

## 🔐 Keamanan SQL Injection

### ❌ JANGAN PERNAH lakukan ini:
```php
// BAHAYA! User bisa inject SQL
$id = $_GET['id'];
q("SELECT * FROM products WHERE id = $id");

// BAHAYA! Concat string langsung
$name = $_POST['nama'];
q("INSERT INTO products (nama) VALUES ('$name')");
```

### ✅ SELALU gunakan prepared statements:
```php
// AMAN! Parameter otomatis di-escape
$id = $_GET['id'];
$product = q_one('SELECT * FROM products WHERE id = ?', [$id]);

// AMAN! Prepared statement mencegah injection
$name = $_POST['nama'];
q('INSERT INTO products (nama) VALUES (?)', [$name]);
```

---

## 📁 Struktur File Database

```
satuwatt/
├── config.php              # Konfigurasi database (DB_HOST, DB_NAME, dll)
├── koneksi.php            # ⚠️ Legacy MySQLi (jangan gunakan untuk kode baru)
├── includes/
│   ├── bootstrap.php      # ✅ Include ini di setiap file!
│   ├── db.php            # ✅ Fungsi PDO: db(), q(), q_all(), q_one(), q_val()
│   ├── auth.php          # Fungsi authentication
│   ├── cart.php          # Fungsi keranjang
│   ├── orders.php        # Fungsi pesanan
│   └── helpers.php       # Helper functions
└── database/
    └── schema.sql         # Database schema
```

---

## 🚀 Quick Start untuk File Baru

```php
<?php
/**
 * Deskripsi file Anda
 */
require_once __DIR__ . '/includes/bootstrap.php';

// Cek apakah user sudah login (untuk halaman admin)
$e = require_page('nama-halaman'); // otomatis redirect jika belum login

// Ambil data dari database
$data = q_all('SELECT * FROM products WHERE tersedia = 1');

// Tampilkan HTML
html_head('Judul Halaman', 'class-css');
?>

<h1>Halaman Anda</h1>

<?php foreach ($data as $item): ?>
    <div><?= e($item['nama']) ?></div>
<?php endforeach; ?>

<?php html_foot(); ?>
```

---

## 🔧 Troubleshooting

### Error: "Database tidak ditemukan"
**Solusi:** Buka `install.php` di browser untuk membuat database otomatis.

### Error: "Cannot connect to MySQL"
**Solusi:** 
1. Pastikan Laragon MySQL sudah **Start**
2. Cek konfigurasi di `config.php` (DB_HOST, DB_USER, DB_PASS)

### Error: "Call to undefined function q()"
**Solusi:** Pastikan Anda sudah `require_once __DIR__ . '/includes/bootstrap.php';`

### Error: "SQLSTATE[HY000] [1049] Unknown database"
**Solusi:** Database belum dibuat. Buka `install.php` untuk install.

---

## 📞 Bantuan

Jika ada pertanyaan atau masalah:
1. Baca dokumentasi di file ini
2. Lihat contoh di file-file yang sudah ada (index.php, menu.php, dll)
3. Cek file `includes/db.php` untuk detail implementasi

---

**Dibuat untuk Project SatuWATT**  
_Sistem Informasi Pemesanan Mandiri Cafe_
