<?php
/**
 * Halaman beranda (landing page) Cafe SatuWATT.
 * Menu yang tampil diambil dari database (produk tersedia), jadi ikut berubah saat Data Menu diubah.
 * Tombol "Pesan Sekarang" membuka layar kiosk Customer di pesan.php.
 */
require_once __DIR__ . '/includes/bootstrap.php';

// ---------- Konfigurasi halaman (ubah di sini) ----------
const LP_ALAMAT      = 'Jl. Haji Abbas No. 1a, Pontianak';
const LP_TAGLINE     = '#ChargingYourDay';
const LP_PER_KATEGORI = 4;   // jumlah menu unggulan per kategori

$cats = $prods = $byCat = [];
$stat = ['menu' => 0, 'kategori' => 0];
try {
    $cats  = q_all('SELECT * FROM categories ORDER BY urutan, id');
    $prods = q_all('SELECT p.*, c.ikon FROM products p JOIN categories c ON c.id = p.category_id WHERE p.tersedia = 1 ORDER BY p.category_id, p.id');
    foreach ($prods as $p) {
        if (count($byCat[$p['category_id']] ?? []) < LP_PER_KATEGORI) $byCat[$p['category_id']][] = $p;
    }
    $cats = array_values(array_filter($cats, fn($c) => !empty($byCat[$c['id']])));
    $stat = ['menu' => count($prods), 'kategori' => count($cats)];
} catch (Throwable $e) { /* database belum dipasang: halaman tetap tampil tanpa menu */ }

$jam = array_map('trim', explode('•', JAM_OPERASIONAL));
$pesan = url('pesan.php');

html_head('SatuWATT — #ChargingYourDay', 'landing', ['css' => ['css/landing.css'], 'full_title' => true,
    'desc' => 'Cafe SatuWATT — cafe halal di Pontianak: kopi susu, milk tea, Thai tea, black sugar boba, dan makanan. Pesan mandiri lewat layar kiosk. #ChargingYourDay']);
?>

<header class="lp-nav" id="lpNav">
  <a class="lp-brand" href="#top" aria-label="SatuWATT">
    <?= logo(false, 'lp-nav-logo') ?><span>SatuWATT</span>
  </a>
  <nav class="lp-links" id="lpLinks">
    <a href="#tentang" data-spy="tentang">Tentang</a>
    <a href="#menu" data-spy="menu">Menu</a>
    <a href="#cara" data-spy="cara">Cara Pesan</a>
    <a href="#lokasi" data-spy="lokasi">Lokasi</a>
  </nav>
  <div class="lp-actions">
    <a class="btn lp-staff" href="<?= e(url('admin/login.php')) ?>"><?= icon('user-round') ?><span>Karyawan</span></a>
    <a class="btn btn-primary" href="<?= e($pesan) ?>" data-magnetic><?= icon('shopping-bag') ?><span>Pesan Sekarang</span></a>
    <button class="btn btn-icon lp-burger" id="lpBurger" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
  </div>
</header>

<main id="top" class="lp-page">
  <!-- ================= HERO ================= -->
  <section class="lp-hero">
    <div class="lp-bubbles" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
    <div class="lp-hero-grid">
      <div class="lp-hero-text">
        <span class="lp-eyebrow reveal" data-reveal="fade"><?= icon('badge-check') ?>Cafe halal bersertifikat • Pontianak</span>
        <h1 class="split lp-title" aria-label="Charging Your Day">
          <span class="w"><span style="--k:0">Charging</span></span>
          <span class="w"><span style="--k:1">Your</span></span>
          <span class="w"><span style="--k:2" class="grad-text">Day.</span></span>
        </h1>
        <p class="lp-lead reveal" style="--i:4">Kopi susu, milk tea, Thai tea, black sugar boba, sampai makanan berat — di ruang sosial yang nyaman. Pesan sendiri lewat layar, tanpa antre panjang.</p>
        <div class="lp-cta reveal" style="--i:5">
          <a class="btn btn-primary btn-lg btn-cta" href="<?= e($pesan) ?>" data-magnetic><?= icon('shopping-bag') ?>Pesan Sekarang</a>
          <a class="btn btn-lg" href="#menu" data-magnetic><?= icon('coffee') ?>Lihat Menu</a>
        </div>
        <ul class="lp-mini reveal" style="--i:6">
          <li><?= icon('utensils') ?>Dine-in</li><li><?= icon('shopping-bag') ?>Take-away</li><li><?= icon('wallet') ?>Tunai &amp; QRIS</li><li><?= icon('badge-check') ?>Member</li>
        </ul>
      </div>

      <div class="lp-hero-art" data-mouse-parallax>
        <span class="lp-ring r1"></span><span class="lp-ring r2"></span><span class="lp-ring r3"></span>
        <img class="lp-hero-logo" data-depth="18" src="<?= e(asset('img/logo.png')) ?>" alt="Logo SatuWATT" width="512" height="512" fetchpriority="high">
        <span class="lp-chip c1 glass" data-depth="34"><?= icon('coffee') ?>Kopi Susu</span>
        <span class="lp-chip c2 glass" data-depth="-26"><?= icon('cup-soda') ?>Thai Tea</span>
        <span class="lp-chip c3 glass" data-depth="42"><?= icon('sparkles') ?>Black Sugar Boba</span>
      </div>
    </div>
    <a class="lp-scroll" href="#tentang" aria-label="Gulir ke bawah"><span></span><small>Gulir</small></a>
  </section>

  <!-- ================= MARQUEE ================= -->
  <?php if ($cats): ?>
  <div class="lp-marquee" aria-hidden="true">
    <div class="lp-track">
      <?php for ($r = 0; $r < 2; $r++): foreach ($cats as $c): ?>
        <span><?= icon($c['ikon'] ?: 'coffee') ?><?= e($c['nama']) ?></span><b>✦</b>
      <?php endforeach; endfor; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- ================= TENTANG ================= -->
  <section class="lp-sec" id="tentang">
    <div class="lp-wrap lp-about">
      <div class="lp-about-art reveal" data-reveal="left">
        <div class="lp-orbit" data-parallax="-.06">
          <?= logo(true, 'lp-about-logo') ?>
          <span class="dot d1"></span><span class="dot d2"></span><span class="dot d3"></span>
        </div>
      </div>
      <div>
        <span class="lp-kicker reveal">Tentang kami</span>
        <h2 class="lp-h2 reveal" style="--i:1">Tempat nongkrong yang <span class="grad-text">mengisi ulang</span> harimu.</h2>
        <p class="lp-p reveal" style="--i:2">SatuWATT adalah bisnis F&amp;B lokal bersertifikat halal di Pontianak yang memadukan konsep cafe dengan ruang sosial yang nyaman — untuk nongkrong, nugas, meeting kecil, atau sekadar membawa pulang minuman favorit.</p>
        <p class="lp-p reveal" style="--i:3">Kini pesanan bisa dibuat sendiri lewat layar: pilih menu, atur ukuran, kemanisan, es, dan topping sesukamu, lalu bayar di kasir.</p>
        <div class="lp-stats">
          <div class="lp-stat glass reveal" style="--i:4"><b data-count="<?= (int)$stat['menu'] ?>"><?= (int)$stat['menu'] ?></b><span>Pilihan menu</span></div>
          <div class="lp-stat glass reveal" style="--i:5"><b data-count="<?= (int)$stat['kategori'] ?>"><?= (int)$stat['kategori'] ?></b><span>Kategori</span></div>
          <div class="lp-stat glass reveal" style="--i:6"><b>100%</b><span>Halal</span></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= MENU ================= -->
  <section class="lp-sec lp-alt" id="menu">
    <div class="lp-wrap">
      <div class="lp-head">
        <span class="lp-kicker reveal">Menu unggulan</span>
        <h2 class="lp-h2 reveal" style="--i:1">Pilih favoritmu, <span class="grad-text">racik sesukamu.</span></h2>
        <p class="lp-p reveal" style="--i:2">Sebagian menu pilihan kami. Daftar lengkap dan ketersediaan terbaru ada di layar pemesanan.</p>
      </div>

      <?php if ($cats): ?>
      <div class="lp-tabs reveal" id="lpTabs" role="tablist">
        <?php foreach ($cats as $i => $c): ?>
          <button type="button" class="cat-tab <?= $i === 0 ? 'active' : '' ?>" role="tab" data-cat="<?= (int)$c['id'] ?>"><?= icon($c['ikon'] ?: 'coffee') ?><?= e($c['nama']) ?></button>
        <?php endforeach; ?>
      </div>
      <?php foreach ($cats as $i => $c): ?>
        <div class="product-grid cat-section lp-grid <?= $i === 0 ? '' : 'hidden' ?>" data-cat="<?= (int)$c['id'] ?>">
          <?php foreach ($byCat[$c['id']] as $p): ?>
            <a class="product glass reveal" href="<?= e($pesan) ?>">
              <div class="pic"><?= foto_produk($p, 'thumb') ?></div>
              <div class="info">
                <h3><?= e($p['nama']) ?></h3>
                <p><?= e($p['deskripsi']) ?></p>
                <div class="price"><span><?= e(rupiah($p['harga'])) ?></span><span class="add"><?= icon('arrow-right') ?></span></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <?php else: ?>
        <div class="glass empty reveal"><?= icon('coffee') ?><div>Menu akan tampil di sini setelah database dipasang (buka <code>install.php</code>).</div></div>
      <?php endif; ?>

      <div class="lp-center reveal"><a class="btn btn-primary btn-lg" href="<?= e($pesan) ?>" data-magnetic><?= icon('shopping-bag') ?>Lihat Semua &amp; Pesan</a></div>
    </div>
  </section>

  <!-- ================= CARA PESAN ================= -->
  <section class="lp-sec" id="cara">
    <div class="lp-wrap">
      <div class="lp-head">
        <span class="lp-kicker reveal">Cara pesan</span>
        <h2 class="lp-h2 reveal" style="--i:1">Empat langkah, <span class="grad-text">tanpa ribet.</span></h2>
      </div>
      <ol class="lp-steps" data-progress>
        <?php
        $langkah = [
            ['hand-platter', 'Pilih jenis pesanan', 'Dine-in untuk makan di tempat atau Take-away untuk dibawa pulang.'],
            ['sliders-horizontal', 'Pilih menu & variasi', 'Atur ukuran, kemanisan, es, topping, popping, dan tambahkan catatan.'],
            ['badge-check', 'Checkout & dapat nomor', 'Masuk sebagai member atau lanjut tanpa member, isi “Atas Nama”, lalu terima nomor pesanan.'],
            ['wallet', 'Bayar di kasir', 'Bayar tunai atau QRIS di kasir — pesananmu langsung diproses.'],
        ];
        foreach ($langkah as $i => [$ik, $jd, $ds]): ?>
          <li class="lp-step reveal" data-reveal="<?= $i % 2 ? 'right' : 'left' ?>">
            <span class="lp-num"><?= icon($ik) ?><em><?= $i + 1 ?></em></span>
            <div class="glass lp-step-card"><h3><?= e($jd) ?></h3><p><?= e($ds) ?></p></div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <!-- ================= KEUNGGULAN ================= -->
  <section class="lp-sec lp-alt">
    <div class="lp-wrap">
      <div class="lp-head">
        <span class="lp-kicker reveal">Kenapa SatuWATT</span>
        <h2 class="lp-h2 reveal" style="--i:1">Nyaman buat <span class="grad-text">kamu & tim kami.</span></h2>
      </div>
      <div class="lp-feats">
        <?php
        $fitur = [
            ['eye', 'Menu selalu terbaru', 'Ketersediaan produk diperbarui karyawan, jadi kamu tahu mana yang habis tanpa bertanya.'],
            ['users', 'Program member', 'Daftar cepat hanya dengan nama dan nomor telepon, masuk lagi dengan 4 digit terakhir.'],
            ['clipboard-list', 'Pesanan tertata', 'Setiap pesanan punya nomor dan status, dari menunggu pembayaran sampai selesai.'],
            ['qr-code', 'Tunai & QRIS', 'Pilih cara bayar yang paling praktis, konfirmasi dilakukan langsung oleh kasir.'],
        ];
        foreach ($fitur as $i => [$ik, $jd, $ds]): ?>
          <article class="glass lp-feat reveal" style="--i:<?= $i ?>" data-tilt="9">
            <span class="lp-feat-ic"><?= icon($ik) ?></span><h3><?= e($jd) ?></h3><p><?= e($ds) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ================= LOKASI ================= -->
  <section class="lp-sec" id="lokasi">
    <div class="lp-wrap lp-loc">
      <div>
        <span class="lp-kicker reveal">Kunjungi kami</span>
        <h2 class="lp-h2 reveal" style="--i:1">Mampir &amp; <span class="grad-text">isi ulang energimu.</span></h2>
        <div class="glass lp-info reveal" style="--i:2">
          <div class="lp-info-row"><?= icon('map-pin') ?><div><b>Alamat</b><span><?= e(LP_ALAMAT) ?></span></div></div>
          <div class="lp-info-row"><?= icon('clock') ?><div><b>Jam operasional</b>
            <?php foreach ($jam as $j): ?><span><?= e($j) ?></span><?php endforeach; ?></div></div>
          <div class="lp-info-row"><?= icon('badge-check') ?><div><b>Sertifikasi</b><span>Bersertifikat halal</span></div></div>
        </div>
        <div class="lp-cta reveal" style="--i:3">
          <a class="btn btn-primary btn-lg" target="_blank" rel="noopener" data-noleave href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode('SatuWATT ' . LP_ALAMAT)) ?>" data-magnetic><?= icon('map-pin') ?>Buka di Google Maps</a>
        </div>
      </div>
      <div class="lp-map glass reveal" data-reveal="zoom" aria-hidden="true">
        <div class="lp-map-grid"></div>
        <span class="lp-pin"><?= icon('map-pin') ?></span>
        <span class="lp-pulse"></span><span class="lp-pulse p2"></span>
        <div class="lp-map-label"><?= logo(false) ?><div><b>SatuWATT</b><small><?= e(LP_ALAMAT) ?></small></div></div>
      </div>
    </div>
  </section>

  <!-- ================= CTA ================= -->
  <section class="lp-cta-band">
    <div class="lp-wrap">
      <div class="lp-band glass reveal" data-reveal="zoom">
        <?= logo(false, 'lp-band-logo') ?>
        <h2 class="lp-h2">Siap <span class="grad-text">mengisi ulang?</span></h2>
        <p class="lp-p">Pesan sekarang lewat layar kiosk — cepat, rapi, dan sesuai seleramu.</p>
        <a class="btn btn-primary btn-lg" href="<?= e($pesan) ?>" data-magnetic><?= icon('shopping-bag') ?>Mulai Pesan</a>
      </div>
    </div>
  </section>
</main>

<footer class="lp-foot">
  <div class="lp-wrap lp-foot-in">
    <div class="lp-brand"><?= logo(false, 'lp-nav-logo') ?><span>SatuWATT</span></div>
    <span class="muted"><?= e(LP_TAGLINE) ?> • <?= e(LP_ALAMAT) ?></span>
    <span class="muted">© <?= date('Y') ?> Cafe SatuWATT • Prototipe Sistem Informasi (APSI)</span>
    <a class="muted lp-foot-staff" href="<?= e(url('admin/login.php')) ?>"><?= icon('lock') ?>Masuk Karyawan</a>
  </div>
</footer>

<script>
(function () {
  const nav = document.getElementById('lpNav'), links = document.getElementById('lpLinks'), burger = document.getElementById('lpBurger');
  burger.addEventListener('click', () => { const o = nav.classList.toggle('open'); burger.setAttribute('aria-expanded', o); });
  links.addEventListener('click', e => { if (e.target.closest('a')) nav.classList.remove('open'); });

  // gulir halus ke bagian yang dituju (tanpa transisi halaman)
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href^="#"]'); if (!a) return;
    const t = document.querySelector(a.getAttribute('href')); if (!t) return;
    e.preventDefault(); t.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
  });

  // tab menu per kategori
  const tabs = document.getElementById('lpTabs');
  if (tabs) tabs.addEventListener('click', e => {
    const b = e.target.closest('.cat-tab'); if (!b) return;
    tabs.querySelectorAll('.cat-tab').forEach(x => x.classList.toggle('active', x === b));
    document.querySelectorAll('.lp-grid').forEach(g => g.classList.toggle('hidden', g.dataset.cat !== b.dataset.cat));
  });

  // sorot tautan menu sesuai bagian yang sedang dilihat
  if ('IntersectionObserver' in window) {
    const map = {}; links.querySelectorAll('[data-spy]').forEach(a => map[a.dataset.spy] = a);
    const io = new IntersectionObserver(es => es.forEach(en => {
      if (!en.isIntersecting) return;
      Object.values(map).forEach(a => a.classList.remove('on')); (map[en.target.id] || {classList: {add() {}}}).classList.add('on');
    }), { rootMargin: '-45% 0px -50% 0px' });
    Object.keys(map).forEach(id => { const s = document.getElementById(id); if (s) io.observe(s); });
  }
})();
</script>
<?php html_foot();
