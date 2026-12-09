<?php
/**
 * Kerangka tampilan (HTML) bersama untuk layar Customer dan panel Karyawan.
 */

/** $opts: 'css' => [file css tambahan], 'full_title' => true (judul tanpa akhiran nama aplikasi), 'desc' => deskripsi meta */
function html_head(string $title, string $bodyClass = '', array $opts = []): void
{
    $GLOBALS['SW_BODY'] = $bodyClass;
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?><?= empty($opts['full_title']) ? ' — ' . e(APP_NAME) : '' ?></title>
<meta name="description" content="<?= e($opts['desc'] ?? 'Sistem Informasi SatuWATT — pemesanan mandiri dan operasional Cafe SatuWATT.') ?>">
<meta name="theme-color" content="#283a82">
<link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/logo-128.png')) ?>">
<script>document.documentElement.classList.add('js')</script>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/anim.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/frame.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/feedback.css')) ?>">
<?php foreach (($opts['css'] ?? []) as $c): ?><link rel="stylesheet" href="<?= e(asset($c)) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(asset('css/theme.css')) ?>">
<?php if (ANIMASI_RINGAN): ?><link rel="stylesheet" href="<?= e(asset('css/lite.css')) ?>">
<?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?><?= ANIMASI_RINGAN ? ' lite' : '' ?>">
<div id="topbar" aria-hidden="true"><i></i></div>
<div id="loader" aria-hidden="true"><div class="ld-orb"><img src="<?= e(asset('img/logo-128.png')) ?>" alt="" width="74" height="74"></div><div class="ld-txt">Memuat<i></i><i></i><i></i></div></div>
<div class="toasts" id="toasts">
<?php foreach (flash_pull() as $f): ?>
  <div class="toast <?= e($f['type']) ?>"><?= icon($f['type'] === 'ok' ? 'circle-check' : ($f['type'] === 'error' ? 'circle-alert' : 'bell')) ?><div><?= e($f['msg']) ?></div></div>
<?php endforeach; ?>
</div>
<?php
}

function html_foot(array $scripts = []): void
{
    $b = $GLOBALS['SW_BODY'] ?? '';
    if (str_contains($b, 'kiosk') || str_contains($b, 'auth-body')) chrome_foot($b === 'auth-body' ? 'auth' : 'kiosk');
    ?>
<div class="modal-back" id="confirmModal">
  <div class="modal glass" role="dialog" aria-modal="true">
    <h2 id="confirmTitle"><?= icon('circle-alert') ?><span>Konfirmasi</span></h2>
    <p id="confirmText" class="muted"></p>
    <div class="modal-actions">
      <button type="button" class="btn" data-close>Batal</button>
      <button type="button" class="btn btn-primary" id="confirmOk">Ya</button>
    </div>
  </div>
</div>
<script>window.SW_LITE = <?= ANIMASI_RINGAN ? 'true' : 'false' ?>;</script>
<script>window.SW = { base: <?= json_encode(rtrim(url(''), '/')) ?>, pollMs: <?= (int)POLL_INTERVAL_MS ?> };</script>
<script>SW.icons = <?= json_encode(array_combine(['check','trash-2','plus','power','sparkles','log-out','circle-alert'], array_map(fn($n) => icon($n), ['check','trash-2','plus','power','sparkles','log-out','circle-alert'])), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="<?= e(asset('js/ui.js')) ?>"></script>
<script src="<?= e(asset('js/feedback.js')) ?>"></script>
<script src="<?= e(asset('js/fx.js')) ?>"></script>
<script src="<?= e(asset('js/fx2.js')) ?>"></script>
<?php foreach ($scripts as $s): ?><script src="<?= e(asset($s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** Merek (logo + nama) untuk header. */
function chrome_brand(string $sub, string $href): string
{
    return '<a class="brand" href="' . e($href) . '"><span class="brand-mark">' . logo() . '</span>'
         . '<span>' . e(APP_NAME) . '<small>' . e($sub) . '</small></span></a>';
}

/** Footer yang warnanya sama dengan header (lapisan bawah halaman). */
function chrome_foot(string $variant = 'kiosk'): void
{
    ?>
<footer class="chrome chrome-foot">
  <div class="chrome-in">
    <span class="foot-brand"><?= logo() ?><b><?= e(APP_NAME) ?></b><em>#ChargingYourDay</em></span>
    <?php if ($variant === 'admin'): ?>
      <span class="foot-mid"><i class="live-dot"></i>Sistem aktif &middot; <span id="footClock"></span></span>
      <span class="foot-end">Panel Karyawan &middot; Prototipe APSI Kelompok 4</span>
    <?php else: ?>
      <span class="foot-mid"><?= icon('clock') ?><?= e(JAM_OPERASIONAL) ?></span>
      <span class="foot-end"><?= icon('map-pin') ?>Jl. Haji Abbas No. 1a, Pontianak</span>
    <?php endif; ?>
  </div>
</footer>
<?php
}

/** Header layar customer (lapisan atas halaman). */
function kiosk_top(bool $showType = true, bool $beranda = false): void
{
    $c = cart();
    $sum = cart_summary();
    ?>
<header class="chrome chrome-top kiosk-top">
  <div class="chrome-in">
    <?= chrome_brand(APP_TAGLINE, url('index.php')) ?>
    <div class="grow"></div>
    <?php
    // Nomor pesanan terakhir: tetap tampil di semua layar customer (tidak ikut hilang saat "pesan lagi" / pindah halaman)
    $lastId = (int)($_SESSION['last_order_id'] ?? 0);
    $lastO = ($lastId && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'pesanan-berhasil.php')
        ? q_one('SELECT nomor, status FROM orders WHERE id = ? AND created_at >= ?', [$lastId, date('Y-m-d H:i:s', time() - PESANAN_TAMPIL_JAM * 3600)]) : null;
    if ($lastO): ?>
      <a class="pesanan-chip st-<?= e($lastO['status']) ?>" href="<?= e(url('pesanan-berhasil.php')) ?>" title="Lihat pesananmu"><?= icon('receipt') ?><span class="lbl">Pesanan kamu</span><b><?= e($lastO['nomor']) ?></b><span class="stt"><?= e(ORDER_STATUS[$lastO['status']] ?? '') ?></span></a>
    <?php endif; ?>
    <?php if (!$beranda): /* di Beranda sendiri tidak perlu tombol kembali */ ?>
      <a class="btn btn-sm" href="<?= e(url('index.php')) ?>" title="Kembali ke Beranda"><?= icon('arrow-left') ?><span>Beranda</span></a>
    <?php endif; ?>
  </div>
</header>
<?php
}

/** Kerangka panel Karyawan: header (atas) + sidebar + halaman (tengah) + footer (bawah). */
function admin_top(string $page, string $title, string $iconName, string $actionsHtml = ''): void
{
    $e = emp();
    $nav = [
        'dashboard' => ['Dashboard', 'layout-dashboard'],
        'pesanan'   => ['Display Pesanan Masuk', 'clipboard-list'],
        'riwayat'   => ['Riwayat Pesanan', 'history'],
        'menu'      => ['Data Menu', 'coffee'],
        'kategori'  => ['Kategori Menu', 'layers'],
        'variasi'   => ['Variasi Produk', 'sliders-horizontal'],
        'member'    => ['Data Member', 'id-card'],
        'profit'    => ['Profit & Laba', 'trending-up'],
        'laporan'   => ['Laporan Penjualan', 'chart-column'],
        'karyawan'  => ['Data Karyawan', 'users'],
    ];
    $pending = can('pesanan') ? (int)q_val('SELECT COUNT(*) FROM orders WHERE status = "menunggu_pembayaran" AND dihapus = 0') : 0;
    html_head($title, 'admin');
    ?>
<div class="frame">
<header class="chrome chrome-top admin-head">
  <div class="chrome-in">
    <button class="btn btn-icon menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false"><span class="burger" aria-hidden="true"><i></i><i></i><i></i></span></button>
    <?= chrome_brand('Panel Karyawan', url('admin/dashboard.php')) ?>
    <div class="crumb"><?= icon('chevron-right') ?><span><?= e($title) ?></span></div>
    <div class="grow"></div>
    <span class="head-clock" id="headClock" title="Waktu setempat"><?= icon('clock') ?><b></b></span>
    <a class="btn btn-sm hide-sm" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('store') ?>Beranda</a>
    <span class="head-user"><span class="avatar"><?= e(mb_strtoupper(mb_substr($e['nama'], 0, 1))) ?></span><span class="hide-sm"><b><?= e($e['nama']) ?></b><small><?= e(ROLE_LABEL[$e['peran']] ?? $e['peran']) ?></small></span></span>
  </div>
</header>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <nav class="nav">
      <?php foreach ($nav as $key => [$label, $ic]): if (!can($key)) continue; ?>
        <a href="<?= e(url('admin/' . ($key === 'pesanan' ? 'pesanan.php' : $key . '.php'))) ?>" class="<?= $key === $page ? 'active' : '' ?>">
          <?= icon($ic) ?><?= e($label) ?>
          <?php if ($key === 'pesanan' && $pending): ?><span class="pill" id="navPending"><?= $pending ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('store') ?>Beranda</a>
    </nav>
    <div class="userbox">
      <div class="who"><span class="avatar"><?= e(mb_strtoupper(mb_substr($e['nama'], 0, 1))) ?></span>
        <div><b><?= e($e['nama']) ?></b><br><small class="muted"><?= e(ROLE_LABEL[$e['peran']] ?? $e['peran']) ?></small></div></div>
      <button type="button" class="btn btn-block btn-sm" data-open="logoutModal"><?= icon('log-out') ?>Logout</button>
    </div>
  </aside>
  <div class="main">
    <div class="topbar">
      <div class="row gap">
        <h1><?= icon($iconName) ?><?= e($title) ?></h1>
      </div>
      <div class="row gap wrap"><?= $actionsHtml ?></div>
    </div>
<?php
}

function admin_bottom(array $scripts = []): void
{
    ?>
  </div>
</div>
<?php chrome_foot('admin'); ?>
</div>
<div class="modal-back" id="logoutModal">
  <div class="modal glass">
    <h2><?= icon('log-out') ?>Logout</h2>
    <p class="muted">Apakah Anda yakin ingin logout?</p>
    <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="modal-actions">
      <?= csrf_field() ?>
      <button type="button" class="btn" data-close>Batal</button>
      <button class="btn btn-primary">Ya, Logout</button>
    </form>
  </div>
</div>
<?php
    html_foot($scripts);
}
