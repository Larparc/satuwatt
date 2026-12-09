<?php
/** Form tambah / ubah produk (KAR-05). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('menu');

$id = (int)input('id');
$p = $id ? q_one('SELECT * FROM products WHERE id = ? AND dihapus = 0', [$id]) : null;
if ($id && !$p) { flash('error', 'Produk tidak ditemukan.'); redirect('admin/menu.php'); }

$cats = q_all('SELECT * FROM categories ORDER BY urutan');
$groups = q_all('SELECT * FROM option_groups ORDER BY urutan, id');
$selected = $p ? array_map('intval', array_column(q_all('SELECT group_id FROM product_option_groups WHERE product_id = ?', [$id]), 'group_id')) : [];
$err = [];
$f = $p ?: ['kode' => '', 'nama' => '', 'category_id' => $cats[0]['id'] ?? 0, 'deskripsi' => '', 'harga' => '', 'harga_modal' => '', 'foto' => null, 'tersedia' => 1];

if (is_post()) {
    csrf_check();
    $f['kode'] = strtoupper(input('kode')); $f['nama'] = input('nama'); $f['category_id'] = (int)input('category_id');
    $f['deskripsi'] = input('deskripsi');
    $f['harga_modal'] = preg_replace('/[^\d]/', '', input('harga_modal'));
    if ($f['harga_modal'] === '') $f['harga_modal'] = '0';
    if ((int)$f['harga_modal'] > 2147483647) $err[] = 'Harga modal terlalu besar.';
    
    // Bersihkan input harga: hapus titik, koma, spasi, dan karakter non-digit
    $harga_input = input('harga');
    $f['harga'] = preg_replace('/[^\d]/', '', $harga_input); // Hapus semua kecuali angka
    
    $f['tersedia'] = isset($_POST['tersedia']) ? 1 : 0;
    $selected = array_map('intval', (array)($_POST['groups'] ?? []));

    if ($f['nama'] === '') $err[] = 'Nama produk wajib diisi.';
    if (!q_val('SELECT 1 FROM categories WHERE id = ?', [$f['category_id']])) $err[] = 'Pilih kategori.';
    
    // Validasi harga setelah dibersihkan
    if ($f['harga'] === '' || !ctype_digit($f['harga'])) {
        $err[] = 'Harga harus berupa angka. Contoh: 25000 atau 25.000';
    } elseif ((int)$f['harga'] <= 0) {
        $err[] = 'Harga harus lebih dari 0.';
    } elseif ((int)$f['harga'] > 2147483647) {
        $err[] = 'Harga terlalu besar. Maksimal Rp 2.147.483.647';
    }
    
    if ($f['nama'] !== '' && q_val('SELECT 1 FROM products WHERE LOWER(nama) = LOWER(?) AND dihapus = 0 AND id <> ?', [$f['nama'], $id])) $err[] = 'Nama produk sudah digunakan oleh produk lain.';
    if (mb_strlen($f['deskripsi']) > 500) $err[] = 'Deskripsi maksimal 500 karakter.';
    if ($f['kode'] === '') {
        $n = (int)q_val('SELECT COALESCE(MAX(id),0) + 1 FROM products');
        do { $f['kode'] = sprintf('PRD-%03d', $n++); } while (q_val('SELECT 1 FROM products WHERE kode = ?', [$f['kode']]));
    } elseif (q_val('SELECT 1 FROM products WHERE kode = ? AND id <> ?', [$f['kode'], $id])) $err[] = 'Kode produk sudah dipakai.';

    // upload foto
    $newFoto = $p['foto'] ?? null;
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        $fl = $_FILES['foto'];
        if ($fl['error'] !== UPLOAD_ERR_OK) $err[] = 'Unggah foto gagal. Coba file lain.';
        elseif ($fl['size'] > UPLOAD_MAX_BYTES) $err[] = 'Ukuran foto maksimal ' . (UPLOAD_MAX_BYTES / 1048576) . ' MB.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fl['tmp_name']);
            if (!isset(UPLOAD_ALLOWED[$mime]) || !@getimagesize($fl['tmp_name'])) $err[] = 'Format foto harus JPG, PNG, atau WebP.';
            else {
                if (!is_dir(ROOT_PATH . '/uploads')) mkdir(ROOT_PATH . '/uploads', 0775, true);
                $name = 'prd_' . bin2hex(random_bytes(6)) . '.' . UPLOAD_ALLOWED[$mime];
                if (move_uploaded_file($fl['tmp_name'], ROOT_PATH . '/uploads/' . $name)) {
                    if ($newFoto && is_file(ROOT_PATH . '/uploads/' . $newFoto)) @unlink(ROOT_PATH . '/uploads/' . $newFoto);
                    $newFoto = $name;
                } else $err[] = 'Foto tidak bisa disimpan. Cek izin folder uploads.';
            }
        }
    } elseif (isset($_POST['hapus_foto']) && $newFoto) {
        if (is_file(ROOT_PATH . '/uploads/' . $newFoto)) @unlink(ROOT_PATH . '/uploads/' . $newFoto);
        $newFoto = null;
    }

    if (!$err) {
        $pdo = db(); $pdo->beginTransaction();
        if ($p) {
            q('UPDATE products SET kode=?, category_id=?, nama=?, deskripsi=?, harga=?, harga_modal=?, foto=?, tersedia=? WHERE id=?',
              [$f['kode'], $f['category_id'], $f['nama'], $f['deskripsi'] ?: null, (int)$f['harga'], (int)$f['harga_modal'], $newFoto, $f['tersedia'], $id]);
        } else {
            q('INSERT INTO products (kode, category_id, nama, deskripsi, harga, harga_modal, foto, tersedia, dihapus, created_at) VALUES (?,?,?,?,?,?,?,?,0,?)',
              [$f['kode'], $f['category_id'], $f['nama'], $f['deskripsi'] ?: null, (int)$f['harga'], (int)$f['harga_modal'], $newFoto, $f['tersedia'], date('Y-m-d H:i:s')]);
            $id = (int)$pdo->lastInsertId();
        }
        q('DELETE FROM product_option_groups WHERE product_id = ?', [$id]);
        $valid = array_column($groups, 'id');
        foreach (array_unique($selected) as $gid) if (in_array($gid, array_map('intval', $valid), true)) q('INSERT INTO product_option_groups (product_id, group_id) VALUES (?,?)', [$id, $gid]);
        $pdo->commit();
        flash('ok', 'Produk “' . $f['nama'] . '” berhasil disimpan.');
        redirect('admin/menu.php');
    }
    $f['foto'] = $p['foto'] ?? null;
}

admin_top('menu', $p ? 'Ubah Produk' : 'Tambah Produk', 'coffee', '<a class="btn" href="' . e(url('admin/menu.php')) . '">' . icon('arrow-left') . 'Kembali</a>');
?>
<form method="post" enctype="multipart/form-data" class="glass panel" style="max-width:860px">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <?php foreach ($err as $m): ?><div class="alert alert-error"><?= icon('circle-alert') ?><div><?= e($m) ?></div></div><?php endforeach; ?>
  <div class="form-grid">
    <div class="field"><label>Nama produk *</label><input class="input" name="nama" maxlength="120" value="<?= e($f['nama']) ?>" required></div>
    <div class="field"><label>Kode produk</label><input class="input" name="kode" maxlength="20" placeholder="Otomatis jika kosong" value="<?= e($f['kode']) ?>"></div>
    <div class="field"><label>Kategori *</label><select class="input" name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)$f['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nama']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Harga (Rp) *</label>
      <input class="input" name="harga" id="hargaInput" inputmode="numeric" value="<?= e($f['harga']) ?>" placeholder="Contoh: 25000 atau 25.000" required>
      <span class="hint">Masukkan angka saja. Bisa pakai titik/koma sebagai pemisah ribuan (akan dihapus otomatis). Contoh: 25000, 25.000, atau 25,000</span>
    </div>
    <div class="field"><label>Harga modal / HPP (Rp)</label>
      <input class="input" name="harga_modal" id="modalInput" inputmode="numeric" value="<?= e($f['harga_modal']) ?>" placeholder="Contoh: 9000">
      <span class="hint">Biaya pokok per porsi. Dipakai untuk menghitung <b>profit</b> di Laporan Penjualan (profit = harga jual − modal). Kosong = 0.</span>
    </div>
    <div class="field full"><div class="rumus" id="profitBox">Profit per porsi = Harga jual − Modal<br><b id="profitTeks">Isi harga jual dan modal untuk melihat profit.</b></div></div>
    <div class="field full"><label>Deskripsi singkat</label><textarea class="input" name="deskripsi" maxlength="500"><?= e($f['deskripsi']) ?></textarea></div>
    <div class="field"><label>Foto produk</label>
      <?php if (!empty($f['foto'])): ?><div class="thumb-sm" style="width:90px;height:90px"><?= foto_produk($f, 'thumb') ?></div><label class="check hint"><input type="checkbox" name="hapus_foto"> Hapus foto</label><?php endif; ?>
      <input class="input" type="file" name="foto" accept="image/jpeg,image/png,image/webp"><span class="hint">JPG/PNG/WebP, maks. <?= UPLOAD_MAX_BYTES / 1048576 ?> MB. Belum ada foto → tampil gambar contoh sementara (berlabel “Contoh”). Foto yang diunggah di sini otomatis menggantikannya.</span></div>
    <div class="field"><label>Ketersediaan</label><label class="row gap" style="cursor:pointer;min-height:48px"><span class="switch"><input type="checkbox" name="tersedia" <?= $f['tersedia'] ? 'checked' : '' ?>><span></span></span>Tersedia untuk dipesan</label></div>
    <div class="field full"><label>Variasi yang tersedia untuk produk ini</label>
      <div class="row gap wrap">
        <?php foreach ($groups as $g): ?><label class="opt"><input type="checkbox" name="groups[]" value="<?= $g['id'] ?>" <?= in_array((int)$g['id'], $selected, true) ? 'checked' : '' ?>><span><?= e($g['nama']) ?> <small><?= $g['tipe'] === 'multi' ? 'multi' : 'pilih 1' ?></small></span></label><?php endforeach; ?>
      </div>
      <?php if (can('variasi')): ?><span class="hint">Isi pilihan tiap variasi di menu <a href="<?= e(url('admin/variasi.php')) ?>" style="text-decoration:underline">Variasi Produk</a>.</span><?php endif; ?></div>
  </div>
  <div class="row gap mt"><button class="btn btn-primary btn-lg"><?= icon('check') ?>Simpan</button><a class="btn btn-lg" href="<?= e(url('admin/menu.php')) ?>">Batal</a></div>
</form>

<script>
// Format input harga dengan pemisah ribuan (opsional, untuk UX lebih baik)
(function() {
  const input = document.getElementById('hargaInput');
  if (!input) return;
  
  // Format saat load (jika ada nilai)
  if (input.value) {
    const num = input.value.replace(/\D/g, '');
    if (num) input.value = parseInt(num).toLocaleString('id-ID');
  }
  
  // Format saat user mengetik
  input.addEventListener('input', function(e) {
    let val = e.target.value.replace(/\D/g, ''); // Hapus non-digit
    if (val) {
      e.target.value = parseInt(val).toLocaleString('id-ID'); // Format dengan titik
    }
  });
  
  // Sebelum submit, kembalikan ke angka murni (untuk keamanan)
  input.closest('form').addEventListener('submit', function(e) {
    input.value = input.value.replace(/\D/g, '');
  });

  // Hitung profit per porsi langsung saat mengetik (harga jual − modal)
  const modal = document.getElementById('modalInput'), teks = document.getElementById('profitTeks');
  const num = el => parseInt((el.value || '').replace(/\D/g, '') || '0', 10);
  const rp = n => (n < 0 ? '−' : '') + 'Rp ' + Math.abs(n).toLocaleString('id-ID');
  function hitung() {
    const h = num(input), m = num(modal);
    if (!h) { teks.textContent = 'Isi harga jual dan modal untuk melihat profit.'; teks.className = ''; return; }
    const laba = h - m;
    teks.textContent = rp(h) + ' − ' + rp(m) + ' = ' + rp(laba) + ' (margin ' + Math.round(laba / h * 100) + '%)' + (laba < 0 ? ' — RUGI per porsi!' : '');
    teks.className = laba < 0 ? 'laba-neg' : 'laba-pos';
  }
  input.addEventListener('input', hitung); modal.addEventListener('input', hitung); hitung();
})();
</script>

<?php admin_bottom();
