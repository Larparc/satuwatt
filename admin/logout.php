<?php
/** Logout Karyawan (KAR-02). Konfirmasi "Apakah Anda yakin ingin logout?" ada di panel (modal). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (is_post()) {
    csrf_check();
    emp_logout();
    flash('ok', 'Logout berhasil.');
}
redirect('admin/login.php');
