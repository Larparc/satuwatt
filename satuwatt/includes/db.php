<?php
/**
 * Koneksi database (PDO). Jika database belum ada, pengguna diarahkan ke install.php.
 */
function db(bool $withDb = true): PDO
{
    static $pdo = [];
    $k = $withDb ? 'db' : 'srv';
    if (isset($pdo[$k])) return $pdo[$k];

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ($withDb ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4';
    try {
        return $pdo[$k] = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        // 1049 = database belum dibuat → pasang otomatis
        if ($withDb && (int)$ex->getCode() === 1049 && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
            redirect('install.php');
        }
        http_response_code(500);
        exit('<div style="font-family:sans-serif;padding:2rem;background:#111;color:#eee"><h2>Tidak bisa terhubung ke database</h2>'
           . '<p>Pastikan MySQL di Laragon sudah <b>Start</b>, lalu cek pengaturan <code>DB_*</code> di <code>config.php</code>.</p>'
           . '<pre style="color:#fbbf24">' . htmlspecialchars($ex->getMessage()) . '</pre></div>');
    }
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r ?: null;
}

function q_val(string $sql, array $params = [])
{
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}
