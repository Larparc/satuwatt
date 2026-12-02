<?php
/**
 * Pintu masuk http://localhost/satuwatt/
 * Mau halaman pertama yang lain? Ubah INDEX_AWAL di config.php ('pesan' | 'papan' | 'beranda').
 */
require_once __DIR__ . '/includes/bootstrap.php';

$tujuan = ['pesan' => 'pesan.php', 'papan' => 'papan-menu.php', 'beranda' => 'beranda.php'][INDEX_AWAL] ?? 'pesan.php';
redirect($tujuan);
