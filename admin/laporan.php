<?php
/**
 * Laporan penjualan harian / periode (rentang tanggal) / bulanan (KAR-06 → FR-KAR-06, NFR-KAR-05).
 * Hanya menghitung transaksi yang SUDAH dikonfirmasi pembayarannya (dibayar_at terisi).
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$e = require_page('laporan');
require_once dirname(__DIR__) . '/includes/xlsx.php';

// ---------- Periode ----------
const LAPORAN_MAKS_HARI = 366;   // batas panjang rentang pada laporan periode
$jenis = in_array(input('jenis'), ['harian', 'periode', 'bulanan'], true) ? input('jenis') : 'harian';
$tglOk = fn(string $v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : '';
$tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('tanggal')) && strtotime(input('tanggal')) ? input('tanggal') : date('Y-m-d');
$dari    = $tglOk(input('dari'))   ?: date('Y-m-d', strtotime('-6 days'));
$sampai  = $tglOk(input('sampai')) ?: date('Y-m-d');
$bulan   = preg_match('/^\d{4}-\d{2}$/', input('bulan')) && strtotime(input('bulan') . '-01') ? input('bulan') : date('Y-m');

if ($jenis === 'harian') {
    $mulai = strtotime($tanggal);
    $akhir = strtotime('+1 day', $mulai);
    $label = tgl(date('Y-m-d', $mulai), 'd M Y');
} elseif ($jenis === 'periode') {
    if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];          // tertukar → dibetulkan otomatis
    if (strtotime($sampai) - strtotime($dari) > (LAPORAN_MAKS_HARI - 1) * 86400) $dari = date('Y-m-d', strtotime($sampai . ' -' . (LAPORAN_MAKS_HARI - 1) . ' days'));
    $mulai = strtotime($dari);
    $akhir = strtotime('+1 day', strtotime($sampai));
    $label = tgl($dari, 'd M Y') . ' – ' . tgl($sampai, 'd M Y');
} else {
    $mulai = strtotime($bulan . '-01');
    $akhir = strtotime('+1 month', $mulai);
    $label = tgl(date('Y-m-d', $mulai), 'M Y');
}
$p = [date('Y-m-d H:i:s', $mulai), date('Y-m-d H:i:s', $akhir)];

// ---------- Data ----------
$ring = q_one('SELECT COUNT(*) AS trx, COALESCE(SUM(total),0) AS omzet FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? AND status <> "dibatalkan"', $p);
$terjual = (int)q_val('SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.dibayar_at >= ? AND o.dibayar_at < ? AND o.status <> "dibatalkan"', $p);
$rata = $ring['trx'] ? (int)round($ring['omzet'] / $ring['trx']) : 0;

$perMetode = [];
foreach (q_all('SELECT metode, COUNT(*) n, SUM(total) t FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? AND status <> "dibatalkan" GROUP BY metode', $p) as $r) $perMetode[$r['metode']] = $r;

$produk = q_all('SELECT oi.nama_produk, SUM(oi.qty) AS qty, SUM(oi.subtotal) AS omzet, SUM(oi.modal_satuan * oi.qty) AS modal
                 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE o.dibayar_at >= ? AND o.dibayar_at < ? AND o.status <> "dibatalkan" GROUP BY oi.nama_produk ORDER BY qty DESC, omzet DESC', $p);

$transaksi = q_all('SELECT o.*, m.nama AS member_nama FROM orders o LEFT JOIN members m ON m.id = o.member_id
                    WHERE o.dibayar_at >= ? AND o.dibayar_at < ? AND o.status <> "dibatalkan" ORDER BY o.dibayar_at ASC LIMIT 5000', $p);

// ---------- Rincian item per transaksi + rekap per tanggal ----------
$itemsBy = [];
if ($transaksi) {
    $ids = implode(',', array_map('intval', array_column($transaksi, 'id')));
    foreach (q_all("SELECT order_id, nama_produk, opsi_text, qty FROM order_items WHERE order_id IN ($ids) ORDER BY id") as $it) $itemsBy[$it['order_id']][] = $it;
}
$produkTeks = function (array $o) use ($itemsBy): string {
    return implode('; ', array_map(fn($i) => $i['qty'] . '× ' . $i['nama_produk'] . ($i['opsi_text'] ? ' (' . $i['opsi_text'] . ')' : ''), $itemsBy[$o['id']] ?? []));
};
$qtyOrder = fn(array $o) => array_sum(array_column($itemsBy[$o['id']] ?? [], 'qty'));

$rekap = [];   // satu baris per tanggal dalam periode (termasuk yang kosong)
for ($t = $mulai; $t < $akhir; $t = strtotime('+1 day', $t)) $rekap[date('Y-m-d', $t)] = ['trx' => 0, 'qty' => 0, 'tunai' => 0, 'qris' => 0, 'total' => 0, 'modal' => 0, 'profit' => 0];
foreach ($transaksi as $o) {
    $d = substr($o['dibayar_at'], 0, 10);
    if (!isset($rekap[$d])) continue;
    $rekap[$d]['trx']++; $rekap[$d]['qty'] += $qtyOrder($o); $rekap[$d]['total'] += (int)$o['total']; $rekap[$d][$o['metode']] += (int)$o['total'];
}
// modal (HPP) per tanggal → profit = penjualan − modal
foreach (q_all('SELECT DATE(o.dibayar_at) d, SUM(oi.modal_satuan * oi.qty) m FROM order_items oi JOIN orders o ON o.id = oi.order_id
                WHERE o.dibayar_at >= ? AND o.dibayar_at < ? AND o.status <> "dibatalkan" GROUP BY d', $p) as $r) {
    if (isset($rekap[$r['d']])) $rekap[$r['d']]['modal'] = (int)$r['m'];
}
foreach ($rekap as $d => $r) $rekap[$d]['profit'] = $r['total'] - $r['modal'];
$rekapTot = ['trx' => 0, 'qty' => 0, 'tunai' => 0, 'qris' => 0, 'total' => 0, 'modal' => 0, 'profit' => 0];
foreach ($rekap as $r) foreach ($rekapTot as $k => $_) $rekapTot[$k] += $r[$k];
$hariID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$margin = $rekapTot['total'] > 0 ? round($rekapTot['profit'] / $rekapTot['total'] * 100, 1) : 0;
$namaHari = fn(string $d) => $hariID[(int)date('w', strtotime($d))] . ', ' . tgl($d, 'd M Y');

// ---------- Lembar pengesahan (kota, tanggal, tanda tangan) untuk dokumen cadangan ----------
/**
 * Validasi isian lembar pengesahan.
 *  - kota          : wajib, 2–50 karakter, huruf/spasi/titik/tanda hubung
 *  - tanggal       : wajib, tanggal valid, tidak di masa depan, dan tidak lebih awal dari transaksi terakhir yang
 *                    tercantum di laporan (data tidak boleh disahkan sebelum terjadi)
 *  - penandatangan : wajib (nama di bawah garis tanda tangan), 3–60 karakter, huruf/spasi/titik/koma/tanda hubung
 *  - jabatan       : wajib, 2–50 karakter
 * @return array [data, daftarError]
 */
function pengesahan_validasi(array $in, string $batasMin): array
{
    $err = [];
    $kota = trim(preg_replace('/\s+/u', ' ', (string)($in['kota'] ?? '')));
    $tgl  = trim((string)($in['tgl_ttd'] ?? ''));
    $nama = trim(preg_replace('/\s+/u', ' ', (string)($in['penandatangan'] ?? '')));
    $jab  = trim(preg_replace('/\s+/u', ' ', (string)($in['jabatan'] ?? '')));

    if ($kota === '') $err[] = 'Kota wajib diisi.';
    elseif (!preg_match('/^\p{L}[\p{L} .\-]{1,49}$/u', $kota)) $err[] = 'Kota hanya boleh berisi huruf (2–50 karakter). Contoh: Pontianak.';

    $dt = DateTime::createFromFormat('!Y-m-d', $tgl);
    if ($tgl === '') $err[] = 'Tanggal pengesahan wajib diisi.';
    elseif (!$dt || $dt->format('Y-m-d') !== $tgl) $err[] = 'Tanggal pengesahan tidak valid.';
    elseif ($tgl > date('Y-m-d')) $err[] = 'Tanggal pengesahan tidak boleh lebih dari hari ini.';
    elseif ($tgl < $batasMin) $err[] = 'Tanggal pengesahan tidak boleh sebelum ' . tgl($batasMin, 'd M Y') . ' (tanggal transaksi terakhir di laporan ini).';

    if ($nama === '') $err[] = 'Nama penandatangan wajib diisi (untuk tanda tangan / pengesahan).';
    elseif (!preg_match('/^\p{L}[\p{L} .,\-\']{2,59}$/u', $nama)) $err[] = 'Nama penandatangan hanya boleh berisi huruf (3–60 karakter).';

    if ($jab === '') $err[] = 'Jabatan penandatangan wajib diisi.';
    elseif (mb_strlen($jab) < 2 || mb_strlen($jab) > 50) $err[] = 'Jabatan 2–50 karakter.';

    return [['kota' => $kota, 'tgl' => $tgl, 'nama' => $nama, 'jabatan' => $jab], $err];
}
$qs = ['jenis' => $jenis, 'tanggal' => $tanggal, 'dari' => $dari, 'sampai' => $sampai, 'bulan' => $bulan];
// batas terawal tanggal pengesahan = tanggal transaksi terakhir di laporan (bila tidak ada transaksi: awal periode), maksimal hari ini
$batasMin = $transaksi ? substr(max(array_column($transaksi, 'dibayar_at')), 0, 10) : date('Y-m-d', $mulai);
$batasMin = min($batasMin, date('Y-m-d'));
$ttd = null;
$adaTtd = input('kota') !== '' || input('tgl_ttd') !== '' || input('penandatangan') !== '';
if (input('cetak') === '1' || (in_array(input('ekspor'), ['xlsx', 'csv'], true) && $adaTtd)) {
    [$ttd, $ttdErr] = pengesahan_validasi($_GET, $batasMin);
    if ($ttdErr) {
        foreach ($ttdErr as $m) flash('error', $m);
        redirect('admin/laporan.php?' . http_build_query($qs + ['pengesahan' => 1, 'kota' => input('kota'), 'tgl_ttd' => input('tgl_ttd'), 'penandatangan' => input('penandatangan'), 'jabatan' => input('jabatan')]));
    }
}
$barisTtd = fn() => $ttd ? [[], [['LEMBAR PENGESAHAN', X_TOTALTEKS]], ['Laporan penjualan periode ' . $label . ' ini disahkan sebagai dokumen cadangan.'], [], [$ttd['kota'] . ', ' . tgl($ttd['tgl'], 'd M Y')], ['Mengetahui,'], [], [], [], ['( ' . $ttd['nama'] . ' )'], [$ttd['jabatan']]] : [];

// ---------- Unduh Excel (.xlsx) ----------
if (input('ekspor') === 'xlsx' && xlsx_tersedia()) {
    $judul = [[['LAPORAN PENJUALAN ' . strtoupper(APP_NAME), X_JUDUL]], [['Periode: ' . $label . ' (' . ucfirst($jenis) . ')', X_CATATAN]], [['Dicetak: ' . tgl(date('Y-m-d H:i:s')) . ' oleh ' . $e['nama'], X_CATATAN]], []];

    $r1 = $judul; $r1[] = [['Tanggal', X_HEAD], ['Jumlah Transaksi', X_HEAD], ['Produk Terjual', X_HEAD], ['Tunai (Rp)', X_HEAD], ['QRIS (Rp)', X_HEAD], ['Total Penjualan (Rp)', X_HEAD], ['Modal / HPP (Rp)', X_HEAD], ['Profit (Rp)', X_HEAD]];
    foreach ($rekap as $d => $r) $r1[] = [[$namaHari($d), X_TEKS], $r['trx'], $r['qty'], $r['tunai'], $r['qris'], $r['total'], $r['modal'], $r['profit']];
    $r1[] = [['TOTAL', X_TOTALTEKS], [$rekapTot['trx'], X_TOTAL], [$rekapTot['qty'], X_TOTAL], [$rekapTot['tunai'], X_TOTAL], [$rekapTot['qris'], X_TOTAL], [$rekapTot['total'], X_TOTAL], [$rekapTot['modal'], X_TOTAL], [$rekapTot['profit'], X_TOTAL]];

    foreach ($barisTtd() as $b) $r1[] = $b;

    $r2 = $judul; $r2[] = [['Tanggal', X_HEAD], ['Waktu Bayar', X_HEAD], ['No. Pesanan', X_HEAD], ['Atas Nama', X_HEAD], ['Jenis', X_HEAD], ['Member', X_HEAD], ['Produk', X_HEAD], ['Jml', X_HEAD], ['Metode', X_HEAD], ['Total (Rp)', X_HEAD]];
    foreach ($transaksi as $o) $r2[] = [substr($o['dibayar_at'], 0, 10), substr($o['dibayar_at'], 11, 5), $o['nomor'], $o['atas_nama'], ORDER_TYPES[$o['jenis']], $o['member_nama'] ?? '-', $produkTeks($o), $qtyOrder($o), PAYMENT_METHODS[$o['metode']], (int)$o['total']];
    $r2[] = [['TOTAL', X_TOTALTEKS], ['', X_TOTALTEKS], ['', X_TOTALTEKS], ['', X_TOTALTEKS], ['', X_TOTALTEKS], ['', X_TOTALTEKS], ['', X_TOTALTEKS], [$rekapTot['qty'], X_TOTAL], ['', X_TOTALTEKS], [$rekapTot['total'], X_TOTAL]];

    $r3 = $judul; $r3[] = [['Produk', X_HEAD], ['Terjual', X_HEAD], ['Penjualan (Rp)', X_HEAD], ['Modal (Rp)', X_HEAD], ['Profit (Rp)', X_HEAD]];
    foreach ($produk as $r) $r3[] = [$r['nama_produk'], (int)$r['qty'], (int)$r['omzet'], (int)$r['modal'], (int)$r['omzet'] - (int)$r['modal']];
    $r3[] = [['TOTAL', X_TOTALTEKS], [$terjual, X_TOTAL], [(int)array_sum(array_column($produk, 'omzet')), X_TOTAL], [(int)array_sum(array_column($produk, 'modal')), X_TOTAL], [(int)array_sum(array_column($produk, 'omzet')) - (int)array_sum(array_column($produk, 'modal')), X_TOTAL]];

    xlsx_kirim('laporan-satuwatt-' . $jenis . '-' . date('Ymd', $mulai) . '.xlsx', [
        'Rekap per Tanggal'    => ['lebar' => [26, 18, 16, 16, 16, 20, 18, 16], 'baris' => $r1],
        'Rincian Transaksi'    => ['lebar' => [12, 11, 17, 20, 11, 18, 52, 6, 10, 14], 'baris' => $r2],
        'Produk Terjual'       => ['lebar' => [36, 12, 18, 16, 16], 'baris' => $r3],
    ]);
}
// cadangan bila ekstensi zip belum aktif: CSV
if (input('ekspor') === 'csv' || input('ekspor') === 'xlsx') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-satuwatt-' . $jenis . '-' . date('Ymd', $mulai) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
    fputcsv($out, ['Tanggal', 'Waktu Bayar', 'No. Pesanan', 'Atas Nama', 'Jenis', 'Member', 'Produk', 'Jumlah', 'Metode', 'Total']);
    foreach ($transaksi as $o) fputcsv($out, [substr($o['dibayar_at'], 0, 10), substr($o['dibayar_at'], 11, 5), $o['nomor'], $o['atas_nama'], ORDER_TYPES[$o['jenis']], $o['member_nama'] ?? '-', $produkTeks($o), $qtyOrder($o), PAYMENT_METHODS[$o['metode']], $o['total']]);
    exit;
}

// ---------- Cetak: tabel gaya Excel (data per tanggal) ----------
if (input('cetak') === '1') {
    $rupN = fn($n) => number_format((int)$n, 0, ',', '.');
    ?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Penjualan <?= e($label) ?> — <?= e(APP_NAME) ?></title>
<style>
  @page { size: A4 landscape; margin: 12mm; }
  * { box-sizing: border-box; }
  body { font: 12px/1.35 Calibri, Arial, sans-serif; color: #111; margin: 0; padding: 16px; background: #fff; }
  .bar { display: flex; gap: 8px; margin-bottom: 14px; }
  .bar button, .bar a { font: inherit; padding: 8px 14px; border: 1px solid #283a82; background: #283a82; color: #fff; border-radius: 6px; cursor: pointer; text-decoration: none; }
  .bar a.alt { background: #fff; color: #283a82; }
  h1 { font-size: 18px; margin: 0 0 2px; } .sub { color: #444; margin: 0 0 12px; }
  h2 { font-size: 13px; margin: 18px 0 6px; }
  table { border-collapse: collapse; width: 100%; margin-bottom: 6px; }
  th, td { border: 1px solid #777; padding: 4px 7px; vertical-align: top; }
  th { background: #283a82; color: #fff; text-align: center; font-weight: 700; }
  td.n { text-align: right; white-space: nowrap; } td.c { text-align: center; white-space: nowrap; }
  tr.tot td { background: #e8ecf8; font-weight: 700; }
  tr.tgl td { background: #f1f3fa; font-weight: 700; }
  tr { break-inside: avoid; } thead { display: table-header-group; }
  .kosong td { color: #888; }
  .ringkas { display: flex; gap: 10px; margin: 0 0 8px; } .ringkas div { flex: 1; border: 1px solid #777; padding: 6px 10px; } .ringkas b { display: block; font-size: 15px; }
  .ringkas .profit { background: #e8f5e9; border-color: #2e7d32; }
  .pengesahan { break-inside: avoid; margin-top: 22px; } .pengesahan h2 { text-align: center; font-size: 14px; letter-spacing: .08em; text-decoration: underline; }
  .ttd { display: flex; justify-content: flex-end; margin-top: 26px; break-inside: avoid; }
  .ttd div { width: 240px; text-align: center; } .ttd .garis { height: 70px; } .ttd .nama { border-top: 1px solid #111; padding-top: 3px; font-weight: 700; }
  @media print { .bar { display: none; } body { padding: 0; } }
</style></head><body>
<div class="bar no-print"><button onclick="window.print()">Cetak / Simpan PDF</button><?php if (xlsx_tersedia()): ?><a class="alt" href="?<?= e(http_build_query(['jenis' => $jenis, 'tanggal' => $tanggal, 'dari' => $dari, 'sampai' => $sampai, 'bulan' => $bulan, 'ekspor' => 'xlsx'])) ?>">Unduh Excel</a><?php endif; ?></div>
<h1>LAPORAN PENJUALAN <?= e(strtoupper(APP_NAME)) ?></h1>
<p class="sub">Periode: <b><?= e($label) ?></b> (<?= e(ucfirst($jenis)) ?>) &nbsp;•&nbsp; Dicetak <?= e(tgl(date('Y-m-d H:i:s'))) ?> oleh <?= e($e['nama']) ?> &nbsp;•&nbsp; Hanya transaksi yang pembayarannya sudah dikonfirmasi</p>

<?php if ($transaksi): ?>
<div class="ringkas">
  <div>Total Penjualan Periode<b>Rp <?= $rupN($rekapTot['total']) ?></b></div>
  <div>Total Modal (HPP)<b>Rp <?= $rupN($rekapTot['modal']) ?></b></div>
  <div class="profit">Total Profit Periode<b>Rp <?= $rupN($rekapTot['profit']) ?></b> <small>margin <?= str_replace('.', ',', (string)$margin) ?>%</small></div>
</div>
<?php endif; ?>

<?php if (!$transaksi): ?>
<p class="c" style="margin:18px 0"><b>Tidak ada transaksi terkonfirmasi pada periode ini.</b></p>
<?php else: ?>
<?php $rupK = fn($v) => (int)$v !== 0 ? $rupN($v) : ''; /* nilai nol dikosongkan agar cetakan rapi */ ?>
<h2>1. Laporan penjualan &amp; profit per tanggal</h2>
<table>
  <thead><tr><th>No</th><th>Tanggal</th><th>Jumlah Transaksi</th><th>Produk Terjual</th><th>Tunai (Rp)</th><th>QRIS (Rp)</th><th>Total Penjualan (Rp)</th><th>Modal / HPP (Rp)</th><th>Profit (Rp)</th></tr></thead>
  <tbody>
  <?php $no = 0; foreach ($rekap as $d => $r): if (!$r['trx']) continue; /* hari tanpa transaksi tidak dicetak */ $no++; ?>
    <tr><td class="c"><?= $no ?></td><td><?= e($namaHari($d)) ?></td><td class="n"><?= $r['trx'] ?></td><td class="n"><?= $r['qty'] ?></td><td class="n"><?= $rupK($r['tunai']) ?></td><td class="n"><?= $rupK($r['qris']) ?></td><td class="n"><?= $rupN($r['total']) ?></td><td class="n"><?= $rupN($r['modal']) ?></td><td class="n"><?= $rupN($r['profit']) ?></td></tr>
  <?php endforeach; ?>
  <tr class="tot"><td colspan="2" class="c">TOTAL</td><td class="n"><?= $rekapTot['trx'] ?></td><td class="n"><?= $rekapTot['qty'] ?></td><td class="n"><?= $rupK($rekapTot['tunai']) ?></td><td class="n"><?= $rupK($rekapTot['qris']) ?></td><td class="n"><?= $rupN($rekapTot['total']) ?></td><td class="n"><?= $rupN($rekapTot['modal']) ?></td><td class="n"><?= $rupN($rekapTot['profit']) ?></td></tr>
  </tbody>
</table>

<h2>2. Rincian transaksi (per tanggal)</h2>
<table>
  <thead><tr><th>Tanggal</th><th>Jam</th><th>No. Pesanan</th><th>Atas Nama</th><th>Jenis</th><th>Member</th><th>Produk</th><th>Jml</th><th>Metode</th><th>Total (Rp)</th></tr></thead>
  <tbody>
  <?php foreach ($transaksi as $o): ?>
    <tr><td class="c"><?= e(tgl(substr($o['dibayar_at'], 0, 10), 'd/m/Y')) ?></td><td class="c"><?= e(substr($o['dibayar_at'], 11, 5)) ?></td><td><?= e($o['nomor']) ?></td><td><?= e($o['atas_nama']) ?></td>
      <td><?= e(ORDER_TYPES[$o['jenis']]) ?></td><td><?= e($o['member_nama'] ?? '-') ?></td><td><?= e($produkTeks($o)) ?></td><td class="n"><?= $qtyOrder($o) ?></td><td class="c"><?= e(PAYMENT_METHODS[$o['metode']]) ?></td><td class="n"><?= $rupN($o['total']) ?></td></tr>
  <?php endforeach; ?>
  <tr class="tot"><td colspan="7" class="c">TOTAL</td><td class="n"><?= $rekapTot['qty'] ?></td><td></td><td class="n"><?= $rupN($rekapTot['total']) ?></td></tr>
  </tbody>
</table>

<?php if ($produk): ?>
<h2>3. Produk terjual</h2>
<table style="max-width:780px">
  <thead><tr><th>No</th><th>Produk</th><th>Terjual</th><th>Penjualan (Rp)</th><th>Modal (Rp)</th><th>Profit (Rp)</th></tr></thead>
  <tbody>
  <?php foreach ($produk as $i => $r): ?><tr><td class="c"><?= $i + 1 ?></td><td><?= e($r['nama_produk']) ?></td><td class="n"><?= (int)$r['qty'] ?></td><td class="n"><?= $rupN($r['omzet']) ?></td><td class="n"><?= $rupN($r['modal']) ?></td><td class="n"><?= $rupN($r['omzet'] - $r['modal']) ?></td></tr><?php endforeach; ?>
  <tr class="tot"><td colspan="2" class="c">TOTAL</td><td class="n"><?= $terjual ?></td><td class="n"><?= $rupN(array_sum(array_column($produk, 'omzet'))) ?></td><td class="n"><?= $rupN(array_sum(array_column($produk, 'modal'))) ?></td><td class="n"><?= $rupN(array_sum(array_column($produk, 'omzet')) - array_sum(array_column($produk, 'modal'))) ?></td></tr>
  </tbody>
</table>
<?php endif; ?>

<h2>4. Profit dari penjualan (periode <?= e($label) ?>)</h2>
<table style="max-width:520px">
  <tbody>
    <tr><td>Total penjualan (<?= (int)$rekapTot['trx'] ?> transaksi)</td><td class="n">Rp <?= $rupN($rekapTot['total']) ?></td></tr>
    <tr><td>Total modal / HPP</td><td class="n">Rp <?= $rupN($rekapTot['modal']) ?></td></tr>
    <tr class="tot"><td>TOTAL PROFIT PERIODE</td><td class="n">Rp <?= $rupN($rekapTot['profit']) ?></td></tr>
    <tr><td>Margin profit</td><td class="n"><?= str_replace('.', ',', (string)$margin) ?>%</td></tr>
  </tbody>
</table>
<p class="sub" style="margin-top:4px">Profit = harga jual − modal (HPP) per produk, sesuai modal yang dicatat saat pesanan dibuat.</p>
<?php endif; /* akhir: ada transaksi */ ?>

<div class="pengesahan">
  <h2>LEMBAR PENGESAHAN</h2>
  <p>Laporan penjualan <?= e(APP_NAME) ?> periode <b><?= e($label) ?></b> (<?= e(ucfirst($jenis)) ?>) ini dibuat berdasarkan catatan sistem dan disahkan sebagai dokumen cadangan (arsip).</p>
  <div class="ttd"><div>
    <?= e($ttd['kota']) ?>, <?= e(tgl($ttd['tgl'], 'd M Y')) ?><br>Mengetahui,
    <div class="garis"></div>
    <div class="nama">( <?= e($ttd['nama']) ?> )</div>
    <small><?= e($ttd['jabatan']) ?></small>
  </div></div>
</div>
<script>if (location.search.indexOf('auto=1') > -1) setTimeout(function () { window.print(); }, 300);</script>
</body></html>
<?php
    exit;
}

// ---------- Grafik: per jam (harian) atau per hari (periode/bulanan) ----------
$bars = [];
if ($jenis === 'harian') {
    $map = array_column(q_all('SELECT HOUR(dibayar_at) h, SUM(total) t FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? AND status <> "dibatalkan" GROUP BY h', $p), 't', 'h');
    for ($h = 7; $h <= 23; $h++) $bars[] = [sprintf('%02d.00', $h), (int)($map[$h] ?? 0)];
} else {
    $map = array_column(q_all('SELECT DATE(dibayar_at) d, SUM(total) t FROM orders WHERE dibayar_at >= ? AND dibayar_at < ? AND status <> "dibatalkan" GROUP BY d', $p), 't', 'd');
    for ($t = $mulai; $t < $akhir; $t = strtotime('+1 day', $t)) $bars[] = [date('j', $t), (int)($map[date('Y-m-d', $t)] ?? 0), tgl(date('Y-m-d', $t), 'd M')];
}
$maks = max(1, ...array_column($bars, 1));

admin_top('laporan', 'Laporan Penjualan', 'chart-column',
    '<button type="button" class="btn no-print" data-open="pengesahanModal">' . icon('printer') . 'Cetak / Cadangan</button>'
  . '<a class="btn btn-primary no-print" href="?' . e(http_build_query($qs + ['ekspor' => 'xlsx'])) . '">' . icon('file-spreadsheet') . 'Unduh Excel</a>');
?>
<section class="glass panel no-print">
  <form method="get" class="row gap wrap" id="periodeForm">
    <div class="tabs" style="margin:0">
      <?php foreach (['harian' => 'Harian', 'periode' => 'Periode', 'bulanan' => 'Bulanan'] as $k => $lbl): ?>
        <label class="tab <?= $jenis === $k ? 'active' : '' ?>" style="cursor:pointer"><input type="radio" name="jenis" value="<?= $k ?>" <?= $jenis === $k ? 'checked' : '' ?> style="display:none"><?= $lbl ?></label>
      <?php endforeach; ?>
    </div>
    <label class="fld" id="gTanggal"><span>Pilih hari</span><input class="input" type="date" name="tanggal" value="<?= e($tanggal) ?>" max="<?= date('Y-m-d') ?>"></label>
    <span class="row gap wrap" id="gPeriode"><label class="fld"><span>Dari tanggal</span><input class="input" type="date" name="dari" id="inDari" value="<?= e($dari) ?>" max="<?= date('Y-m-d') ?>"></label>
    <label class="fld"><span>Sampai tanggal</span><input class="input" type="date" name="sampai" id="inSampai" value="<?= e($sampai) ?>" max="<?= date('Y-m-d') ?>"></label></span>
    <label class="fld" id="gBulan"><span>Pilih bulan</span><input class="input" type="month" name="bulan" value="<?= e($bulan) ?>" max="<?= date('Y-m') ?>"></label>
    <button class="btn btn-primary"><?= icon('search') ?>Tampilkan Laporan</button>
  </form>
  <span class="hint" id="periodeHint"></span>
</section>

<div class="row between wrap" style="margin-bottom:.8rem"><h2 style="margin:0">Periode: <?= e($label) ?> <small class="muted">(<?= e(ucfirst($jenis)) ?>)</small></h2></div>

<div class="stats s5">
  <div class="stat glass accent"><div class="lbl"><?= icon('banknote') ?>Total pendapatan</div><div class="val" style="font-size:1.5rem"><?= e(rupiah($ring['omzet'])) ?></div><div class="sub">dari pembayaran terkonfirmasi</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('trending-up') ?>Total profit</div><div class="val" style="font-size:1.5rem;color:#6ee7a8"><?= e(rupiah($rekapTot['profit'])) ?></div><div class="sub">modal <?= e(rupiah($rekapTot['modal'])) ?> • margin <?= e(str_replace('.', ',', (string)$margin)) ?>%</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('receipt') ?>Jumlah transaksi</div><div class="val"><?= (int)$ring['trx'] ?></div><div class="sub">rata-rata <?= e(rupiah($rata)) ?> / transaksi</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('package') ?>Produk terjual</div><div class="val"><?= $terjual ?></div><div class="sub"><?= count($produk) ?> jenis produk</div></div>
  <div class="stat glass"><div class="lbl"><?= icon('wallet') ?>Tunai / QRIS</div><div class="val" style="font-size:1.35rem"><?= (int)($perMetode['tunai']['n'] ?? 0) ?> / <?= (int)($perMetode['qris']['n'] ?? 0) ?></div><div class="sub"><?= e(rupiah($perMetode['tunai']['t'] ?? 0)) ?> / <?= e(rupiah($perMetode['qris']['t'] ?? 0)) ?></div></div>
</div>

<section class="glass panel">
  <h2><?= icon('chart-column') ?>Pendapatan <?= $jenis === 'harian' ? 'per jam' : 'per hari' ?></h2>
  <?php if (!$ring['trx']): ?>
    <div class="empty"><?= icon('chart-column') ?><div>Belum ada transaksi terkonfirmasi pada periode ini.</div></div>
  <?php else: ?>
    <div class="bars">
      <?php foreach ($bars as $b): ?>
        <div class="bar" data-tip="<?= e(($b[2] ?? $b[0]) . ' • ' . rupiah($b[1])) ?>"><i style="height:<?= max(1, round($b[1] / $maks * 100)) ?>%"></i></div>
      <?php endforeach; ?>
    </div>
    <div class="bars-x"><span><?= e($bars[0][0]) ?></span><span><?= e($bars[intdiv(count($bars), 2)][0]) ?></span><span><?= e(end($bars)[0]) ?></span></div>
  <?php endif; ?>
</section>

<div class="detail-grid" style="grid-template-columns:minmax(0,5fr) minmax(0,7fr)">
  <section class="glass panel">
    <h2><?= icon('coffee') ?>Rincian produk terjual</h2>
    <?php if (!$produk): ?><div class="empty"><?= icon('package') ?><div>Tidak ada data.</div></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl compact">
      <thead><tr><th>Produk</th><th class="num">Terjual</th><th class="num">Pendapatan</th></tr></thead>
      <tbody><?php foreach ($produk as $r): ?>
        <tr><td><?= e($r['nama_produk']) ?></td><td class="num"><?= (int)$r['qty'] ?></td><td class="num"><?= e(rupiah($r['omzet'])) ?></td></tr>
      <?php endforeach; ?></tbody>
      <tfoot><tr><td><b>Total</b></td><td class="num"><b><?= $terjual ?></b></td><td class="num"><b><?= e(rupiah(array_sum(array_column($produk, 'omzet')))) ?></b></td></tr></tfoot>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="glass panel">
    <h2><?= icon('clipboard-list') ?>Rincian transaksi</h2>
    <?php if (!$transaksi): ?><div class="empty"><?= icon('receipt') ?><div>Tidak ada transaksi.</div></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl compact">
      <thead><tr><th>No. Pesanan</th><th>Waktu bayar</th><th>Atas nama</th><th>Produk</th><th>Bayar</th><th class="num">Total</th></tr></thead>
      <tbody><?php foreach (array_reverse($transaksi) as $t): ?>
        <tr>
          <td><b><?= e($t['nomor']) ?></b><?= $t['member_id'] ? ' <span class="badge badge-ok" title="Member">' . icon('badge-check') . '</span>' : '' ?></td>
          <td class="muted"><?= e(tgl($t['dibayar_at'], 'd M, H:i')) ?></td><td><?= e($t['atas_nama']) ?></td><td><small><?= e($produkTeks($t)) ?></small></td>
          <td><?= e(PAYMENT_METHODS[$t['metode']]) ?></td><td class="num"><?= e(rupiah($t['total'])) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>

<?php $vTtd = ['kota' => input('kota', 'Pontianak'), 'tgl' => input('tgl_ttd', date('Y-m-d')), 'nama' => input('penandatangan', $e['nama']), 'jab' => input('jabatan', ROLE_LABEL[$e['peran']] ?? 'Admin')]; ?>
<div class="modal-back" id="pengesahanModal"><div class="modal glass">
  <h2><?= icon('printer') ?>Lembar Pengesahan (dokumen cadangan)</h2>
  <p class="muted">Periode <b><?= e($label) ?></b>. Lengkapi kota, tanggal, dan penandatangan sebelum dokumen dicetak / diunduh.</p>
  <div id="ttdError" class="alert alert-error hidden"></div>
  <form method="get" id="ttdForm" autocomplete="off" novalidate>
    <?php foreach ($qs as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <div class="form-grid">
      <div class="field"><label>Kota *</label><input class="input" name="kota" maxlength="50" value="<?= e($vTtd['kota']) ?>" placeholder="Pontianak"></div>
      <div class="field"><label>Tanggal pengesahan *</label><input class="input" type="date" name="tgl_ttd" value="<?= e($vTtd['tgl']) ?>" min="<?= e($batasMin) ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label>Nama penandatangan *</label><input class="input" name="penandatangan" maxlength="60" value="<?= e($vTtd['nama']) ?>"></div>
      <div class="field"><label>Jabatan *</label><input class="input" name="jabatan" maxlength="50" value="<?= e($vTtd['jab']) ?>"></div>
    </div>
    <span class="hint">Tanggal tidak boleh sebelum transaksi terakhir di laporan (<?= e(tgl($batasMin, 'd M Y')) ?>) dan tidak boleh melewati hari ini. Tanda tangan dibubuhkan di atas nama setelah dicetak.</span>
    <div class="modal-actions" style="flex-wrap:wrap">
      <button type="button" class="btn" data-close>Batal</button>
      <?php if (xlsx_tersedia()): ?><button class="btn" name="ekspor" value="xlsx"><?= icon('file-spreadsheet') ?>Unduh Excel</button><?php endif; ?>
      <button class="btn btn-primary" name="cetak" value="1" formtarget="_blank"><?= icon('printer') ?>Cetak / Simpan PDF</button>
      <input type="hidden" name="auto" value="1" disabled>
    </div>
  </form>
</div></div>
<script>
(function () {
  const tf = document.getElementById('ttdForm'), box = document.getElementById('ttdError');
  tf.addEventListener('submit', ev => {
    const v = n => tf.elements[n].value.replace(/\s+/g, ' ').trim(), er = [], today = new Date().toISOString().slice(0, 10);
    const min = tf.elements.tgl_ttd.min;
    if (!v('kota')) er.push('Kota wajib diisi.'); else if (!/^\p{L}[\p{L} .\-]{1,49}$/u.test(v('kota'))) er.push('Kota hanya boleh berisi huruf. Contoh: Pontianak.');
    if (!v('tgl_ttd')) er.push('Tanggal pengesahan wajib diisi.');
    else if (v('tgl_ttd') > today) er.push('Tanggal pengesahan tidak boleh lebih dari hari ini.');
    else if (v('tgl_ttd') < min) er.push('Tanggal pengesahan tidak boleh sebelum ' + min.split('-').reverse().join('/') + ' (transaksi terakhir di laporan ini).');
    if (!v('penandatangan')) er.push('Nama penandatangan wajib diisi.'); else if (!/^\p{L}[\p{L} .,\-']{2,59}$/u.test(v('penandatangan'))) er.push('Nama penandatangan hanya boleh berisi huruf.');
    if (v('jabatan').length < 2) er.push('Jabatan wajib diisi.');
    if (er.length) { ev.preventDefault(); box.classList.remove('hidden'); box.innerHTML = ''; er.forEach(m => { const d = document.createElement('div'); d.textContent = m; box.appendChild(d); }); return; }
    box.classList.add('hidden');
    // cetak: hidupkan auto=1 agar dialog cetak terbuka otomatis
    tf.elements.auto.disabled = !(ev.submitter && ev.submitter.name === 'cetak');
  });
  <?php if (input('pengesahan') === '1'): ?>SW.open('pengesahanModal');<?php endif; ?>
})();
</script>
<script>
(function () {
  const f = document.getElementById('periodeForm'), hint = document.getElementById('periodeHint');
  const g = { harian: document.getElementById('gTanggal'), periode: document.getElementById('gPeriode'), bulanan: document.getElementById('gBulan') };
  function sync() {
    const j = f.querySelector('input[name=jenis]:checked').value;
    // tiap jenis laporan hanya menampilkan pilihan tanggalnya sendiri; yang lain dinonaktifkan agar tidak ikut terkirim
    for (const k in g) { const on = k === j; g[k].style.display = on ? '' : 'none'; g[k].querySelectorAll('input').forEach(i => i.disabled = !on); }
    hint.textContent = j === 'periode' ? 'Pilih tanggal awal dan tanggal akhir (maksimal <?= LAPORAN_MAKS_HARI ?> hari).' : '';
    f.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.querySelector('input').checked));
  }
  f.querySelectorAll('input[name=jenis]').forEach(r => r.addEventListener('change', () => { sync(); if (r.value === 'periode') return; f.submit(); }));
  f.querySelectorAll('input[type=date],input[type=month]').forEach(i => i.addEventListener('change', () => {
    const d = document.getElementById('inDari'), s = document.getElementById('inSampai');
    if (i === d || i === s) { if (d.value && s.value) f.submit(); } else f.submit();
  }));
  sync();
})();
</script>
<?php admin_bottom();
