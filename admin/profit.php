<?php
/**
 * Profit & Laba (Admin): hitung laba kotor dan laba bersih per hari / periode / bulan.
 *   Laba kotor  = Penjualan − Modal (HPP)
 *   Laba bersih = Laba kotor − Biaya operasional (gaji, sewa, listrik, dll.)
 * Penjualan hanya dari pesanan yang pembayarannya sudah dikonfirmasi (sama seperti Laporan Penjualan).
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_page('profit');

const KATEGORI_BIAYA = ['Gaji karyawan', 'Sewa tempat', 'Listrik & air', 'Bahan non-HPP', 'Pemasaran', 'Perawatan alat', 'Lainnya'];
const PROFIT_MAKS_HARI = 366;

// ---------- Periode ----------
$tglOk = fn(string $v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : '';
$jenis = in_array(input('jenis'), ['harian', 'periode', 'bulanan'], true) ? input('jenis') : 'bulanan';
$tanggal = $tglOk(input('tanggal')) ?: date('Y-m-d');
$dari = $tglOk(input('dari')) ?: date('Y-m-01');
$sampai = $tglOk(input('sampai')) ?: date('Y-m-d');
$bulan = preg_match('/^\d{4}-\d{2}$/', input('bulan')) && strtotime(input('bulan') . '-01') ? input('bulan') : date('Y-m');

if ($jenis === 'harian') { $d1 = $d2 = $tanggal; $label = tgl($tanggal, 'd M Y'); }
elseif ($jenis === 'periode') {
    if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
    if (strtotime($sampai) - strtotime($dari) > (PROFIT_MAKS_HARI - 1) * 86400) $dari = date('Y-m-d', strtotime($sampai . ' -' . (PROFIT_MAKS_HARI - 1) . ' days'));
    $d1 = $dari; $d2 = $sampai; $label = tgl($dari, 'd M Y') . ' – ' . tgl($sampai, 'd M Y');
} else { $d1 = $bulan . '-01'; $d2 = date('Y-m-t', strtotime($d1)); $label = tgl($d1, 'M Y'); }
$qs = ['jenis' => $jenis, 'tanggal' => $tanggal, 'dari' => $dari, 'sampai' => $sampai, 'bulan' => $bulan];
$kembali = 'admin/profit.php?' . http_build_query($qs);

// ---------- Biaya operasional: tambah / ubah / hapus ----------
$errB = [];
$eb = ['id' => 0, 'tanggal' => min(date('Y-m-d'), $d2), 'kategori' => KATEGORI_BIAYA[0], 'nama' => '', 'jumlah' => ''];
if (is_post()) {
    csrf_check();
    $aksi = input('aksi');
    if ($aksi === 'hapus_biaya') {
        $n = q('DELETE FROM expenses WHERE id = ?', [(int)input('id')])->rowCount();
        flash($n ? 'ok' : 'error', $n ? 'Biaya dihapus.' : 'Biaya tidak ditemukan.');
        redirect($kembali);
    }
    if ($aksi === 'simpan_biaya') {
        $eb = ['id' => (int)input('id'), 'tanggal' => input('tgl_biaya'), 'kategori' => input('kategori'), 'nama' => trim(input('nama')), 'jumlah' => preg_replace('/\D/', '', input('jumlah'))];
        if (!$tglOk($eb['tanggal'])) $errB[] = 'Tanggal biaya tidak valid.';
        elseif ($eb['tanggal'] > date('Y-m-d')) $errB[] = 'Tanggal biaya tidak boleh di masa depan.';
        if (!in_array($eb['kategori'], KATEGORI_BIAYA, true)) $errB[] = 'Pilih kategori biaya.';
        if (mb_strlen($eb['nama']) < 2 || mb_strlen($eb['nama']) > 120) $errB[] = 'Keterangan biaya 2–120 karakter.';
        if ($eb['jumlah'] === '' || (int)$eb['jumlah'] <= 0) $errB[] = 'Jumlah biaya harus lebih dari 0.';
        elseif ((int)$eb['jumlah'] > 2000000000) $errB[] = 'Jumlah biaya terlalu besar.';
        if (!$errB) {
            if ($eb['id'] && q_val('SELECT 1 FROM expenses WHERE id = ?', [$eb['id']]))
                q('UPDATE expenses SET tanggal=?, kategori=?, nama=?, jumlah=? WHERE id=?', [$eb['tanggal'], $eb['kategori'], $eb['nama'], (int)$eb['jumlah'], $eb['id']]);
            else q('INSERT INTO expenses (tanggal, kategori, nama, jumlah, created_by, created_at) VALUES (?,?,?,?,?,?)', [$eb['tanggal'], $eb['kategori'], $eb['nama'], (int)$eb['jumlah'], $me['id'], date('Y-m-d H:i:s')]);
            flash('ok', 'Biaya “' . $eb['nama'] . '” disimpan.');
            redirect($kembali);
        }
    }
} elseif ($eid = (int)input('edit_biaya')) {
    if ($x = q_one('SELECT * FROM expenses WHERE id = ?', [$eid])) $eb = ['id' => (int)$x['id'], 'tanggal' => $x['tanggal'], 'kategori' => $x['kategori'], 'nama' => $x['nama'], 'jumlah' => (string)$x['jumlah']];
}

// ---------- Data ----------
$p = [$d1 . ' 00:00:00', date('Y-m-d', strtotime($d2 . ' +1 day')) . ' 00:00:00'];
$hari = [];   // satu baris per tanggal
for ($t = strtotime($d1); $t <= strtotime($d2); $t = strtotime('+1 day', $t)) $hari[date('Y-m-d', $t)] = ['trx' => 0, 'jual' => 0, 'modal' => 0, 'biaya' => 0];
foreach (q_all('SELECT DATE(dibayar_at) d, COUNT(*) n, SUM(total) t FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? AND status <> "dibatalkan" GROUP BY d', $p) as $r) if (isset($hari[$r['d']])) { $hari[$r['d']]['trx'] = (int)$r['n']; $hari[$r['d']]['jual'] = (int)$r['t']; }
foreach (q_all('SELECT DATE(o.dibayar_at) d, SUM(oi.modal_satuan * oi.qty) m FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.dibayar_at >= ? AND o.dibayar_at < ? AND o.status <> "dibatalkan" GROUP BY d', $p) as $r) if (isset($hari[$r['d']])) $hari[$r['d']]['modal'] = (int)$r['m'];
$biaya = q_all('SELECT * FROM expenses WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal DESC, id DESC', [$d1, $d2]);
foreach ($biaya as $b) if (isset($hari[$b['tanggal']])) $hari[$b['tanggal']]['biaya'] += (int)$b['jumlah'];
$tot = ['trx' => 0, 'jual' => 0, 'modal' => 0, 'biaya' => 0];
foreach ($hari as $r) foreach ($tot as $k => $_) $tot[$k] += $r[$k];
$kotor = $tot['jual'] - $tot['modal'];
$bersih = $kotor - $tot['biaya'];
$pct = fn(int $a, int $b) => $b > 0 ? str_replace('.', ',', (string)round($a / $b * 100, 1)) . '%' : '–';
$namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$produk = q_all('SELECT oi.nama_produk, SUM(oi.qty) qty, SUM(oi.subtotal) jual, SUM(oi.modal_satuan * oi.qty) modal FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE o.dibayar_at >= ? AND o.dibayar_at < ? AND o.status <> "dibatalkan" GROUP BY oi.nama_produk ORDER BY (SUM(oi.subtotal) - SUM(oi.modal_satuan * oi.qty)) DESC', $p);
$harga = array_column(q_all('SELECT nama, harga, harga_modal FROM products WHERE dihapus = 0'), null, 'nama');
$cls = fn(int $n) => $n < 0 ? 'laba-neg' : 'laba-pos';

admin_top('profit', 'Profit & Laba', 'trending-up');
?>
<section class="glass panel">
  <form method="get" class="row gap wrap" id="periodeForm">
    <div class="tabs" style="margin:0">
      <?php foreach (['harian' => 'Harian', 'periode' => 'Periode', 'bulanan' => 'Bulanan'] as $k => $lbl): ?>
        <label class="tab <?= $jenis === $k ? 'active' : '' ?>" style="cursor:pointer"><input type="radio" name="jenis" value="<?= $k ?>" <?= $jenis === $k ? 'checked' : '' ?> style="display:none"><?= $lbl ?></label>
      <?php endforeach; ?>
    </div>
    <label class="fld" id="gTanggal"><span>Pilih hari</span><input class="input" type="date" name="tanggal" value="<?= e($tanggal) ?>" max="<?= date('Y-m-d') ?>"></label>
    <span class="row gap wrap" id="gPeriode"><label class="fld"><span>Dari tanggal</span><input class="input" type="date" name="dari" value="<?= e($dari) ?>" max="<?= date('Y-m-d') ?>"></label>
      <label class="fld"><span>Sampai tanggal</span><input class="input" type="date" name="sampai" value="<?= e($sampai) ?>" max="<?= date('Y-m-d') ?>"></label></span>
    <label class="fld" id="gBulan"><span>Pilih bulan</span><input class="input" type="month" name="bulan" value="<?= e($bulan) ?>" max="<?= date('Y-m') ?>"></label>
    <button class="btn btn-primary"><?= icon('search') ?>Hitung</button>
  </form>
</section>

<div class="row between wrap" style="margin-bottom:.8rem"><h2 style="margin:0">Periode: <?= e($label) ?> <small class="muted">(<?= e(ucfirst($jenis)) ?>)</small></h2></div>

<div class="stats s5">
  <div class="stat glass accent"><div class="lbl"><?= icon('banknote') ?>Penjualan</div><div class="val" style="font-size:1.45rem"><?= e(rupiah($tot['jual'])) ?></div><div class="sub"><?= $tot['trx'] ?> transaksi</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('package') ?>Modal (HPP)</div><div class="val" style="font-size:1.45rem"><?= e(rupiah($tot['modal'])) ?></div><div class="sub">dari harga modal tiap produk</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('trending-up') ?>Laba kotor</div><div class="val <?= $cls($kotor) ?>" style="font-size:1.45rem"><?= e(rupiah($kotor)) ?></div><div class="sub">margin <?= $pct($kotor, $tot['jual']) ?></div></div>
  <div class="stat glass"><div class="lbl"><?= icon('wallet') ?>Biaya operasional</div><div class="val" style="font-size:1.45rem"><?= e(rupiah($tot['biaya'])) ?></div><div class="sub"><?= count($biaya) ?> catatan biaya</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('badge-check') ?>Laba bersih</div><div class="val <?= $cls($bersih) ?>" style="font-size:1.45rem"><?= e(rupiah($bersih)) ?></div><div class="sub">margin bersih <?= $pct($bersih, $tot['jual']) ?></div></div>
</div>

<div class="rumus" style="margin-bottom:1rem">
  Laba kotor = Penjualan − Modal (HPP) &nbsp;|&nbsp; Laba bersih = Laba kotor − Biaya operasional<br>
  <?= e(rupiah($tot['jual'])) ?> − <?= e(rupiah($tot['modal'])) ?> = <b class="<?= $cls($kotor) ?>"><?= e(rupiah($kotor)) ?></b> &nbsp;→&nbsp; <?= e(rupiah($kotor)) ?> − <?= e(rupiah($tot['biaya'])) ?> = <b class="<?= $cls($bersih) ?>"><?= e(rupiah($bersih)) ?></b>
</div>

<section class="glass panel">
  <h2><?= icon('calendar') ?>Rincian per tanggal</h2>
  <div class="tbl-wrap"><table class="tbl compact">
    <thead><tr><th>Tanggal</th><th class="num">Transaksi</th><th class="num">Penjualan</th><th class="num">Modal</th><th class="num">Laba kotor</th><th class="num">Biaya</th><th class="num">Laba bersih</th></tr></thead>
    <tbody>
    <?php foreach ($hari as $d => $r): $k = $r['jual'] - $r['modal']; $b = $k - $r['biaya']; ?>
      <tr style="<?= ($r['trx'] || $r['biaya']) ? '' : 'opacity:.5' ?>"><td><?= e($namaHari[(int)date('w', strtotime($d))] . ', ' . tgl($d, 'd M Y')) ?></td><td class="num"><?= $r['trx'] ?></td>
        <td class="num"><?= e(rupiah($r['jual'])) ?></td><td class="num"><?= e(rupiah($r['modal'])) ?></td><td class="num <?= $cls($k) ?>"><?= e(rupiah($k)) ?></td><td class="num"><?= e(rupiah($r['biaya'])) ?></td><td class="num <?= $cls($b) ?>"><b><?= e(rupiah($b)) ?></b></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td><b>Total</b></td><td class="num"><b><?= $tot['trx'] ?></b></td><td class="num"><b><?= e(rupiah($tot['jual'])) ?></b></td><td class="num"><b><?= e(rupiah($tot['modal'])) ?></b></td><td class="num <?= $cls($kotor) ?>"><b><?= e(rupiah($kotor)) ?></b></td><td class="num"><b><?= e(rupiah($tot['biaya'])) ?></b></td><td class="num <?= $cls($bersih) ?>"><b><?= e(rupiah($bersih)) ?></b></td></tr></tfoot>
  </table></div>
</section>

<div class="detail-grid" style="grid-template-columns:minmax(0,7fr) minmax(0,5fr)">
  <section class="glass panel">
    <h2><?= icon('coffee') ?>Profit per produk <small class="muted">(harga jual − modal = laba / porsi)</small></h2>
    <?php if (!$produk): ?><div class="empty"><?= icon('package') ?><div>Belum ada penjualan pada periode ini.</div></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl compact">
      <thead><tr><th>Produk</th><th class="num">Harga jual</th><th class="num">Modal</th><th class="num">Laba/porsi</th><th class="num">Terjual</th><th class="num">Total laba</th></tr></thead>
      <tbody>
      <?php foreach ($produk as $r): $h = $harga[$r['nama_produk']] ?? null; $laba = (int)$r['jual'] - (int)$r['modal']; $per = $r['qty'] ? (int)round($laba / $r['qty']) : 0; ?>
        <tr><td><?= e($r['nama_produk']) ?></td>
          <td class="num"><?= $h ? e(rupiah($h['harga'])) : '<span class="muted">–</span>' ?></td>
          <td class="num"><?= $h ? e(rupiah($h['harga_modal'])) : '<span class="muted">–</span>' ?></td>
          <td class="num <?= $cls($per) ?>"><?= e(rupiah($per)) ?></td>
          <td class="num"><?= (int)$r['qty'] ?></td><td class="num <?= $cls($laba) ?>"><b><?= e(rupiah($laba)) ?></b></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <p class="hint mt">Harga jual & modal di kolom kiri adalah harga saat ini; “laba/porsi” dan “total laba” memakai modal yang tercatat saat pesanan dibuat (termasuk tambahan variasi). Ubah modal di <a href="<?= e(url('admin/menu.php')) ?>" style="text-decoration:underline">Data Menu</a>.</p>
    <?php endif; ?>
  </section>

  <section class="glass panel">
    <h2><?= icon($eb['id'] ? 'pencil' : 'plus') ?><?= $eb['id'] ? 'Ubah biaya operasional' : 'Catat biaya operasional' ?></h2>
    <?php foreach ($errB as $m): ?><div class="alert alert-error"><?= icon('circle-alert') ?><div><?= e($m) ?></div></div><?php endforeach; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan_biaya"><input type="hidden" name="id" value="<?= (int)$eb['id'] ?>">
      <?php foreach ($qs as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
      <div class="field"><label>Tanggal *</label><input class="input" type="date" name="tgl_biaya" value="<?= e($eb['tanggal']) ?>" max="<?= date('Y-m-d') ?>" required></div>
      <div class="field"><label>Kategori *</label><select class="input" name="kategori"><?php foreach (KATEGORI_BIAYA as $k): ?><option <?= $eb['kategori'] === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Keterangan *</label><input class="input" name="nama" maxlength="120" value="<?= e($eb['nama']) ?>" placeholder="Contoh: Gaji barista November" required></div>
      <div class="field"><label>Jumlah (Rp) *</label><input class="input" name="jumlah" inputmode="numeric" value="<?= e($eb['jumlah']) ?>" placeholder="Contoh: 1500000" required></div>
      <div class="row gap"><button class="btn btn-primary"><?= icon('check') ?>Simpan</button><?php if ($eb['id']): ?><a class="btn" href="<?= e(url($kembali)) ?>">Batal</a><?php endif; ?></div>
    </form>

    <h3 style="margin-top:1.4rem">Biaya periode ini <small class="muted">(<?= count($biaya) ?>)</small></h3>
    <?php if (!$biaya): ?><div class="empty"><?= icon('wallet') ?><div>Belum ada biaya tercatat.</div></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl compact"><tbody>
      <?php foreach ($biaya as $b): ?>
        <tr><td><b><?= e($b['nama']) ?></b><br><small class="muted"><?= e(tgl($b['tanggal'], 'd M Y')) ?> • <?= e($b['kategori']) ?></small></td><td class="num"><?= e(rupiah($b['jumlah'])) ?></td>
          <td class="actions"><a class="btn btn-sm btn-icon" title="Ubah" href="<?= e(url($kembali . '&edit_biaya=' . $b['id'])) ?>"><?= icon('pencil') ?></a>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_biaya"><input type="hidden" name="id" value="<?= $b['id'] ?>"><?php foreach ($qs as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
              <button class="btn btn-sm btn-icon btn-danger" title="Hapus" data-danger data-title="Hapus biaya" data-ok="Hapus" data-confirm="Hapus biaya “<?= e($b['nama']) ?>”?"><?= icon('trash-2') ?></button></form></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>
</div>

<script>
(function () {
  const f = document.getElementById('periodeForm');
  const g = { harian: document.getElementById('gTanggal'), periode: document.getElementById('gPeriode'), bulanan: document.getElementById('gBulan') };
  function sync() {
    const j = f.querySelector('input[name=jenis]:checked').value;
    for (const k in g) { const on = k === j; g[k].style.display = on ? '' : 'none'; g[k].querySelectorAll('input').forEach(i => i.disabled = !on); }
    f.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.querySelector('input').checked));
  }
  f.querySelectorAll('input[name=jenis]').forEach(r => r.addEventListener('change', () => { sync(); if (r.value !== 'periode') f.submit(); }));
  f.querySelectorAll('#gTanggal input,#gBulan input').forEach(i => i.addEventListener('change', () => f.submit()));
  sync();
})();
</script>
<?php admin_bottom();
