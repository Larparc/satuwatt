<?php
/**
 * Data awal / contoh. Dipanggil oleh install.php.
 * Semua data di sini hanya CONTOH — edit lewat panel Karyawan (menu, karyawan) atau ubah file ini lalu pasang ulang.
 */

function seed_all(): void
{
    $now = date('Y-m-d H:i:s');

    // ---------- Karyawan (password hanya contoh, ganti setelah login) ----------
    $emps = [
        ['KAR-001', 'Admin Cafe',  'admin', 'admin123', 'admin@satuwatt.local', 'admin'],
        ['KAR-002', 'Kasir Satu',  'kasir', 'kasir123', '0812-0000-0001',       'kasir'],
    ];
    foreach ($emps as [$kode, $nama, $user, $pass, $kontak, $peran]) {
        q('INSERT INTO employees (kode,nama,username,password_hash,kontak,peran,aktif,created_at) VALUES (?,?,?,?,?,?,1,?)',
          [$kode, $nama, $user, password_hash($pass, PASSWORD_DEFAULT), $kontak, $peran, $now]);
    }

    // ---------- Kategori (sesuai dokumen FR-CUS-02) ----------
    $cats = ['Coffee' => 'coffee', 'Non-Coffee' => 'cup-soda', 'Milk Tea' => 'milk', 'Thai Tea' => 'cup-soda',
             'Food Snack' => 'cookie', 'Liberica' => 'coffee', 'Black Sugar Boba' => 'sparkles', 'Makanan Berat' => 'utensils'];
    $catId = []; $i = 0;
    foreach ($cats as $nama => $ikon) {
        q('INSERT INTO categories (nama, ikon, urutan) VALUES (?,?,?)', [$nama, $ikon, ++$i]);
        $catId[$nama] = (int)db()->lastInsertId();
    }

    // ---------- Grup variasi ----------
    // [nama, tipe, wajib, [[opsi, tambahan, default], ...]]
    $groups = [
        'ukuran'  => ['Ukuran', 'single', 1, [['Regular', 0, 1], ['Large', 5000, 0]]],
        'manis'   => ['Tingkat Kemanisan', 'single', 1, [['Normal', 0, 1], ['Less Sugar', 0, 0], ['No Sugar', 0, 0]]],
        'es'      => ['Pilihan Es', 'single', 1, [['Normal Ice', 0, 1], ['Less Ice', 0, 0], ['Tanpa Es', 0, 0], ['Panas', 0, 0]]],
        'topping' => ['Topping', 'multi', 0, [['Boba', 5000, 0], ['Cheese Foam', 6000, 0], ['Whipped Cream', 4000, 0], ['Extra Shot', 5000, 0], ['Jelly', 4000, 0]]],
        'popping' => ['Popping', 'multi', 0, [['Popping Strawberry', 4000, 0], ['Popping Mango', 4000, 0], ['Popping Blueberry', 4000, 0]]],
        'pedas'   => ['Level Pedas', 'single', 1, [['Tidak Pedas', 0, 1], ['Sedang', 0, 0], ['Pedas', 0, 0]]],
        'tambah'  => ['Tambahan', 'multi', 0, [['Telur', 4000, 0], ['Nasi Putih', 5000, 0], ['Sambal Ekstra', 2000, 0]]],
    ];
    $gid = []; $gi = 0;
    foreach ($groups as $key => [$nama, $tipe, $wajib, $opsi]) {
        q('INSERT INTO option_groups (nama,tipe,wajib,urutan) VALUES (?,?,?,?)', [$nama, $tipe, $wajib, ++$gi]);
        $gid[$key] = (int)db()->lastInsertId();
        foreach ($opsi as $oi => [$on, $oh, $od]) {
            q('INSERT INTO options (group_id,nama,harga_tambahan,is_default,urutan) VALUES (?,?,?,?,?)', [$gid[$key], $on, $oh, $od, $oi + 1]);
        }
    }

    // ---------- Produk contoh: kategori => [[nama, harga, deskripsi, tersedia], ...] ----------
    $minuman  = ['ukuran', 'manis', 'es', 'topping'];
    $minumanP = ['ukuran', 'manis', 'es', 'topping', 'popping'];
    $menu = [
        'Coffee' => [$minuman, [
            ['Kopi Susu SatuWATT', 18000, 'Espresso, susu segar, dan gula aren khas SatuWATT.', 1],
            ['Americano', 15000, 'Espresso double shot dengan air, segar dan tegas.', 1],
            ['Cappuccino', 20000, 'Espresso, susu steamed, dan foam tebal.', 1],
            ['Caffe Latte', 21000, 'Espresso dengan susu steamed yang lembut.', 1],
            ['Aren Latte', 22000, 'Latte dengan gula aren, manis legit.', 1],
            ['Mochaccino', 23000, 'Perpaduan espresso, cokelat, dan susu.', 1],
        ]],
        'Non-Coffee' => [$minumanP, [
            ['Chocolate', 20000, 'Cokelat pekat dengan susu, cocok untuk semua usia.', 1],
            ['Matcha Latte', 22000, 'Matcha Jepang dengan susu.', 0],
            ['Red Velvet', 21000, 'Minuman red velvet creamy dengan topping krim.', 1],
            ['Taro Latte', 20000, 'Taro ungu yang manis dan creamy.', 1],
            ['Strawberry Yakult', 20000, 'Segar, asam manis stroberi dan yakult.', 1],
        ]],
        'Milk Tea' => [$minumanP, [
            ['Milk Tea Original', 17000, 'Teh hitam dengan susu, klasik.', 1],
            ['Brown Sugar Milk Tea', 19000, 'Milk tea dengan sirup brown sugar.', 1],
            ['Hokkaido Milk Tea', 20000, 'Milk tea gaya Hokkaido, creamy.', 1],
            ['Oolong Milk Tea', 20000, 'Teh oolong harum dengan susu.', 1],
        ]],
        'Thai Tea' => [$minumanP, [
            ['Thai Tea Original', 16000, 'Thai tea manis khas dengan susu.', 1],
            ['Thai Green Tea', 17000, 'Teh hijau Thailand yang segar.', 1],
            ['Thai Tea Milk', 18000, 'Thai tea dengan susu lebih creamy.', 1],
        ]],
        'Food Snack' => [[], [
            ['French Fries', 15000, 'Kentang goreng renyah dengan saus.', 1],
            ['Roti Bakar Cokelat Keju', 16000, 'Roti bakar tebal, cokelat dan keju leleh.', 1],
            ['Pisang Goreng Keju', 14000, 'Pisang goreng krispi dengan taburan keju.', 1],
            ['Dimsum Ayam (4 pcs)', 18000, 'Dimsum ayam kukus dengan saus sambal.', 1],
            ['Croissant Butter', 18000, 'Croissant berlapis dengan aroma butter.', 1],
        ]],
        'Liberica' => [$minuman, [
            ['Liberica Tubruk', 15000, 'Kopi Liberica khas Kalimantan Barat, aroma kuat.', 1],
            ['Liberica Susu', 19000, 'Liberica dengan susu, rasa nangka dan floral.', 1],
            ['Liberica Aren', 20000, 'Liberica dengan gula aren.', 1],
            ['V60 Liberica', 22000, 'Seduh manual V60, bersih dan aromatik.', 1],
        ]],
        'Black Sugar Boba' => [$minuman, [
            ['Black Sugar Boba Milk', 22000, 'Susu segar, boba, dan sirup black sugar.', 1],
            ['Black Sugar Boba Coffee', 24000, 'Kopi susu dengan boba black sugar.', 1],
            ['Black Sugar Boba Tea', 21000, 'Teh susu dengan boba black sugar.', 1],
            ['Black Sugar Boba Matcha', 25000, 'Matcha latte dengan boba black sugar.', 1],
        ]],
        'Makanan Berat' => [['pedas', 'tambah'], [
            ['Nasi Goreng Spesial', 25000, 'Nasi goreng dengan telur, ayam, dan acar.', 1],
            ['Mie Goreng', 22000, 'Mie goreng bumbu khas dengan telur dan sayur.', 1],
            ['Ayam Geprek', 24000, 'Ayam crispy geprek sambal bawang dengan nasi.', 1],
            ['Chicken Katsu Rice', 27000, 'Ayam katsu renyah dengan saus dan nasi.', 1],
            ['Nasi Ayam Teriyaki', 26000, 'Ayam teriyaki dengan nasi dan sayuran.', 1],
            ['Spaghetti Bolognese', 28000, 'Spaghetti saus daging bolognese.', 1],
        ]],
    ];
    $n = 0;
    foreach ($menu as $catNama => [$gkeys, $list]) {
        foreach ($list as [$nama, $harga, $desc, $ada]) {
            q('INSERT INTO products (kode,category_id,nama,deskripsi,harga,harga_modal,foto,tersedia,dihapus,created_at) VALUES (?,?,?,?,?,?,NULL,?,0,?)',
              [sprintf('PRD-%03d', ++$n), $catId[$catNama], $nama, $desc, $harga, (int)(round($harga * 0.6 / 500) * 500), $ada, $now]);
            $pid = (int)db()->lastInsertId();
            foreach ($gkeys as $gk) q('INSERT INTO product_option_groups (product_id, group_id) VALUES (?,?)', [$pid, $gid[$gk]]);
        }
    }

    // ---------- Member contoh ----------
    q('INSERT INTO members (nama, telepon, created_at) VALUES (?,?,?)', ['Budi Santoso', '081234567890', $now]);
    q('INSERT INTO members (nama, telepon, created_at) VALUES (?,?,?)', ['Siti Aminah', '085712345678', $now]);

    if (SEED_DEMO_ORDERS) seed_demo_orders();
}

/** Pesanan contoh 30 hari ke belakang, hanya supaya Laporan Penjualan terisi saat demo. */
function seed_demo_orders(): void
{
    mt_srand(255);
    $prods = q_all('SELECT * FROM products WHERE tersedia = 1');
    $members = q_all('SELECT id FROM members');
    $names = ['Rina', 'Andi', 'Dewi', 'Fajar', 'Putri', 'Eko', 'Maya', 'Rizky', 'Sari', 'Dimas', 'Nadia', 'Hendra'];
    $kasir = (int)q_val('SELECT id FROM employees WHERE username = "kasir"');

    for ($d = 30; $d >= 1; $d--) {
        $perDay = mt_rand(2, 6);
        $counter = 0;
        for ($k = 0; $k < $perDay; $k++) {
            $ts = strtotime("-$d days " . sprintf('%02d:%02d:00', mt_rand(8, 21), mt_rand(0, 59)));
            $created = date('Y-m-d H:i:s', $ts);
            $paid = date('Y-m-d H:i:s', $ts + 120);
            $done = date('Y-m-d H:i:s', $ts + 600);
            $nomor = ORDER_PREFIX . '-' . date('ymd', $ts) . '-' . str_pad((string)++$counter, 3, '0', STR_PAD_LEFT);
            $memberId = mt_rand(0, 2) === 0 ? $members[array_rand($members)]['id'] : null;
            q('INSERT INTO orders (nomor,jenis,atas_nama,member_id,member_status,metode,total,status,created_at,dibayar_at,selesai_at,dikonfirmasi_oleh)
               VALUES (?,?,?,?,?,?,0,"selesai",?,?,?,?)',
              [$nomor, mt_rand(0, 1) ? 'dine-in' : 'take-away', $names[array_rand($names)], $memberId, $memberId ? 'terdaftar' : 'tanpa',
               mt_rand(0, 2) ? 'qris' : 'tunai', $created, $paid, $done, $kasir]);
            $oid = (int)db()->lastInsertId();
            $total = 0;
            foreach ((array)array_rand($prods, mt_rand(1, 3)) as $pi) {
                $p = $prods[$pi]; $qty = mt_rand(1, 2); $sub = $p['harga'] * $qty; $total += $sub;
                q('INSERT INTO order_items (order_id,product_id,nama_produk,harga_satuan,modal_satuan,qty,subtotal) VALUES (?,?,?,?,?,?,?)', [$oid, $p['id'], $p['nama'], $p['harga'], (int)(round($p['harga'] * 0.6 / 500) * 500), $qty, $sub]);
            }
            q('UPDATE orders SET total = ? WHERE id = ?', [$total, $oid]);
            foreach ([['menunggu_pembayaran', $created, null], ['diproses', $paid, $kasir], ['selesai', $done, $kasir]] as [$s, $t, $e]) {
                q('INSERT INTO order_status_log (order_id,status,employee_id,created_at) VALUES (?,?,?,?)', [$oid, $s, $e, $t]);
            }
        }
    }
    member_hitung_ulang_poin();   // poin member dari pesanan contoh
}
