# ✅ Update Status Pesanan - Tambah "Dibatalkan"

## 🎯 Perubahan

Status pesanan sekarang ada **4 status**:

### Status Lama (3 status):
1. Menunggu Pembayaran
2. Diproses
3. Selesai

### Status Baru (4 status):
1. **Dibatalkan** ← BARU!
2. Menunggu Pembayaran
3. Diproses
4. Selesai

---

## 📋 Cara Install Update

### **Step 1: Login sebagai Admin**
```
http://localhost/satuwatt/admin/login.php
Username: admin
Password: admin123
```

### **Step 2: Jalankan Script Update Database**
```
http://localhost/satuwatt/update-status-pesanan.php
```

Script ini akan:
- ✅ Update kolom `orders.status` untuk include "dibatalkan"
- ✅ Update kolom `order_status_log.status`
- ✅ Menampilkan statistik pesanan per status

**PENTING:** Script ini hanya perlu dijalankan **SEKALI**!

---

## 🎨 Fitur Baru

### 1. Tombol "Batalkan Pesanan"

Di halaman detail pesanan (`admin/pesanan.php?id=X`):

**Status "Menunggu Pembayaran":**
- ✅ Tombol "Konfirmasi Pembayaran" (hijau)
- ✅ Tombol "Batalkan Pesanan" (merah) ← BARU!

**Status "Diproses":**
- ✅ Tombol "Tandai Selesai" (hijau)
- ✅ Tombol "Batalkan Pesanan" (merah) ← BARU!

**Status "Dibatalkan":**
- Badge merah: "Pesanan Dibatalkan"
- Tidak ada tombol aksi

**Status "Selesai":**
- Badge hijau: "Pesanan Selesai"
- Tidak ada tombol batalkan (pesanan selesai tidak bisa dibatalkan)

### 2. Tab "Dibatalkan" di Daftar Pesanan

Di halaman `admin/pesanan.php`:

Tabs sekarang menampilkan:
- **Perlu ditangani** (Menunggu Pembayaran + Diproses)
- **Dibatalkan** ← BARU!
- **Menunggu Pembayaran**
- **Diproses**
- **Selesai**
- **Semua**

### 3. Badge Merah untuk Status Dibatalkan

Pesanan dengan status "Dibatalkan" menampilkan:
- Icon: ❌ (x-circle)
- Warna: Merah
- Label: "Dibatalkan"

---

## 🔄 Alur Status Pesanan Baru

```
Customer Order
     ↓
[Menunggu Pembayaran] ←─────┐
     ↓ (Konfirmasi)          │ (Batalkan)
     │                       │
[Diproses] ←─────────────────┤
     ↓ (Tandai Selesai)      │
     │                       ↓
[Selesai]            [Dibatalkan]
                       (FINAL)
```

**Catatan:**
- Pesanan "Dibatalkan" adalah **status final** (tidak bisa diubah lagi)
- Pesanan "Selesai" **TIDAK BISA** dibatalkan
- Batalkan hanya tersedia untuk status: Menunggu Pembayaran & Diproses

---

## 📊 Statistik Dashboard

Dashboard (`admin/dashboard.php`) sekarang menampilkan:

**Card "Menunggu Pembayaran":**
- Hanya pesanan dengan status "menunggu_pembayaran"
- **TIDAK include** pesanan dibatalkan

**Card "Sedang Diproses":**
- Hanya pesanan dengan status "diproses"

**Pesanan Dibatalkan:**
- Bisa dilihat di tab "Dibatalkan" di halaman pesanan
- Tidak mempengaruhi statistik penjualan

---

## 🗄️ Perubahan Database

### Tabel `orders`

**Kolom `status` - ENUM:**

**Sebelum:**
```sql
ENUM('menunggu_pembayaran','diproses','selesai')
```

**Sesudah:**
```sql
ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai')
```

### Tabel `order_status_log`

**Kolom `status` - ENUM:**

**Sebelum:**
```sql
ENUM('menunggu_pembayaran','diproses','selesai')
```

**Sesudah:**
```sql
ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai')
```

---

## 💡 Use Case: Kapan Batalkan Pesanan?

### Scenario 1: Customer Tidak Jadi Memesan
1. Customer order via kiosk
2. Customer pergi (tidak jadi bayar)
3. Kasir buka pesanan → Klik "Batalkan Pesanan"
4. Status jadi "Dibatalkan"

### Scenario 2: Pembayaran Gagal
1. Customer pilih QRIS
2. QRIS timeout / gagal
3. Customer tidak mau bayar tunai
4. Kasir batalkan pesanan

### Scenario 3: Barang Habis Saat Diproses
1. Customer sudah bayar
2. Saat membuat pesanan, bahan habis
3. Koordinasi dengan customer
4. Jika customer setuju cancel → Refund manual + batalkan pesanan

### Scenario 4: Error Input
1. Kasir salah konfirmasi pesanan
2. Batalkan pesanan
3. Customer order ulang

---

## 🎯 Testing

### Test 1: Batalkan Pesanan "Menunggu Pembayaran"

1. Buat pesanan baru via kiosk customer
2. Login kasir/admin
3. Buka pesanan → Klik "Batalkan Pesanan"
4. Konfirmasi
5. ✅ Status jadi "Dibatalkan"
6. ✅ Tombol aksi hilang
7. ✅ Badge merah muncul

### Test 2: Batalkan Pesanan "Diproses"

1. Konfirmasi pembayaran pesanan
2. Status jadi "Diproses"
3. Klik "Batalkan Pesanan"
4. ✅ Status jadi "Dibatalkan"

### Test 3: Tidak Bisa Batalkan Pesanan "Selesai"

1. Tandai pesanan selesai
2. ✅ Tombol "Batalkan" TIDAK ADA
3. ✅ Hanya badge hijau "Selesai"

### Test 4: Tab Dibatalkan

1. Buka halaman pesanan
2. Klik tab "Dibatalkan"
3. ✅ Hanya tampil pesanan dengan status "Dibatalkan"

---

## 📁 File yang Diubah

```
satuwatt/
├── config.php                    # Update ORDER_STATUS (tambah 'dibatalkan')
├── database/schema.sql           # Update ENUM status
├── includes/orders.php           # Update status_badge() function
├── admin/pesanan.php             # Tambah aksi batalkan & tab baru
├── update-status-pesanan.php     # Script update database (BARU)
└── STATUS-PESANAN-BARU.md        # Dokumentasi (BARU)
```

---

## ⚠️ Penting!

1. **Backup database** sebelum jalankan `update-status-pesanan.php`
2. Script update **hanya perlu dijalankan SEKALI**
3. Setelah update, **jangan rollback** karena akan error
4. Pesanan lama tetap dengan 3 status (tidak terpengaruh)
5. Pesanan baru bisa pakai 4 status

---

## 🐛 Troubleshooting

### Error: "Data truncated for column 'status'"

**Penyebab:** Database belum diupdate

**Solusi:** Jalankan `update-status-pesanan.php`

### Tab "Dibatalkan" tidak muncul

**Penyebab:** Browser cache

**Solusi:** Hard refresh (Ctrl + F5)

### Tombol "Batalkan" tidak ada

**Penyebab:**
1. Pesanan sudah selesai (tidak bisa dibatalkan)
2. Pesanan sudah dibatalkan
3. Browser cache

**Solusi:** Refresh halaman atau cek status pesanan

---

**Update Selesai!** ✅

Semua fitur status "Dibatalkan" sudah berfungsi dengan baik.
