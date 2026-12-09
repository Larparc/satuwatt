<?php
/** Menu digital: kategori, daftar produk, status ketersediaan, dan pilihan variasi (CUS-01, CUS-02). */
require_once __DIR__ . '/includes/bootstrap.php';

$c = cart();
if (!$c['jenis']) redirect('index.php');

$data = menu_data();
$sum  = cart_summary();
$byCat = [];
foreach ($data['products'] as $p) $byCat[$p['category_id']][] = $p;

html_head('Menu', 'kiosk');
kiosk_top();
?>
<main class="kiosk-main">
  <?php $firstCat = null; foreach ($data['categories'] as $cat) if (!empty($byCat[$cat['id']])) { $firstCat = (int)$cat['id']; break; } ?>
  <nav class="cat-tabs" id="catTabs">
    <?php foreach ($data['categories'] as $i => $cat): if (empty($byCat[$cat['id']])) continue; ?>
      <button type="button" class="cat-tab <?= (int)$cat['id'] === $firstCat ? 'active' : '' ?>" data-cat="<?= (int)$cat['id'] ?>"><?= icon($cat['ikon']) ?><?= e($cat['nama']) ?></button>
    <?php endforeach; ?>
  </nav>

  <?php foreach ($data['categories'] as $i => $cat): if (empty($byCat[$cat['id']])) continue; ?>
    <section class="product-grid cat-section <?= (int)$cat['id'] === $firstCat ? '' : 'hidden' ?>" data-cat="<?= (int)$cat['id'] ?>">
      <?php foreach ($byCat[$cat['id']] as $p): ?>
        <button type="button" class="product glass <?= $p['tersedia'] ? '' : 'habis' ?>" data-id="<?= (int)$p['id'] ?>" <?= $p['tersedia'] ? '' : 'disabled' ?>>
          <?php if (!$p['tersedia']): ?><span class="badge badge-off sold"><?= icon('circle-alert') ?>Habis</span><?php endif; ?>
          <div class="pic"><?= $p['foto_html'] ?></div>
          <div class="info">
            <h3><?= e($p['nama']) ?></h3>
            <p><?= e($p['deskripsi']) ?></p>
            <div class="price"><span><?= e(rupiah($p['harga'])) ?></span><?php if ($p['tersedia']): ?><span class="add"><?= icon('plus') ?></span><?php endif; ?></div>
          </div>
        </button>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  <a href="<?= e(url('keranjang.php')) ?>" class="cartbar glass <?= $sum['count'] ? '' : 'hidden' ?>" id="cartbar">
    <span class="count"><?= icon('shopping-cart') ?><b id="cbCount"><?= (int)$sum['count'] ?></b></span>
    <span class="tot"><small>Total sementara</small><strong id="cbTotal"><?= e(rupiah($sum['total'])) ?></strong></span>
    <span class="grow"></span>
    <span class="btn btn-primary btn-lg">Lihat Keranjang <?= icon('arrow-right') ?></span>
  </a>
</main>


<!-- Modal detail & variasi produk -->
<div class="modal-back" id="productModal">
  <div class="modal glass wide" role="dialog" aria-modal="true">
    <div class="pm-head">
      <div class="pm-pic" id="pmPic"></div>
      <div><h2 id="pmName" style="margin:0"></h2><p class="muted" id="pmDesc" style="margin:.3rem 0"></p><b id="pmBase" style="color:var(--accent);font-size:1.2rem"></b></div>
    </div>
    <div id="pmGroups"></div>
    <div class="group"><h4>Catatan <em>opsional</em></h4>
      <textarea class="input" id="pmNote" maxlength="200" placeholder="Contoh: es dipisah, tanpa sedotan…"></textarea></div>
    <div id="pmError" class="alert alert-error hidden"></div>
    <div class="row between gap wrap">
      <div class="stepper"><button type="button" id="pmMinus" aria-label="Kurangi"><?= icon('minus') ?></button><b id="pmQty">1</b><button type="button" id="pmPlus" aria-label="Tambah"><?= icon('plus') ?></button></div>
      <div class="row gap">
        <button type="button" class="btn" data-close>Batal</button>
        <button type="button" class="btn btn-primary btn-lg" id="pmAdd"><?= icon('shopping-cart') ?>Tambah ke Keranjang • <span id="pmTotal"></span></button>
      </div>
    </div>
  </div>
</div>

<script>window.MENU = <?= json_encode(['products' => array_map(fn($p) => [
    'id' => $p['id'], 'nama' => $p['nama'], 'deskripsi' => $p['deskripsi'], 'harga' => $p['harga'],
    'tersedia' => $p['tersedia'], 'groups' => $p['group_ids'], 'foto' => $p['foto_html'],
], $data['products']), 'groups' => $data['groups']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php html_foot(['js/kiosk.js']);
