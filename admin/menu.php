<?php
/** Manajemen data menu: daftar, detail, ubah ketersediaan, hapus (KAR-05). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('menu');

if (is_post()) {
    csrf_check();
    $aksi = input('aksi'); $id = (int)input('id');
    $p = q_one('SELECT * FROM products WHERE id = ? AND dihapus = 0', [$id]);

    if ($aksi === 'tersedia') {
        if (!$p) json_out(['ok' => false, 'pesan' => 'Produk tidak ditemukan.'], 404);
        $v = input('nilai') === '1' ? 1 : 0;
        q('UPDATE products SET tersedia = ? WHERE id = ?', [$v, $id]);
        json_out(['ok' => true, 'pesan' => $p['nama'] . ($v ? ' ditandai tersedia.' : ' ditandai habis.')]);
    }

    if ($aksi === 'hapus') {
        if (!$p) { flash('error', 'Produk tidak ditemukan.'); redirect('admin/menu.php'); }
        $dipakai = (int)q_val('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id]);
        if ($dipakai) {
            // sudah ada di riwayat transaksi → arsipkan saja agar riwayat tetap bisa ditelusuri
            q('UPDATE products SET dihapus = 1, tersedia = 0 WHERE id = ?', [$id]);
            flash('ok', $p['nama'] . ' disembunyikan dari menu. Data tidak dihapus permanen karena sudah ada di riwayat pesanan.');
        } else {
            q('DELETE FROM products WHERE id = ?', [$id]);
            if ($p['foto'] && is_file(ROOT_PATH . '/uploads/' . $p['foto'])) @unlink(ROOT_PATH . '/uploads/' . $p['foto']);
            flash('ok', $p['nama'] . ' dihapus.');
        }
        redirect('admin/menu.php');
    }
    redirect('admin/menu.php');
}

$cat = (int)input('kategori'); $s = input('q');
$where = 'p.dihapus = 0'; $params = [];
if ($cat) { $where .= ' AND p.category_id = ?'; $params[] = $cat; }
if ($s !== '') { $where .= ' AND (p.nama LIKE ? OR p.kode LIKE ?)'; $params[] = "%$s%"; $params[] = "%$s%"; }
$rows = q_all("SELECT p.*, c.nama AS kategori, c.ikon FROM products p JOIN categories c ON c.id = p.category_id WHERE $where ORDER BY c.urutan, p.nama", $params);
$cats = q_all('SELECT * FROM categories ORDER BY urutan');
$groupsOf = [];
foreach (q_all('SELECT pg.product_id, g.nama FROM product_option_groups pg JOIN option_groups g ON g.id = pg.group_id ORDER BY g.urutan') as $r) $groupsOf[$r['product_id']][] = $r['nama'];

admin_top('menu', 'Data Menu', 'coffee', '<a class="btn btn-primary" href="' . e(url('admin/menu-form.php')) . '">' . icon('plus') . 'Tambah Produk</a>');
?>
<section class="glass panel">
  <form class="row gap wrap" method="get" style="margin-bottom:1rem">
    <select class="input" name="kategori" style="max-width:220px" onchange="this.form.submit()">
      <option value="">Semua kategori</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nama']) ?></option><?php endforeach; ?>
    </select>
    <input class="input" name="q" placeholder="Cari nama / kode produk…" value="<?= e($s) ?>" style="max-width:320px">
    <button class="btn"><?= icon('search') ?>Cari</button>
    <span class="hint grow right"><?= count($rows) ?> produk</span>
  </form>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th></th><th>Kode</th><th>Produk</th><th>Kategori</th><th class="num">Harga jual</th><th class="num">Modal</th><th class="num">Profit / porsi</th><th>Ketersediaan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $p): ?>
      <tr>
        <td><div class="thumb-sm"><?= foto_produk($p, 'thumb') ?></div></td>
        <td><code><?= e($p['kode']) ?></code></td>
        <td><b><?= e($p['nama']) ?></b><br><small class="muted"><?= e(mb_strimwidth((string)$p['deskripsi'], 0, 60, '…')) ?></small></td>
        <td><?= e($p['kategori']) ?></td>
        <td class="num"><?= e(rupiah($p['harga'])) ?></td>
        <?php $laba = (int)$p['harga'] - (int)$p['harga_modal']; $mg = $p['harga'] > 0 ? round($laba / $p['harga'] * 100) : 0; ?>
        <td class="num"><?= e(rupiah($p['harga_modal'])) ?></td>
        <td class="num"><b class="<?= $laba < 0 ? 'laba-neg' : 'laba-pos' ?>"><?= e(rupiah($laba)) ?></b><br><small class="muted">margin <?= $mg ?>%</small></td>
        <td><label class="row gap" style="cursor:pointer"><span class="switch"><input type="checkbox" data-toggle-tersedia="<?= $p['id'] ?>" <?= $p['tersedia'] ? 'checked' : '' ?>><span></span></span><span class="tersedia-lbl"><?= $p['tersedia'] ? 'Tersedia' : 'Habis' ?></span></label></td>
        <td class="actions">
          <button type="button" class="btn btn-sm btn-icon" title="Lihat detail" data-detail='<?= e(json_encode(['nama' => $p['nama'], 'kode' => $p['kode'], 'kategori' => $p['kategori'], 'harga' => rupiah($p['harga']), 'modal' => rupiah($p['harga_modal']), 'profit' => rupiah((int)$p['harga'] - (int)$p['harga_modal']), 'deskripsi' => $p['deskripsi'], 'variasi' => $groupsOf[$p['id']] ?? [], 'tersedia' => (bool)$p['tersedia'], 'foto' => foto_produk($p, 'thumb')], JSON_UNESCAPED_UNICODE)) ?>'><?= icon('eye') ?></button>
          <a class="btn btn-sm btn-icon" title="Ubah" href="<?= e(url('admin/menu-form.php?id=' . $p['id'])) ?>"><?= icon('pencil') ?></a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button class="btn btn-sm btn-icon btn-danger" title="Hapus" data-danger data-title="Hapus produk" data-ok="Hapus" data-confirm="Hapus “<?= e($p['nama']) ?>”? Jika sudah pernah dipesan, produk hanya disembunyikan agar riwayat tetap utuh."><?= icon('trash-2') ?></button></form>
        </td>
      </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="9"><div class="empty"><?= icon('coffee') ?><div><?= $s !== '' ? 'Produk tidak ditemukan.' : 'Tidak ada produk.' ?></div></div></td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<div class="modal-back" id="detailModal"><div class="modal glass">
  <div class="pm-head"><div class="pm-pic" id="dPic"></div><div><h2 id="dNama" style="margin:0"></h2><div class="muted" id="dKode"></div><b id="dHarga" style="color:var(--accent);font-size:1.2rem"></b></div></div>
  <dl class="kv"><dt>Modal</dt><dd id="dModal"></dd><dt>Profit / porsi</dt><dd id="dProfit"></dd><dt>Kategori</dt><dd id="dKat"></dd><dt>Deskripsi</dt><dd id="dDesc"></dd><dt>Variasi</dt><dd id="dVar"></dd><dt>Status</dt><dd id="dSt"></dd></dl>
  <div class="modal-actions"><button class="btn" data-close>Tutup</button></div>
</div></div>
<script>
document.addEventListener('click', e => {
  const b = e.target.closest('[data-detail]'); if (!b) return;
  const d = JSON.parse(b.dataset.detail), $ = id => document.getElementById(id);
  $('dPic').innerHTML = d.foto; $('dNama').textContent = d.nama; $('dKode').textContent = d.kode; $('dHarga').textContent = d.harga;
  $('dModal').textContent = d.modal; $('dProfit').textContent = d.profit; $('dKat').textContent = d.kategori; $('dDesc').textContent = d.deskripsi || '-'; $('dVar').textContent = d.variasi.length ? d.variasi.join(', ') : 'Tidak ada';
  $('dSt').textContent = d.tersedia ? 'Tersedia' : 'Habis'; SW.open('detailModal');
});
</script>
<?php admin_bottom(['js/admin.js']);
