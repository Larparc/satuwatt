<?php
/**
 * Fungsi bantu umum: escape, URL, format, flash, CSRF, ikon.
 */

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Folder dasar aplikasi relatif terhadap document root (otomatis, jadi aman di Laragon / localhost/satuwatt). */
function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root    = realpath(ROOT_PATH) ?: ROOT_PATH;
    $docRoot = str_replace('\\', '/', $docRoot);
    $root    = str_replace('\\', '/', $root);
    $base = ($docRoot !== '' && strpos($root, $docRoot) === 0) ? substr($root, strlen($docRoot)) : '';
    return $base = rtrim($base, '/');
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function rupiah(int|float $n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function tgl(?string $dt, string $fmt = 'd M Y, H:i'): string
{
    if (!$dt) return '-';
    $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($dt);
    $out = date($fmt, $t);
    return str_replace(date('M', $t), $bulan[(int)date('n', $t) - 1], $out);
}

/** Ikon Lucide (SVG lokal, tidak butuh internet). */
function icon(string $name, string $class = ''): string
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $file = ROOT_PATH . '/assets/icons/' . preg_replace('/[^a-z0-9\-]/', '', $name) . '.svg';
        $svg  = is_file($file) ? file_get_contents($file) : '';
        $svg  = preg_replace('/<!--.*?-->/s', '', $svg);
        // hapus width/height/class hanya pada tag <svg> pembuka (bukan pada <rect> dsb.)
        $svg  = preg_replace_callback('/<svg\b[^>]*>/s', fn($m) => preg_replace('/\s(width|height|class)="[^"]*"/', '', $m[0]), $svg, 1);
        $cache[$name] = trim($svg);
    }
    $svg = $cache[$name];
    if ($svg === '') return '';
    return preg_replace('/^<svg/', '<svg class="icon ' . e($class) . '" aria-hidden="true"', $svg, 1);
}

// ---------- Flash message ----------
function flash(string $type, string $msg): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_pull(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['_csrf'] ?? '', (string)$sent)) {
        http_response_code(419);
        if (wants_json()) json_out(['ok' => false, 'pesan' => 'Sesi kedaluwarsa. Muat ulang halaman.'], 419);
        exit('Sesi kedaluwarsa. Silakan muat ulang halaman.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function input(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $_GET[$key] ?? $default));
}

/** Normalisasi nomor telepon: +62 / 62 diubah menjadi 0, karakter non-angka dibuang. */
function normalisasi_telepon(string $t): string
{
    $t = preg_replace('/[^\d+]/', '', $t);
    if (str_starts_with($t, '+62')) $t = '0' . substr($t, 3);
    elseif (str_starts_with($t, '62')) $t = '0' . substr($t, 2);
    return preg_replace('/\D/', '', $t);
}

function mask_telepon(string $t): string
{
    return strlen($t) > 6 ? substr($t, 0, 4) . str_repeat('•', strlen($t) - 7) . substr($t, -3) : $t;
}

/** Placeholder foto produk: gradien + ikon kategori jika belum ada foto. */
function foto_produk(array $p, string $class = ''): string
{
    $alt = e($p['nama'] ?? '');
    // 1) foto yang diunggah lewat Data Menu
    if (!empty($p['foto']) && is_file(ROOT_PATH . '/uploads/' . $p['foto'])) {
        return '<img class="' . e($class) . '" src="' . e(url('uploads/' . $p['foto'])) . '" alt="' . $alt . '" loading="lazy">';
    }
    // 2) foto taruh langsung di folder assets/img/produk/ dengan nama KODE produk (PRD-002.jpg) atau nama produk (americano.jpg)
    if ($f = foto_folder($p)) {
        return '<img class="' . e($class) . '" src="' . e(asset('img/produk/' . $f)) . '" alt="' . $alt . '" loading="lazy">';
    }
    // 3) SEMENTARA: ilustrasi contoh (diberi label "Contoh"). Matikan dengan DUMMY_FOTO = false di config.php.
    if (!defined('DUMMY_FOTO') || DUMMY_FOTO) {
        return '<span class="dm"><img class="foto-dummy ' . e($class) . '" src="' . e(asset('img/dummy/' . foto_dummy($p) . '.svg')) . '" alt="' . $alt . '" loading="lazy"></span>';
    }
    $hue = (crc32($p['nama'] ?? 'x') % 36) + 214;   // rentang biru–indigo (warna merek SatuWATT)
    return '<div class="ph ' . e($class) . '" style="--h:' . $hue . '">' . icon($p['ikon'] ?? 'coffee') . '</div>';
}

/** Cari file foto di assets/img/produk/ berdasarkan kode atau nama produk (huruf kecil, spasi → tanda hubung). */
function foto_folder(array $p): ?string
{
    static $files = null;
    if ($files === null) {
        $files = [];
        foreach (glob(ROOT_PATH . '/assets/img/produk/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $f) {
            $files[strtolower(pathinfo($f, PATHINFO_FILENAME))] = basename($f);
        }
    }
    if (!$files) return null;
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)($p['nama'] ?? ''))), '-');
    foreach ([strtolower((string)($p['kode'] ?? '')), $slug] as $k) if ($k !== '' && isset($files[$k])) return $files[$k];
    return null;
}

/** Logo SatuWATT (bulat). $besar = true memakai berkas 512px untuk tampilan hero. */
function logo(bool $besar = false, string $class = ''): string
{
    $f = $besar ? 'img/logo.png' : 'img/logo-128.png';
    return '<img class="logo ' . e($class) . '" src="' . e(asset($f)) . '" alt="Logo SatuWATT" width="' . ($besar ? 512 : 128) . '" height="' . ($besar ? 512 : 128) . '">';
}


/** Pilih ilustrasi contoh: kata kunci pada nama produk dulu, lalu ikon kategori. Ubah daftar di sini. */
function foto_dummy(array $p): string
{
    $n = strtolower((string)($p['nama'] ?? ''));
    foreach ([
        'thai' => 'thai-tea', 'boba' => 'boba', 'brown sugar' => 'boba', 'milk tea' => 'milk-tea', 'taro' => 'milk-tea',
        'latte' => 'latte', 'capp' => 'latte', 'mocha' => 'latte', 'espresso' => 'latte', 'americano' => 'kopi-es',
        'liberica' => 'liberica', 'croissant' => 'snack', 'cookie' => 'snack', 'roti' => 'snack', 'kentang' => 'snack',
        'nasi' => 'makanan', 'ayam' => 'makanan', 'mie' => 'makanan', 'rice' => 'makanan',
    ] as $kata => $img) if (str_contains($n, $kata)) return $img;
    return match ($p['ikon'] ?? 'coffee') {
        'cup-soda' => 'thai-tea', 'milk' => 'milk-tea', 'cookie', 'croissant', 'sandwich', 'cake-slice' => 'snack',
        'sparkles' => 'boba', 'utensils', 'soup', 'pizza', 'beef' => 'makanan', default => 'kopi-es',
    };
}
