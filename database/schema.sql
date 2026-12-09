-- Skema database Sistem Informasi SatuWATT (MySQL / MariaDB)
-- File ini dijalankan otomatis oleh install.php. Boleh juga di-import manual lewat HeidiSQL/phpMyAdmin.

CREATE TABLE IF NOT EXISTS employees (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  kode          VARCHAR(20)  NOT NULL UNIQUE,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  kontak        VARCHAR(100) NULL,
  peran         ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
  aktif         TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nama   VARCHAR(60) NOT NULL UNIQUE,
  ikon   VARCHAR(40) NOT NULL DEFAULT 'coffee',
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  kode        VARCHAR(20)  NOT NULL UNIQUE,
  category_id INT NOT NULL,
  nama        VARCHAR(120) NOT NULL,
  deskripsi   VARCHAR(500) NULL,
  harga       INT NOT NULL DEFAULT 0,
  harga_modal INT NOT NULL DEFAULT 0,   -- modal / HPP per porsi (untuk laporan profit)
  foto        VARCHAR(255) NULL,
  tersedia    TINYINT(1) NOT NULL DEFAULT 1,
  dihapus     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS option_groups (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nama   VARCHAR(60) NOT NULL,
  tipe   ENUM('single','multi') NOT NULL DEFAULT 'single',
  wajib  TINYINT(1) NOT NULL DEFAULT 0,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS options (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  group_id         INT NOT NULL,
  nama             VARCHAR(60) NOT NULL,
  harga_tambahan   INT NOT NULL DEFAULT 0,
  is_default       TINYINT(1) NOT NULL DEFAULT 0,
  urutan           INT NOT NULL DEFAULT 0,
  FOREIGN KEY (group_id) REFERENCES option_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_option_groups (
  product_id INT NOT NULL,
  group_id   INT NOT NULL,
  PRIMARY KEY (product_id, group_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (group_id)   REFERENCES option_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS members (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  telepon    VARCHAR(20)  NOT NULL UNIQUE,
  poin       INT NOT NULL DEFAULT 0,
  aktif      TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  nomor              VARCHAR(30) NOT NULL UNIQUE,
  jenis              ENUM('dine-in','take-away') NOT NULL,
  atas_nama          VARCHAR(80) NOT NULL,
  email              VARCHAR(120) NULL,
  member_id          INT NULL,
  member_status      ENUM('tanpa','terdaftar','baru') NOT NULL DEFAULT 'tanpa',
  metode             ENUM('tunai','qris') NOT NULL,
  total              INT NOT NULL,
  poin               INT NOT NULL DEFAULT 0,   -- poin member yang didapat dari pesanan ini (diberikan saat selesai)
  status             ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL DEFAULT 'menunggu_pembayaran',
  created_at         DATETIME NOT NULL,
  dibayar_at         DATETIME NULL,
  selesai_at         DATETIME NULL,
  dikonfirmasi_oleh  INT NULL,
  dihapus            TINYINT(1) NOT NULL DEFAULT 0,   -- 1 = disembunyikan dari tampilan kasir (data tetap ada untuk laporan)
  INDEX idx_status (status),
  INDEX idx_dibayar (dibayar_at),
  FOREIGN KEY (member_id) REFERENCES members(id),
  FOREIGN KEY (dikonfirmasi_oleh) REFERENCES employees(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  order_id     INT NOT NULL,
  product_id   INT NULL,
  nama_produk  VARCHAR(120) NOT NULL,
  opsi_text    VARCHAR(500) NULL,
  catatan      VARCHAR(255) NULL,
  harga_satuan INT NOT NULL,
  modal_satuan INT NOT NULL DEFAULT 0,
  qty          INT NOT NULL,
  subtotal     INT NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_status_log (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  order_id    INT NOT NULL,
  status      ENUM('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL,
  employee_id INT NULL,
  created_at  DATETIME NOT NULL,
  FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Penghitung nomor pesanan per tanggal. Hanya naik, tidak pernah turun,
-- sehingga nomor yang sudah ditampilkan ke customer tidak akan dipakai ulang.
CREATE TABLE IF NOT EXISTS order_counter (
  tanggal  CHAR(6) NOT NULL PRIMARY KEY,
  terakhir INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Biaya operasional (gaji, sewa, listrik, dll.) untuk menghitung laba bersih di menu Profit.
CREATE TABLE IF NOT EXISTS expenses (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  tanggal    DATE NOT NULL,
  kategori   VARCHAR(40) NOT NULL,
  nama       VARCHAR(120) NOT NULL,
  jumlah     INT NOT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_tanggal (tanggal),
  FOREIGN KEY (created_by) REFERENCES employees(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
