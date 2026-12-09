# Fitur baru

1. **Lembar pengesahan (dokumen cadangan)** — Laporan Penjualan → tombol *Cetak / Cadangan*. Wajib isi kota, tanggal, nama & jabatan penandatangan (divalidasi di browser dan server). Tanggal tidak boleh melewati hari ini dan tidak boleh sebelum akhir periode laporan. Berlaku untuk Cetak/PDF dan Unduh Excel.
2. **Profit & Laba** (`admin/profit.php`, Admin) — laba kotor = penjualan − modal; laba bersih = laba kotor − biaya operasional. Harian / periode / bulanan. Biaya operasional dicatat di halaman yang sama (tabel `expenses`). Di Data Menu ada kolom Modal dan Profit/porsi di sebelah harga; di form produk ada hitung profit langsung.
3. **Kategori Menu** (`admin/kategori.php`, Admin) — tambah, ubah, urutkan, hapus (hanya jika kosong).
4. **Data Member** (`admin/member.php`) — Kasir: lihat + poin. Admin: tambah, ubah, nonaktifkan, hapus (hapus hanya jika belum punya pesanan), atur poin.
   Poin: 1 poin per kelipatan `POIN_PER_RUPIAH` (config.php, default Rp 10.000), diberikan saat pesanan **Selesai**.
5. **Penanda member di panel kasir** — Member baru = biru menyala (kartu "MEMBER BARU"), member lama = ungu (+ jumlah poin), tanpa member = abu-abu. Tampil di detail pesanan, Display Pesanan, dan Riwayat.

Database lama diperbarui otomatis (SCHEMA_VERSI 6). `database/schema.sql` juga sudah dilengkapi kolom lama yang sebelumnya hilang (harga_modal, modal_satuan, email) sehingga instalasi baru tidak lagi gagal.
