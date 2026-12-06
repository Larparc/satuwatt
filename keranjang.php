<?php
/** Keranjang + Checkout (CUS-02 langkah 8–9, CUS-03). */
require_once __DIR__ . '/includes/bootstrap.php';

$c = cart();
if (!$c['jenis']) redirect('index.php');
$sum = cart_summary();
if (!$sum['items']) { $c['checkout'] = false; $c['member'] = null; cart_save($c); }
$checkout = $c['checkout'] && $sum['items'];
$adaHabis = (bool)array_filter($sum['items'], fn($i) => !$i['tersedia']);
$old = $_SESSION['checkout_old'] ?? []; unset($_SESSION['checkout_old']);

html_head('Keranjang', 'kiosk');
kiosk_top();
?>
<main class="kiosk-main">
  <div class="page-title">
    <a class="btn btn-icon" href="<?= e(url('menu.php')) ?>" aria-label="Kembali ke menu"><?= icon('arrow-left') ?></a>
    <h1><?= $checkout ? 'Checkout' : 'Keranjang' ?></h1>
  </div>

  <?php if (!$sum['items']): ?>
    <div class="glass empty">
      <?= icon('shopping-cart') ?>
      <h2>Keranjang masih kosong</h2>
      <p>Pilih menu favoritmu dulu, ya.</p>
      <a class="btn btn-primary btn-lg" href="<?= e(url('menu.php')) ?>"><?= icon('coffee') ?>Lihat Menu</a>
    </div>
  <?php else: ?>
  <div class="cart-layout">
    <section class="glass">
      <?php foreach ($sum['items'] as $it): ?>
        <div class="cart-item" data-uid="<?= e($it['uid']) ?>">
          <div class="pic"><?= foto_produk($it['foto'] ?? ['nama' => $it['nama']], 'thumb') ?></div>
          <div>
            <h3><?= e($it['nama']) ?></h3>
            <?php if (!$it['tersedia']): ?><span class="badge badge-off"><?= icon('circle-alert') ?>Tidak tersedia — hapus dari keranjang</span>
            <?php else: ?>
              <?php if ($it['opsi_text']): ?><div class="meta"><?= e($it['opsi_text']) ?></div><?php endif; ?>
              <?php if ($it['catatan']): ?><div class="note"><?= icon('pencil') ?> <?= e($it['catatan']) ?></div><?php endif; ?>
              <div class="meta"><?= e(rupiah($it['harga_satuan'])) ?> × <?= (int)$it['qty'] ?></div>
            <?php endif; ?>
          </div>
          <div class="side">
            <b><?= e(rupiah($it['subtotal'])) ?></b>
            <div class="row gap">
              <div class="stepper">
                <button type="button" data-act="ubah" data-qty="<?= (int)$it['qty'] - 1 ?>" aria-label="Kurangi"><?= icon('minus') ?></button>
                <b><?= (int)$it['qty'] ?></b>
                <button type="button" data-act="ubah" data-qty="<?= (int)$it['qty'] + 1 ?>" aria-label="Tambah"><?= icon('plus') ?></button>
              </div>
              <button type="button" class="btn btn-icon btn-danger" data-act="hapus" aria-label="Hapus"><?= icon('trash-2') ?></button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <div style="padding:1rem"><a class="btn" href="<?= e(url('menu.php')) ?>"><?= icon('plus') ?>Tambah produk lain</a></div>
    </section>

    <aside class="glass card" style="position:sticky;top:84px">
      <h2><?= icon('receipt') ?> Ringkasan</h2>
      <div class="sum-row"><span class="muted">Jenis pesanan</span><b><?= e(ORDER_TYPES[$c['jenis']]) ?></b></div>
      <div class="sum-row"><span class="muted">Subtotal</span><b><?= e(rupiah($sum['total'])) ?></b></div>

      <?php if (!$checkout): ?>
        <div class="sum-row total"><span>Total</span><span><?= e(rupiah($sum['total'])) ?></span></div>
        <?php if ($adaHabis): ?><div class="alert alert-error mt"><?= icon('circle-alert') ?><div>Hapus produk yang tidak tersedia untuk melanjutkan.</div></div><?php endif; ?>
        <button class="btn btn-primary btn-lg btn-block mt" data-open="memberModal" <?= $adaHabis ? 'disabled' : '' ?>>Checkout <?= icon('arrow-right') ?></button>
      <?php else: ?>
        <?php if ($c['member']): ?>
          <div class="member-box"><?= icon('badge-check') ?><div class="grow"><b><?= e($c['member']['nama']) ?></b><br><small class="muted"><?= $c['member']['status'] === 'baru' ? 'Member baru — pendaftaran berhasil' : 'Member terverifikasi' ?></small></div>
            <button type="button" class="btn btn-sm" data-act="lepas_member"><?= icon('x') ?>Ganti</button></div>
        <?php else: ?>
          <div class="member-box none"><?= icon('user') ?><div class="grow"><b>Tanpa member</b></div>
            <button type="button" class="btn btn-sm" data-act="lepas_member"><?= icon('x') ?>Ganti</button></div>
        <?php endif; ?>
        <div class="sum-row total"><span>Total Tagihan</span><span><?= e(rupiah($sum['total'])) ?></span></div>

        <form method="post" action="<?= e(url('proses-pesanan.php')) ?>" id="checkoutForm" class="mt">
          <?= csrf_field() ?>
          <div class="lbl" style="margin-bottom:.5rem">Metode pembayaran</div>
          <div class="pay-grid">
            <label class="pay"><input type="radio" name="metode" value="tunai" <?= ($old['metode'] ?? '') === 'tunai' ? 'checked' : '' ?>><div><?= icon('banknote') ?>Tunai</div></label>
            <label class="pay"><input type="radio" name="metode" value="qris" <?= ($old['metode'] ?? '') === 'qris' ? 'checked' : '' ?>><div><?= icon('qr-code') ?>QRIS</div></label>
          </div>
          <div id="qrisNote" class="qris-note hidden"><?= icon('qr-code') ?><div><b>Bayar QRIS di kasir.</b> Kode QRIS <u>tidak ditampilkan di layar ini</u>. Setelah memesan, <b>datang ke kasir</b> dan sebutkan nomor pesanan untuk mendapatkan kode QRIS.</div></div>
          <div class="field mt"><label for="atas_nama">Atas Nama</label>
            <input class="input" id="atas_nama" name="atas_nama" maxlength="80" placeholder="Nama pemesan" value="<?= e($old['atas_nama'] ?? ($c['member']['nama'] ?? '')) ?>" autocomplete="off"></div>
          <div class="field"><label for="email">Email *</label>
            <input class="input" id="email" name="email" type="email" maxlength="120" placeholder="nama@email.com" value="<?= e($old['email'] ?? '') ?>" autocomplete="off" required>
            <span class="hint">Wajib diisi, untuk semua metode pembayaran (tunai maupun QRIS). Nomor pesanan dan kabar <b>pesanan diproses &amp; selesai</b> dikirim ke email ini, jadi nomornya tidak hilang kalau layar tertutup.</span></div>
          <div id="coError" class="alert alert-error hidden"></div>
          <button type="button" class="btn btn-primary btn-lg btn-block" id="coReview" <?= $adaHabis ? 'disabled' : '' ?>><?= icon('check') ?>Konfirmasi Pesanan</button>
          <p class="hint center mt">Pembayaran dilakukan di kasir. Sistem ini tidak memproses pembayaran.</p>
        </form>
      <?php endif; ?>
    </aside>
  </div>
  <?php endif; ?>
</main>

<!-- Pop-up membership (CUS-03 langkah 3): langkah 1 = sudah / belum punya member; langkah 2 (bila belum) = daftar / tanpa member -->
<div class="modal-back" id="memberModal">
  <div class="modal glass">
    <div id="mStep1">
      <h2><?= icon('id-card') ?> Punya member SatuWATT?</h2>
      <p class="muted">Pilih salah satu untuk melanjutkan checkout.</p>
      <a class="member-opt" href="<?= e(url('member.php?mode=masuk')) ?>"><span class="ic"><?= icon('badge-check') ?></span><span><b>Sudah Punya Member</b><small>Masukkan nomor HP / 4 angka belakang</small></span></a>
      <button type="button" class="member-opt" id="mBelum"><span class="ic"><?= icon('user') ?></span><span><b>Belum Punya Member</b><small>Daftar sekarang atau lanjut tanpa member</small></span></button>
      <div class="modal-actions"><button class="btn" data-close>Batal</button></div>
    </div>
    <div id="mStep2" class="hidden">
      <h2><?= icon('user-plus') ?> Belum punya member</h2>
      <p class="muted">Mau daftar jadi member, atau lanjut tanpa member?</p>
      <a class="member-opt" href="<?= e(url('member.php?mode=daftar')) ?>"><span class="ic"><?= icon('user-plus') ?></span><span><b>Daftar Member</b><small>Isi nama &amp; nomor telepon</small></span></a>
      <button type="button" class="member-opt" data-act="tanpa_member"><span class="ic"><?= icon('arrow-right') ?></span><span><b>Lanjut Tanpa Member</b><small>Langsung ke pembayaran</small></span></button>
      <div class="modal-actions"><button class="btn" type="button" id="mKembali"><?= icon('arrow-left') ?>Kembali</button></div>
    </div>
  </div>
</div>

<!-- Ringkasan akhir (CUS-03 langkah 9–10) -->
<div class="modal-back" id="finalModal">
  <div class="modal glass">
    <h2><?= icon('receipt') ?> Periksa pesananmu</h2>
    <div class="sum-row"><span class="muted">Atas nama</span><b id="fNama"></b></div>
    <div class="sum-row"><span class="muted">Jenis pesanan</span><b><?= e(ORDER_TYPES[$c['jenis']]) ?></b></div>
    <div class="sum-row"><span class="muted">Member</span><b><?= e($c['member']['nama'] ?? 'Tanpa member') ?></b></div>
    <div class="sum-row"><span class="muted">Pembayaran</span><b id="fMetode"></b></div>
    <div class="sum-row" id="fEmailRow"><span class="muted">Email notifikasi</span><b id="fEmail"></b></div>
    <div class="qris-note hidden" id="fQris"><?= icon('qr-code') ?><div><b>Pembayaran QRIS dilakukan di kasir.</b> Kode QRIS tidak ada di layar ini — tunjukkan nomor pesanan ke kasir untuk mendapat kodenya.</div></div>
    <hr style="border:0;border-top:1px solid var(--line);margin:.6rem 0">
    <?php foreach ($sum['items'] as $it): ?>
      <div class="sum-row"><span><?= (int)$it['qty'] ?>× <?= e($it['nama']) ?><?php if ($it['opsi_text']): ?><br><small class="muted"><?= e($it['opsi_text']) ?></small><?php endif; ?></span><b><?= e(rupiah($it['subtotal'])) ?></b></div>
    <?php endforeach; ?>
    <div class="sum-row total"><span>Total Tagihan</span><span><?= e(rupiah($sum['total'])) ?></span></div>
    <div class="modal-actions">
      <button type="button" class="btn" data-close>Kembali</button>
      <button type="submit" form="checkoutForm" class="btn btn-primary btn-lg"><?= icon('check') ?>Konfirmasi Pesanan</button>
    </div>
  </div>
</div>

<script>
(function () {
  async function act(el, extra) {
    const row = el.closest('[data-uid]');
    const r = await SW.post(SW.base + '/api/cart.php', Object.assign({ aksi: el.dataset.act, uid: row ? row.dataset.uid : '', qty: el.dataset.qty || 0 }, extra || {}));
    if (r.ok) location.reload(); else SW.toast(r.pesan || 'Gagal.', 'error');
  }
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-act]'); if (b) act(b);
  });
  // pop-up member: langkah 1 ↔ langkah 2
  const m1 = document.getElementById('mStep1'), m2 = document.getElementById('mStep2');
  const showStep = n => { m1.classList.toggle('hidden', n !== 1); m2.classList.toggle('hidden', n !== 2); };
  document.getElementById('mBelum').addEventListener('click', () => showStep(2));
  document.getElementById('mKembali').addEventListener('click', () => showStep(1));
  document.querySelectorAll('[data-open=memberModal]').forEach(b => b.addEventListener('click', () => showStep(1)));
  const qn = document.getElementById('qrisNote');
  const syncQris = () => { const m = document.querySelector('input[name=metode]:checked'); if (qn) qn.classList.toggle('hidden', !(m && m.value === 'qris')); };
  document.querySelectorAll('input[name=metode]').forEach(r => r.addEventListener('change', syncQris)); syncQris();
  const rev = document.getElementById('coReview');
  // tombol Konfirmasi baru aktif setelah email terisi & valid
  const emailEl = document.getElementById('email'), kunciHabis = rev && rev.hasAttribute('disabled');
  const emailOk = () => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value.trim());
  const syncTombol = () => { if (rev && !kunciHabis) rev.disabled = !emailOk(); };
  if (emailEl) { emailEl.addEventListener('input', syncTombol); syncTombol(); }
  if (rev) rev.addEventListener('click', () => {
    const err = document.getElementById('coError'); err.classList.add('hidden');
    const m = document.querySelector('input[name=metode]:checked');
    const n = document.getElementById('atas_nama').value.trim();
    if (!m) { err.textContent = 'Pilih metode pembayaran: Tunai atau QRIS.'; err.classList.remove('hidden'); return; }
    if (!n) { err.textContent = 'Isi kolom "Atas Nama" terlebih dahulu.'; err.classList.remove('hidden'); document.getElementById('atas_nama').focus(); return; }
    document.getElementById('fNama').textContent = n;
    const mail = document.getElementById('email').value.trim();
    if (!mail) { err.textContent = 'Email wajib diisi.'; err.classList.remove('hidden'); document.getElementById('email').focus(); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) { err.textContent = 'Format email tidak valid. Contoh: nama@gmail.com.'; err.classList.remove('hidden'); document.getElementById('email').focus(); return; }
    document.getElementById('fMetode').textContent = m.value === 'qris' ? 'QRIS' : 'Tunai';
    document.getElementById('fQris').classList.toggle('hidden', m.value !== 'qris');
    document.getElementById('fEmailRow').classList.remove('hidden');
    document.getElementById('fEmail').textContent = mail;
    SW.open('finalModal');
  });
})();
</script>
<?php html_foot();
