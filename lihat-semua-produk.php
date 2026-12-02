<?php
/**
 * LIHAT SEMUA PRODUK - Debugging Tool
 * Buka: http://localhost/satuwatt/lihat-semua-produk.php
 */

require_once __DIR__ . '/includes/bootstrap.php';

// Header
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Lihat Semua Produk</title>";
echo "<style>
body{font-family:sans-serif;padding:2rem;background:#f5f5f5;margin:0}
.container{max-width:1400px;margin:0 auto}
h1{color:#333;border-bottom:3px solid #667eea;padding-bottom:1rem}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin:1.5rem 0}
.stat{background:white;padding:1.5rem;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);border-left:4px solid #667eea}
.stat-value{font-size:2.5rem;font-weight:bold;color:#667eea}
.stat-label{color:#666;margin-top:0.5rem}
table{width:100%;border-collapse:collapse;background:white;box-shadow:0 2px 4px rgba(0,0,0,0.1);margin-top:1.5rem}
th{background:#667eea;color:white;padding:1rem;text-align:left;font-weight:600}
td{padding:0.75rem;border-bottom:1px solid #e2e8f0}
tr:hover{background:#f7fafc}
.badge{padding:0.25rem 0.75rem;border-radius:12px;font-size:0.85rem;font-weight:600}
.badge-ok{background:#c6f6d5;color:#22543d}
.badge-off{background:#fed7d7;color:#742a2a}
.badge-deleted{background:#e2e8f0;color:#4a5568}
.filter{background:white;padding:1.5rem;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);margin-bottom:1.5rem}
.filter label{margin-right:1rem;font-weight:600}
.filter select,.filter input{padding:0.5rem;border:1px solid #cbd5e0;border-radius:4px;margin-right:1rem}
.btn{padding:0.5rem 1.5rem;background:#667eea;color:white;border:none;border-radius:4px;cursor:pointer;text-decoration:none;display:inline-block}
.btn:hover{background:#5568d3}
</style></head><body>";

echo "<div class='container'>";
echo "<h1>📦 Lihat Semua Produk - Database satuwatt</h1>";

// Get filters
$filter_status = $_GET['status'] ?? 'aktif';
$filter_kategori = (int)($_GET['kategori'] ?? 0);
$search = $_GET['q'] ?? '';

// Statistik
$total_all = (int)q_val('SELECT COUNT(*) FROM products');
$total_aktif = (int)q_val('SELECT COUNT(*) FROM products WHERE dihapus = 0');
$total_dihapus = (int)q_val('SELECT COUNT(*) FROM products WHERE dihapus = 1');
$total_tersedia = (int)q_val('SELECT COUNT(*) FROM products WHERE dihapus = 0 AND tersedia = 1');
$total_habis = (int)q_val('SELECT COUNT(*) FROM products WHERE dihapus = 0 AND tersedia = 0');

echo "<div class='stats'>";
echo "<div class='stat'><div class='stat-value'>$total_all</div><div class='stat-label'>Total Semua Produk</div></div>";
echo "<div class='stat'><div class='stat-value'>$total_aktif</div><div class='stat-label'>Produk Aktif (Tampil di Menu)</div></div>";
echo "<div class='stat'><div class='stat-value'>$total_dihapus</div><div class='stat-label'>Produk Diarsipkan</div></div>";
echo "<div class='stat'><div class='stat-value'>$total_tersedia</div><div class='stat-label'>Tersedia</div></div>";
echo "<div class='stat'><div class='stat-value'>$total_habis</div><div class='stat-label'>Habis</div></div>";
echo "</div>";

// Filter
$categories = q_all('SELECT * FROM categories ORDER BY urutan');

echo "<form method='get' class='filter'>";
echo "<label>Status:</label>";
echo "<select name='status'>";
echo "<option value='aktif' " . ($filter_status === 'aktif' ? 'selected' : '') . ">Aktif (dihapus=0)</option>";
echo "<option value='dihapus' " . ($filter_status === 'dihapus' ? 'selected' : '') . ">Diarsipkan (dihapus=1)</option>";
echo "<option value='semua' " . ($filter_status === 'semua' ? 'selected' : '') . ">Semua</option>";
echo "</select>";

echo "<label>Kategori:</label>";
echo "<select name='kategori'>";
echo "<option value='0'>Semua Kategori</option>";
foreach ($categories as $cat) {
    $selected = $filter_kategori === (int)$cat['id'] ? 'selected' : '';
    echo "<option value='{$cat['id']}' $selected>" . htmlspecialchars($cat['nama']) . "</option>";
}
echo "</select>";

echo "<label>Cari:</label>";
echo "<input type='text' name='q' placeholder='Nama produk...' value='" . htmlspecialchars($search) . "'>";
echo "<button type='submit' class='btn'>Filter</button>";
echo " <a href='lihat-semua-produk.php' class='btn'>Reset</a>";
echo "</form>";

// Build query
$where = '1=1';
$params = [];

if ($filter_status === 'aktif') {
    $where .= ' AND p.dihapus = 0';
} elseif ($filter_status === 'dihapus') {
    $where .= ' AND p.dihapus = 1';
}

if ($filter_kategori > 0) {
    $where .= ' AND p.category_id = ?';
    $params[] = $filter_kategori;
}

if ($search !== '') {
    $where .= ' AND (p.nama LIKE ? OR p.kode LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get products
$products = q_all("
    SELECT p.*, c.nama as kategori_nama 
    FROM products p 
    JOIN categories c ON c.id = p.category_id 
    WHERE $where 
    ORDER BY p.id DESC
", $params);

echo "<div style='background:white;padding:1rem;border-radius:8px;margin-bottom:1rem'>";
echo "<strong>Menampilkan:</strong> " . count($products) . " produk";
echo "</div>";

// Table
if (empty($products)) {
    echo "<div style='background:white;padding:3rem;text-align:center;border-radius:8px'>Tidak ada produk.</div>";
} else {
    echo "<table>";
    echo "<thead><tr>";
    echo "<th>ID</th>";
    echo "<th>Kode</th>";
    echo "<th>Nama Produk</th>";
    echo "<th>Kategori</th>";
    echo "<th>Harga</th>";
    echo "<th>Status</th>";
    echo "<th>Dihapus</th>";
    echo "<th>Created</th>";
    echo "</tr></thead>";
    echo "<tbody>";
    
    foreach ($products as $p) {
        echo "<tr>";
        echo "<td><strong>{$p['id']}</strong></td>";
        echo "<td><code>" . htmlspecialchars($p['kode']) . "</code></td>";
        echo "<td>" . htmlspecialchars($p['nama']) . "</td>";
        echo "<td>" . htmlspecialchars($p['kategori_nama']) . "</td>";
        echo "<td>Rp " . number_format($p['harga'], 0, ',', '.') . "</td>";
        
        if ($p['tersedia']) {
            echo "<td><span class='badge badge-ok'>Tersedia</span></td>";
        } else {
            echo "<td><span class='badge badge-off'>Habis</span></td>";
        }
        
        if ($p['dihapus']) {
            echo "<td><span class='badge badge-deleted'>Diarsipkan</span></td>";
        } else {
            echo "<td><span class='badge badge-ok'>Aktif</span></td>";
        }
        
        echo "<td>" . date('d M Y H:i', strtotime($p['created_at'])) . "</td>";
        echo "</tr>";
    }
    
    echo "</tbody></table>";
}

echo "<div style='margin-top:2rem;padding:1.5rem;background:#d1ecf1;border-left:4px solid #17a2b8;border-radius:8px'>";
echo "<h3 style='margin:0 0 1rem 0'>💡 Penjelasan:</h3>";
echo "<ul style='margin:0;padding-left:1.5rem'>";
echo "<li><strong>Total Semua Produk ($total_all)</strong> - Semua data di tabel products</li>";
echo "<li><strong>Produk Aktif ($total_aktif)</strong> - Yang tampil di halaman admin menu.php (dihapus=0)</li>";
echo "<li><strong>Diarsipkan ($total_dihapus)</strong> - Produk yang sudah dihapus tapi masih di database (dihapus=1)</li>";
echo "<li><strong>Tersedia ($total_tersedia)</strong> - Bisa dipesan customer</li>";
echo "<li><strong>Habis ($total_habis)</strong> - Tidak bisa dipesan (tersedia=0)</li>";
echo "</ul>";
echo "</div>";

echo "<div style='margin-top:1rem;text-align:center;color:#666'>";
echo "<a href='admin/menu.php' class='btn'>← Kembali ke Admin Menu</a>";
echo "</div>";

echo "</div>";
echo "</body></html>";
?>
