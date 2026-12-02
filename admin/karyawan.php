<?php
/**
 * Manajemen data karyawan (FR-KAR-03): daftar, tambah, ubah, aktifkan / nonaktifkan.
 * Hanya peran dengan hak "karyawan" (Admin Cafe). Akun tidak dihapus agar riwayat tetap utuh.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_page('karyawan');

if (is_post() && input('aksi') === 'status') {
    csrf_check();
    $id = (int)input('id'); $aktif = input('nilai') === '1' ? 1 : 0;
    $t = q_one('SELECT * FROM employees WHERE id = ?', [$id]);
    if (!$t) flash('error', 'Karyawan tidak ditemukan.');
    elseif (!$aktif && $id === (int)$me['id']) flash('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
    elseif (!$aktif && $t['peran'] === 'admin' && (int)q_val('SELECT COUNT(*) FROM employees WHERE peran = "admin" AND aktif = 1 AND id <> ?', [$id]) === 0)
        flash('error', 'Minimal harus ada satu Admin Cafe yang aktif.');
    else {
        q('UPDATE employees SET aktif = ? WHERE id = ?', [$aktif, $id]);
        flash('ok', 'Akun ' . $t['nama'] . ($aktif ? ' diaktifkan kembali.' : ' dinonaktifkan. Riwayat tetap tersimpan.'));
    }
    redirect('admin/karyawan.php');
}

$rows = q_all('SELECT * FROM employees ORDER BY aktif DESC, peran, nama');
admin_top('karyawan', 'Data Karyawan', 'users', '<a class="btn btn-primary" href="' . e(url('admin/karyawan-form.php')) . '">' . icon('user-plus') . 'Tambah Karyawan</a>');
?>
<section class="glass panel">
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>ID</th><th>Nama lengkap</th><th>Username</th><th>Telepon / email</th><th>Hak akses</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $self = (int)$r['id'] === (int)$me['id']; ?>
      <tr style="<?= $r['aktif'] ? '' : 'opacity:.6' ?>">
        <td><code><?= e($r['kode']) ?></code></td>
        <td><b><?= e($r['nama']) ?></b><?= $self ? ' <span class="badge badge-ok">Anda</span>' : '' ?></td>
        <td><code><?= e($r['username']) ?></code></td>
        <td><?= e($r['kontak'] ?: '—') ?></td>
        <td><?= e(ROLE_LABEL[$r['peran']] ?? $r['peran']) ?></td>
        <td><?= $r['aktif'] ? '<span class="badge badge-ok">' . icon('circle-check') . 'Aktif</span>' : '<span class="badge badge-off">' . icon('circle-alert') . 'Nonaktif</span>' ?></td>
        <td class="actions">
          <button type="button" class="btn btn-sm btn-icon" title="Lihat detail" data-detail='<?= e(json_encode(['kode' => $r['kode'], 'nama' => $r['nama'], 'username' => $r['username'], 'kontak' => $r['kontak'] ?: '-', 'peran' => ROLE_LABEL[$r['peran']] ?? $r['peran'], 'aktif' => (bool)$r['aktif'], 'dibuat' => $r['created_at']], JSON_UNESCAPED_UNICODE)) ?>'><?= icon('eye') ?></button>
          <a class="btn btn-sm btn-icon" title="Ubah" href="<?= e(url('admin/karyawan-form.php?id=' . $r['id'])) ?>"><?= icon('pencil') ?></a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="nilai" value="<?= $r['aktif'] ? 0 : 1 ?>">
            <?php if ($r['aktif']): ?>
              <button class="btn btn-sm btn-danger" <?= $self ? 'disabled title="Tidak bisa menonaktifkan akun sendiri"' : '' ?> data-danger data-title="Nonaktifkan akun" data-ok="Nonaktifkan" data-confirm="Nonaktifkan akun <?= e($r['nama']) ?>? Karyawan ini tidak bisa login lagi, riwayat tetap tersimpan."><?= icon('power') ?>Nonaktifkan</button>
            <?php else: ?>
              <button class="btn btn-sm btn-ok"><?= icon('power') ?>Aktifkan</button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <p class="hint mt">Akun yang tidak dipakai lagi cukup dinonaktifkan, bukan dihapus, supaya riwayat pesanan yang dikonfirmasinya tetap bisa ditelusuri.</p>
</section>
<div class="modal-back" id="detailModal"><div class="modal glass">
  <h2><?= icon('user') ?> Detail Karyawan</h2>
  <dl class="kv"><dt>ID</dt><dd id="dKode"></dd><dt>Nama lengkap</dt><dd id="dNama"></dd><dt>Username</dt><dd id="dUser"></dd><dt>Telepon / email</dt><dd id="dKontak"></dd><dt>Hak akses</dt><dd id="dPeran"></dd><dt>Status</dt><dd id="dSt"></dd><dt>Dibuat</dt><dd id="dDibuat"></dd></dl>
  <div class="modal-actions"><button class="btn" data-close>Tutup</button></div>
</div></div>
<script>
document.addEventListener('click', e => {
  const b = e.target.closest('[data-detail]'); if (!b) return;
  const d = JSON.parse(b.dataset.detail), $ = id => document.getElementById(id);
  $('dKode').textContent = d.kode; $('dNama').textContent = d.nama; $('dUser').textContent = d.username; $('dKontak').textContent = d.kontak;
  $('dPeran').textContent = d.peran; $('dSt').textContent = d.aktif ? 'Aktif' : 'Nonaktif'; $('dDibuat').textContent = d.dibuat; SW.open('detailModal');
});
</script>
<?php admin_bottom();
