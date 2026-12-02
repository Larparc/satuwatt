<?php
/**
 * Papan menu digital (untuk dipajang di TV / monitor / laptop layar penuh).
 * Hanya tampilan: produk berganti otomatis per kategori. Data diambil dari database yang sama dengan Data Menu.
 * Pengaturan (durasi, jumlah per halaman, muat ulang) ada di bagian bawah config.php.
 * Kontrol: Spasi = jeda/lanjut, ← → = sebelumnya/berikutnya, F = layar penuh.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$pages = [];
$cats = [];
$ci = 0;
try {
    $data = menu_data();
    $by = [];
    foreach ($data['products'] as $p) $by[$p['category_id']][] = $p;
    foreach ($data['categories'] as $c) {
        $list = $by[$c['id']] ?? [];
        if (!$list) continue;
        usort($list, fn($a, $b) => [(int)!$a['tersedia'], $a['nama']] <=> [(int)!$b['tersedia'], $b['nama']]);  // yang tersedia di depan
        $chunks = array_chunk($list, max(1, PAPAN_ITEM_PER_HALAMAN));
        $hue = PAPAN_WARNA[$ci % count(PAPAN_WARNA)]; $ci++;
        $cats[] = ['id' => (int)$c['id'], 'nama' => $c['nama'], 'ikon' => icon($c['ikon']), 'hue' => $hue];
        foreach ($chunks as $i => $chunk) {
            $pages[] = [
                'cat' => (int)$c['id'], 'hue' => $hue, 'nama' => $c['nama'], 'ikon' => icon($c['ikon']), 'no' => $i + 1, 'dari' => count($chunks),
                'items' => array_map(fn($p) => [
                    'n' => $p['nama'], 'd' => (string)($p['deskripsi'] ?? ''), 'h' => rupiah($p['harga']),
                    'ok' => (bool)$p['tersedia'], 'img' => $p['foto_html'] ?? foto_produk($p),
                ], $chunk),
            ];
        }
    }
} catch (Throwable $e) { /* database belum dipasang */ }

html_head('Papan Menu', 'board kiosk', ['css' => ['css/papan.css']]);
?>
<header class="chrome chrome-top board-top">
  <div class="chrome-in">
    <?= chrome_brand('Papan Menu', url('index.php')) ?>
    <nav class="board-cats" id="boardCats" aria-label="Kategori">
      <?php foreach ($cats as $c): ?><button type="button" data-cat="<?= $c['id'] ?>" style="--hue:<?= (int)$c['hue'] ?>"><?= $c['ikon'] ?><span><?= e($c['nama']) ?></span></button><?php endforeach; ?>
    </nav>
    <span class="board-clock" id="boardClock"></span>
  </div>
</header>

<main class="board-main" id="board" data-per="<?= (float)PAPAN_DETIK_SOROT ?>" data-reload="<?= (int)PAPAN_MUAT_ULANG_MENIT ?>">
  <?php if (!$pages): ?>
    <div class="empty"><?= icon('coffee') ?><div>Belum ada menu. Tambahkan lewat panel Karyawan → Data Menu.</div></div>
  <?php else: ?>
  <div class="board-bg" aria-hidden="true"><i></i><i></i><i></i></div>
  <section class="spot" id="spot" aria-live="polite">
    <div class="spot-pic" id="spotPic"></div>
    <div class="spot-shade"></div>
    <div class="spot-seg" id="spotSeg" aria-hidden="true"></div>
    <span class="spot-tag" id="spotTag"></span>
    <div class="spot-info">
      <h2 id="spotName"></h2>
      <p id="spotDesc"></p>
      <div class="spot-price"><b id="spotPrice"></b><span class="sold" id="spotSold"><?= icon('circle-alert') ?>Habis</span></div>
    </div>
  </section>
  <section class="plist" id="plist">
    <header class="plist-head"><span class="plist-ic" id="plIcon"></span><div><small id="plCount"></small><h1 id="plTitle"></h1></div></header>
    <ol class="plist-rows" id="plRows"></ol>
  </section>
  <div class="board-bar" id="boardBar"><i></i></div>
  <div class="board-ctl" id="boardCtl">
    <button type="button" id="cPrev" aria-label="Sebelumnya"><?= icon('arrow-left') ?></button>
    <button type="button" id="cPlay" aria-label="Jeda / lanjut"><?= icon('clock') ?></button>
    <button type="button" id="cNext" aria-label="Berikutnya"><?= icon('arrow-right') ?></button>
    <button type="button" id="cFull" aria-label="Layar penuh"><?= icon('layers') ?></button>
  </div>
  <script type="application/json" id="boardData"><?= json_encode($pages, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <?php endif; ?>
</main>
<?php if ($pages && PAPAN_TEKS): ?>
<div class="board-ticker" aria-hidden="true"><div class="tk"><?php for ($r = 0; $r < 2; $r++): foreach (PAPAN_TEKS as $t): ?><span><?= icon('sparkles') ?><?= e($t) ?></span><?php endforeach; endfor; ?></div></div>
<?php endif; ?>
<?php html_foot(['js/papan.js']);
