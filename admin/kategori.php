<?php
/** Kategori menu: tambah, ubah, urutkan, hapus. Khusus Admin Cafe. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_page('kategori');

const IKON_KATEGORI = [
    'coffee' => 'Kopi', 'cup-soda' => 'Minuman dingin', 'milk' => 'Susu / teh susu', 'sparkles' => 'Boba / spesial',
    'cookie' => 'Makanan ringan', 'croissant' => 'Roti / pastry', 'sandwich' => 'Sandwich', 'cake-slice' => 'Kue',
    'ice-cream-cone' => 'Es krim / dessert', 'soup' => 'Sup / berkuah', 'pizza' => 'Pizza', 'utensils' => 'Makanan berat',
    'hand-platter' => 'Hidangan', 'chef-hat' => 'Menu chef', 'package' => 'Lainnya', 'tag' => 'Promo',
];

$err = [];
$edit = null;
if ($id = (int)input('id')) $edit = q_one('SELECT * FROM categories WHERE id = ?', [$id]);

if (is_post()) {
    csrf_check();
    $aksi = input('aksi');
    if ($aksi === 'hapus') {
        $c = q_one('SELECT * FROM categories WHERE id = ?', [(int)input('id')]);
        if (!$c) flash('error', 'Kategori tidak ditemukan.');
        elseif ((int)q_val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$c['id']]) > 0)
            flash('error', 'Kategori “' . $c['nama'] . '” masih dipakai produk (termasuk produk yang disembunyikan). Pindahkan atau hapus produknya dulu.');
        else { q('DELETE FROM categories WHERE id = ?', [$c['id']]); flash('ok', 'Kategori “' . $c['nama'] . '” dihapus.'); }
        redirect('admin/kategori.php');
    }
    if ($aksi === 'simpan') {
        $sid = (int)input('id');
        $nama = trim(preg_replace('/\s+/', ' ', input('nama')));
        $ikon = input('ikon');
        $urutan = input('urutan');
        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 60) $err[] = 'Nama kategori 2–60 karakter. Contoh: Makanan Ringan.';
        if (!isset(IKON_KATEGORI[$ikon])) $err[] = 'Pilih ikon kategori.';
        if ($urutan !== '' && !ctype_digit($urutan)) $err[] = 'Urutan harus berupa angka.';
        if ($nama !== '' && q_val('SELECT 1 FROM categories WHERE LOWER(nama) = LOWER(?) AND id <> ?', [$nama, $sid])) $err[] = 'Nama kategori sudah ada.';
        if (!$err) {
            $urut = $urutan === '' ? (int)q_val('SELECT COALESCE(MAX(urutan),0) + 1 FROM categories') : (int)$urutan;
            if ($sid && q_val('SELECT 1 FROM categories WHERE id = ?', [$sid])) {
                q('UPDATE categories SET nama = ?, ikon = ?, urutan = ? WHERE id = ?', [$nama, $ikon, $urut, $sid]);
            } else {
                q('INSERT INTO categories (nama, ikon, urutan) VALUES (?,?,?)', [$nama, $ikon, $urut]);
            }
            flash('ok', 'Kategori “' . $nama . '” berhasil disimpan.' . (!$sid ? ' Kategori baru tampil di menu pelanggan setelah ada produk di dalamnya.' : ''));
            redirect('admin/kategori.php');
        }
        $edit = ['id' => $sid, 'nama' => $nama, 'ikon' => $ikon, 'urutan' => $urutan];
    }
}

$rows = q_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.dihapus = 0) AS jml FROM categories c ORDER BY c.urutan, c.nama');
$f = $edit ?: ['id' => 0, 'nama' => '', 'ikon' => 'cookie', 'urutan' => ''];

admin_top('kategori', 'Kategori Menu', 'layers');
?>
<div class="detail-grid" style="grid-template-columns:minmax(0,7fr) minmax(0,5fr)">
  <section class="glass panel">
    <h2><?= icon('layers') ?>Daftar kategori <small class="muted">(<?= count($rows) ?>)</small></h2>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>Urutan</th><th>Kategori</th><th class="num">Produk</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td><?= (int)$c['urutan'] ?></td>
          <td><span class="row gap"><?= icon($c['ikon']) ?><b><?= e($c['nama']) ?></b></span></td>
          <td class="num"><a href="<?= e(url('admin/menu.php?kategori=' . $c['id'])) ?>" style="text-decoration:underline"><?= (int)$c['jml'] ?></a></td>
          <td class="actions">
            <a class="btn btn-sm btn-icon" title="Ubah" href="<?= e(url('admin/kategori.php?id=' . $c['id'])) ?>"><?= icon('pencil') ?></a>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button class="btn btn-sm btn-icon btn-danger" title="Hapus" data-danger data-title="Hapus kategori" data-ok="Hapus" data-confirm="Hapus kategori “<?= e($c['nama']) ?>”? Hanya bisa jika tidak ada produk di dalamnya."><?= icon('trash-2') ?></button></form>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="4"><div class="empty"><?= icon('layers') ?><div>Belum ada kategori.</div></div></td></tr><?php endif; ?>
      </tbody></table></div>
  </section>

  <section class="glass panel">
    <h2><?= icon($f['id'] ? 'pencil' : 'plus') ?><?= $f['id'] ? 'Ubah kategori' : 'Tambah kategori baru' ?></h2>
    <?php foreach ($err as $m): ?><div class="alert alert-error"><?= icon('circle-alert') ?><div><?= e($m) ?></div></div><?php endforeach; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
      <div class="field"><label>Nama kategori *</label><input class="input" name="nama" maxlength="60" value="<?= e($f['nama']) ?>" placeholder="Contoh: Makanan Ringan" required></div>
      <div class="field"><label>Ikon *</label>
        <div class="row gap wrap">
          <?php foreach (IKON_KATEGORI as $k => $lbl): ?>
            <label class="opt" title="<?= e($lbl) ?>"><input type="radio" name="ikon" value="<?= e($k) ?>" <?= $f['ikon'] === $k ? 'checked' : '' ?>><span><?= icon($k) ?> <small><?= e($lbl) ?></small></span></label>
          <?php endforeach; ?>
        </div></div>
      <div class="field"><label>Urutan tampil</label><input class="input" name="urutan" inputmode="numeric" maxlength="4" value="<?= e((string)$f['urutan']) ?>" placeholder="Kosong = paling akhir">
        <span class="hint">Angka kecil tampil lebih dulu di menu pelanggan.</span></div>
      <div class="row gap mt"><button class="btn btn-primary btn-lg"><?= icon('check') ?>Simpan</button>
        <?php if ($f['id']): ?><a class="btn btn-lg" href="<?= e(url('admin/kategori.php')) ?>">Batal</a><?php endif; ?></div>
    </form>
  </section>
</div>
<?php admin_bottom();
