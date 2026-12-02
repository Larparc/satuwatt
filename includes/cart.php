<?php
/**
 * Keranjang Customer (disimpan di sesi PHP).
 * Harga SELALU dihitung ulang dari database (NFR-CUS-04: akurasi harga).
 */

function cart(): array
{
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = ['jenis' => null, 'items' => [], 'member' => null, 'checkout' => false];
    }
    return $_SESSION['cart'];
}

function cart_save(array $c): void
{
    $_SESSION['cart'] = $c;
}

function cart_reset(): void
{
    unset($_SESSION['cart']);
}

/** Kategori + produk (tidak termasuk yang dihapus) + grup variasi, siap ditampilkan di menu digital. */
function menu_data(): array
{
    $cats = q_all('SELECT * FROM categories ORDER BY urutan, nama');
    $prods = q_all(
        'SELECT p.*, c.ikon FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.dihapus = 0 ORDER BY p.nama'
    );
    $groups = q_all('SELECT * FROM option_groups ORDER BY urutan, id');
    $opts   = q_all('SELECT * FROM options ORDER BY urutan, id');
    $links  = q_all('SELECT * FROM product_option_groups');

    $optByGroup = [];
    foreach ($opts as $o) $optByGroup[$o['group_id']][] = [
        'id' => (int)$o['id'], 'nama' => $o['nama'], 'tambah' => (int)$o['harga_tambahan'], 'default' => (bool)$o['is_default'],
    ];
    $groupById = [];
    foreach ($groups as $g) $groupById[$g['id']] = [
        'id' => (int)$g['id'], 'nama' => $g['nama'], 'tipe' => $g['tipe'], 'wajib' => (bool)$g['wajib'],
        'opsi' => $optByGroup[$g['id']] ?? [],
    ];
    $prodGroups = [];
    foreach ($links as $l) if (isset($groupById[$l['group_id']])) $prodGroups[$l['product_id']][] = (int)$l['group_id'];
    // urutan grup mengikuti urutan global
    foreach ($prodGroups as &$ids) usort($ids, fn($a, $b) => array_search($a, array_keys($groupById)) <=> array_search($b, array_keys($groupById)));
    unset($ids);

    foreach ($prods as &$p) {
        $p['id'] = (int)$p['id'];
        $p['harga'] = (int)$p['harga'];
        $p['tersedia'] = (bool)$p['tersedia'];
        $p['group_ids'] = $prodGroups[$p['id']] ?? [];
        $p['foto_html'] = foto_produk($p, 'thumb');
    }
    unset($p);

    return ['categories' => $cats, 'products' => $prods, 'groups' => $groupById];
}

/**
 * Validasi + hitung 1 baris item dari input mentah.
 * Mengembalikan [item, error]. Item berisi nama, opsi teks, harga satuan, subtotal.
 */
function cart_build_item(int $productId, int $qty, array $optionIds, string $catatan): array
{
    $p = q_one('SELECT * FROM products WHERE id = ? AND dihapus = 0', [$productId]);
    if (!$p) return [null, 'Produk tidak ditemukan.'];
    if (!$p['tersedia']) return [null, $p['nama'] . ' sedang tidak tersedia.'];
    if ($qty < 1 || $qty > MAX_QTY_PER_ITEM) return [null, 'Jumlah harus antara 1 dan ' . MAX_QTY_PER_ITEM . '.'];

    $groups = q_all(
        'SELECT g.* FROM option_groups g JOIN product_option_groups pg ON pg.group_id = g.id
         WHERE pg.product_id = ? ORDER BY g.urutan, g.id', [$productId]
    );
    $optionIds = array_values(array_unique(array_map('intval', $optionIds)));
    $unit = (int)$p['harga'];
    $labels = [];
    $chosenFinal = [];

    foreach ($groups as $g) {
        $opts = q_all('SELECT * FROM options WHERE group_id = ?', [$g['id']]);
        $byId = array_column($opts, null, 'id');
        $picked = array_values(array_filter($optionIds, fn($id) => isset($byId[$id])));
        if ($g['tipe'] === 'single') {
            if (count($picked) > 1) return [null, 'Pilihan ' . $g['nama'] . ' hanya boleh satu.'];
            if (count($picked) === 0 && $g['wajib']) return [null, 'Silakan pilih ' . $g['nama'] . '.'];
        } elseif (count($picked) === 0 && $g['wajib']) {
            return [null, 'Silakan pilih ' . $g['nama'] . '.'];
        }
        $names = [];
        foreach ($picked as $id) {
            $unit += (int)$byId[$id]['harga_tambahan'];
            $names[] = $byId[$id]['nama'];
            $chosenFinal[] = $id;
        }
        if ($names) $labels[] = $g['nama'] . ': ' . implode(', ', $names);
    }
    // opsi yang tidak termasuk grup produk ini → ditolak
    $valid = q_all('SELECT o.id FROM options o JOIN product_option_groups pg ON pg.group_id = o.group_id WHERE pg.product_id = ?', [$productId]);
    $validIds = array_map('intval', array_column($valid, 'id'));
    foreach ($optionIds as $id) if (!in_array($id, $validIds, true)) return [null, 'Pilihan variasi tidak valid.'];

    $catatan = mb_substr(trim($catatan), 0, 200);
    return [[
        'product_id' => $productId,
        'nama'       => $p['nama'],
        'opsi_ids'   => $chosenFinal,
        'opsi_text'  => implode(' • ', $labels),
        'catatan'    => $catatan,
        'qty'        => $qty,
        'harga_satuan' => $unit,
        'subtotal'   => $unit * $qty,
        'tersedia'   => true,
    ], null];
}

/** Item keranjang yang sudah dihitung ulang dari database. */
function cart_items(): array
{
    $out = [];
    foreach (cart()['items'] as $uid => $it) {
        [$built, $err] = cart_build_item($it['product_id'], $it['qty'], $it['opsi_ids'], $it['catatan']);
        if ($built) {
            $built['uid'] = $uid;
            $built['foto'] = q_one('SELECT p.*, c.ikon FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$it['product_id']]);
        } else {
            // produk mungkin habis setelah masuk keranjang → tampilkan tapi tandai
            $p = q_one('SELECT p.*, c.ikon FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$it['product_id']]);
            $built = [
                'uid' => $uid, 'product_id' => $it['product_id'], 'nama' => $p['nama'] ?? 'Produk',
                'opsi_ids' => $it['opsi_ids'], 'opsi_text' => '', 'catatan' => $it['catatan'], 'qty' => $it['qty'],
                'harga_satuan' => 0, 'subtotal' => 0, 'tersedia' => false, 'error' => $err, 'foto' => $p,
            ];
        }
        $out[] = $built;
    }
    return $out;
}

function cart_summary(): array
{
    $items = cart_items();
    $count = 0; $total = 0;
    foreach ($items as $i) { $count += $i['qty']; $total += $i['subtotal']; }
    return ['count' => $count, 'total' => $total, 'items' => $items];
}

function cart_add(int $productId, int $qty, array $optionIds, string $catatan): ?string
{
    [$item, $err] = cart_build_item($productId, $qty, $optionIds, $catatan);
    if ($err) return $err;
    $c = cart();
    // gabungkan jika produk + variasi + catatan sama persis
    sort($item['opsi_ids']);
    foreach ($c['items'] as $uid => &$ex) {
        $a = $ex['opsi_ids']; sort($a);
        if ($ex['product_id'] === $productId && $a === $item['opsi_ids'] && $ex['catatan'] === $item['catatan']) {
            $ex['qty'] = min(MAX_QTY_PER_ITEM, $ex['qty'] + $qty);
            cart_save($c);
            return null;
        }
    }
    unset($ex);
    $c['items'][bin2hex(random_bytes(4))] = [
        'product_id' => $productId, 'qty' => $qty, 'opsi_ids' => $item['opsi_ids'], 'catatan' => $item['catatan'],
    ];
    cart_save($c);
    return null;
}
