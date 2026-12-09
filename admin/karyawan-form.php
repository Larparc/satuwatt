<?php
/** Form tambah / ubah karyawan (FR-KAR-03). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_page('karyawan');

$id = (int)input('id');
$k = $id ? q_one('SELECT * FROM employees WHERE id = ?', [$id]) : null;
if ($id && !$k) { flash('error', 'Karyawan tidak ditemukan.'); redirect('admin/karyawan.php'); }

$err = [];
$f = $k ?: ['kode' => '', 'nama' => '', 'username' => '', 'kontak' => '', 'peran' => 'kasir', 'aktif' => 1];

if (is_post()) {
    csrf_check();
    $f['nama'] = mb_substr(input('nama'), 0, 100);
    $f['username'] = strtolower(input('username'));
    $f['kontak'] = mb_substr(input('kontak'), 0, 100);
    $f['peran'] = input('peran');
    $f['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    $pass = (string)($_POST['password'] ?? '');

    if (mb_strlen($f['nama']) < 2) $err[] = 'Nama lengkap wajib diisi (minimal 2 karakter).';
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $f['username'])) $err[] = 'Username 3–30 karakter: huruf kecil, angka, titik, atau garis bawah.';
    elseif (q_val('SELECT 1 FROM employees WHERE username = ? AND id <> ?', [$f['username'], $id])) $err[] = 'Username sudah dipakai karyawan lain.';
    if (!isset(ROLE_LABEL[$f['peran']])) $err[] = 'Pilih hak akses.';
    if (!$k && strlen($pass) < 6) $err[] = 'Password minimal 6 karakter.';
    if ($k && $pass !== '' && strlen($pass) < 6) $err[] = 'Password baru minimal 6 karakter (kosongkan jika tidak ingin mengubah).';
    if ($f['kontak'] !== '' && !preg_match('/^[\w.+\-@ ]{5,100}$/u', $f['kontak'])) $err[] = 'Telepon / email tidak valid.';

    // jangan sampai tidak ada admin aktif, dan jangan turunkan / nonaktifkan diri sendiri
    if ($k && $id === (int)$me['id'] && ($f['peran'] !== 'admin' || !$f['aktif'])) $err[] = 'Anda tidak bisa mengubah hak akses atau menonaktifkan akun Anda sendiri.';
    elseif ($k && $k['peran'] === 'admin' && ($f['peran'] !== 'admin' || !$f['aktif'])
        && (int)q_val('SELECT COUNT(*) FROM employees WHERE peran = "admin" AND aktif = 1 AND id <> ?', [$id]) === 0) $err[] = 'Minimal harus ada satu Admin Cafe yang aktif.';

    if (!$err) {
        if ($k) {
            q('UPDATE employees SET nama=?, username=?, kontak=?, peran=?, aktif=? WHERE id=?', [$f['nama'], $f['username'], $f['kontak'] ?: null, $f['peran'], $f['aktif'], $id]);
            if ($pass !== '') q('UPDATE employees SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            if ($id === (int)$me['id']) $_SESSION['emp']['nama'] = $f['nama'];
        } else {
            $n = (int)q_val('SELECT COALESCE(MAX(id),0) + 1 FROM employees');
            do { $kode = sprintf('KAR-%03d', $n++); } while (q_val('SELECT 1 FROM employees WHERE kode = ?', [$kode]));
            q('INSERT INTO employees (kode,nama,username,password_hash,kontak,peran,aktif,created_at) VALUES (?,?,?,?,?,?,?,?)',
              [$kode, $f['nama'], $f['username'], password_hash($pass, PASSWORD_DEFAULT), $f['kontak'] ?: null, $f['peran'], $f['aktif'], date('Y-m-d H:i:s')]);
        }
        flash('ok', 'Data karyawan “' . $f['nama'] . '” berhasil disimpan.');
        redirect('admin/karyawan.php');
    }
}

admin_top('karyawan', $k ? 'Ubah Karyawan' : 'Tambah Karyawan', 'users', '<a class="btn" href="' . e(url('admin/karyawan.php')) . '">' . icon('arrow-left') . 'Kembali</a>');
?>
<form method="post" class="glass panel" style="max-width:760px" autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <?php foreach ($err as $m): ?><div class="alert alert-error"><?= icon('circle-alert') ?><div><?= e($m) ?></div></div><?php endforeach; ?>
  <div class="form-grid">
    <div class="field"><label>Nama lengkap *</label><input class="input" name="nama" maxlength="100" value="<?= e($f['nama']) ?>" required></div>
    <div class="field"><label>Username *</label><input class="input" name="username" maxlength="30" value="<?= e($f['username']) ?>" required></div>
    <div class="field"><label>Password <?= $k ? '<em class="hint">(kosongkan jika tidak diubah)</em>' : '*' ?></label><input class="input" type="password" name="password" minlength="6" autocomplete="new-password" <?= $k ? '' : 'required' ?>></div>
    <div class="field"><label>Telepon atau email</label><input class="input" name="kontak" maxlength="100" value="<?= e($f['kontak']) ?>"></div>
    <div class="field"><label>Hak akses *</label>
      <select class="input" name="peran"><?php foreach (ROLE_LABEL as $key => $lbl): ?><option value="<?= e($key) ?>" <?= $f['peran'] === $key ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select>
      <span class="hint">Admin Cafe: semua fitur. Kasir: dashboard, pesanan, riwayat, dan melihat data member.</span></div>
    <div class="field"><label>Status akun</label><label class="row gap" style="cursor:pointer;min-height:48px"><span class="switch"><input type="checkbox" name="aktif" <?= $f['aktif'] ? 'checked' : '' ?>><span></span></span>Akun aktif</label></div>
  </div>
  <div class="row gap mt"><button class="btn btn-primary btn-lg"><?= icon('check') ?>Simpan</button><a class="btn btn-lg" href="<?= e(url('admin/karyawan.php')) ?>">Batal</a></div>
</form>
<?php admin_bottom();
