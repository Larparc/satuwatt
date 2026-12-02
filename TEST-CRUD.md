# ✅ Checklist Test CRUD - SatuWATT

Gunakan checklist ini untuk memastikan **SEMUA data masuk ke database**!

---

## 🎯 Test 1: CRUD Menu/Produk (5 menit)

### ✅ CREATE - Tambah Produk

**Langkah:**
1. Buka: `http://localhost/satuwatt/admin/login.php`
2. Login: `admin` / `admin123`
3. Klik **"Data Menu"** di sidebar
4. Klik tombol **"+ Tambah Produk"**
5. Isi form:
   - Nama: `Test Kopi Susu`
   - Kategori: Pilih "Kopi" atau apapun
   - Harga: `25000` atau `25.000` (pakai titik juga bisa!)
   - Deskripsi: `Kopi susu enak dan creamy`
   - Tersedia: Centang
6. Klik **"Simpan"**

**Verifikasi di phpMyAdmin:**
1. Buka: `http://localhost/phpmyadmin`
2. Database: Klik **"satuwatt"**
3. Tabel: Klik **"products"**
4. Tab: **"Browse"**
5. **✅ CARI "Test Kopi Susu" di daftar - HARUS ADA!**

```sql
-- Query manual untuk cek:
SELECT * FROM products WHERE nama LIKE '%Test Kopi Susu%';
```

**Expected Result:** 1 baris data dengan nama "Test Kopi Susu" ✅

---

### ✅ UPDATE - Edit Produk

**Langkah:**
1. Di halaman **Data Menu**
2. Cari produk "Test Kopi Susu"
3. Klik tombol **pensil (Edit)**
4. Ubah harga jadi: `30000`
5. Ubah deskripsi jadi: `Kopi susu premium`
6. Klik **"Simpan"**

**Verifikasi di phpMyAdmin:**
1. Refresh halaman phpMyAdmin (F5)
2. Lihat row "Test Kopi Susu"
3. **✅ Harga HARUS 30000**
4. **✅ Deskripsi HARUS "Kopi susu premium"**

```sql
-- Query manual:
SELECT nama, harga, deskripsi FROM products WHERE nama = 'Test Kopi Susu';
-- Expected: harga = 30000, deskripsi = "Kopi susu premium"
```

---

### ✅ UPDATE - Toggle Ketersediaan

**Langkah:**
1. Di halaman **Data Menu**
2. Cari "Test Kopi Susu"
3. Klik **toggle switch "Tersedia/Habis"**
4. Toggle jadi OFF (Habis)

**Verifikasi di phpMyAdmin:**
1. Refresh phpMyAdmin
2. Lihat kolom **"tersedia"**
3. **✅ Nilai HARUS 0 (Habis)**

```sql
SELECT nama, tersedia FROM products WHERE nama = 'Test Kopi Susu';
-- Expected: tersedia = 0
```

---

### ✅ DELETE - Hapus Produk

**Langkah:**
1. Di halaman **Data Menu**
2. Cari "Test Kopi Susu"
3. Klik tombol **tempat sampah (Hapus)**
4. Konfirmasi "Ya, Hapus"

**Verifikasi di phpMyAdmin:**
1. Refresh phpMyAdmin
2. Cek tabel products
3. **✅ "Test Kopi Susu" HILANG atau kolom "dihapus" = 1**

```sql
-- Jika sudah pernah ada di pesanan:
SELECT nama, dihapus FROM products WHERE nama = 'Test Kopi Susu';
-- Expected: dihapus = 1

-- Jika belum pernah dipesan:
SELECT * FROM products WHERE nama = 'Test Kopi Susu';
-- Expected: 0 rows (tidak ada data)
```

---

## 🎯 Test 2: CRUD Pesanan (7 menit)

### ✅ CREATE - Customer Buat Pesanan

**Langkah Customer:**
1. Buka: `http://localhost/satuwatt/pesan.php`
2. Pilih: **"Dine-in"**
3. Pilih kategori (misal: Kopi)
4. Klik produk (misal: Americano)
5. Pilih variasi (Ukuran: Medium, Es: Yes)
6. Qty: 2
7. Klik **"Tambah ke Keranjang"**
8. Klik **"Lihat Keranjang"**
9. Klik **"Checkout"**
10. Pilih **"Lanjut Tanpa Member"**
11. Metode: **Tunai**
12. Atas Nama: `Test Customer`
13. Klik **"Konfirmasi Pesanan"**
14. **✅ Muncul halaman "Pesanan Berhasil" dengan NOMOR PESANAN**

**Verifikasi di phpMyAdmin:**

1. **Tabel orders:**
```sql
SELECT * FROM orders ORDER BY id DESC LIMIT 1;
-- ✅ HARUS ada 1 baris baru dengan atas_nama = "Test Customer"
-- ✅ Catat nomor pesanan (kolom "nomor")
```

2. **Tabel order_items:**
```sql
SELECT * FROM order_items WHERE order_id = (SELECT MAX(id) FROM orders);
-- ✅ HARUS ada item dengan qty = 2
```

3. **Tabel order_status_log:**
```sql
SELECT * FROM order_status_log WHERE order_id = (SELECT MAX(id) FROM orders);
-- ✅ HARUS ada 1 baris dengan status = "menunggu_pembayaran"
```

---

### ✅ UPDATE - Konfirmasi Pembayaran

**Langkah Admin/Kasir:**
1. Login: `kasir` / `kasir123`
2. Klik **"Display Pesanan Masuk"**
3. Cari pesanan "Test Customer"
4. Klik pesanan tersebut
5. Klik **"Konfirmasi Pembayaran"**
6. Konfirmasi "Ya, sudah dibayar"

**Verifikasi di phpMyAdmin:**
```sql
SELECT nomor, status, dibayar_at FROM orders WHERE atas_nama = 'Test Customer';
-- ✅ status HARUS "diproses"
-- ✅ dibayar_at HARUS ada nilai (tidak NULL)
```

---

### ✅ UPDATE - Tandai Selesai

**Langkah:**
1. Masih di detail pesanan
2. Klik **"Tandai Selesai"**
3. Konfirmasi

**Verifikasi di phpMyAdmin:**
```sql
SELECT nomor, status, selesai_at FROM orders WHERE atas_nama = 'Test Customer';
-- ✅ status HARUS "selesai"
-- ✅ selesai_at HARUS ada nilai
```

---

### ✅ DELETE - Hapus Pesanan (Admin Only)

**Langkah:**
1. Login sebagai **admin** (bukan kasir)
2. Buka pesanan "Test Customer"
3. Klik **"Hapus Pesanan"**
4. Konfirmasi

**Verifikasi di phpMyAdmin:**
```sql
SELECT * FROM orders WHERE atas_nama = 'Test Customer';
-- ✅ 0 rows (tidak ada data) - TERHAPUS!
```

---

## 🎯 Test 3: CRUD Variasi (5 menit)

### ✅ CREATE - Tambah Grup Variasi

**Langkah:**
1. Login admin
2. Klik **"Variasi Produk"**
3. Klik **"+ Tambah Variasi"**
4. Nama: `Level Pedas`
5. Tipe: **Pilih 1**
6. Wajib: Centang
7. Klik **"Simpan"**

**Verifikasi di phpMyAdmin:**
```sql
SELECT * FROM option_groups WHERE nama = 'Level Pedas';
-- ✅ HARUS ada 1 baris
```

---

### ✅ CREATE - Tambah Pilihan

**Langkah:**
1. Di halaman Variasi, cari "Level Pedas"
2. Klik **"+ Tambah Pilihan"**
3. Nama: `Tidak Pedas`
4. Harga tambahan: 0
5. Default: Centang
6. Simpan
7. Ulangi untuk: `Sedang` (+2000), `Pedas Banget` (+5000)

**Verifikasi di phpMyAdmin:**
```sql
SELECT o.nama, o.harga_tambahan 
FROM options o 
JOIN option_groups g ON g.id = o.group_id 
WHERE g.nama = 'Level Pedas';
-- ✅ HARUS ada 3 baris
```

---

### ✅ DELETE - Hapus Variasi

**Langkah:**
1. Cari "Level Pedas"
2. Klik tombol **Hapus Grup**
3. Konfirmasi

**Verifikasi:**
```sql
SELECT * FROM option_groups WHERE nama = 'Level Pedas';
-- ✅ 0 rows - TERHAPUS!
```

---

## 🎯 Test 4: CRUD Member (3 menit)

### ✅ CREATE - Daftar Member

**Langkah:**
1. Buka: `http://localhost/satuwatt/pesan.php`
2. Pilih produk → Checkout
3. Pilih **"Daftar Member"**
4. Nama: `Test Member Baru`
5. Telepon: `081999888777`
6. Klik **"Daftar"**

**Verifikasi di phpMyAdmin:**
```sql
SELECT * FROM members WHERE telepon = '081999888777';
-- ✅ HARUS ada 1 baris dengan nama "Test Member Baru"
```

---

### ✅ READ - Login Member

**Langkah:**
1. Buka checkout lagi
2. Pilih **"Sudah Punya Member"**
3. Nama: `Test Member Baru`
4. 4 Digit: `8777` (4 digit terakhir dari 081999888777)
5. Klik **"Login"**

**Expected:** Member berhasil login dan nama muncul di checkout ✅

---

## 🎯 Test 5: CRUD Karyawan (3 menit)

### ✅ CREATE - Tambah Karyawan

**Langkah:**
1. Login admin
2. Klik **"Data Karyawan"**
3. Klik **"+ Tambah Karyawan"**
4. Nama: `Test Karyawan`
5. Username: `testkaryawan`
6. Password: `test123`
7. Peran: Kasir
8. Kontak: `081234567890`
9. Status: Aktif
10. Klik **"Simpan"**

**Verifikasi di phpMyAdmin:**
```sql
SELECT nama, username, peran, aktif FROM employees WHERE username = 'testkaryawan';
-- ✅ HARUS ada 1 baris
```

---

### ✅ UPDATE - Nonaktifkan Karyawan

**Langkah:**
1. Di Data Karyawan
2. Cari "Test Karyawan"
3. Klik **toggle "Aktif/Nonaktif"** jadi OFF

**Verifikasi:**
```sql
SELECT nama, aktif FROM employees WHERE username = 'testkaryawan';
-- ✅ aktif HARUS 0
```

---

## 📊 Summary Checklist

Centang jika sudah test dan **data masuk ke database**:

### Menu/Produk
- [ ] CREATE produk → Data ada di phpMyAdmin
- [ ] UPDATE produk → Perubahan tersimpan
- [ ] UPDATE toggle tersedia → Status berubah di DB
- [ ] DELETE produk → Data terhapus/terarsip

### Pesanan
- [ ] CREATE pesanan (customer) → Data di orders & order_items
- [ ] UPDATE konfirmasi bayar → Status jadi "diproses"
- [ ] UPDATE selesai → Status jadi "selesai"
- [ ] DELETE pesanan → Data terhapus

### Variasi
- [ ] CREATE grup variasi → Data di option_groups
- [ ] CREATE pilihan → Data di options
- [ ] DELETE variasi → Data terhapus

### Member
- [ ] CREATE member → Data di members
- [ ] READ login member → Data ter-fetch

### Karyawan
- [ ] CREATE karyawan → Data di employees
- [ ] UPDATE nonaktifkan → Status berubah

---

## ✅ Jika Semua Checklist Tercentang:

**🎉 SELAMAT! SEMUA CRUD BERFUNGSI 100%!**

Semua data dari aplikasi web **PASTI MASUK** ke database MySQL dan bisa dilihat di phpMyAdmin!

---

## 🐛 Jika Ada yang Gagal:

1. Cek error message di browser
2. Jalankan `test-koneksi.php`
3. Cek console browser (F12)
4. Lihat file `CRUD-LENGKAP.md` untuk detail
5. Pastikan Laragon MySQL sudah Start

---

**Happy Testing! 🚀**
