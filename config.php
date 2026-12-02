<?php
/**
 * ============================================================
 *  KONFIGURASI UTAMA — SISTEM INFORMASI SATUWATT
 *  Semua pengaturan yang sering diubah ada di file ini.
 * ============================================================
 */

// ---- Jam operasional (ditampilkan di layar awal; sesuai dokumen, berlaku untuk semua outlet) ----
const JAM_OPERASIONAL = 'Senin–Jumat 07.00–23.00 • Sabtu 07.00–24.00 • Minggu 08.00–23.00';

// ---- Identitas aplikasi ----
const APP_NAME     = 'SatuWATT';
const APP_TAGLINE  = 'Pesan Mandiri';
const TIMEZONE     = 'Asia/Pontianak';   // WIB

// ---- Database (default Laragon: user root, password kosong) ----
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'satuwatt';
const DB_USER = 'root';
const DB_PASS = '';

// ---- Pemasangan awal ----
const SEED_DEMO_ORDERS = true;   // true = isi data pesanan contoh agar Laporan Penjualan tidak kosong

// ---- Aturan pemesanan ----
const ORDER_PREFIX     = 'SW';   // contoh nomor pesanan: SW-261111-001
const MAX_QTY_PER_ITEM = 20;
const MEMBER_PHONE_REGEX = '/^08\d{8,12}$/';   // format nomor telepon Indonesia

// ---- Unggah foto produk ----
const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;   // 2 MB
const UPLOAD_ALLOWED   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// ---- Layar karyawan: seberapa sering cek pesanan baru (milidetik) ----
const POLL_INTERVAL_MS = 8000;

// ---- Layar customer: kembali ke awal otomatis setelah pesanan selesai (detik) ----
const SUCCESS_AUTO_RESET_SECONDS = 90;   // layar sukses menampilkan nomor pesanan cukup lama agar sempat dicatat

// ---- Hak akses per peran (nama halaman di folder admin/) ----
const ROLE_LABEL = ['admin' => 'Admin Cafe', 'kasir' => 'Kasir'];
const PERMISSIONS = [
    // Admin Cafe : kelola data (menu, variasi, karyawan) + laporan. TIDAK menangani pesanan.
    'admin' => ['dashboard', 'menu', 'variasi', 'karyawan', 'laporan'],
    // Kasir      : hanya menangani pesanan (display pesanan masuk + riwayat). TIDAK bisa ubah menu.
    'kasir' => ['dashboard', 'pesanan', 'riwayat'],
];

// ---- Label ----
const PAYMENT_METHODS = ['tunai' => 'Tunai', 'qris' => 'QRIS'];
const ORDER_TYPES     = ['dine-in' => 'Dine-in', 'take-away' => 'Take-away'];
const ORDER_STATUS    = [
    'dibatalkan'          => 'Dibatalkan',
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'diproses'            => 'Diproses',
    'selesai'             => 'Selesai',
];

// Halaman pertama saat membuka http://localhost/satuwatt/ :
//   'pesan'   = pilih Dine-in / Take-away (layar Customer)   <- bawaan
//   'papan'   = Papan Menu (untuk layar TV / display)
//   'beranda' = halaman beranda (landing page)
const INDEX_AWAL = 'pesan';

// Mode animasi ringan: true = hanya animasi penting (pindah halaman, pop-up, kartu sukses/gagal). false = animasi penuh.
const ANIMASI_RINGAN = true;

// Foto contoh: pakai ilustrasi bawaan (assets/img/dummy) bila produk belum punya foto unggahan. false = kembali ke ikon.
const DUMMY_FOTO = true;

// Papan menu (papan-menu.php): detik per produk sorotan, jumlah produk per halaman, dan interval muat ulang data (menit)
const PAPAN_DETIK_SOROT      = 4;   // detik tiap produk disorot (halaman berganti setelah semua produk tampil)
const PAPAN_ITEM_PER_HALAMAN = 6;   // jumlah produk per halaman daftar
const PAPAN_MUAT_ULANG_MENIT = 5;
const PAPAN_WARNA = [222, 38, 24, 172, 205, 42, 215, 28];   // warna aksen (hue 0–360) per kategori, berurutan
const PAPAN_TEKS  = ['#ChargingYourDay', 'Pesan langsung lewat layar kiosk di kasir', 'Tanyakan kasir untuk variasi ukuran, es, gula, dan topping', 'Terima kasih sudah mampir di SatuWATT'];   // teks berjalan di bawah papan
