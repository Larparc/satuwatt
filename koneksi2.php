<?php
/**
 * KONEKSI DATABASE MYSQLI (Legacy Support)
 * 
 * File ini disediakan untuk kompatibilitas dengan kode lama yang menggunakan mysqli.
 * Untuk kode baru, gunakan includes/bootstrap.php yang sudah include PDO connection (includes/db.php).
 * 
 * Cara migrasi ke PDO:
 * - Ganti: require_once 'koneksi.php';
 * - Dengan: require_once __DIR__ . '/includes/bootstrap.php';
 * - Gunakan fungsi: q(), q_all(), q_one(), q_val() dari includes/db.php
 */

date_default_timezone_set('Asia/Jakarta');

// Konfigurasi database (sama dengan config.php)
$host = "localhost";
$user = "root";
$pass = "";
$db = "satuwatt";

// Buat koneksi menggunakan mysqli
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$conn) {
    die("
    <div style='font-family:sans-serif;padding:2rem;background:#1a1a1a;color:#eee;border-left:4px solid #ef4444'>
        <h2 style='color:#ef4444;margin:0 0 1rem 0'>⚠ Koneksi Database Gagal</h2>
        <p style='margin:0 0 1rem 0'>Tidak dapat terhubung ke database MySQL.</p>
        <p style='margin:0 0 1rem 0'><strong>Kemungkinan penyebab:</strong></p>
        <ul style='margin:0 0 1rem 1rem'>
            <li>MySQL di Laragon belum di-Start</li>
            <li>Username atau password salah</li>
            <li>Database '<strong>satuwatt</strong>' belum dibuat</li>
        </ul>
        <p style='margin:0 0 1rem 0'><strong>Solusi:</strong></p>
        <ol style='margin:0 0 1rem 1rem'>
            <li>Pastikan Laragon MySQL sudah Start (klik tombol <code>Start All</code>)</li>
            <li>Buka <a href='install.php' style='color:#60a5fa'>install.php</a> untuk membuat database otomatis</li>
        </ol>
        <details style='margin-top:1rem;padding:1rem;background:#111;border-radius:4px'>
            <summary style='cursor:pointer;color:#fbbf24'>Detail Error</summary>
            <pre style='margin:1rem 0 0 0;color:#ef4444'>" . htmlspecialchars(mysqli_connect_error()) . "</pre>
        </details>
    </div>
    ");
}

// Set charset ke utf8mb4 untuk support emoji dan karakter khusus
mysqli_set_charset($conn, "utf8mb4");

// Set timezone MySQL
mysqli_query($conn, "SET time_zone = '+07:00'");

/**
 * Helper function untuk prepared statement (mencegah SQL Injection)
 * 
 * @param mysqli $conn Koneksi database
 * @param string $query SQL query dengan placeholder ?
 * @param array $params Parameter untuk binding
 * @param string $types Tipe data (s=string, i=integer, d=double, b=blob)
 * @return mysqli_result|bool
 */
function mysqli_execute($conn, $query, $params = [], $types = '') {
    if (empty($params)) {
        return mysqli_query($conn, $query);
    }
    
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        die("Error preparing statement: " . mysqli_error($conn));
    }
    
    // Auto-detect types jika tidak disediakan
    if (empty($types)) {
        $types = str_repeat('s', count($params));
        foreach ($params as $i => $param) {
            if (is_int($param)) $types[$i] = 'i';
            elseif (is_float($param)) $types[$i] = 'd';
        }
    }
    
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    
    return $result;
}

?>