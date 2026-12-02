<?php
/**
 * Variasi produk: grup variasi (Ukuran, Kemanisan, Es, Topping, Popping, …) dan pilihan di dalamnya.
 * Grup dihubungkan ke produk lewat form Data Menu. Hanya Admin Cafe.
 * Pesanan lama menyimpan teks variasinya sendiri, jadi mengubah / menghapus di sini aman bagi riwayat.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_page('variasi');

if (is_post()) {
    csrf_check();
    $aksi = input('aksi');
    $gid = (int)input('group_id'); $oid = (int)input('option_id');

    if ($aksi === 'simpan_grup') {
        $nama = mb_substr(input('nama'), 0, 60); $tipe = input('tipe') === 'multi' ? 'multi' : 'single'; $wajib = isset($_POST['wajib']) ? 1 : 0;
        if ($tipe === 'multi') $wajib = 0;   // pilihan ganda selalu opsional
        if ($nama === '') flash('error', 'Nama variasi wajib diisi.');
        elseif ($gid && q_val('SELECT 1 FROM option_groups WHERE id = ?', [$gid])) {
            q('UPDATE option_groups SET nama=?, tipe=?, wajib=? WHERE id=?', [$nama, $tipe, $wajib, $gid]); flash('ok', 'Variasi “' . $nama . '” diperbarui.');
        } else {
            q('INSERT INTO option_groups (nama,tipe,wajib,urutan) VALUES (?,?,?,?)', [$nama, $tipe, $wajib, (int)q_val('SELECT COALESCE(MAX(urutan),0)+1 FROM option_groups')]);
            flash('ok', 'Variasi “' . $nama . '” ditambahkan. Pilihannya bisa diisi di bawah, lalu hubungkan ke produk lewat Data Menu.');
        }
    } elseif ($aksi === 'hapus_grup') {
        $g = q_one('SELECT * FROM option_groups WHERE id = ?', [$gid]);
        if ($g) { q('DELETE FROM option_groups WHERE id = ?', [$gid]); flash('ok', 'Variasi “' . $g['nama'] . '” dihapus dari semua produk.'); }
    } elseif ($aksi === 'simpan_opsi') {
        $nama = mb_substr(input('nama'), 0, 60); $harga = input('harga_tambahan', '0'); $def = isset($_POST['is_default']) ? 1 : 0;
        $g = q_one('SELECT * FROM option_groups WHERE id = ?', [$gid]);
        if (!$g) flash('error', 'Variasi tidak ditemukan.');
        elseif ($nama === '') flash('error', 'Nama pilihan wajib diisi.');
        elseif (!ctype_digit($harga)) flash('error', 'Harga tambahan harus angka bulat (0 jika gratis).');
        else {
            if ($oid && q_val('SELECT 1 FROM options WHERE id = ? AND group_id = ?', [$oid, $gid])) {
                q('UPDATE options SET nama=?, harga_tambahan=?, is_default=? WHERE id=?', [$nama, (int)$harga, $def, $oid]);
            } else {
                q('INSERT INTO options (group_id,nama,harga_tambahan,is_default,urutan) VALUES (?,?,?,?,?)', [$gid, $nama, (int)$harga, $def, (int)q_val('SELECT COALESCE(MAX(urutan),0)+1 FROM options WHERE group_id = ?', [$gid])]);
                $oid = (int)db()->lastInsertId();
            }
            // grup pilih-satu: hanya boleh ada satu bawaan
            if ($def && $g['tipe'] === 'single') q('UPDATE options SET is_default = 0 WHERE group_id = ? AND id <> ?', [$gid, $oid]);
            flash('ok', 'Pilihan “' . $nama . '” disimpan.');
        }
    } elseif ($aksi === 'hapus_opsi') {
        $o = q_one('SELECT * FROM options WHERE id = ?', [$oid]);
        if ($o) { q('DELETE FROM options WHERE id = ?', [$oid]); flash('ok', 'Pilihan “' . $o['nama'] . '” dihapus.'); }
    }
    redirect('admin/variasi.php');
}

$groups = q_all('SELECT g.*, (SELECT COUNT(*) FROM product_option_groups pg WHERE pg.group_id = g.id) AS dipakai FROM option_groups g ORDER BY urutan, id');
$opts = [];
foreach (q_all('SELECT * FROM options ORDER BY group_id, urutan, id') as $o) $opts[$o['group_id']][] = $o;

admin_top('variasi', 'Variasi Produk', 'sliders-horizontal', '<button type="button" class="btn btn-primary" id="btnGrupBaru">' . icon('plus') . 'Tambah Variasi</button>');
?>
<div class="alert alert-info"><?= icon('sliders-horizontal') ?><div>Variasi (ukuran, kemanisan, es, topping, popping, dll.) ditampilkan kepada Customer saat memilih produk. Hubungkan variasi ke produk lewat <a href="<?= e(url('admin/menu.php')) ?>" style="text-decoration:underline">Data Menu</a> → Ubah produk.</div></div>

<?php foreach ($groups as $g): ?>
<section class="glass panel">
  <div class="row between wrap gap" style="margin-bottom:.7rem">
    <h2 style="margin:0"><?= icon('layers') ?><?= e($g['nama']) ?>
      <span class="badge"><?= $g['tipe'] === 'multi' ? 'Boleh pilih lebih dari satu' : 'Pilih satu' ?></span>
      <?= $g['wajib'] ? '<span class="badge badge-ok">Wajib</span>' : '<span class="badge badge-off">Opsional</span>' ?></h2>
    <div class="row gap">
      <small class="muted">dipakai <?= (int)$g['dipakai'] ?> produk</small>
      <button type="button" class="btn btn-sm" data-grup='<?= e(json_encode(['id' => $g['id'], 'nama' => $g['nama'], 'tipe' => $g['tipe'], 'wajib' => (bool)$g['wajib']])) ?>'><?= icon('pencil') ?>Ubah</button>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_grup"><input type="hidden" name="group_id" value="<?= $g['id'] ?>">
        <button class="btn btn-sm btn-danger" data-danger data-title="Hapus variasi" data-ok="Hapus" data-confirm="Hapus variasi “<?= e($g['nama']) ?>” beserta semua pilihannya? Variasi ini juga hilang dari <?= (int)$g['dipakai'] ?> produk. Riwayat pesanan tidak terpengaruh."><?= icon('trash-2') ?>Hapus</button></form>
    </div>
  </div>
  <div class="tbl-wrap"><table class="tbl compact">
    <thead><tr><th>Pilihan</th><th class="num">Harga tambahan</th><th>Bawaan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($opts[$g['id']] ?? [] as $o): ?>
      <tr><td><b><?= e($o['nama']) ?></b></td><td class="num"><?= $o['harga_tambahan'] ? '+' . e(rupiah($o['harga_tambahan'])) : '<span class="muted">—</span>' ?></td>
        <td><?= $o['is_default'] ? '<span class="badge badge-ok">' . icon('check') . 'Terpilih awal</span>' : '' ?></td>
        <td class="actions">
          <button type="button" class="btn btn-sm btn-icon" title="Ubah" data-opsi='<?= e(json_encode(['id' => $o['id'], 'group_id' => $g['id'], 'grup' => $g['nama'], 'nama' => $o['nama'], 'harga' => $o['harga_tambahan'], 'def' => (bool)$o['is_default']])) ?>'><?= icon('pencil') ?></button>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_opsi"><input type="hidden" name="option_id" value="<?= $o['id'] ?>">
            <button class="btn btn-sm btn-icon btn-danger" title="Hapus" data-danger data-title="Hapus pilihan" data-ok="Hapus" data-confirm="Hapus pilihan “<?= e($o['nama']) ?>”?"><?= icon('trash-2') ?></button></form></td></tr>
    <?php endforeach; if (empty($opts[$g['id']])): ?><tr><td colspan="4" class="muted">Belum ada pilihan.</td></tr><?php endif; ?>
    </tbody></table></div>
  <div style="margin-top:.7rem"><button type="button" class="btn btn-sm" data-opsi='<?= e(json_encode(['id' => 0, 'group_id' => $g['id'], 'grup' => $g['nama'], 'nama' => '', 'harga' => 0, 'def' => false])) ?>'><?= icon('plus') ?>Tambah pilihan</button></div>
</section>
<?php endforeach; if (!$groups): ?><div class="glass empty"><?= icon('sliders-horizontal') ?><div>Belum ada variasi.</div></div><?php endif; ?>

<!-- Modal grup -->
<div class="modal-back" id="grupModal"><form method="post" class="modal glass"><?= csrf_field() ?>
  <input type="hidden" name="aksi" value="simpan_grup"><input type="hidden" name="group_id" id="gId" value="0">
  <h2 id="gTitle"><?= icon('layers') ?>Variasi</h2>
  <div class="field"><label>Nama variasi *</label><input class="input" name="nama" id="gNama" maxlength="60" required placeholder="Contoh: Ukuran"></div>
  <div class="field"><label>Cara memilih</label><select class="input" name="tipe" id="gTipe"><option value="single">Pilih satu (misal ukuran)</option><option value="multi">Boleh lebih dari satu (misal topping)</option></select></div>
  <label class="check"><input type="checkbox" name="wajib" id="gWajib"> Wajib dipilih Customer <span class="hint">(hanya untuk “pilih satu”)</span></label>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn btn-primary"><?= icon('check') ?>Simpan</button></div>
</form></div>

<!-- Modal opsi -->
<div class="modal-back" id="opsiModal"><form method="post" class="modal glass"><?= csrf_field() ?>
  <input type="hidden" name="aksi" value="simpan_opsi"><input type="hidden" name="group_id" id="oGid"><input type="hidden" name="option_id" id="oId" value="0">
  <h2 id="oTitle"><?= icon('tag') ?>Pilihan</h2>
  <div class="field"><label>Nama pilihan *</label><input class="input" name="nama" id="oNama" maxlength="60" required placeholder="Contoh: Large"></div>
  <div class="field"><label>Harga tambahan (Rp)</label><input class="input" name="harga_tambahan" id="oHarga" inputmode="numeric" value="0"></div>
  <label class="check"><input type="checkbox" name="is_default" id="oDef"> Terpilih otomatis saat produk dibuka</label>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn btn-primary"><?= icon('check') ?>Simpan</button></div>
</form></div>

<script>
(function () {
  const $ = id => document.getElementById(id);
  function grup(d) {
    $('gId').value = d ? d.id : 0; $('gNama').value = d ? d.nama : ''; $('gTipe').value = d ? d.tipe : 'single'; $('gWajib').checked = d ? d.wajib : true;
    $('gTitle').lastChild.textContent = d ? 'Ubah variasi' : 'Tambah variasi'; syncWajib(); SW.open('grupModal');
  }
  function syncWajib() { const m = $('gTipe').value === 'multi'; $('gWajib').disabled = m; if (m) $('gWajib').checked = false; }
  $('gTipe').addEventListener('change', syncWajib);
  $('btnGrupBaru').addEventListener('click', () => grup(null));
  document.addEventListener('click', e => {
    const g = e.target.closest('[data-grup]'); if (g) return grup(JSON.parse(g.dataset.grup));
    const o = e.target.closest('[data-opsi]'); if (!o) return;
    const d = JSON.parse(o.dataset.opsi);
    $('oGid').value = d.group_id; $('oId').value = d.id; $('oNama').value = d.nama; $('oHarga').value = d.harga; $('oDef').checked = d.def;
    $('oTitle').lastChild.textContent = (d.id ? 'Ubah pilihan' : 'Tambah pilihan') + ' — ' + d.grup; SW.open('opsiModal');
  });
})();
</script>
<?php admin_bottom();
