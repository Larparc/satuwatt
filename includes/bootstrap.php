<?php
/**
 * Bootstrap: dimuat di awal setiap halaman.
 * Memuat konfigurasi, sesi, dan semua helper.
 */
define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config.php';
date_default_timezone_set(TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_name('satuwatt_sid');
    session_start();
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/db-helpers.php';  // Fungsi helper database tambahan
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/migrate.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/layout.php';

// Perbarui skema database lama bila perlu (sekali per sesi). install.php dilewati.
if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') schema_migrate();
