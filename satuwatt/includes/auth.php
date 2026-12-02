<?php
/**
 * Autentikasi & hak akses Karyawan (FR-KAR-01, FR-KAR-02, NFR-KAR-01, NFR-KAR-02).
 * Sesi Karyawan disimpan terpisah dari sesi keranjang Customer.
 */

function emp(): ?array
{
    return $_SESSION['emp'] ?? null;
}

function emp_login(string $username, string $password): bool
{
    $u = q_one('SELECT * FROM employees WHERE username = ? AND aktif = 1', [$username]);
    if (!$u || !password_verify($password, $u['password_hash'])) {
        usleep(300000); // sedikit jeda untuk memperlambat tebak-tebakan password
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['emp'] = ['id' => (int)$u['id'], 'nama' => $u['nama'], 'peran' => $u['peran'], 'kode' => $u['kode']];
    return true;
}

function emp_logout(): void
{
    unset($_SESSION['emp']);
    session_regenerate_id(true);
}

function can(string $page): bool
{
    $e = emp();
    return $e && in_array($page, PERMISSIONS[$e['peran']] ?? [], true);
}

/** Wajib login + (opsional) punya akses ke halaman tertentu. */
function require_page(string $page): array
{
    $e = emp();
    if (!$e) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('admin/login.php');
    }
    // pastikan akun masih aktif (mis. dinonaktifkan saat sedang login)
    if (!q_val('SELECT 1 FROM employees WHERE id = ? AND aktif = 1', [$e['id']])) {
        emp_logout();
        flash('error', 'Akun Anda sudah dinonaktifkan.');
        redirect('admin/login.php');
    }
    if (!can($page)) {
        http_response_code(403);
        flash('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect('admin/dashboard.php');
    }
    return $e;
}
