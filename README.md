# Sistem Informasi SatuWATT — Prototipe UTS APSI (Kelompok 4)

Aplikasi web **PHP + MySQL** yang mengikuti dokumen *Analisis dan Perancangan Sistem Informasi SatuWATT*:
pemesanan mandiri (self-service) untuk **Customer** dan aplikasi operasional untuk **Karyawan**.
Berjalan lokal saja (tanpa hosting) lewat **Laragon**, dan semua kodenya bisa dibuka dan diubah di **VS Code**.

---

## 1. Cara menjalankan (Laragon)

1. Salin folder `satuwatt` ini ke **`C:\laragon\www\`** sehingga menjadi `C:\laragon\www\satuwatt`.
2. Buka **Laragon** → klik **Start All** (Apache/Nginx + MySQL harus menyala).
3. Buka browser: **http://localhost/satuwatt/install.php**
   (atau `http://satuwatt.test/install.php` kalau virtual host otomatis Laragon aktif).
   Halaman ini membuat database `satuwatt` beserta data contoh. Cukup sekali.
4. Selesai. Alamat yang dipakai:

| Untuk | Alamat |
|---|---|
| Halaman beranda (landing page) | `http://localhost/satuwatt/` |
| **Papan Menu** (untuk dipajang di TV/laptop layar penuh, ganti otomatis) | `http://localhost/satuwatt/papan-menu.php` — tekan **F** layar penuh, **Spasi** jeda, **← →** ganti |
| Layar Customer (kiosk) | `http://localhost/satuwatt/pesan.php` (tombol **Pesan Sekarang** di beranda) |
| Login Karyawan | `http://localhost/satuwatt/admin/login.php` |

**Akun contoh** (ganti lewat menu Data Karyawan):

| Peran | Username | Password |
|---|---|---|
| Admin Cafe | `admin` | `admin123` |
| Kasir | `kasir` | `kasir123` |

Member contoh untuk dicoba di layar Customer ("Sudah Punya Member"): lihat tabel `members`
(nama + 4 digit terakhir telepon), atau daftar member baru langsung dari layar checkout.

> Butuh PHP 8.1 atau lebih baru (Laragon versi terbaru sudah memenuhi).
> Kalau password MySQL di Laragon kamu bukan kosong, ubah `DB_PASS` di `config.php`.

**Mengulang dari nol:** buka `install.php` → *Pasang Ulang* (semua data kembali ke data contoh).

---

## 2. Alur demo yang disarankan

0. **Beranda:** buka `/` → gulir halaman (animasi muncul saat scroll) → klik **Pesan Sekarang**.
1. **Customer:** pilih *Dine-in / Take-away* → pilih kategori & produk → pilih variasi (ukuran, kemanisan, es, topping, popping), jumlah, catatan → *Tambah ke Keranjang*.
2. **Keranjang → Checkout:** pop-up *Sudah Punya Member / Daftar Member / Lanjut Tanpa Member* → pilih metode **Tunai / QRIS** → isi **Atas Nama** → konfirmasi. Muncul **nomor pesanan** dengan status *Menunggu Pembayaran*.
3. **Karyawan (kasir):** login → **Display Pesanan Masuk** (halaman otomatis memeriksa pesanan baru) → buka pesanan → **Konfirmasi Pembayaran** → status *Diproses* → **Tandai Selesai**.
4. **Admin Cafe:** **Data Menu** (tambah/ubah/hapus, ubah ketersediaan), **Variasi Produk**, **Data Karyawan**, **Laporan Penjualan** (harian/mingguan/bulanan, bisa Cetak atau Ekspor CSV).

---

## 3. Peta fitur ↔ dokumen

| Kode di dokumen | Fitur | File utama |
|---|---|---|
| FR-CUS-01 | Pengaksesan menu digital | `pesan.php`, `menu.php` (beranda: `index.php`) |
| FR-CUS-02 | Pemesanan produk (variasi, catatan, keranjang) | `menu.php`, `keranjang.php`, `api/cart.php`, `includes/cart.php` |
| FR-CUS-03 | Checkout pesanan | `keranjang.php`, `proses-pesanan.php`, `pesanan-berhasil.php`, `includes/orders.php` |
| FR-CUS-04 | Pengisian data member terdaftar | `member.php?mode=masuk` |
| FR-CUS-05 | Pendaftaran member baru | `member.php?mode=daftar` |
| FR-KAR-01 / 02 | Login / Logout (dengan konfirmasi) | `admin/login.php`, `admin/logout.php`, `includes/auth.php` |
| FR-KAR-03 | Manajemen data karyawan (nonaktifkan, bukan hapus) | `admin/karyawan.php`, `admin/karyawan-form.php` |
| FR-KAR-04 | Manajemen data menu | `admin/menu.php`, `admin/menu-form.php`, `admin/variasi.php` |
| FR-KAR-05 | Pemrosesan & verifikasi pesanan masuk | `admin/pesanan.php`, `admin/dashboard.php` |
| FR-KAR-06 | Laporan penjualan | `admin/laporan.php` |
| NFR-KAR-01/02 | Hak akses per peran, sesi login | `includes/auth.php`, `PERMISSIONS` di `config.php` |
| NFR-*-03/04 | Integritas data, harga dihitung ulang di server | `includes/cart.php`, `includes/orders.php` |

**Sesuai batasan di dokumen:** aplikasi **tidak memproses pembayaran**. Layar karyawan hanya menampilkan rincian pesanan
dan metode yang dipilih; pembayaran tunai/QRIS tetap diproses kasir di **iSeller**
(ada pengingat di halaman detail pesanan). Laporan hanya menghitung pesanan yang pembayarannya sudah dikonfirmasi.

---

**Tata letak 3 lapis (semua halaman):** header biru di atas dan footer biru di bawah (warna *sama*), area tengah lebih gelap
dengan garis batas (warna *berbeda*, tidak menyatu). Animasi otomatis berhenti saat tab tidak aktif atau perangkat memilih “kurangi gerakan”.

---

## 4. Struktur folder

```
satuwatt/
├─ config.php            ← semua pengaturan (database, jam operasional, hak akses, label) ada di sini
├─ index.php             ← halaman beranda (landing page) Cafe SatuWATT
├─ papan-menu.php        ← papan menu digital (tampilan TV, ganti otomatis)
├─ pesan.php             ← layar Customer: pilih Dine-in / Take-away
├─ menu.php · keranjang.php · member.php · proses-pesanan.php · pesanan-berhasil.php · reset.php
├─ api/cart.php          ← endpoint keranjang (JSON)
├─ admin/                ← panel Karyawan (login, dashboard, pesanan, menu, variasi, karyawan, laporan)
├─ includes/             ← bootstrap, db, helpers, auth, cart, orders, layout, seed (data contoh)
├─ database/schema.sql   ← struktur tabel (bisa dipakai untuk ERD / dilampirkan di laporan)
├─ assets/               ← css (app, anim, frame, feedback, landing, papan), js (fx, fx2, feedback = animasi & loading), img (logo), ikon Phosphor (duotone) — semua lokal, tanpa internet
└─ uploads/              ← foto produk yang diunggah dari Data Menu
```

**Tabel database:** `employees`, `categories`, `products`, `option_groups`, `options`, `product_option_groups`,
`members`, `orders`, `order_items`, `order_status_log`.

---

## 5. Kalau diminta ubah / perbaiki di P12

| Permintaan | Ubah di |
|---|---|
| Nama kafe, jam operasional, nomor pesanan, interval cek pesanan | `config.php` |
| Hak akses kasir / admin | `PERMISSIONS` di `config.php` |
| Menu & harga awal, kategori, variasi contoh | `includes/seed.php` (lalu *Pasang Ulang*), atau langsung lewat panel Karyawan |
| **Palet warna** (netral gelap ±60%, biru logo ±25%, emas/amber ±10%, status lembut) | `assets/css/theme.css` (dimuat terakhir, ubah `--gold`, `--bg`, `--sheet`, `--chrome-a/b`, `--ok`, `--danger`) — warna emas dipakai hemat untuk harga & penanda |
| Warna / tampilan | variabel di bagian atas `assets/css/app.css` (biru logo `#283a82`) |
| Warna **header & footer** (sama) dan warna **area tengah** (beda) | `--chrome-a`, `--chrome-b` (header/footer) dan `--sheet`, `--desk` (tengah/latar) di bagian atas `assets/css/frame.css` |
| Isi header/footer semua halaman | fungsi `chrome_brand()`, `chrome_foot()`, `kiosk_top()`, `admin_top()` di `includes/layout.php` |
| Isi beranda (alamat, tagline, teks) | konstanta di atas `index.php`, gaya di `assets/css/landing.css` |
| Animasi (scroll, tilt, ripple, transisi halaman) | `assets/js/fx.js`, `assets/js/fx2.js` (jam, cahaya kursor, tombol ke atas, hero), `assets/css/anim.css` — otomatis mati bila perangkat memilih “kurangi gerakan” |
| Ganti / tambah ikon | file SVG di `assets/icons/` (set Phosphor, https://phosphoricons.com). Nama file = nama yang dipanggil `icon('nama')` |
| Titik patah HP/tablet (tabel→kartu, modal→bottom-sheet) | bagian “RESPONSIF” di bawah `assets/css/frame.css` |
| Papan menu: durasi, produk per halaman, muat ulang, warna aksen per kategori, teks berjalan | `PAPAN_*` (termasuk `PAPAN_WARNA`, `PAPAN_TEKS`) di bawah `config.php`; tampilan `assets/css/papan.css`, logika `assets/js/papan.js` |
| **Mengganti gambar contoh dengan foto asli** | Cara 1: simpan foto di `assets/img/produk/` bernama **kode produk** (`PRD-002.jpg`) atau **nama produk** (`americano.jpg`) — lihat `BACA-SAYA.txt` di folder itu. Cara 2: Data Menu → Ubah → unggah foto. Urutan: unggahan → folder → gambar contoh |
| Foto contoh (ilustrasi) | `assets/img/dummy/*.svg`; pemetaan nama→gambar di `foto_dummy()` (`includes/helpers.php`); matikan dengan `DUMMY_FOTO = false`. Foto asli: unggah lewat Data Menu, otomatis menggantikan |
| Loading & kartu sukses/gagal (durasi, kapan loading muncul) | bagian **KONFIGURASI** di atas `assets/js/feedback.js`; tampilan di `assets/css/feedback.css`. Kartu otomatis muncul untuk setiap pesan sukses/gagal dari `flash('ok'|'error', ...)`; dari JS panggil `SW.done({msg:'…'})`. Judul otomatis dipilih dari kata di pesan (dihapus → “Terhapus”, disimpan → “Tersimpan”, dst.) |
| Ganti logo | timpa `assets/img/logo.png`, `logo-128.png`, `favicon.png` |
| Tabel / kolom baru | `database/schema.sql` + `includes/orders.php` |
| Status pesanan baru | `ORDER_STATUS` di `config.php` + `schema.sql` (ENUM `status`) |

---

## 6. Catatan jujur

* **Data menu, harga, akun, dan 120 pesanan contoh adalah data tiruan** untuk demo, bukan menu asli SatuWATT. Ganti lewat Data Menu atau `seed.php`. Matikan pesanan contoh dengan `SEED_DEMO_ORDERS = false` di `config.php` sebelum *Pasang Ulang*.
* Foto produk memakai **ilustrasi contoh sementara** (berlabel “Contoh”, bukan foto asli) sampai kamu menaruh foto asli — lihat cara penggantian di bagian 5. Matikan seluruhnya dengan `DUMMY_FOTO = false`.
* **Laporan Penjualan dan Data Karyawan hanya untuk Admin Cafe**, mengikuti spesifikasi use case di dokumen (aktor *Admin Cafe*). Kalau dosen ingin kasir juga bisa melihat laporan, tambahkan `'laporan'` ke daftar `'kasir'` di `PERMISSIONS`.
* Ini prototipe untuk presentasi lokal. Kalau suatu saat dipasang di server sungguhan: ganti semua password contoh, aktifkan HTTPS, dan matikan / hapus `install.php`.

---

## Kesesuaian dengan laporan (traceability)

| Laporan | Di aplikasi | File utama |
|---|---|---|
| CUS-01 Akses menu digital (take-away/dine-in, kategori, status ketersediaan) | Layar awal → pilih jenis pesanan → menu per kategori | `index.php`, `pesan.php`, `menu.php` |
| CUS-02 Pemesanan (variasi, topping, jumlah, catatan, subtotal) | Modal produk → keranjang | `menu.php`, `api/cart.php`, `includes/cart.php` |
| CUS-03 Checkout (3 pilihan member, Tunai/QRIS, Atas Nama, ringkasan akhir, nomor pesanan, status *menunggu pembayaran*) | Tombol Checkout → pop-up member → keranjang → konfirmasi | `keranjang.php`, `proses-pesanan.php`, `pesanan-berhasil.php` |
| CUS-04 Sudah punya member (nama + 4 digit terakhir) | `member.php?mode=masuk` | `member.php` |
| CUS-05 Daftar member (cek nomor sudah terdaftar) | `member.php?mode=daftar` | `member.php` |
| KAR-01 Login ("login berhasil"/"login gagal") | `admin/login.php` | |
| KAR-02 Logout (konfirmasi Ya/Batal, "logout berhasil") | modal logout | `admin/logout.php` |
| KAR-03 Manajemen karyawan (tambah, lihat detail, ubah, nonaktifkan) — **Admin** | `admin/karyawan.php` | |
| KAR-04 Laporan harian/mingguan/bulanan + rincian transaksi — **Admin** | `admin/laporan.php` | |
| KAR-05 Manajemen menu (tambah, detail, ubah, ketersediaan, hapus; produk yang sudah pernah dipesan hanya disembunyikan) — **Admin saja** (Kasir tidak bisa ubah menu) | `admin/menu.php` | |
| KAR-06 Display Pesanan Masuk (**Kasir saja**; + Riwayat Pesanan selesai/dibatalkan, Batalkan, Hapus pesanan selesai) | `admin/pesanan.php`, `admin/riwayat.php` | |
| (lama) KAR-06 Display Pesanan Masuk → konfirmasi bayar → *Diproses* → *Selesai*, info member / tanpa member | `admin/pesanan.php` | |

**Tambahan di luar laporan** (boleh dibuang): Papan Menu (`papan-menu.php`), halaman landing, Variasi (admin), ekspor CSV, foto contoh.

## Checklist tes cepat (±10 menit)
1. `http://localhost/satuwatt/` → Mulai Pesan → Dine-in → pilih menu → pilih variasi/topping/catatan → keranjang.
2. Checkout → coba **Daftar Member** (isi nama + telepon; coba nomor yang sama dua kali → harus ditolak) → kembali ke keranjang, member tampil.
3. Pilih Tunai/QRIS, isi Atas Nama → Konfirmasi → nomor pesanan tampil.
4. Login kasir (`kasir` / `kasir123`) → Display Pesanan Masuk → Konfirmasi Pembayaran → Tandai Selesai.
5. Kasir tidak boleh membuka Laporan/Karyawan. Login admin (`admin` / `admin123`) → Laporan (harian/mingguan/bulanan) → Karyawan (lihat detail, nonaktifkan).
6. Logout → konfirmasi Ya/Batal → "Logout berhasil".
7. Buka `papan-menu.php` di layar lebar & HP.


## Pembaruan (setelah presentasi)
- **Peran dipisah:** Admin = Data Menu, Variasi Produk, Karyawan, Laporan. Kasir = Display Pesanan Masuk + Riwayat Pesanan (tidak bisa ubah menu). Aturannya di `PERMISSIONS` pada `config.php`.
- **Status pesanan:** Menunggu Pembayaran → Diproses → Selesai, atau **Dibatalkan** (oleh customer di halaman nomor pesanan, atau kasir). "Perlu ditangani" dihapus.
- **Hapus pesanan** (bagian Selesai/Dibatalkan) hanya menyembunyikan dari kasir; data tetap ada untuk laporan.
- **Nomor pesanan tetap:** penghitung `order_counter` hanya naik, jadi nomor yang sudah dilihat customer tidak dipakai ulang.
- **Membership:** pop-up 2 opsi dulu (Sudah / Belum punya member), lalu Daftar atau Tanpa member. "Sudah punya" memakai nomor HP lengkap atau 4 angka belakang.
- **Halaman pertama:** pilihan Dine-in / Take-away. Ganti lewat `INDEX_AWAL` di `config.php` ('pesan' | 'papan' | 'beranda').
- **Laporan:** tombol Cetak = tabel gaya Excel per tanggal; **Unduh Excel (.xlsx)** berisi 3 sheet (rekap per tanggal, rincian, produk terjual).
- **Animasi dikurangi** (hanya transisi halaman & umpan balik penting); detail ada di `assets/css/lite.css`.
- **Database lama tetap aman:** kolom/tabel baru ditambahkan otomatis (`includes/migrate.php`), tanpa Pasang Ulang.
- Catatan teknis dari tim ada di folder `docs/`.
