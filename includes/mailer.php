<?php
/**
 * Notifikasi email ke pelanggan (saat pesanan mulai diproses & saat selesai).
 * Mode diatur di config.php (MAIL_MODE): 'log' (demo, tanpa internet), 'smtp', atau 'mail'.
 * Kegagalan kirim TIDAK PERNAH mengganggu kerja kasir: hanya dicatat ke storage/email-log.txt.
 */

function mail_log(string $baris): void
{
    $dir = ROOT_PATH . '/storage';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @file_put_contents($dir . '/email-log.txt', '[' . date('Y-m-d H:i:s') . '] ' . $baris . "\n", FILE_APPEND | LOCK_EX);
}

/** Baca balasan SMTP (mendukung balasan multi-baris). @return array [kode, teks] */
function smtp_baca($fp): array
{
    $teks = '';
    while (($ln = fgets($fp, 515)) !== false) {
        $teks .= $ln;
        if (strlen($ln) < 4 || $ln[3] === ' ') break;
    }
    return [(int)substr($teks, 0, 3), trim($teks)];
}

function smtp_cmd($fp, string $cmd, array $ok): void
{
    if ($cmd !== '') fwrite($fp, $cmd . "\r\n");
    [$kode, $teks] = smtp_baca($fp);
    if (!in_array($kode, $ok, true)) throw new RuntimeException('SMTP: ' . $teks);
}

function mail_via_smtp(string $to, string $subjek, string $html): void
{
    $secure = SMTP_SECURE;   // 'ssl' (465) | 'tls' (587, STARTTLS) | '' (tanpa enkripsi)
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . SMTP_PORT, $en, $es, 8);
    if (!$fp) throw new RuntimeException("Tidak bisa terhubung ke SMTP ($es)");
    stream_set_timeout($fp, 8);
    try {
        smtp_cmd($fp, '', [220]);
        smtp_cmd($fp, 'EHLO localhost', [250]);
        if ($secure === 'tls') {
            smtp_cmd($fp, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Gagal STARTTLS');
            smtp_cmd($fp, 'EHLO localhost', [250]);
        }
        if (SMTP_USER !== '') {
            smtp_cmd($fp, 'AUTH LOGIN', [334]);
            smtp_cmd($fp, base64_encode(SMTP_USER), [334]);
            smtp_cmd($fp, base64_encode(SMTP_PASS), [235]);
        }
        smtp_cmd($fp, 'MAIL FROM:<' . MAIL_FROM . '>', [250]);
        smtp_cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtp_cmd($fp, 'DATA', [354]);
        $hdr = "From: =?UTF-8?B?" . base64_encode(MAIL_FROM_NAME) . "?= <" . MAIL_FROM . ">\r\n"
             . "To: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subjek) . "?=\r\n"
             . "Date: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $isi = chunk_split(base64_encode($html));
        fwrite($fp, $hdr . $isi . "\r\n.\r\n");
        smtp_cmd($fp, '', [250]);
        smtp_cmd($fp, 'QUIT', [221]);
    } finally { fclose($fp); }
}

/** @return array [berhasil(bool), keterangan(string)] */
function mail_kirim(string $to, string $subjek, string $html): array
{
    try {
        if (MAIL_MODE === 'smtp') {
            mail_via_smtp($to, $subjek, $html);
            mail_log("TERKIRIM (smtp) ke $to — $subjek");
            return [true, 'terkirim'];
        }
        if (MAIL_MODE === 'mail') {
            $h = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: " . MAIL_FROM_NAME . ' <' . MAIL_FROM . ">\r\n";
            if (!@mail($to, '=?UTF-8?B?' . base64_encode($subjek) . '?=', $html, $h)) throw new RuntimeException('fungsi mail() gagal');
            mail_log("TERKIRIM (mail) ke $to — $subjek");
            return [true, 'terkirim'];
        }
        mail_log("MODE DEMO (tidak dikirim sungguhan) ke $to — $subjek\n" . trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['</p>', '</tr>', '<br>'], "\n", $html)))));
        return [true, 'dicatat (mode demo)'];
    } catch (Throwable $ex) {
        mail_log("GAGAL ke $to — $subjek — " . $ex->getMessage());
        return [false, 'gagal: ' . $ex->getMessage()];
    }
}

/**
 * Kirim notifikasi status pesanan. $tahap: 'diproses' | 'selesai'.
 * Tanpa email pada pesanan → tidak melakukan apa pun. @return string|null keterangan untuk kasir
 */
function order_notify(int $id, string $tahap): ?string
{
    if (!MAIL_AKTIF) return null;
    $o = order_get($id);
    if (!$o || empty($o['email'])) return null;

    $judul = $tahap === 'selesai' ? 'Pesananmu sudah selesai!' : 'Pesananmu sedang diproses';
    $pesan = $tahap === 'selesai'
        ? 'Pesananmu sudah siap. ' . ($o['jenis'] === 'take-away' ? 'Silakan ambil di bar.' : 'Minuman diambil di bar, makanan diantar ke mejamu.') . ' Selamat menikmati!'
        : 'Pembayaran sudah dikonfirmasi kasir dan pesananmu mulai dibuat. Kami kabari lagi saat pesanan selesai.';
    $baris = '';
    foreach ($o['items'] as $it) {
        $baris .= '<tr><td style="padding:4px 0">' . (int)$it['qty'] . '× ' . e($it['nama_produk']) . ($it['opsi_text'] ? '<br><small style="color:#666">' . e($it['opsi_text']) . '</small>' : '') . '</td><td style="text-align:right;padding:4px 0">' . e(rupiah($it['subtotal'])) . '</td></tr>';
    }
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#222">'
          . '<h2 style="margin:0 0 4px">' . e(APP_NAME) . '</h2><p style="color:#666;margin:0 0 16px">' . e($judul) . '</p>'
          . '<p>Halo <b>' . e($o['atas_nama']) . '</b>,<br>' . e($pesan) . '</p>'
          . '<p style="background:#f3f4fb;padding:10px 14px;border-radius:8px">Nomor pesanan: <b style="font-size:18px">' . e($o['nomor']) . '</b><br>Status: <b>' . e(ORDER_STATUS[$tahap]) . '</b></p>'
          . '<table style="width:100%;border-collapse:collapse;border-top:1px solid #ddd">' . $baris
          . '<tr><td style="padding-top:8px;border-top:1px solid #ddd"><b>Total</b></td><td style="text-align:right;padding-top:8px;border-top:1px solid #ddd"><b>' . e(rupiah($o['total'])) . '</b></td></tr></table>'
          . '<p style="color:#888;font-size:12px;margin-top:18px">Email otomatis dari sistem ' . e(APP_NAME) . '. Mohon tidak membalas email ini.</p></div>';

    [$ok, $ket] = mail_kirim($o['email'], '[' . APP_NAME . '] ' . $o['nomor'] . ' — ' . ($tahap === 'selesai' ? 'Pesanan selesai' : 'Pesanan diproses'), $html);
    return $ok ? 'Notifikasi email ke ' . $o['email'] . ' ' . $ket . '.' : 'Pesanan tetap berjalan, tetapi email ke ' . $o['email'] . ' ' . $ket;
}
