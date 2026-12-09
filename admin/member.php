<?php
/**
 * Data member.
 *  - Kasir : hanya MELIHAT daftar member + poin.
 *  - Admin : kelola penuh (tambah, ubah, nonaktifkan/aktifkan, hapus, atur poin).
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_page('member');
$admin = $me['peran'] === 'admin';

if (is_post()) {
    if (!$admin) { http_response_code(403); flash('error', 'Kasir hanya dapat melihat data member.'); redirect('admin/member.php'); }
    csrf_check();
    $aksi = input('aksi'); $id = (int)input('id');
    $m = q_one('SELECT * FROM members WHERE id = ?', [$id]);
    if (!$m) { flash('error', 'Member tidak ditemukan.'); redirect('admin/member.php'); }
    if ($aksi === 'status') {
        $v = input('nilai') === '1' ? 1 : 0;
        q('UPDATE members SET aktif = ? WHERE id = ?', [$v, $id]);
        flash('ok', 'Member ' . $m['nama'] . ($v ? ' diaktifkan kembali.' : ' dinonaktifkan. Tidak bisa dipakai di kiosk, riwayat tetap tersimpan.'));
    } elseif ($aksi === 'hapus') {
        if ((int)q_val('SELECT COUNT(*) FROM orders WHERE member_id = ?', [$id]) > 0)
            flash('error', 'Member ' . $m['nama'] . ' sudah punya riwayat pesanan, jadi tidak bisa dihapus permanen. Gunakan Nonaktifkan.');
        else { q('DELETE FROM members WHERE id = ?', [$id]); flash('ok', 'Member ' . $m['nama'] . ' dihapus.'); }
    }
    redirect('admin/member.php');
}

$s = input('q');
$st = in_array(input('status'), ['aktif', 'nonaktif'], true) ? input('status') : '';
$where = '1=1'; $params = [];
if ($s !== '') { $where .= ' AND (m.nama LIKE ? OR m.telepon LIKE ?)'; $like = '%' . addcslashes($s, '%_\\') . '%'; array_push($params, $like, $like); }
if ($st !== '') $where .= $st === 'aktif' ? ' AND m.aktif = 1' : ' AND m.aktif = 0';
$rows = q_all("SELECT m.*, (SELECT COUNT(*) FROM orders o WHERE o.member_id = m.id AND o.status = 'selesai') AS trx,
               (SELECT MAX(o.created_at) FROM orders o WHERE o.member_id = m.id) AS terakhir
               FROM members m WHERE $where ORDER BY m.aktif DESC, m.poin DESC, m.nama LIMIT 500", $params);
$tot = q_one('SELECT COUNT(*) n, COALESCE(SUM(poin),0) p, COALESCE(SUM(aktif),0) a FROM members');

admin_top('member', 'Data Member', 'id-card', $admin ? '<a class="btn btn-primary" href="' . e(url('admin/member-form.php')) . '">' . icon('user-plus') . 'Tambah Member</a>' : '');
?>
<div class="stats" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="stat glass"><div class="lbl"><?= icon('id-card') ?>Total member</div><div class="val"><?= (int)$tot['n'] ?></div><div class="sub"><?= (int)$tot['a'] ?> aktif</div></div>
  <div class="stat glass accent"><div class="lbl"><?= icon('sparkles') ?>Total poin beredar</div><div class="val"><?= number_format((int)$tot['p'], 0, ',', '.') ?></div><div class="sub">1 poin tiap belanja <?= e(rupiah(POIN_PER_RUPIAH)) ?> (saat pesanan selesai)</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('search') ?>Ditampilkan</div><div class="val"><?= count($rows) ?></div><div class="sub">member</div></div>
</div>

<section class="glass panel">
  <?php if (!$admin): ?><div class="alert alert-info"><?= icon('eye') ?><div>Anda masuk sebagai <b>Kasir</b>: data member hanya bisa dilihat. Perubahan data dilakukan oleh Admin Cafe.</div></div><?php endif; ?>
  <form method="get" class="row gap wrap" style="margin-bottom:1rem">
    <input class="input" name="q" placeholder="Cari nama / nomor HP…" value="<?= e($s) ?>" style="max-width:320px">
    <select class="input" name="status" style="max-width:170px" onchange="this.form.submit()">
      <option value="">Semua status</option><option value="aktif" <?= $st === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $st === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
    </select>
    <button class="btn"><?= icon('search') ?>Cari</button>
    <?php if ($s !== '' || $st !== ''): ?><a class="btn" href="<?= e(url('admin/member.php')) ?>">Reset</a><?php endif; ?>
  </form>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Nama</th><th>Nomor HP</th><th class="num">Poin</th><th class="num">Pesanan selesai</th><th>Terdaftar</th><th>Status</th><?php if ($admin): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr style="<?= $r['aktif'] ? '' : 'opacity:.6' ?>">
        <td><b><?= e($r['nama']) ?></b></td>
        <td><code><?= e($r['telepon']) ?></code></td>
        <td class="num"><span class="poin-pill"><?= number_format((int)$r['poin'], 0, ',', '.') ?></span></td>
        <td class="num"><?= (int)$r['trx'] ?></td>
        <td class="muted"><?= e(tgl($r['created_at'], 'd M Y')) ?></td>
        <td><?= $r['aktif'] ? '<span class="badge badge-ok">' . icon('circle-check') . 'Aktif</span>' : '<span class="badge badge-off">' . icon('circle-alert') . 'Nonaktif</span>' ?></td>
        <?php if ($admin): ?>
        <td class="actions">
          <a class="btn btn-sm btn-icon" title="Ubah" href="<?= e(url('admin/member-form.php?id=' . $r['id'])) ?>"><?= icon('pencil') ?></a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="nilai" value="<?= $r['aktif'] ? 0 : 1 ?>">
            <?php if ($r['aktif']): ?><button class="btn btn-sm" title="Nonaktifkan" data-title="Nonaktifkan member" data-ok="Nonaktifkan" data-confirm="Nonaktifkan member <?= e($r['nama']) ?>? Member tidak bisa dipakai di kiosk, riwayat tetap tersimpan."><?= icon('power') ?></button>
            <?php else: ?><button class="btn btn-sm btn-ok" title="Aktifkan"><?= icon('power') ?>Aktifkan</button><?php endif; ?></form>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-sm btn-icon btn-danger" title="Hapus" data-danger data-title="Hapus member" data-ok="Hapus" data-confirm="Hapus member <?= e($r['nama']) ?>? Member yang sudah punya riwayat pesanan tidak bisa dihapus (gunakan Nonaktifkan)."><?= icon('trash-2') ?></button></form>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="<?= $admin ? 7 : 6 ?>"><div class="empty"><?= icon('id-card') ?><div>Member tidak ditemukan.</div></div></td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php admin_bottom();
