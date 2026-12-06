<?php
/**
 * CONTOH KONFIGURASI (aman di-push). Cara pakai di laptop masing-masing:
 *   1) Salin file ini menjadi  config.php  (config.php sengaja TIDAK ikut Git)
 *   2) Sesuaikan DB_* dan, bila perlu, SMTP_* / MAIL_MODE di config.php milikmu sendiri
 *
 * Bila ada pengaturan BARU di file ini, tambahkan juga ke config.php-mu.
 */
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

// ---- Notifikasi email pelanggan (saat pesanan diproses & selesai) ----
// MAIL_MODE: 'log'  = DEMO, email tidak dikirim sungguhan tapi dicatat di storage/email-log.txt (tanpa internet/akun email)
//            'smtp' = kirim sungguhan lewat SMTP (isi SMTP_* di bawah; contoh Gmail: smtp.gmail.com, 587, 'tls', pakai App Password)
//            'mail' = pakai fungsi mail() bawaan PHP (butuh sendmail terpasang)
const MAIL_AKTIF     = true;
const MAIL_MODE      = 'log';
const MAIL_FROM      = 'emailkamu@gmail.com';
const MAIL_FROM_NAME = 'SatuWATT Cafe';
const SMTP_HOST   = 'smtp.gmail.com';
const SMTP_PORT   = 587;
const SMTP_SECURE = 'tls';
const SMTP_USER   = 'emailkamu@gmail.com';
const SMTP_PASS   = '';   // isi App Password Gmail (16 huruf, tanpa spasi). JANGAN di-commit ke Git.
// ---- Unggah foto produk ----
const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;   // 2 MB
const UPLOAD_ALLOWED   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// ---- Layar karyawan: seberapa sering cek pesanan baru (milidetik) ----
const POLL_INTERVAL_MS = 8000;

// ---- Layar customer: kembali ke awal otomatis setelah pesanan selesai (detik) ----
const SUCCESS_AUTO_RESET_SECONDS = 0;    // 0 = layar sukses TIDAK kembali otomatis (nomor pesanan tetap tampil). Isi detik (mis. 90) bila ingin kembali otomatis.
const PESANAN_TAMPIL_JAM = 12;           // nomor pesanan terakhir tetap tampil di header layar customer selama sekian jam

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
    'dibatalkan'          => 'Batal',
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'diproses'            => 'Diproses',
    'selesai'             => 'Selesai',
];

// Mode animasi ringan: true = hanya animasi penting (pindah halaman, pop-up, kartu sukses/gagal). false = animasi penuh.
const ANIMASI_RINGAN = true;

// Foto contoh: pakai ilustrasi bawaan (assets/img/dummy) bila produk belum punya foto unggahan. false = kembali ke ikon.
const DUMMY_FOTO = true;

