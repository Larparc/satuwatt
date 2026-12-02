<?php
/**
 * DATABASE HELPER FUNCTIONS
 * 
 * File ini berisi fungsi-fungsi tambahan untuk mempermudah operasi database
 * yang sering digunakan di project SatuWATT.
 * 
 * File ini di-include otomatis via bootstrap.php
 */

/**
 * Insert data ke tabel dan return ID yang baru dibuat
 * 
 * @param string $table Nama tabel
 * @param array $data Array associative ['kolom' => 'value']
 * @return int ID yang baru dibuat
 * 
 * @example
 * $id = db_insert('categories', [
 *     'nama' => 'Minuman Dingin',
 *     'ikon' => 'cup-soda',
 *     'urutan' => 1
 * ]);
 */
function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $vals = array_values($data);
    $placeholders = implode(',', array_fill(0, count($cols), '?'));
    
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $table,
        implode(',', $cols),
        $placeholders
    );
    
    q($sql, $vals);
    return (int)db()->lastInsertId();
}

/**
 * Update data di tabel
 * 
 * @param string $table Nama tabel
 * @param array $data Array associative ['kolom' => 'value'] untuk di-update
 * @param array $where Array associative ['kolom' => 'value'] untuk kondisi WHERE
 * @return int Jumlah baris yang ter-update
 * 
 * @example
 * $affected = db_update('products', 
 *     ['harga' => 30000, 'tersedia' => 1],
 *     ['id' => 5]
 * );
 */
function db_update(string $table, array $data, array $where): int
{
    $sets = [];
    foreach (array_keys($data) as $col) {
        $sets[] = "$col = ?";
    }
    
    $wheres = [];
    foreach (array_keys($where) as $col) {
        $wheres[] = "$col = ?";
    }
    
    $sql = sprintf(
        'UPDATE %s SET %s WHERE %s',
        $table,
        implode(', ', $sets),
        implode(' AND ', $wheres)
    );
    
    $params = array_merge(array_values($data), array_values($where));
    $stmt = q($sql, $params);
    
    return $stmt->rowCount();
}

/**
 * Delete data dari tabel
 * 
 * @param string $table Nama tabel
 * @param array $where Array associative ['kolom' => 'value'] untuk kondisi WHERE
 * @return int Jumlah baris yang terhapus
 * 
 * @example
 * $deleted = db_delete('products', ['id' => 5]);
 * $deleted = db_delete('orders', ['status' => 'selesai']);
 */
function db_delete(string $table, array $where): int
{
    $wheres = [];
    foreach (array_keys($where) as $col) {
        $wheres[] = "$col = ?";
    }
    
    $sql = sprintf(
        'DELETE FROM %s WHERE %s',
        $table,
        implode(' AND ', $wheres)
    );
    
    $stmt = q($sql, array_values($where));
    return $stmt->rowCount();
}

/**
 * Cek apakah data exists di tabel
 * 
 * @param string $table Nama tabel
 * @param array $where Array associative ['kolom' => 'value']
 * @return bool True jika ada, false jika tidak ada
 * 
 * @example
 * if (db_exists('members', ['telepon' => '081234567890'])) {
 *     echo "Member sudah terdaftar";
 * }
 */
function db_exists(string $table, array $where): bool
{
    $wheres = [];
    foreach (array_keys($where) as $col) {
        $wheres[] = "$col = ?";
    }
    
    $sql = sprintf(
        'SELECT COUNT(*) FROM %s WHERE %s',
        $table,
        implode(' AND ', $wheres)
    );
    
    return (int)q_val($sql, array_values($where)) > 0;
}

/**
 * Get satu row by ID
 * 
 * @param string $table Nama tabel
 * @param int $id ID yang dicari
 * @return array|null Data row atau null jika tidak ditemukan
 * 
 * @example
 * $product = db_find('products', 1);
 * if ($product) {
 *     echo $product['nama'];
 * }
 */
function db_find(string $table, int $id): ?array
{
    return q_one("SELECT * FROM $table WHERE id = ?", [$id]);
}

/**
 * Escape string untuk LIKE query (mencegah wildcard injection)
 * 
 * @param string $str String yang akan di-escape
 * @return string String yang sudah di-escape
 * 
 * @example
 * $search = db_escape_like($_GET['q']);
 * $results = q_all("SELECT * FROM products WHERE nama LIKE ?", ["%$search%"]);
 */
function db_escape_like(string $str): string
{
    return str_replace(['%', '_'], ['\\%', '\\_'], $str);
}

/**
 * Build WHERE clause dari array conditions
 * Mendukung operator: =, !=, >, <, >=, <=, LIKE, IN
 * 
 * @param array $conditions Array conditions
 * @return array ['sql' => 'WHERE ...', 'params' => [...]]
 * 
 * @example
 * $where = db_where([
 *     ['category_id', '=', 1],
 *     ['harga', '>', 20000],
 *     ['nama', 'LIKE', '%kopi%'],
 *     ['id', 'IN', [1, 2, 3]]
 * ]);
 * $products = q_all("SELECT * FROM products " . $where['sql'], $where['params']);
 */
function db_where(array $conditions): array
{
    if (empty($conditions)) {
        return ['sql' => '', 'params' => []];
    }
    
    $wheres = [];
    $params = [];
    
    foreach ($conditions as $cond) {
        if (count($cond) !== 3) continue;
        
        [$col, $op, $val] = $cond;
        $op = strtoupper($op);
        
        if ($op === 'IN') {
            if (!is_array($val) || empty($val)) continue;
            $placeholders = implode(',', array_fill(0, count($val), '?'));
            $wheres[] = "$col IN ($placeholders)";
            $params = array_merge($params, $val);
        } else {
            $wheres[] = "$col $op ?";
            $params[] = $val;
        }
    }
    
    $sql = empty($wheres) ? '' : 'WHERE ' . implode(' AND ', $wheres);
    return ['sql' => $sql, 'params' => $params];
}

/**
 * Paginate query results
 * 
 * @param string $sql Base SQL query (tanpa LIMIT)
 * @param array $params Parameter untuk query
 * @param int $page Nomor halaman (mulai dari 1)
 * @param int $perPage Jumlah item per halaman
 * @return array ['data' => [...], 'total' => 100, 'page' => 1, 'pages' => 10]
 * 
 * @example
 * $result = db_paginate(
 *     'SELECT * FROM products WHERE tersedia = ?', 
 *     [1], 
 *     $page = 1, 
 *     $perPage = 10
 * );
 * foreach ($result['data'] as $product) { ... }
 * echo "Halaman {$result['page']} dari {$result['pages']}";
 */
function db_paginate(string $sql, array $params = [], int $page = 1, int $perPage = 20): array
{
    // Hitung total rows
    $countSql = preg_replace('/SELECT .+ FROM/i', 'SELECT COUNT(*) FROM', $sql, 1);
    $total = (int)q_val($countSql, $params);
    
    // Hitung total pages
    $pages = max(1, (int)ceil($total / $perPage));
    
    // Validasi page number
    $page = max(1, min($page, $pages));
    
    // Calculate offset
    $offset = ($page - 1) * $perPage;
    
    // Get data dengan LIMIT
    $dataSql = "$sql LIMIT $perPage OFFSET $offset";
    $data = q_all($dataSql, $params);
    
    return [
        'data' => $data,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'perPage' => $perPage,
        'from' => $offset + 1,
        'to' => min($offset + $perPage, $total),
    ];
}

/**
 * Get column values as simple array
 * 
 * @param string $sql SQL query
 * @param array $params Parameters
 * @param int $column Column index (default 0)
 * @return array Array of values
 * 
 * @example
 * $ids = db_column('SELECT id FROM products WHERE tersedia = 1');
 * // Result: [1, 2, 3, 4, 5]
 */
function db_column(string $sql, array $params = [], int $column = 0): array
{
    $stmt = q($sql, $params);
    return $stmt->fetchAll(PDO::FETCH_COLUMN, $column);
}

/**
 * Get key-value pairs (untuk dropdown, select option, dll)
 * 
 * @param string $sql SQL query (harus select 2 kolom: key, value)
 * @param array $params Parameters
 * @return array Associative array
 * 
 * @example
 * $categories = db_pairs('SELECT id, nama FROM categories ORDER BY urutan');
 * // Result: [1 => 'Kopi', 2 => 'Minuman', 3 => 'Makanan']
 * 
 * // Untuk dropdown:
 * foreach ($categories as $id => $nama) {
 *     echo "<option value='$id'>$nama</option>";
 * }
 */
function db_pairs(string $sql, array $params = []): array
{
    $stmt = q($sql, $params);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Transaction helper - jalankan callback dalam transaction
 * 
 * @param callable $callback Function yang akan dijalankan
 * @return mixed Return value dari callback
 * @throws Exception Jika terjadi error (otomatis rollback)
 * 
 * @example
 * $result = db_transaction(function() {
 *     $cat_id = db_insert('categories', ['nama' => 'Test']);
 *     $prod_id = db_insert('products', ['category_id' => $cat_id, 'nama' => 'Test Product']);
 *     return $prod_id;
 * });
 */
function db_transaction(callable $callback)
{
    try {
        db()->beginTransaction();
        $result = $callback();
        db()->commit();
        return $result;
    } catch (Exception $e) {
        db()->rollBack();
        throw $e;
    }
}

/**
 * Bulk insert - insert banyak rows sekaligus (lebih efisien)
 * 
 * @param string $table Nama tabel
 * @param array $rows Array of arrays
 * @return int Jumlah rows yang di-insert
 * 
 * @example
 * db_bulk_insert('products', [
 *     ['nama' => 'Kopi A', 'harga' => 25000],
 *     ['nama' => 'Kopi B', 'harga' => 30000],
 *     ['nama' => 'Kopi C', 'harga' => 35000],
 * ]);
 */
function db_bulk_insert(string $table, array $rows): int
{
    if (empty($rows)) return 0;
    
    return db_transaction(function() use ($table, $rows) {
        $count = 0;
        foreach ($rows as $row) {
            db_insert($table, $row);
            $count++;
        }
        return $count;
    });
}

/**
 * Debug query - tampilkan SQL dengan parameters (untuk debugging)
 * 
 * @param string $sql SQL query
 * @param array $params Parameters
 * @return string SQL dengan parameters ter-replace
 * 
 * @example
 * echo db_debug('SELECT * FROM products WHERE id = ?', [5]);
 * // Output: SELECT * FROM products WHERE id = 5
 */
function db_debug(string $sql, array $params = []): string
{
    $sql = str_replace('?', "'%s'", $sql);
    return vsprintf($sql, $params);
}
