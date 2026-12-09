<?php
/** Form tambah / ubah member (khusus Admin Cafe). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_page('member');
if ($me['peran'] !== 'admin') { flash('error', 'Hanya Admin Cafe yang dapat mengubah data member.'); redirect('admin/member.php'); }

$id = (int)input('id');
$m = $id ? q_one('SELECT * FROM members WHERE id = ?', [$id]) : null;
if ($id && !$m) { flash('error', 'Member tidak ditemukan.'); redirect('admin/member.php'); }
$err = [];
$f = $m ?: ['nama' => '', 'telepon' => '', 'poin' => 0, 'aktif' => 1];

if (is_post()) {
    csrf_check();
    $f['nama'] = trim(preg_replace('/\s+/', ' ', input('nama')));
    $f['telepon'] = normalisasi_telepon(input('telepon'));
    $poin = input('poin', '0');
    $f['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    if (mb_strlen($f['nama']) < 2 || mb_strlen($f['nama']) > 100) $err[] = 'Nama 2–100 karakter.';
    if (!preg_match(MEMBER_PHONE_REGEX, $f['telepon'])) $err[] = 'Format nomor telepon tidak valid. Contoh: 081234567890.';
    elseif (q_val('SELECT 1 FROM members WHERE telepon = ? AND id <> ?', [$f['telepon'], $id])) $err[] = 'Nomor telepon sudah dipakai member lain.';
    if ($poin === '') $poin = '0';
    if (!ctype_digit($poin) || (int)$poin > 100000000) $err[] = 'Poin harus berupa angka bulat 0 atau lebih.';
    $f['poin'] = $poin;
    if (!$err) {
        if ($m) q('UPDATE members SET nama=?, telepon=?, poin=?, aktif=? WHERE id=?', [$f['nama'], $f['telepon'], (int)$poin, $f['aktif'], $id]);
        else q('INSERT INTO members (nama, telepon, poin, aktif, created_at) VALUES (?,?,?,?,?)', [$f['nama'], $f['telepon'], (int)$poin, $f['aktif'], date('Y-m-d H:i:s')]);
        flash('ok', 'Data member “' . $f['nama'] . '” berhasil disimpan.');
        redirect('admin/member.php');
    }
}

admin_top('member', $m ? 'Ubah Member' : 'Tambah Member', 'id-card', '<a class="btn" href="' . e(url('admin/member.php')) . '">' . icon('arrow-left') . 'Kembali</a>');
?>
<form method="post" class="glass panel" style="max-width:640px" autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <?php foreach ($err as $x): ?><div class="alert alert-error"><?= icon('circle-alert') ?><div><?= e($x) ?></div></div><?php endforeach; ?>
  <div class="form-grid">
    <div class="field"><label>Nama lengkap *</label><input class="input" name="nama" maxlength="100" value="<?= e($f['nama']) ?>" required></div>
    <div class="field"><label>Nomor HP *</label><input class="input" name="telepon" inputmode="tel" maxlength="16" value="<?= e($f['telepon']) ?>" placeholder="08xxxxxxxxxx" required></div>
    <div class="field"><label>Poin</label><input class="input" name="poin" inputmode="numeric" maxlength="9" value="<?= e((string)$f['poin']) ?>">
      <span class="hint">Poin bertambah otomatis dari pesanan selesai. Ubah manual hanya untuk koreksi / penukaran poin.</span></div>
    <div class="field"><label>Status</label><label class="row gap" style="cursor:pointer;min-height:48px"><span class="switch"><input type="checkbox" name="aktif" <?= $f['aktif'] ? 'checked' : '' ?>><span></span></span>Member aktif</label></div>
  </div>
  <div class="row gap mt"><button class="btn btn-primary btn-lg"><?= icon('check') ?>Simpan</button><a class="btn btn-lg" href="<?= e(url('admin/member.php')) ?>">Batal</a></div>
</form>
<?php admin_bottom();
