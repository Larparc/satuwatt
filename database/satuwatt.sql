-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 13, 2026 at 09:36 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `satuwatt`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int NOT NULL,
  `nama` varchar(60) NOT NULL,
  `ikon` varchar(40) NOT NULL DEFAULT 'coffee',
  `urutan` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `nama`, `ikon`, `urutan`) VALUES
(1, 'Coffee', 'coffee', 1),
(2, 'Non-Coffee', 'cup-soda', 2),
(3, 'Milk Tea', 'milk', 3),
(4, 'Thai Tea', 'cup-soda', 4),
(5, 'Food Snack', 'cookie', 5),
(6, 'Liberica', 'coffee', 6),
(7, 'Black Sugar Boba', 'sparkles', 7),
(8, 'Makanan Berat', 'utensils', 8),
(11, 'dessert', 'cup-soda', 9);

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `kontak` varchar(100) DEFAULT NULL,
  `peran` enum('admin','kasir') NOT NULL DEFAULT 'kasir',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `kode`, `nama`, `username`, `password_hash`, `kontak`, `peran`, `aktif`, `created_at`) VALUES
(1, 'KAR-001', 'Admin Cafe', 'admin', '$2y$12$SIEFfh6aoZ3yiFQthWbKTefZWv7CK9mKHh5ngkMoe48e1GjRt5yJG', 'admin@satuwatt.local', 'admin', 1, '2026-11-30 15:34:56'),
(2, 'KAR-002', 'Kasir Satu', 'kasir', '$2y$12$eQYqSNVt04ior9gRsLGNSOx7ATmyA50pv8NFkrJguie/XaCPYKzDW', '0812-0000-0001', 'kasir', 1, '2026-11-30 15:34:56'),
(3, 'KAR-003', 'rusdi', 'rusdi', '$2y$10$a5e.a7KR8cHBkcN6quQV9uCegzslQFvcCz8T8Nw2a98f.xuTb.eJ.', '0812345678', 'kasir', 0, '2026-12-09 11:37:46');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int NOT NULL,
  `tanggal` date NOT NULL,
  `kategori` varchar(40) NOT NULL,
  `nama` varchar(120) NOT NULL,
  `jumlah` int NOT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `telepon` varchar(20) NOT NULL,
  `created_at` datetime NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `poin` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `nama`, `telepon`, `created_at`, `aktif`, `poin`) VALUES
(1, 'Budi Santoso', '081234567890', '2026-11-30 15:34:56', 1, 36),
(2, 'Siti Aminah', '085712345678', '2026-11-30 15:34:56', 1, 98),
(3, 'susan', '0812987654', '2026-12-03 13:34:40', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `options`
--

CREATE TABLE `options` (
  `id` int NOT NULL,
  `group_id` int NOT NULL,
  `nama` varchar(60) NOT NULL,
  `harga_tambahan` int NOT NULL DEFAULT '0',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `urutan` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `options`
--

INSERT INTO `options` (`id`, `group_id`, `nama`, `harga_tambahan`, `is_default`, `urutan`) VALUES
(1, 1, 'Regular', 0, 1, 1),
(2, 1, 'Large', 5000, 0, 2),
(3, 2, 'Normal', 0, 1, 1),
(4, 2, 'Less Sugar', 0, 0, 2),
(5, 2, 'No Sugar', 0, 0, 3),
(6, 3, 'Normal Ice', 0, 1, 1),
(7, 3, 'Less Ice', 0, 0, 2),
(8, 3, 'Tanpa Es', 0, 0, 3),
(9, 3, 'Panas', 0, 0, 4),
(10, 4, 'Boba', 5000, 0, 1),
(11, 4, 'Cheese Foam', 6000, 0, 2),
(12, 4, 'Whipped Cream', 4000, 0, 3),
(13, 4, 'Extra Shot', 5000, 0, 4),
(14, 4, 'Jelly', 4000, 0, 5),
(15, 5, 'Popping Strawberry', 4000, 0, 1),
(16, 5, 'Popping Mango', 4000, 0, 2),
(17, 5, 'Popping Blueberry', 4000, 0, 3),
(18, 6, 'Tidak Pedas', 0, 1, 1),
(19, 6, 'Sedang', 0, 0, 2),
(20, 6, 'Pedas', 0, 0, 3),
(21, 7, 'Telur', 4000, 0, 1),
(22, 7, 'Nasi Putih', 5000, 0, 2),
(23, 7, 'Sambal Ekstra', 2000, 0, 3);

-- --------------------------------------------------------

--
-- Table structure for table `option_groups`
--

CREATE TABLE `option_groups` (
  `id` int NOT NULL,
  `nama` varchar(60) NOT NULL,
  `tipe` enum('single','multi') NOT NULL DEFAULT 'single',
  `wajib` tinyint(1) NOT NULL DEFAULT '0',
  `urutan` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `option_groups`
--

INSERT INTO `option_groups` (`id`, `nama`, `tipe`, `wajib`, `urutan`) VALUES
(1, 'Ukuran', 'single', 1, 1),
(2, 'Tingkat Kemanisan', 'single', 1, 2),
(3, 'Pilihan Es', 'single', 1, 3),
(4, 'Topping', 'multi', 0, 4),
(5, 'Popping', 'multi', 0, 5),
(6, 'Level Pedas', 'single', 1, 6),
(7, 'Tambahan', 'multi', 0, 7);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `nomor` varchar(30) NOT NULL,
  `jenis` enum('dine-in','take-away') NOT NULL,
  `atas_nama` varchar(80) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `member_id` int DEFAULT NULL,
  `member_status` enum('tanpa','terdaftar','baru') NOT NULL DEFAULT 'tanpa',
  `metode` enum('tunai','qris') NOT NULL,
  `total` int NOT NULL,
  `status` enum('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL DEFAULT 'menunggu_pembayaran',
  `created_at` datetime NOT NULL,
  `dibayar_at` datetime DEFAULT NULL,
  `selesai_at` datetime DEFAULT NULL,
  `dikonfirmasi_oleh` int DEFAULT NULL,
  `dihapus` tinyint(1) NOT NULL DEFAULT '0',
  `poin` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `nomor`, `jenis`, `atas_nama`, `email`, `member_id`, `member_status`, `metode`, `total`, `status`, `created_at`, `dibayar_at`, `selesai_at`, `dikonfirmasi_oleh`, `dihapus`, `poin`) VALUES
(1, 'SW-261031-001', 'dine-in', 'Dimas', NULL, NULL, 'tanpa', 'qris', 146000, 'selesai', '2026-10-31 13:40:00', '2026-10-31 13:42:00', '2026-10-31 13:50:00', 2, 0, 0),
(2, 'SW-261031-002', 'take-away', 'Putri', NULL, NULL, 'tanpa', 'qris', 74000, 'selesai', '2026-10-31 15:11:00', '2026-10-31 15:13:00', '2026-10-31 15:21:00', 2, 0, 0),
(3, 'SW-261101-001', 'take-away', 'Sari', NULL, NULL, 'tanpa', 'qris', 80000, 'selesai', '2026-11-01 15:33:00', '2026-11-01 15:35:00', '2026-11-01 15:43:00', 2, 0, 0),
(4, 'SW-261101-002', 'take-away', 'Nadia', NULL, NULL, 'tanpa', 'tunai', 52000, 'selesai', '2026-11-01 11:39:00', '2026-11-01 11:41:00', '2026-11-01 11:49:00', 2, 0, 0),
(5, 'SW-261101-003', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'qris', 61000, 'selesai', '2026-11-01 16:57:00', '2026-11-01 16:59:00', '2026-11-01 17:07:00', 2, 0, 0),
(6, 'SW-261102-001', 'dine-in', 'Hendra', NULL, NULL, 'tanpa', 'qris', 36000, 'selesai', '2026-11-02 12:07:00', '2026-11-02 12:09:00', '2026-11-02 12:17:00', 2, 0, 0),
(7, 'SW-261102-002', 'dine-in', 'Andi', NULL, NULL, 'tanpa', 'qris', 71000, 'selesai', '2026-11-02 20:26:00', '2026-11-02 20:28:00', '2026-11-02 20:36:00', 2, 0, 0),
(8, 'SW-261102-003', 'take-away', 'Rizky', NULL, NULL, 'tanpa', 'tunai', 112000, 'selesai', '2026-11-02 18:29:00', '2026-11-02 18:31:00', '2026-11-02 18:39:00', 2, 0, 0),
(9, 'SW-261102-004', 'take-away', 'Rina', NULL, 1, 'terdaftar', 'qris', 23000, 'selesai', '2026-11-02 20:19:00', '2026-11-02 20:21:00', '2026-11-02 20:29:00', 2, 0, 2),
(10, 'SW-261102-005', 'dine-in', 'Fajar', NULL, NULL, 'tanpa', 'tunai', 119000, 'selesai', '2026-11-02 19:51:00', '2026-11-02 19:53:00', '2026-11-02 20:01:00', 2, 0, 0),
(11, 'SW-261102-006', 'dine-in', 'Eko', NULL, NULL, 'tanpa', 'tunai', 18000, 'selesai', '2026-11-02 10:15:00', '2026-11-02 10:17:00', '2026-11-02 10:25:00', 2, 0, 0),
(12, 'SW-261103-001', 'take-away', 'Rizky', NULL, NULL, 'tanpa', 'qris', 88000, 'selesai', '2026-11-03 20:18:00', '2026-11-03 20:20:00', '2026-11-03 20:28:00', 2, 0, 0),
(13, 'SW-261103-002', 'dine-in', 'Sari', NULL, 2, 'terdaftar', 'qris', 40000, 'selesai', '2026-11-03 08:47:00', '2026-11-03 08:49:00', '2026-11-03 08:57:00', 2, 0, 4),
(14, 'SW-261104-001', 'take-away', 'Putri', NULL, NULL, 'tanpa', 'tunai', 90000, 'selesai', '2026-11-04 16:49:00', '2026-11-04 16:51:00', '2026-11-04 16:59:00', 2, 0, 0),
(15, 'SW-261104-002', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'qris', 70000, 'selesai', '2026-11-04 10:24:00', '2026-11-04 10:26:00', '2026-11-04 10:34:00', 2, 0, 0),
(16, 'SW-261104-003', 'take-away', 'Eko', NULL, NULL, 'tanpa', 'qris', 49000, 'selesai', '2026-11-04 16:06:00', '2026-11-04 16:08:00', '2026-11-04 16:16:00', 2, 0, 0),
(17, 'SW-261104-004', 'take-away', 'Dewi', NULL, 2, 'terdaftar', 'qris', 17000, 'selesai', '2026-11-04 13:18:00', '2026-11-04 13:20:00', '2026-11-04 13:28:00', 2, 0, 1),
(18, 'SW-261104-005', 'take-away', 'Nadia', NULL, 2, 'terdaftar', 'tunai', 37000, 'selesai', '2026-11-04 19:32:00', '2026-11-04 19:34:00', '2026-11-04 19:42:00', 2, 0, 3),
(19, 'SW-261104-006', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'qris', 87000, 'selesai', '2026-11-04 19:44:00', '2026-11-04 19:46:00', '2026-11-04 19:54:00', 2, 0, 0),
(20, 'SW-261105-001', 'take-away', 'Sari', NULL, NULL, 'tanpa', 'qris', 40000, 'selesai', '2026-11-05 18:28:00', '2026-11-05 18:30:00', '2026-11-05 18:38:00', 2, 0, 0),
(21, 'SW-261105-002', 'dine-in', 'Putri', NULL, NULL, 'tanpa', 'tunai', 99000, 'selesai', '2026-11-05 13:21:00', '2026-11-05 13:23:00', '2026-11-05 13:31:00', 2, 0, 0),
(22, 'SW-261106-001', 'take-away', 'Andi', NULL, NULL, 'tanpa', 'qris', 21000, 'selesai', '2026-11-06 14:02:00', '2026-11-06 14:04:00', '2026-11-06 14:12:00', 2, 0, 0),
(23, 'SW-261106-002', 'dine-in', 'Nadia', NULL, 2, 'terdaftar', 'qris', 114000, 'selesai', '2026-11-06 15:25:00', '2026-11-06 15:27:00', '2026-11-06 15:35:00', 2, 0, 11),
(24, 'SW-261106-003', 'take-away', 'Eko', NULL, 2, 'terdaftar', 'tunai', 23000, 'selesai', '2026-11-06 20:23:00', '2026-11-06 20:25:00', '2026-11-06 20:33:00', 2, 0, 2),
(25, 'SW-261106-004', 'dine-in', 'Putri', NULL, NULL, 'tanpa', 'qris', 112000, 'selesai', '2026-11-06 18:17:00', '2026-11-06 18:19:00', '2026-11-06 18:27:00', 2, 0, 0),
(26, 'SW-261106-005', 'dine-in', 'Nadia', NULL, 2, 'terdaftar', 'qris', 54000, 'selesai', '2026-11-06 08:50:00', '2026-11-06 08:52:00', '2026-11-06 09:00:00', 2, 0, 5),
(27, 'SW-261106-006', 'dine-in', 'Hendra', NULL, NULL, 'tanpa', 'qris', 80000, 'selesai', '2026-11-06 15:52:00', '2026-11-06 15:54:00', '2026-11-06 16:02:00', 2, 0, 0),
(28, 'SW-261107-001', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'qris', 52000, 'selesai', '2026-11-07 11:45:00', '2026-11-07 11:47:00', '2026-11-07 11:55:00', 2, 0, 0),
(29, 'SW-261107-002', 'dine-in', 'Hendra', NULL, NULL, 'tanpa', 'qris', 66000, 'selesai', '2026-11-07 20:33:00', '2026-11-07 20:35:00', '2026-11-07 20:43:00', 2, 0, 0),
(30, 'SW-261107-003', 'dine-in', 'Hendra', NULL, NULL, 'tanpa', 'tunai', 79000, 'selesai', '2026-11-07 21:23:00', '2026-11-07 21:25:00', '2026-11-07 21:33:00', 2, 0, 0),
(31, 'SW-261107-004', 'dine-in', 'Andi', NULL, NULL, 'tanpa', 'tunai', 59000, 'selesai', '2026-11-07 17:18:00', '2026-11-07 17:20:00', '2026-11-07 17:28:00', 2, 0, 0),
(32, 'SW-261107-005', 'take-away', 'Andi', NULL, NULL, 'tanpa', 'tunai', 52000, 'selesai', '2026-11-07 08:54:00', '2026-11-07 08:56:00', '2026-11-07 09:04:00', 2, 0, 0),
(33, 'SW-261107-006', 'dine-in', 'Nadia', NULL, NULL, 'tanpa', 'tunai', 20000, 'selesai', '2026-11-07 18:52:00', '2026-11-07 18:54:00', '2026-11-07 19:02:00', 2, 0, 0),
(34, 'SW-261108-001', 'dine-in', 'Nadia', NULL, NULL, 'tanpa', 'tunai', 72000, 'selesai', '2026-11-08 12:43:00', '2026-11-08 12:45:00', '2026-11-08 12:53:00', 2, 0, 0),
(35, 'SW-261108-002', 'take-away', 'Eko', NULL, 2, 'terdaftar', 'qris', 92000, 'selesai', '2026-11-08 11:57:00', '2026-11-08 11:59:00', '2026-11-08 12:07:00', 2, 0, 9),
(36, 'SW-261108-003', 'dine-in', 'Hendra', NULL, NULL, 'tanpa', 'qris', 54000, 'selesai', '2026-11-08 21:42:00', '2026-11-08 21:44:00', '2026-11-08 21:52:00', 2, 0, 0),
(37, 'SW-261108-004', 'take-away', 'Eko', NULL, NULL, 'tanpa', 'tunai', 38000, 'selesai', '2026-11-08 09:12:00', '2026-11-08 09:14:00', '2026-11-08 09:22:00', 2, 0, 0),
(38, 'SW-261108-005', 'take-away', 'Dewi', NULL, NULL, 'tanpa', 'qris', 30000, 'selesai', '2026-11-08 10:41:00', '2026-11-08 10:43:00', '2026-11-08 10:51:00', 2, 0, 0),
(39, 'SW-261109-001', 'take-away', 'Hendra', NULL, NULL, 'tanpa', 'qris', 63000, 'selesai', '2026-11-09 20:47:00', '2026-11-09 20:49:00', '2026-11-09 20:57:00', 2, 0, 0),
(40, 'SW-261109-002', 'take-away', 'Maya', NULL, NULL, 'tanpa', 'qris', 24000, 'selesai', '2026-11-09 13:14:00', '2026-11-09 13:16:00', '2026-11-09 13:24:00', 2, 0, 0),
(41, 'SW-261109-003', 'dine-in', 'Nadia', NULL, NULL, 'tanpa', 'tunai', 60000, 'selesai', '2026-11-09 21:45:00', '2026-11-09 21:47:00', '2026-11-09 21:55:00', 2, 0, 0),
(42, 'SW-261109-004', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'qris', 54000, 'selesai', '2026-11-09 11:09:00', '2026-11-09 11:11:00', '2026-11-09 11:19:00', 2, 0, 0),
(43, 'SW-261110-001', 'take-away', 'Andi', NULL, 2, 'terdaftar', 'qris', 49000, 'selesai', '2026-11-10 15:29:00', '2026-11-10 15:31:00', '2026-11-10 15:39:00', 2, 0, 4),
(44, 'SW-261110-002', 'take-away', 'Dewi', NULL, NULL, 'tanpa', 'qris', 15000, 'selesai', '2026-11-10 18:08:00', '2026-11-10 18:10:00', '2026-11-10 18:18:00', 2, 0, 0),
(45, 'SW-261111-001', 'take-away', 'Hendra', NULL, NULL, 'tanpa', 'qris', 86000, 'selesai', '2026-11-11 09:16:00', '2026-11-11 09:18:00', '2026-11-11 09:26:00', 2, 0, 0),
(46, 'SW-261111-002', 'take-away', 'Putri', NULL, 2, 'terdaftar', 'qris', 101000, 'selesai', '2026-11-11 20:41:00', '2026-11-11 20:43:00', '2026-11-11 20:51:00', 2, 0, 10),
(47, 'SW-261111-003', 'dine-in', 'Eko', NULL, 2, 'terdaftar', 'qris', 84000, 'selesai', '2026-11-11 13:04:00', '2026-11-11 13:06:00', '2026-11-11 13:14:00', 2, 0, 8),
(48, 'SW-261112-001', 'take-away', 'Dewi', NULL, 1, 'terdaftar', 'qris', 46000, 'selesai', '2026-11-12 21:52:00', '2026-11-12 21:54:00', '2026-11-12 22:02:00', 2, 0, 4),
(49, 'SW-261112-002', 'dine-in', 'Andi', NULL, NULL, 'tanpa', 'qris', 41000, 'selesai', '2026-11-12 17:32:00', '2026-11-12 17:34:00', '2026-11-12 17:42:00', 2, 0, 0),
(50, 'SW-261113-001', 'dine-in', 'Andi', NULL, NULL, 'tanpa', 'tunai', 100000, 'selesai', '2026-11-13 12:34:00', '2026-11-13 12:36:00', '2026-11-13 12:44:00', 2, 0, 0),
(51, 'SW-261113-002', 'take-away', 'Nadia', NULL, 2, 'terdaftar', 'qris', 58000, 'selesai', '2026-11-13 12:27:00', '2026-11-13 12:29:00', '2026-11-13 12:37:00', 2, 0, 5),
(52, 'SW-261114-001', 'take-away', 'Sari', NULL, NULL, 'tanpa', 'tunai', 30000, 'selesai', '2026-11-14 19:52:00', '2026-11-14 19:54:00', '2026-11-14 20:02:00', 2, 0, 0),
(53, 'SW-261114-002', 'take-away', 'Rina', NULL, NULL, 'tanpa', 'tunai', 47000, 'selesai', '2026-11-14 20:30:00', '2026-11-14 20:32:00', '2026-11-14 20:40:00', 2, 0, 0),
(54, 'SW-261114-003', 'take-away', 'Rizky', NULL, NULL, 'tanpa', 'qris', 32000, 'selesai', '2026-11-14 21:41:00', '2026-11-14 21:43:00', '2026-11-14 21:51:00', 2, 0, 0),
(55, 'SW-261115-001', 'dine-in', 'Rina', NULL, 2, 'terdaftar', 'qris', 80000, 'selesai', '2026-11-15 15:48:00', '2026-11-15 15:50:00', '2026-11-15 15:58:00', 2, 0, 8),
(56, 'SW-261115-002', 'take-away', 'Nadia', NULL, NULL, 'tanpa', 'qris', 30000, 'selesai', '2026-11-15 18:57:00', '2026-11-15 18:59:00', '2026-11-15 19:07:00', 2, 0, 0),
(57, 'SW-261116-001', 'dine-in', 'Rina', NULL, NULL, 'tanpa', 'qris', 68000, 'selesai', '2026-11-16 15:57:00', '2026-11-16 15:59:00', '2026-11-16 16:07:00', 2, 0, 0),
(58, 'SW-261116-002', 'dine-in', 'Andi', NULL, 2, 'terdaftar', 'qris', 62000, 'selesai', '2026-11-16 20:20:00', '2026-11-16 20:22:00', '2026-11-16 20:30:00', 2, 0, 6),
(59, 'SW-261117-001', 'dine-in', 'Rina', NULL, 1, 'terdaftar', 'qris', 58000, 'selesai', '2026-11-17 09:34:00', '2026-11-17 09:36:00', '2026-11-17 09:44:00', 2, 0, 5),
(60, 'SW-261117-002', 'dine-in', 'Nadia', NULL, NULL, 'tanpa', 'qris', 36000, 'selesai', '2026-11-17 14:12:00', '2026-11-17 14:14:00', '2026-11-17 14:22:00', 2, 0, 0),
(61, 'SW-261117-003', 'dine-in', 'Rina', NULL, 2, 'terdaftar', 'tunai', 36000, 'selesai', '2026-11-17 14:02:00', '2026-11-17 14:04:00', '2026-11-17 14:12:00', 2, 0, 3),
(62, 'SW-261117-004', 'take-away', 'Rizky', NULL, NULL, 'tanpa', 'qris', 76000, 'selesai', '2026-11-17 09:39:00', '2026-11-17 09:41:00', '2026-11-17 09:49:00', 2, 0, 0),
(63, 'SW-261118-001', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'tunai', 24000, 'selesai', '2026-11-18 11:32:00', '2026-11-18 11:34:00', '2026-11-18 11:42:00', 2, 0, 0),
(64, 'SW-261118-002', 'take-away', 'Dewi', NULL, NULL, 'tanpa', 'tunai', 15000, 'selesai', '2026-11-18 13:00:00', '2026-11-18 13:02:00', '2026-11-18 13:10:00', 2, 0, 0),
(65, 'SW-261119-001', 'dine-in', 'Andi', NULL, NULL, 'tanpa', 'tunai', 70000, 'selesai', '2026-11-19 13:01:00', '2026-11-19 13:03:00', '2026-11-19 13:11:00', 2, 0, 0),
(66, 'SW-261119-002', 'dine-in', 'Putri', NULL, NULL, 'tanpa', 'qris', 114000, 'selesai', '2026-11-19 19:04:00', '2026-11-19 19:06:00', '2026-11-19 19:14:00', 2, 0, 0),
(67, 'SW-261119-003', 'dine-in', 'Andi', NULL, NULL, 'tanpa', 'qris', 51000, 'selesai', '2026-11-19 13:26:00', '2026-11-19 13:28:00', '2026-11-19 13:36:00', 2, 0, 0),
(68, 'SW-261120-001', 'dine-in', 'Fajar', NULL, NULL, 'tanpa', 'qris', 24000, 'selesai', '2026-11-20 18:38:00', '2026-11-20 18:40:00', '2026-11-20 18:48:00', 2, 0, 0),
(69, 'SW-261120-002', 'dine-in', 'Eko', NULL, 1, 'terdaftar', 'qris', 30000, 'selesai', '2026-11-20 11:16:00', '2026-11-20 11:18:00', '2026-11-20 11:26:00', 2, 0, 3),
(70, 'SW-261120-003', 'take-away', 'Maya', NULL, NULL, 'tanpa', 'tunai', 50000, 'selesai', '2026-11-20 20:32:00', '2026-11-20 20:34:00', '2026-11-20 20:42:00', 2, 0, 0),
(71, 'SW-261121-001', 'take-away', 'Dimas', NULL, NULL, 'tanpa', 'qris', 41000, 'selesai', '2026-11-21 19:53:00', '2026-11-21 19:55:00', '2026-11-21 20:03:00', 2, 0, 0),
(72, 'SW-261121-002', 'take-away', 'Sari', NULL, NULL, 'tanpa', 'qris', 33000, 'selesai', '2026-11-21 13:08:00', '2026-11-21 13:10:00', '2026-11-21 13:18:00', 2, 0, 0),
(73, 'SW-261121-003', 'dine-in', 'Dimas', NULL, NULL, 'tanpa', 'qris', 62000, 'selesai', '2026-11-21 08:09:00', '2026-11-21 08:11:00', '2026-11-21 08:19:00', 2, 0, 0),
(74, 'SW-261121-004', 'take-away', 'Putri', NULL, NULL, 'tanpa', 'qris', 50000, 'selesai', '2026-11-21 17:10:00', '2026-11-21 17:12:00', '2026-11-21 17:20:00', 2, 0, 0),
(75, 'SW-261121-005', 'take-away', 'Nadia', NULL, NULL, 'tanpa', 'qris', 82000, 'selesai', '2026-11-21 19:49:00', '2026-11-21 19:51:00', '2026-11-21 19:59:00', 2, 0, 0),
(76, 'SW-261121-006', 'dine-in', 'Maya', NULL, NULL, 'tanpa', 'tunai', 79000, 'selesai', '2026-11-21 17:42:00', '2026-11-21 17:44:00', '2026-11-21 17:52:00', 2, 0, 0),
(77, 'SW-261122-001', 'take-away', 'Hendra', NULL, NULL, 'tanpa', 'tunai', 22000, 'selesai', '2026-11-22 19:44:00', '2026-11-22 19:46:00', '2026-11-22 19:54:00', 2, 0, 0),
(78, 'SW-261122-002', 'dine-in', 'Nadia', NULL, NULL, 'tanpa', 'tunai', 28000, 'selesai', '2026-11-22 13:14:00', '2026-11-22 13:16:00', '2026-11-22 13:24:00', 2, 0, 0),
(79, 'SW-261123-001', 'dine-in', 'Dewi', NULL, 1, 'terdaftar', 'qris', 50000, 'selesai', '2026-11-23 21:23:00', '2026-11-23 21:25:00', '2026-11-23 21:33:00', 2, 0, 5),
(80, 'SW-261123-002', 'take-away', 'Nadia', NULL, NULL, 'tanpa', 'qris', 26000, 'selesai', '2026-11-23 14:52:00', '2026-11-23 14:54:00', '2026-11-23 15:02:00', 2, 0, 0),
(81, 'SW-261123-003', 'take-away', 'Rina', NULL, 1, 'terdaftar', 'tunai', 106000, 'selesai', '2026-11-23 08:30:00', '2026-11-23 08:32:00', '2026-11-23 08:40:00', 2, 0, 10),
(82, 'SW-261123-004', 'dine-in', 'Dewi', NULL, 2, 'terdaftar', 'tunai', 110000, 'selesai', '2026-11-23 18:46:00', '2026-11-23 18:48:00', '2026-11-23 18:56:00', 2, 0, 11),
(83, 'SW-261123-005', 'dine-in', 'Hendra', NULL, 1, 'terdaftar', 'qris', 32000, 'selesai', '2026-11-23 10:28:00', '2026-11-23 10:30:00', '2026-11-23 10:38:00', 2, 0, 3),
(84, 'SW-261124-001', 'dine-in', 'Rina', NULL, 2, 'terdaftar', 'tunai', 42000, 'selesai', '2026-11-24 20:40:00', '2026-11-24 20:42:00', '2026-11-24 20:50:00', 2, 0, 4),
(85, 'SW-261124-002', 'take-away', 'Sari', NULL, NULL, 'tanpa', 'qris', 64000, 'selesai', '2026-11-24 16:21:00', '2026-11-24 16:23:00', '2026-11-24 16:31:00', 2, 0, 0),
(86, 'SW-261124-003', 'dine-in', 'Sari', NULL, NULL, 'tanpa', 'qris', 67000, 'selesai', '2026-11-24 16:53:00', '2026-11-24 16:55:00', '2026-11-24 17:03:00', 2, 0, 0),
(87, 'SW-261124-004', 'take-away', 'Hendra', NULL, NULL, 'tanpa', 'tunai', 75000, 'selesai', '2026-11-24 09:01:00', '2026-11-24 09:03:00', '2026-11-24 09:11:00', 2, 0, 0),
(88, 'SW-261124-005', 'dine-in', 'Maya', NULL, NULL, 'tanpa', 'qris', 70000, 'selesai', '2026-11-24 17:33:00', '2026-11-24 17:35:00', '2026-11-24 17:43:00', 2, 0, 0),
(89, 'SW-261125-001', 'take-away', 'Sari', NULL, 2, 'terdaftar', 'qris', 42000, 'selesai', '2026-11-25 13:16:00', '2026-11-25 13:18:00', '2026-11-25 13:26:00', 2, 0, 4),
(90, 'SW-261125-002', 'dine-in', 'Putri', NULL, 1, 'terdaftar', 'qris', 43000, 'selesai', '2026-11-25 13:57:00', '2026-11-25 13:59:00', '2026-11-25 14:07:00', 2, 0, 4),
(91, 'SW-261126-001', 'take-away', 'Nadia', NULL, NULL, 'tanpa', 'tunai', 37000, 'selesai', '2026-11-26 16:20:00', '2026-11-26 16:22:00', '2026-11-26 16:30:00', 2, 0, 0),
(92, 'SW-261126-002', 'dine-in', 'Sari', NULL, NULL, 'tanpa', 'tunai', 64000, 'selesai', '2026-11-26 09:49:00', '2026-11-26 09:51:00', '2026-11-26 09:59:00', 2, 0, 0),
(93, 'SW-261126-003', 'dine-in', 'Hendra', NULL, NULL, 'tanpa', 'tunai', 70000, 'selesai', '2026-11-26 20:39:00', '2026-11-26 20:41:00', '2026-11-26 20:49:00', 2, 0, 0),
(94, 'SW-261126-004', 'dine-in', 'Rizky', NULL, NULL, 'tanpa', 'tunai', 132000, 'selesai', '2026-11-26 13:57:00', '2026-11-26 13:59:00', '2026-11-26 14:07:00', 2, 0, 0),
(95, 'SW-261127-001', 'dine-in', 'Rina', NULL, NULL, 'tanpa', 'qris', 22000, 'selesai', '2026-11-27 16:08:00', '2026-11-27 16:10:00', '2026-11-27 16:18:00', 2, 0, 0),
(96, 'SW-261127-002', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'tunai', 92000, 'selesai', '2026-11-27 20:30:00', '2026-11-27 20:32:00', '2026-11-27 20:40:00', 2, 0, 0),
(97, 'SW-261128-001', 'dine-in', 'Eko', NULL, NULL, 'tanpa', 'qris', 64000, 'selesai', '2026-11-28 16:08:00', '2026-11-28 16:10:00', '2026-11-28 16:18:00', 2, 0, 0),
(98, 'SW-261128-002', 'take-away', 'Fajar', NULL, NULL, 'tanpa', 'tunai', 18000, 'selesai', '2026-11-28 17:58:00', '2026-11-28 18:00:00', '2026-11-28 18:08:00', 2, 0, 0),
(99, 'SW-261128-003', 'dine-in', 'Rina', NULL, NULL, 'tanpa', 'qris', 20000, 'selesai', '2026-11-28 13:55:00', '2026-11-28 13:57:00', '2026-11-28 14:05:00', 2, 0, 0),
(100, 'SW-261128-004', 'dine-in', 'Rina', NULL, NULL, 'tanpa', 'qris', 56000, 'selesai', '2026-11-28 18:24:00', '2026-11-28 18:26:00', '2026-11-28 18:34:00', 2, 0, 0),
(101, 'SW-261128-005', 'take-away', 'Dewi', NULL, NULL, 'tanpa', 'tunai', 99000, 'selesai', '2026-11-28 16:39:00', '2026-11-28 16:41:00', '2026-11-28 16:49:00', 2, 0, 0),
(102, 'SW-261128-006', 'dine-in', 'Sari', NULL, NULL, 'tanpa', 'qris', 16000, 'selesai', '2026-11-28 14:12:00', '2026-11-28 14:14:00', '2026-11-28 14:22:00', 2, 0, 0),
(103, 'SW-261129-001', 'dine-in', 'Rizky', NULL, NULL, 'tanpa', 'qris', 20000, 'selesai', '2026-11-29 14:53:00', '2026-11-29 14:55:00', '2026-11-29 15:03:00', 2, 0, 0),
(104, 'SW-261129-002', 'dine-in', 'Dewi', NULL, NULL, 'tanpa', 'qris', 39000, 'selesai', '2026-11-29 20:02:00', '2026-11-29 20:04:00', '2026-11-29 20:12:00', 2, 0, 0),
(105, 'SW-261129-003', 'dine-in', 'Fajar', NULL, NULL, 'tanpa', 'qris', 100000, 'selesai', '2026-11-29 11:58:00', '2026-11-29 12:00:00', '2026-11-29 12:08:00', 2, 1, 0),
(106, 'SW-261203-001', 'take-away', 'bria', NULL, NULL, 'tanpa', 'tunai', 29000, 'dibatalkan', '2026-12-03 13:10:50', NULL, NULL, NULL, 0, 0),
(107, 'SW-261203-002', 'dine-in', 'sandi', NULL, NULL, 'tanpa', 'qris', 63000, 'selesai', '2026-12-03 13:16:20', '2026-12-03 13:32:03', '2026-12-03 13:32:24', 2, 0, 0),
(108, 'SW-261203-003', 'dine-in', 'Budi Santoso', NULL, 1, 'terdaftar', 'qris', 22000, 'dibatalkan', '2026-12-03 13:33:56', NULL, NULL, NULL, 0, 0),
(109, 'SW-261203-004', 'dine-in', 'susan', NULL, 3, 'baru', 'qris', 22000, 'dibatalkan', '2026-12-03 13:34:58', NULL, NULL, NULL, 0, 0),
(110, 'SW-261205-001', 'dine-in', 'seri', NULL, NULL, 'tanpa', 'tunai', 22000, 'dibatalkan', '2026-12-05 16:18:00', '2026-12-07 10:22:12', NULL, 2, 0, 0),
(111, 'SW-261207-001', 'dine-in', 'lar', 'defrio.andersen55@gmail.com', NULL, 'tanpa', 'qris', 22000, 'selesai', '2026-12-07 10:20:58', '2026-12-07 10:21:28', '2026-12-07 10:21:33', 2, 0, 0),
(112, 'SW-261207-002', 'dine-in', 'la', 'defrio.andersen55@gmail.com', NULL, 'tanpa', 'tunai', 18000, 'selesai', '2026-12-07 10:23:12', '2026-12-07 10:23:22', '2026-12-07 10:28:27', 2, 0, 0),
(113, 'SW-261210-001', 'dine-in', 'ver', 'defrio.andersen55@gmail.com', NULL, 'tanpa', 'qris', 22000, 'selesai', '2026-12-10 12:49:20', '2026-12-10 12:50:57', '2026-12-10 12:51:24', 2, 0, 0),
(114, 'SW-261210-002', 'dine-in', 'vi', 'defrio.andersen55@gmail.com', NULL, 'tanpa', 'tunai', 18000, 'selesai', '2026-12-10 14:56:54', '2026-12-10 14:57:25', '2026-12-10 14:57:56', 2, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `order_counter`
--

CREATE TABLE `order_counter` (
  `tanggal` char(6) NOT NULL,
  `terakhir` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_counter`
--

INSERT INTO `order_counter` (`tanggal`, `terakhir`) VALUES
('261203', 4),
('261205', 1),
('261207', 2),
('261210', 2);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int NOT NULL,
  `order_id` int NOT NULL,
  `product_id` int DEFAULT NULL,
  `nama_produk` varchar(120) NOT NULL,
  `opsi_text` varchar(500) DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `harga_satuan` int NOT NULL,
  `modal_satuan` int NOT NULL DEFAULT '0',
  `qty` int NOT NULL,
  `subtotal` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `nama_produk`, `opsi_text`, `catatan`, `harga_satuan`, `modal_satuan`, `qty`, `subtotal`) VALUES
(1, 1, 10, 'Taro Latte', NULL, NULL, 20000, 12000, 2, 40000),
(2, 1, 35, 'Chicken Katsu Rice', NULL, NULL, 27000, 16000, 2, 54000),
(3, 1, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 2, 52000),
(4, 2, 5, 'Aren Latte', NULL, NULL, 22000, 13000, 1, 22000),
(5, 2, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 2, 52000),
(6, 3, 11, 'Strawberry Yakult', NULL, NULL, 20000, 12000, 2, 40000),
(7, 3, 15, 'Oolong Milk Tea', NULL, NULL, 20000, 12000, 2, 40000),
(8, 4, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 2, 52000),
(9, 5, 18, 'Thai Tea Milk', NULL, NULL, 18000, 11000, 2, 36000),
(10, 5, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 1, 25000),
(11, 6, 18, 'Thai Tea Milk', NULL, NULL, 18000, 11000, 2, 36000),
(12, 7, 19, 'French Fries', NULL, NULL, 15000, 9000, 1, 15000),
(13, 7, 37, 'Spaghetti Bolognese', NULL, NULL, 28000, 17000, 2, 56000),
(14, 8, 27, 'V60 Liberica', NULL, NULL, 22000, 13000, 1, 22000),
(15, 8, 26, 'Liberica Aren', NULL, NULL, 20000, 12000, 2, 40000),
(16, 8, 31, 'Black Sugar Boba Matcha', NULL, NULL, 25000, 15000, 2, 50000),
(17, 9, 6, 'Mochaccino', NULL, NULL, 23000, 14000, 1, 23000),
(18, 10, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 2, 52000),
(19, 10, 35, 'Chicken Katsu Rice', NULL, NULL, 27000, 16000, 1, 27000),
(20, 10, 15, 'Oolong Milk Tea', NULL, NULL, 20000, 12000, 2, 40000),
(21, 11, 18, 'Thai Tea Milk', NULL, NULL, 18000, 11000, 1, 18000),
(22, 12, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 1, 18000),
(23, 12, 5, 'Aren Latte', NULL, NULL, 22000, 13000, 2, 44000),
(24, 12, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 1, 26000),
(25, 13, 10, 'Taro Latte', NULL, NULL, 20000, 12000, 2, 40000),
(26, 14, 28, 'Black Sugar Boba Milk', NULL, NULL, 22000, 13000, 2, 44000),
(27, 14, 27, 'V60 Liberica', NULL, NULL, 22000, 13000, 1, 22000),
(28, 14, 34, 'Ayam Geprek', NULL, NULL, 24000, 14500, 1, 24000),
(29, 15, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 1, 16000),
(30, 15, 37, 'Spaghetti Bolognese', NULL, NULL, 28000, 17000, 1, 28000),
(31, 15, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 1, 26000),
(32, 16, 35, 'Chicken Katsu Rice', NULL, NULL, 27000, 16000, 1, 27000),
(33, 16, 33, 'Mie Goreng', NULL, NULL, 22000, 13000, 1, 22000),
(34, 17, 17, 'Thai Green Tea', NULL, NULL, 17000, 10000, 1, 17000),
(35, 18, 28, 'Black Sugar Boba Milk', NULL, NULL, 22000, 13000, 1, 22000),
(36, 18, 2, 'Americano', NULL, NULL, 15000, 9000, 1, 15000),
(37, 19, 18, 'Thai Tea Milk', NULL, NULL, 18000, 11000, 2, 36000),
(38, 19, 2, 'Americano', NULL, NULL, 15000, 9000, 1, 15000),
(39, 19, 22, 'Dimsum Ayam (4 pcs)', NULL, NULL, 18000, 11000, 2, 36000),
(40, 20, 7, 'Chocolate', NULL, NULL, 20000, 12000, 2, 40000),
(41, 21, 13, 'Brown Sugar Milk Tea', NULL, NULL, 19000, 11500, 2, 38000),
(42, 21, 31, 'Black Sugar Boba Matcha', NULL, NULL, 25000, 15000, 1, 25000),
(43, 21, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 2, 36000),
(44, 22, 4, 'Caffe Latte', NULL, NULL, 21000, 12500, 1, 21000),
(45, 23, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 2, 32000),
(46, 23, 4, 'Caffe Latte', NULL, NULL, 21000, 12500, 2, 42000),
(47, 23, 11, 'Strawberry Yakult', NULL, NULL, 20000, 12000, 2, 40000),
(48, 24, 6, 'Mochaccino', NULL, NULL, 23000, 14000, 1, 23000),
(49, 25, 21, 'Pisang Goreng Keju', NULL, NULL, 14000, 8500, 2, 28000),
(50, 25, 28, 'Black Sugar Boba Milk', NULL, NULL, 22000, 13000, 2, 44000),
(51, 25, 3, 'Cappuccino', NULL, NULL, 20000, 12000, 2, 40000),
(52, 26, 35, 'Chicken Katsu Rice', NULL, NULL, 27000, 16000, 2, 54000),
(53, 27, 3, 'Cappuccino', NULL, NULL, 20000, 12000, 2, 40000),
(54, 27, 7, 'Chocolate', NULL, NULL, 20000, 12000, 2, 40000),
(55, 28, 15, 'Oolong Milk Tea', NULL, NULL, 20000, 12000, 1, 20000),
(56, 28, 17, 'Thai Green Tea', NULL, NULL, 17000, 10000, 1, 17000),
(57, 28, 19, 'French Fries', NULL, NULL, 15000, 9000, 1, 15000),
(58, 29, 17, 'Thai Green Tea', NULL, NULL, 17000, 10000, 2, 34000),
(59, 29, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 2, 32000),
(60, 30, 17, 'Thai Green Tea', NULL, NULL, 17000, 10000, 1, 17000),
(61, 30, 9, 'Red Velvet', NULL, NULL, 21000, 12500, 2, 42000),
(62, 30, 3, 'Cappuccino', NULL, NULL, 20000, 12000, 1, 20000),
(63, 31, 24, 'Liberica Tubruk', NULL, NULL, 15000, 9000, 1, 15000),
(64, 31, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 1, 16000),
(65, 31, 37, 'Spaghetti Bolognese', NULL, NULL, 28000, 17000, 1, 28000),
(66, 32, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 2, 52000),
(67, 33, 7, 'Chocolate', NULL, NULL, 20000, 12000, 1, 20000),
(68, 34, 13, 'Brown Sugar Milk Tea', NULL, NULL, 19000, 11500, 2, 38000),
(69, 34, 12, 'Milk Tea Original', NULL, NULL, 17000, 10000, 2, 34000),
(70, 35, 7, 'Chocolate', NULL, NULL, 20000, 12000, 2, 40000),
(71, 35, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 2, 32000),
(72, 35, 26, 'Liberica Aren', NULL, NULL, 20000, 12000, 1, 20000),
(73, 36, 35, 'Chicken Katsu Rice', NULL, NULL, 27000, 16000, 2, 54000),
(74, 37, 25, 'Liberica Susu', NULL, NULL, 19000, 11500, 2, 38000),
(75, 38, 19, 'French Fries', NULL, NULL, 15000, 9000, 2, 30000),
(76, 39, 31, 'Black Sugar Boba Matcha', NULL, NULL, 25000, 15000, 1, 25000),
(77, 39, 18, 'Thai Tea Milk', NULL, NULL, 18000, 11000, 1, 18000),
(78, 39, 11, 'Strawberry Yakult', NULL, NULL, 20000, 12000, 1, 20000),
(79, 40, 29, 'Black Sugar Boba Coffee', NULL, NULL, 24000, 14500, 1, 24000),
(80, 41, 24, 'Liberica Tubruk', NULL, NULL, 15000, 9000, 2, 30000),
(81, 41, 19, 'French Fries', NULL, NULL, 15000, 9000, 2, 30000),
(82, 42, 22, 'Dimsum Ayam (4 pcs)', NULL, NULL, 18000, 11000, 1, 18000),
(83, 42, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 2, 36000),
(84, 43, 19, 'French Fries', NULL, NULL, 15000, 9000, 1, 15000),
(85, 43, 12, 'Milk Tea Original', NULL, NULL, 17000, 10000, 2, 34000),
(86, 44, 2, 'Americano', NULL, NULL, 15000, 9000, 1, 15000),
(87, 45, 11, 'Strawberry Yakult', NULL, NULL, 20000, 12000, 1, 20000),
(88, 45, 17, 'Thai Green Tea', NULL, NULL, 17000, 10000, 2, 34000),
(89, 45, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 2, 32000),
(90, 46, 6, 'Mochaccino', NULL, NULL, 23000, 14000, 2, 46000),
(91, 46, 18, 'Thai Tea Milk', NULL, NULL, 18000, 11000, 2, 36000),
(92, 46, 13, 'Brown Sugar Milk Tea', NULL, NULL, 19000, 11500, 1, 19000),
(93, 47, 30, 'Black Sugar Boba Tea', NULL, NULL, 21000, 12500, 2, 42000),
(94, 47, 9, 'Red Velvet', NULL, NULL, 21000, 12500, 2, 42000),
(95, 48, 6, 'Mochaccino', NULL, NULL, 23000, 14000, 2, 46000),
(96, 49, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 1, 16000),
(97, 49, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 1, 25000),
(98, 50, 25, 'Liberica Susu', NULL, NULL, 19000, 11500, 2, 38000),
(99, 50, 4, 'Caffe Latte', NULL, NULL, 21000, 12500, 2, 42000),
(100, 50, 26, 'Liberica Aren', NULL, NULL, 20000, 12000, 1, 20000),
(101, 51, 27, 'V60 Liberica', NULL, NULL, 22000, 13000, 2, 44000),
(102, 51, 21, 'Pisang Goreng Keju', NULL, NULL, 14000, 8500, 1, 14000),
(103, 52, 2, 'Americano', NULL, NULL, 15000, 9000, 2, 30000),
(104, 53, 35, 'Chicken Katsu Rice', NULL, NULL, 27000, 16000, 1, 27000),
(105, 53, 7, 'Chocolate', NULL, NULL, 20000, 12000, 1, 20000),
(106, 54, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 2, 32000),
(107, 55, 10, 'Taro Latte', NULL, NULL, 20000, 12000, 2, 40000),
(108, 55, 14, 'Hokkaido Milk Tea', NULL, NULL, 20000, 12000, 2, 40000),
(109, 56, 2, 'Americano', NULL, NULL, 15000, 9000, 2, 30000),
(110, 57, 31, 'Black Sugar Boba Matcha', NULL, NULL, 25000, 15000, 2, 50000),
(111, 57, 23, 'Croissant Butter', NULL, NULL, 18000, 11000, 1, 18000),
(112, 58, 3, 'Cappuccino', NULL, NULL, 20000, 12000, 1, 20000),
(113, 58, 30, 'Black Sugar Boba Tea', NULL, NULL, 21000, 12500, 2, 42000),
(114, 59, 26, 'Liberica Aren', NULL, NULL, 20000, 12000, 1, 20000),
(115, 59, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 1, 18000),
(116, 59, 7, 'Chocolate', NULL, NULL, 20000, 12000, 1, 20000),
(117, 60, 23, 'Croissant Butter', NULL, NULL, 18000, 11000, 2, 36000),
(118, 61, 23, 'Croissant Butter', NULL, NULL, 18000, 11000, 2, 36000),
(119, 62, 21, 'Pisang Goreng Keju', NULL, NULL, 14000, 8500, 2, 28000),
(120, 62, 34, 'Ayam Geprek', NULL, NULL, 24000, 14500, 2, 48000),
(121, 63, 34, 'Ayam Geprek', NULL, NULL, 24000, 14500, 1, 24000),
(122, 64, 24, 'Liberica Tubruk', NULL, NULL, 15000, 9000, 1, 15000),
(123, 65, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 1, 25000),
(124, 65, 29, 'Black Sugar Boba Coffee', NULL, NULL, 24000, 14500, 1, 24000),
(125, 65, 4, 'Caffe Latte', NULL, NULL, 21000, 12500, 1, 21000),
(126, 66, 37, 'Spaghetti Bolognese', NULL, NULL, 28000, 17000, 2, 56000),
(127, 66, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 1, 18000),
(128, 66, 14, 'Hokkaido Milk Tea', NULL, NULL, 20000, 12000, 2, 40000),
(129, 67, 13, 'Brown Sugar Milk Tea', NULL, NULL, 19000, 11500, 1, 19000),
(130, 67, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 2, 32000),
(131, 68, 29, 'Black Sugar Boba Coffee', NULL, NULL, 24000, 14500, 1, 24000),
(132, 69, 24, 'Liberica Tubruk', NULL, NULL, 15000, 9000, 2, 30000),
(133, 70, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 2, 50000),
(134, 71, 4, 'Caffe Latte', NULL, NULL, 21000, 12500, 1, 21000),
(135, 71, 11, 'Strawberry Yakult', NULL, NULL, 20000, 12000, 1, 20000),
(136, 72, 12, 'Milk Tea Original', NULL, NULL, 17000, 10000, 1, 17000),
(137, 72, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 1, 16000),
(138, 73, 18, 'Thai Tea Milk', NULL, NULL, 18000, 11000, 2, 36000),
(139, 73, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 1, 26000),
(140, 74, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 2, 50000),
(141, 75, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 1, 16000),
(142, 75, 26, 'Liberica Aren', NULL, NULL, 20000, 12000, 2, 40000),
(143, 75, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 1, 26000),
(144, 76, 35, 'Chicken Katsu Rice', NULL, NULL, 27000, 16000, 2, 54000),
(145, 76, 31, 'Black Sugar Boba Matcha', NULL, NULL, 25000, 15000, 1, 25000),
(146, 77, 33, 'Mie Goreng', NULL, NULL, 22000, 13000, 1, 22000),
(147, 78, 37, 'Spaghetti Bolognese', NULL, NULL, 28000, 17000, 1, 28000),
(148, 79, 17, 'Thai Green Tea', NULL, NULL, 17000, 10000, 2, 34000),
(149, 79, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 1, 16000),
(150, 80, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 1, 26000),
(151, 81, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 1, 18000),
(152, 81, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 2, 50000),
(153, 81, 25, 'Liberica Susu', NULL, NULL, 19000, 11500, 2, 38000),
(154, 82, 2, 'Americano', NULL, NULL, 15000, 9000, 2, 30000),
(155, 82, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 2, 36000),
(156, 82, 27, 'V60 Liberica', NULL, NULL, 22000, 13000, 2, 44000),
(157, 83, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 2, 32000),
(158, 84, 30, 'Black Sugar Boba Tea', NULL, NULL, 21000, 12500, 2, 42000),
(159, 85, 9, 'Red Velvet', NULL, NULL, 21000, 12500, 2, 42000),
(160, 85, 28, 'Black Sugar Boba Milk', NULL, NULL, 22000, 13000, 1, 22000),
(161, 86, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 1, 25000),
(162, 86, 9, 'Red Velvet', NULL, NULL, 21000, 12500, 2, 42000),
(163, 87, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 2, 32000),
(164, 87, 34, 'Ayam Geprek', NULL, NULL, 24000, 14500, 1, 24000),
(165, 87, 13, 'Brown Sugar Milk Tea', NULL, NULL, 19000, 11500, 1, 19000),
(166, 88, 26, 'Liberica Aren', NULL, NULL, 20000, 12000, 1, 20000),
(167, 88, 31, 'Black Sugar Boba Matcha', NULL, NULL, 25000, 15000, 2, 50000),
(168, 89, 30, 'Black Sugar Boba Tea', NULL, NULL, 21000, 12500, 2, 42000),
(169, 90, 22, 'Dimsum Ayam (4 pcs)', NULL, NULL, 18000, 11000, 1, 18000),
(170, 90, 32, 'Nasi Goreng Spesial', NULL, NULL, 25000, 15000, 1, 25000),
(171, 91, 20, 'Roti Bakar Cokelat Keju', NULL, NULL, 16000, 9500, 1, 16000),
(172, 91, 30, 'Black Sugar Boba Tea', NULL, NULL, 21000, 12500, 1, 21000),
(173, 92, 29, 'Black Sugar Boba Coffee', NULL, NULL, 24000, 14500, 1, 24000),
(174, 92, 10, 'Taro Latte', NULL, NULL, 20000, 12000, 1, 20000),
(175, 92, 15, 'Oolong Milk Tea', NULL, NULL, 20000, 12000, 1, 20000),
(176, 93, 23, 'Croissant Butter', NULL, NULL, 18000, 11000, 1, 18000),
(177, 93, 36, 'Nasi Ayam Teriyaki', NULL, NULL, 26000, 15500, 2, 52000),
(178, 94, 29, 'Black Sugar Boba Coffee', NULL, NULL, 24000, 14500, 2, 48000),
(179, 94, 33, 'Mie Goreng', NULL, NULL, 22000, 13000, 2, 44000),
(180, 94, 7, 'Chocolate', NULL, NULL, 20000, 12000, 2, 40000),
(181, 95, 28, 'Black Sugar Boba Milk', NULL, NULL, 22000, 13000, 1, 22000),
(182, 96, 27, 'V60 Liberica', NULL, NULL, 22000, 13000, 2, 44000),
(183, 96, 29, 'Black Sugar Boba Coffee', NULL, NULL, 24000, 14500, 2, 48000),
(184, 97, 37, 'Spaghetti Bolognese', NULL, NULL, 28000, 17000, 1, 28000),
(185, 97, 23, 'Croissant Butter', NULL, NULL, 18000, 11000, 2, 36000),
(186, 98, 1, 'Kopi Susu SatuWATT', NULL, NULL, 18000, 11000, 1, 18000),
(187, 99, 10, 'Taro Latte', NULL, NULL, 20000, 12000, 1, 20000),
(188, 100, 37, 'Spaghetti Bolognese', NULL, NULL, 28000, 17000, 2, 56000),
(189, 101, 28, 'Black Sugar Boba Milk', NULL, NULL, 22000, 13000, 2, 44000),
(190, 101, 9, 'Red Velvet', NULL, NULL, 21000, 12500, 1, 21000),
(191, 101, 12, 'Milk Tea Original', NULL, NULL, 17000, 10000, 2, 34000),
(192, 102, 16, 'Thai Tea Original', NULL, NULL, 16000, 9500, 1, 16000),
(193, 103, 14, 'Hokkaido Milk Tea', NULL, NULL, 20000, 12000, 1, 20000),
(194, 104, 30, 'Black Sugar Boba Tea', NULL, NULL, 21000, 12500, 1, 21000),
(195, 104, 23, 'Croissant Butter', NULL, NULL, 18000, 11000, 1, 18000),
(196, 105, 33, 'Mie Goreng', NULL, NULL, 22000, 13000, 1, 22000),
(197, 105, 15, 'Oolong Milk Tea', NULL, NULL, 20000, 12000, 2, 40000),
(198, 105, 13, 'Brown Sugar Milk Tea', NULL, NULL, 19000, 11500, 2, 38000),
(199, 106, 6, 'Mochaccino', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice • Topping: Cheese Foam', NULL, 29000, 14000, 1, 29000),
(200, 107, 2, 'Americano', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 15000, 9000, 1, 15000),
(201, 107, 5, 'Aren Latte', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 22000, 13000, 1, 22000),
(202, 107, 36, 'Nasi Ayam Teriyaki', 'Level Pedas: Tidak Pedas', NULL, 26000, 15500, 1, 26000),
(203, 108, 5, 'Aren Latte', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 22000, 13000, 1, 22000),
(204, 109, 5, 'Aren Latte', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 22000, 13000, 1, 22000),
(205, 110, 5, 'Aren Latte', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 22000, 13000, 1, 22000),
(206, 111, 5, 'Aren Latte', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 22000, 13000, 1, 22000),
(207, 112, 1, 'Kopi Susu SatuWATT', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 18000, 11000, 1, 18000),
(208, 113, 5, 'Aren Latte', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 22000, 13000, 1, 22000),
(209, 114, 1, 'Kopi Susu SatuWATT', 'Ukuran: Regular • Tingkat Kemanisan: Normal • Pilihan Es: Normal Ice', NULL, 18000, 11000, 1, 18000);

-- --------------------------------------------------------

--
-- Table structure for table `order_status_log`
--

CREATE TABLE `order_status_log` (
  `id` int NOT NULL,
  `order_id` int NOT NULL,
  `status` enum('dibatalkan','menunggu_pembayaran','diproses','selesai') NOT NULL,
  `employee_id` int DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_status_log`
--

INSERT INTO `order_status_log` (`id`, `order_id`, `status`, `employee_id`, `created_at`) VALUES
(1, 1, 'menunggu_pembayaran', NULL, '2026-10-31 13:40:00'),
(2, 1, 'diproses', 2, '2026-10-31 13:42:00'),
(3, 1, 'selesai', 2, '2026-10-31 13:50:00'),
(4, 2, 'menunggu_pembayaran', NULL, '2026-10-31 15:11:00'),
(5, 2, 'diproses', 2, '2026-10-31 15:13:00'),
(6, 2, 'selesai', 2, '2026-10-31 15:21:00'),
(7, 3, 'menunggu_pembayaran', NULL, '2026-11-01 15:33:00'),
(8, 3, 'diproses', 2, '2026-11-01 15:35:00'),
(9, 3, 'selesai', 2, '2026-11-01 15:43:00'),
(10, 4, 'menunggu_pembayaran', NULL, '2026-11-01 11:39:00'),
(11, 4, 'diproses', 2, '2026-11-01 11:41:00'),
(12, 4, 'selesai', 2, '2026-11-01 11:49:00'),
(13, 5, 'menunggu_pembayaran', NULL, '2026-11-01 16:57:00'),
(14, 5, 'diproses', 2, '2026-11-01 16:59:00'),
(15, 5, 'selesai', 2, '2026-11-01 17:07:00'),
(16, 6, 'menunggu_pembayaran', NULL, '2026-11-02 12:07:00'),
(17, 6, 'diproses', 2, '2026-11-02 12:09:00'),
(18, 6, 'selesai', 2, '2026-11-02 12:17:00'),
(19, 7, 'menunggu_pembayaran', NULL, '2026-11-02 20:26:00'),
(20, 7, 'diproses', 2, '2026-11-02 20:28:00'),
(21, 7, 'selesai', 2, '2026-11-02 20:36:00'),
(22, 8, 'menunggu_pembayaran', NULL, '2026-11-02 18:29:00'),
(23, 8, 'diproses', 2, '2026-11-02 18:31:00'),
(24, 8, 'selesai', 2, '2026-11-02 18:39:00'),
(25, 9, 'menunggu_pembayaran', NULL, '2026-11-02 20:19:00'),
(26, 9, 'diproses', 2, '2026-11-02 20:21:00'),
(27, 9, 'selesai', 2, '2026-11-02 20:29:00'),
(28, 10, 'menunggu_pembayaran', NULL, '2026-11-02 19:51:00'),
(29, 10, 'diproses', 2, '2026-11-02 19:53:00'),
(30, 10, 'selesai', 2, '2026-11-02 20:01:00'),
(31, 11, 'menunggu_pembayaran', NULL, '2026-11-02 10:15:00'),
(32, 11, 'diproses', 2, '2026-11-02 10:17:00'),
(33, 11, 'selesai', 2, '2026-11-02 10:25:00'),
(34, 12, 'menunggu_pembayaran', NULL, '2026-11-03 20:18:00'),
(35, 12, 'diproses', 2, '2026-11-03 20:20:00'),
(36, 12, 'selesai', 2, '2026-11-03 20:28:00'),
(37, 13, 'menunggu_pembayaran', NULL, '2026-11-03 08:47:00'),
(38, 13, 'diproses', 2, '2026-11-03 08:49:00'),
(39, 13, 'selesai', 2, '2026-11-03 08:57:00'),
(40, 14, 'menunggu_pembayaran', NULL, '2026-11-04 16:49:00'),
(41, 14, 'diproses', 2, '2026-11-04 16:51:00'),
(42, 14, 'selesai', 2, '2026-11-04 16:59:00'),
(43, 15, 'menunggu_pembayaran', NULL, '2026-11-04 10:24:00'),
(44, 15, 'diproses', 2, '2026-11-04 10:26:00'),
(45, 15, 'selesai', 2, '2026-11-04 10:34:00'),
(46, 16, 'menunggu_pembayaran', NULL, '2026-11-04 16:06:00'),
(47, 16, 'diproses', 2, '2026-11-04 16:08:00'),
(48, 16, 'selesai', 2, '2026-11-04 16:16:00'),
(49, 17, 'menunggu_pembayaran', NULL, '2026-11-04 13:18:00'),
(50, 17, 'diproses', 2, '2026-11-04 13:20:00'),
(51, 17, 'selesai', 2, '2026-11-04 13:28:00'),
(52, 18, 'menunggu_pembayaran', NULL, '2026-11-04 19:32:00'),
(53, 18, 'diproses', 2, '2026-11-04 19:34:00'),
(54, 18, 'selesai', 2, '2026-11-04 19:42:00'),
(55, 19, 'menunggu_pembayaran', NULL, '2026-11-04 19:44:00'),
(56, 19, 'diproses', 2, '2026-11-04 19:46:00'),
(57, 19, 'selesai', 2, '2026-11-04 19:54:00'),
(58, 20, 'menunggu_pembayaran', NULL, '2026-11-05 18:28:00'),
(59, 20, 'diproses', 2, '2026-11-05 18:30:00'),
(60, 20, 'selesai', 2, '2026-11-05 18:38:00'),
(61, 21, 'menunggu_pembayaran', NULL, '2026-11-05 13:21:00'),
(62, 21, 'diproses', 2, '2026-11-05 13:23:00'),
(63, 21, 'selesai', 2, '2026-11-05 13:31:00'),
(64, 22, 'menunggu_pembayaran', NULL, '2026-11-06 14:02:00'),
(65, 22, 'diproses', 2, '2026-11-06 14:04:00'),
(66, 22, 'selesai', 2, '2026-11-06 14:12:00'),
(67, 23, 'menunggu_pembayaran', NULL, '2026-11-06 15:25:00'),
(68, 23, 'diproses', 2, '2026-11-06 15:27:00'),
(69, 23, 'selesai', 2, '2026-11-06 15:35:00'),
(70, 24, 'menunggu_pembayaran', NULL, '2026-11-06 20:23:00'),
(71, 24, 'diproses', 2, '2026-11-06 20:25:00'),
(72, 24, 'selesai', 2, '2026-11-06 20:33:00'),
(73, 25, 'menunggu_pembayaran', NULL, '2026-11-06 18:17:00'),
(74, 25, 'diproses', 2, '2026-11-06 18:19:00'),
(75, 25, 'selesai', 2, '2026-11-06 18:27:00'),
(76, 26, 'menunggu_pembayaran', NULL, '2026-11-06 08:50:00'),
(77, 26, 'diproses', 2, '2026-11-06 08:52:00'),
(78, 26, 'selesai', 2, '2026-11-06 09:00:00'),
(79, 27, 'menunggu_pembayaran', NULL, '2026-11-06 15:52:00'),
(80, 27, 'diproses', 2, '2026-11-06 15:54:00'),
(81, 27, 'selesai', 2, '2026-11-06 16:02:00'),
(82, 28, 'menunggu_pembayaran', NULL, '2026-11-07 11:45:00'),
(83, 28, 'diproses', 2, '2026-11-07 11:47:00'),
(84, 28, 'selesai', 2, '2026-11-07 11:55:00'),
(85, 29, 'menunggu_pembayaran', NULL, '2026-11-07 20:33:00'),
(86, 29, 'diproses', 2, '2026-11-07 20:35:00'),
(87, 29, 'selesai', 2, '2026-11-07 20:43:00'),
(88, 30, 'menunggu_pembayaran', NULL, '2026-11-07 21:23:00'),
(89, 30, 'diproses', 2, '2026-11-07 21:25:00'),
(90, 30, 'selesai', 2, '2026-11-07 21:33:00'),
(91, 31, 'menunggu_pembayaran', NULL, '2026-11-07 17:18:00'),
(92, 31, 'diproses', 2, '2026-11-07 17:20:00'),
(93, 31, 'selesai', 2, '2026-11-07 17:28:00'),
(94, 32, 'menunggu_pembayaran', NULL, '2026-11-07 08:54:00'),
(95, 32, 'diproses', 2, '2026-11-07 08:56:00'),
(96, 32, 'selesai', 2, '2026-11-07 09:04:00'),
(97, 33, 'menunggu_pembayaran', NULL, '2026-11-07 18:52:00'),
(98, 33, 'diproses', 2, '2026-11-07 18:54:00'),
(99, 33, 'selesai', 2, '2026-11-07 19:02:00'),
(100, 34, 'menunggu_pembayaran', NULL, '2026-11-08 12:43:00'),
(101, 34, 'diproses', 2, '2026-11-08 12:45:00'),
(102, 34, 'selesai', 2, '2026-11-08 12:53:00'),
(103, 35, 'menunggu_pembayaran', NULL, '2026-11-08 11:57:00'),
(104, 35, 'diproses', 2, '2026-11-08 11:59:00'),
(105, 35, 'selesai', 2, '2026-11-08 12:07:00'),
(106, 36, 'menunggu_pembayaran', NULL, '2026-11-08 21:42:00'),
(107, 36, 'diproses', 2, '2026-11-08 21:44:00'),
(108, 36, 'selesai', 2, '2026-11-08 21:52:00'),
(109, 37, 'menunggu_pembayaran', NULL, '2026-11-08 09:12:00'),
(110, 37, 'diproses', 2, '2026-11-08 09:14:00'),
(111, 37, 'selesai', 2, '2026-11-08 09:22:00'),
(112, 38, 'menunggu_pembayaran', NULL, '2026-11-08 10:41:00'),
(113, 38, 'diproses', 2, '2026-11-08 10:43:00'),
(114, 38, 'selesai', 2, '2026-11-08 10:51:00'),
(115, 39, 'menunggu_pembayaran', NULL, '2026-11-09 20:47:00'),
(116, 39, 'diproses', 2, '2026-11-09 20:49:00'),
(117, 39, 'selesai', 2, '2026-11-09 20:57:00'),
(118, 40, 'menunggu_pembayaran', NULL, '2026-11-09 13:14:00'),
(119, 40, 'diproses', 2, '2026-11-09 13:16:00'),
(120, 40, 'selesai', 2, '2026-11-09 13:24:00'),
(121, 41, 'menunggu_pembayaran', NULL, '2026-11-09 21:45:00'),
(122, 41, 'diproses', 2, '2026-11-09 21:47:00'),
(123, 41, 'selesai', 2, '2026-11-09 21:55:00'),
(124, 42, 'menunggu_pembayaran', NULL, '2026-11-09 11:09:00'),
(125, 42, 'diproses', 2, '2026-11-09 11:11:00'),
(126, 42, 'selesai', 2, '2026-11-09 11:19:00'),
(127, 43, 'menunggu_pembayaran', NULL, '2026-11-10 15:29:00'),
(128, 43, 'diproses', 2, '2026-11-10 15:31:00'),
(129, 43, 'selesai', 2, '2026-11-10 15:39:00'),
(130, 44, 'menunggu_pembayaran', NULL, '2026-11-10 18:08:00'),
(131, 44, 'diproses', 2, '2026-11-10 18:10:00'),
(132, 44, 'selesai', 2, '2026-11-10 18:18:00'),
(133, 45, 'menunggu_pembayaran', NULL, '2026-11-11 09:16:00'),
(134, 45, 'diproses', 2, '2026-11-11 09:18:00'),
(135, 45, 'selesai', 2, '2026-11-11 09:26:00'),
(136, 46, 'menunggu_pembayaran', NULL, '2026-11-11 20:41:00'),
(137, 46, 'diproses', 2, '2026-11-11 20:43:00'),
(138, 46, 'selesai', 2, '2026-11-11 20:51:00'),
(139, 47, 'menunggu_pembayaran', NULL, '2026-11-11 13:04:00'),
(140, 47, 'diproses', 2, '2026-11-11 13:06:00'),
(141, 47, 'selesai', 2, '2026-11-11 13:14:00'),
(142, 48, 'menunggu_pembayaran', NULL, '2026-11-12 21:52:00'),
(143, 48, 'diproses', 2, '2026-11-12 21:54:00'),
(144, 48, 'selesai', 2, '2026-11-12 22:02:00'),
(145, 49, 'menunggu_pembayaran', NULL, '2026-11-12 17:32:00'),
(146, 49, 'diproses', 2, '2026-11-12 17:34:00'),
(147, 49, 'selesai', 2, '2026-11-12 17:42:00'),
(148, 50, 'menunggu_pembayaran', NULL, '2026-11-13 12:34:00'),
(149, 50, 'diproses', 2, '2026-11-13 12:36:00'),
(150, 50, 'selesai', 2, '2026-11-13 12:44:00'),
(151, 51, 'menunggu_pembayaran', NULL, '2026-11-13 12:27:00'),
(152, 51, 'diproses', 2, '2026-11-13 12:29:00'),
(153, 51, 'selesai', 2, '2026-11-13 12:37:00'),
(154, 52, 'menunggu_pembayaran', NULL, '2026-11-14 19:52:00'),
(155, 52, 'diproses', 2, '2026-11-14 19:54:00'),
(156, 52, 'selesai', 2, '2026-11-14 20:02:00'),
(157, 53, 'menunggu_pembayaran', NULL, '2026-11-14 20:30:00'),
(158, 53, 'diproses', 2, '2026-11-14 20:32:00'),
(159, 53, 'selesai', 2, '2026-11-14 20:40:00'),
(160, 54, 'menunggu_pembayaran', NULL, '2026-11-14 21:41:00'),
(161, 54, 'diproses', 2, '2026-11-14 21:43:00'),
(162, 54, 'selesai', 2, '2026-11-14 21:51:00'),
(163, 55, 'menunggu_pembayaran', NULL, '2026-11-15 15:48:00'),
(164, 55, 'diproses', 2, '2026-11-15 15:50:00'),
(165, 55, 'selesai', 2, '2026-11-15 15:58:00'),
(166, 56, 'menunggu_pembayaran', NULL, '2026-11-15 18:57:00'),
(167, 56, 'diproses', 2, '2026-11-15 18:59:00'),
(168, 56, 'selesai', 2, '2026-11-15 19:07:00'),
(169, 57, 'menunggu_pembayaran', NULL, '2026-11-16 15:57:00'),
(170, 57, 'diproses', 2, '2026-11-16 15:59:00'),
(171, 57, 'selesai', 2, '2026-11-16 16:07:00'),
(172, 58, 'menunggu_pembayaran', NULL, '2026-11-16 20:20:00'),
(173, 58, 'diproses', 2, '2026-11-16 20:22:00'),
(174, 58, 'selesai', 2, '2026-11-16 20:30:00'),
(175, 59, 'menunggu_pembayaran', NULL, '2026-11-17 09:34:00'),
(176, 59, 'diproses', 2, '2026-11-17 09:36:00'),
(177, 59, 'selesai', 2, '2026-11-17 09:44:00'),
(178, 60, 'menunggu_pembayaran', NULL, '2026-11-17 14:12:00'),
(179, 60, 'diproses', 2, '2026-11-17 14:14:00'),
(180, 60, 'selesai', 2, '2026-11-17 14:22:00'),
(181, 61, 'menunggu_pembayaran', NULL, '2026-11-17 14:02:00'),
(182, 61, 'diproses', 2, '2026-11-17 14:04:00'),
(183, 61, 'selesai', 2, '2026-11-17 14:12:00'),
(184, 62, 'menunggu_pembayaran', NULL, '2026-11-17 09:39:00'),
(185, 62, 'diproses', 2, '2026-11-17 09:41:00'),
(186, 62, 'selesai', 2, '2026-11-17 09:49:00'),
(187, 63, 'menunggu_pembayaran', NULL, '2026-11-18 11:32:00'),
(188, 63, 'diproses', 2, '2026-11-18 11:34:00'),
(189, 63, 'selesai', 2, '2026-11-18 11:42:00'),
(190, 64, 'menunggu_pembayaran', NULL, '2026-11-18 13:00:00'),
(191, 64, 'diproses', 2, '2026-11-18 13:02:00'),
(192, 64, 'selesai', 2, '2026-11-18 13:10:00'),
(193, 65, 'menunggu_pembayaran', NULL, '2026-11-19 13:01:00'),
(194, 65, 'diproses', 2, '2026-11-19 13:03:00'),
(195, 65, 'selesai', 2, '2026-11-19 13:11:00'),
(196, 66, 'menunggu_pembayaran', NULL, '2026-11-19 19:04:00'),
(197, 66, 'diproses', 2, '2026-11-19 19:06:00'),
(198, 66, 'selesai', 2, '2026-11-19 19:14:00'),
(199, 67, 'menunggu_pembayaran', NULL, '2026-11-19 13:26:00'),
(200, 67, 'diproses', 2, '2026-11-19 13:28:00'),
(201, 67, 'selesai', 2, '2026-11-19 13:36:00'),
(202, 68, 'menunggu_pembayaran', NULL, '2026-11-20 18:38:00'),
(203, 68, 'diproses', 2, '2026-11-20 18:40:00'),
(204, 68, 'selesai', 2, '2026-11-20 18:48:00'),
(205, 69, 'menunggu_pembayaran', NULL, '2026-11-20 11:16:00'),
(206, 69, 'diproses', 2, '2026-11-20 11:18:00'),
(207, 69, 'selesai', 2, '2026-11-20 11:26:00'),
(208, 70, 'menunggu_pembayaran', NULL, '2026-11-20 20:32:00'),
(209, 70, 'diproses', 2, '2026-11-20 20:34:00'),
(210, 70, 'selesai', 2, '2026-11-20 20:42:00'),
(211, 71, 'menunggu_pembayaran', NULL, '2026-11-21 19:53:00'),
(212, 71, 'diproses', 2, '2026-11-21 19:55:00'),
(213, 71, 'selesai', 2, '2026-11-21 20:03:00'),
(214, 72, 'menunggu_pembayaran', NULL, '2026-11-21 13:08:00'),
(215, 72, 'diproses', 2, '2026-11-21 13:10:00'),
(216, 72, 'selesai', 2, '2026-11-21 13:18:00'),
(217, 73, 'menunggu_pembayaran', NULL, '2026-11-21 08:09:00'),
(218, 73, 'diproses', 2, '2026-11-21 08:11:00'),
(219, 73, 'selesai', 2, '2026-11-21 08:19:00'),
(220, 74, 'menunggu_pembayaran', NULL, '2026-11-21 17:10:00'),
(221, 74, 'diproses', 2, '2026-11-21 17:12:00'),
(222, 74, 'selesai', 2, '2026-11-21 17:20:00'),
(223, 75, 'menunggu_pembayaran', NULL, '2026-11-21 19:49:00'),
(224, 75, 'diproses', 2, '2026-11-21 19:51:00'),
(225, 75, 'selesai', 2, '2026-11-21 19:59:00'),
(226, 76, 'menunggu_pembayaran', NULL, '2026-11-21 17:42:00'),
(227, 76, 'diproses', 2, '2026-11-21 17:44:00'),
(228, 76, 'selesai', 2, '2026-11-21 17:52:00'),
(229, 77, 'menunggu_pembayaran', NULL, '2026-11-22 19:44:00'),
(230, 77, 'diproses', 2, '2026-11-22 19:46:00'),
(231, 77, 'selesai', 2, '2026-11-22 19:54:00'),
(232, 78, 'menunggu_pembayaran', NULL, '2026-11-22 13:14:00'),
(233, 78, 'diproses', 2, '2026-11-22 13:16:00'),
(234, 78, 'selesai', 2, '2026-11-22 13:24:00'),
(235, 79, 'menunggu_pembayaran', NULL, '2026-11-23 21:23:00'),
(236, 79, 'diproses', 2, '2026-11-23 21:25:00'),
(237, 79, 'selesai', 2, '2026-11-23 21:33:00'),
(238, 80, 'menunggu_pembayaran', NULL, '2026-11-23 14:52:00'),
(239, 80, 'diproses', 2, '2026-11-23 14:54:00'),
(240, 80, 'selesai', 2, '2026-11-23 15:02:00'),
(241, 81, 'menunggu_pembayaran', NULL, '2026-11-23 08:30:00'),
(242, 81, 'diproses', 2, '2026-11-23 08:32:00'),
(243, 81, 'selesai', 2, '2026-11-23 08:40:00'),
(244, 82, 'menunggu_pembayaran', NULL, '2026-11-23 18:46:00'),
(245, 82, 'diproses', 2, '2026-11-23 18:48:00'),
(246, 82, 'selesai', 2, '2026-11-23 18:56:00'),
(247, 83, 'menunggu_pembayaran', NULL, '2026-11-23 10:28:00'),
(248, 83, 'diproses', 2, '2026-11-23 10:30:00'),
(249, 83, 'selesai', 2, '2026-11-23 10:38:00'),
(250, 84, 'menunggu_pembayaran', NULL, '2026-11-24 20:40:00'),
(251, 84, 'diproses', 2, '2026-11-24 20:42:00'),
(252, 84, 'selesai', 2, '2026-11-24 20:50:00'),
(253, 85, 'menunggu_pembayaran', NULL, '2026-11-24 16:21:00'),
(254, 85, 'diproses', 2, '2026-11-24 16:23:00'),
(255, 85, 'selesai', 2, '2026-11-24 16:31:00'),
(256, 86, 'menunggu_pembayaran', NULL, '2026-11-24 16:53:00'),
(257, 86, 'diproses', 2, '2026-11-24 16:55:00'),
(258, 86, 'selesai', 2, '2026-11-24 17:03:00'),
(259, 87, 'menunggu_pembayaran', NULL, '2026-11-24 09:01:00'),
(260, 87, 'diproses', 2, '2026-11-24 09:03:00'),
(261, 87, 'selesai', 2, '2026-11-24 09:11:00'),
(262, 88, 'menunggu_pembayaran', NULL, '2026-11-24 17:33:00'),
(263, 88, 'diproses', 2, '2026-11-24 17:35:00'),
(264, 88, 'selesai', 2, '2026-11-24 17:43:00'),
(265, 89, 'menunggu_pembayaran', NULL, '2026-11-25 13:16:00'),
(266, 89, 'diproses', 2, '2026-11-25 13:18:00'),
(267, 89, 'selesai', 2, '2026-11-25 13:26:00'),
(268, 90, 'menunggu_pembayaran', NULL, '2026-11-25 13:57:00'),
(269, 90, 'diproses', 2, '2026-11-25 13:59:00'),
(270, 90, 'selesai', 2, '2026-11-25 14:07:00'),
(271, 91, 'menunggu_pembayaran', NULL, '2026-11-26 16:20:00'),
(272, 91, 'diproses', 2, '2026-11-26 16:22:00'),
(273, 91, 'selesai', 2, '2026-11-26 16:30:00'),
(274, 92, 'menunggu_pembayaran', NULL, '2026-11-26 09:49:00'),
(275, 92, 'diproses', 2, '2026-11-26 09:51:00'),
(276, 92, 'selesai', 2, '2026-11-26 09:59:00'),
(277, 93, 'menunggu_pembayaran', NULL, '2026-11-26 20:39:00'),
(278, 93, 'diproses', 2, '2026-11-26 20:41:00'),
(279, 93, 'selesai', 2, '2026-11-26 20:49:00'),
(280, 94, 'menunggu_pembayaran', NULL, '2026-11-26 13:57:00'),
(281, 94, 'diproses', 2, '2026-11-26 13:59:00'),
(282, 94, 'selesai', 2, '2026-11-26 14:07:00'),
(283, 95, 'menunggu_pembayaran', NULL, '2026-11-27 16:08:00'),
(284, 95, 'diproses', 2, '2026-11-27 16:10:00'),
(285, 95, 'selesai', 2, '2026-11-27 16:18:00'),
(286, 96, 'menunggu_pembayaran', NULL, '2026-11-27 20:30:00'),
(287, 96, 'diproses', 2, '2026-11-27 20:32:00'),
(288, 96, 'selesai', 2, '2026-11-27 20:40:00'),
(289, 97, 'menunggu_pembayaran', NULL, '2026-11-28 16:08:00'),
(290, 97, 'diproses', 2, '2026-11-28 16:10:00'),
(291, 97, 'selesai', 2, '2026-11-28 16:18:00'),
(292, 98, 'menunggu_pembayaran', NULL, '2026-11-28 17:58:00'),
(293, 98, 'diproses', 2, '2026-11-28 18:00:00'),
(294, 98, 'selesai', 2, '2026-11-28 18:08:00'),
(295, 99, 'menunggu_pembayaran', NULL, '2026-11-28 13:55:00'),
(296, 99, 'diproses', 2, '2026-11-28 13:57:00'),
(297, 99, 'selesai', 2, '2026-11-28 14:05:00'),
(298, 100, 'menunggu_pembayaran', NULL, '2026-11-28 18:24:00'),
(299, 100, 'diproses', 2, '2026-11-28 18:26:00'),
(300, 100, 'selesai', 2, '2026-11-28 18:34:00'),
(301, 101, 'menunggu_pembayaran', NULL, '2026-11-28 16:39:00'),
(302, 101, 'diproses', 2, '2026-11-28 16:41:00'),
(303, 101, 'selesai', 2, '2026-11-28 16:49:00'),
(304, 102, 'menunggu_pembayaran', NULL, '2026-11-28 14:12:00'),
(305, 102, 'diproses', 2, '2026-11-28 14:14:00'),
(306, 102, 'selesai', 2, '2026-11-28 14:22:00'),
(307, 103, 'menunggu_pembayaran', NULL, '2026-11-29 14:53:00'),
(308, 103, 'diproses', 2, '2026-11-29 14:55:00'),
(309, 103, 'selesai', 2, '2026-11-29 15:03:00'),
(310, 104, 'menunggu_pembayaran', NULL, '2026-11-29 20:02:00'),
(311, 104, 'diproses', 2, '2026-11-29 20:04:00'),
(312, 104, 'selesai', 2, '2026-11-29 20:12:00'),
(313, 105, 'menunggu_pembayaran', NULL, '2026-11-29 11:58:00'),
(314, 105, 'diproses', 2, '2026-11-29 12:00:00'),
(315, 105, 'selesai', 2, '2026-11-29 12:08:00'),
(316, 106, 'menunggu_pembayaran', NULL, '2026-12-03 13:10:50'),
(317, 106, 'dibatalkan', 2, '2026-12-03 13:12:14'),
(318, 107, 'menunggu_pembayaran', NULL, '2026-12-03 13:16:20'),
(319, 107, 'diproses', 2, '2026-12-03 13:32:03'),
(320, 107, 'selesai', 2, '2026-12-03 13:32:24'),
(321, 108, 'menunggu_pembayaran', NULL, '2026-12-03 13:33:56'),
(322, 109, 'menunggu_pembayaran', NULL, '2026-12-03 13:34:58'),
(323, 110, 'menunggu_pembayaran', NULL, '2026-12-05 16:18:00'),
(324, 111, 'menunggu_pembayaran', NULL, '2026-12-07 10:20:58'),
(325, 111, 'diproses', 2, '2026-12-07 10:21:28'),
(326, 111, 'selesai', 2, '2026-12-07 10:21:33'),
(327, 110, 'diproses', 2, '2026-12-07 10:22:12'),
(328, 110, 'dibatalkan', 2, '2026-12-07 10:22:23'),
(329, 112, 'menunggu_pembayaran', NULL, '2026-12-07 10:23:12'),
(330, 112, 'diproses', 2, '2026-12-07 10:23:22'),
(331, 112, 'selesai', 2, '2026-12-07 10:28:27'),
(332, 113, 'menunggu_pembayaran', NULL, '2026-12-10 12:49:20'),
(333, 113, 'diproses', 2, '2026-12-10 12:50:57'),
(334, 113, 'selesai', 2, '2026-12-10 12:51:24'),
(335, 109, 'dibatalkan', 2, '2026-12-10 13:48:05'),
(336, 108, 'dibatalkan', 2, '2026-12-10 13:48:11'),
(337, 114, 'menunggu_pembayaran', NULL, '2026-12-10 14:56:54'),
(338, 114, 'diproses', 2, '2026-12-10 14:57:25'),
(339, 114, 'selesai', 2, '2026-12-10 14:57:56');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `kode` varchar(20) NOT NULL,
  `category_id` int NOT NULL,
  `nama` varchar(120) NOT NULL,
  `deskripsi` varchar(500) DEFAULT NULL,
  `harga` int NOT NULL DEFAULT '0',
  `harga_modal` int NOT NULL DEFAULT '0',
  `foto` varchar(255) DEFAULT NULL,
  `tersedia` tinyint(1) NOT NULL DEFAULT '1',
  `dihapus` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `kode`, `category_id`, `nama`, `deskripsi`, `harga`, `harga_modal`, `foto`, `tersedia`, `dihapus`, `created_at`) VALUES
(1, 'PRD-001', 1, 'Kopi Susu SatuWATT', 'Espresso, susu segar, dan gula aren khas SatuWATT.', 18000, 11000, NULL, 1, 0, '2026-11-30 15:34:56'),
(2, 'PRD-002', 1, 'Americano', 'Espresso double shot dengan air, segar dan tegas.', 15000, 9000, NULL, 1, 0, '2026-11-30 15:34:56'),
(3, 'PRD-003', 1, 'Cappuccino', 'Espresso, susu steamed, dan foam tebal.', 20000, 12000, NULL, 1, 0, '2026-11-30 15:34:56'),
(4, 'PRD-004', 1, 'Caffe Latte', 'Espresso dengan susu steamed yang lembut.', 21000, 12500, NULL, 1, 0, '2026-11-30 15:34:56'),
(5, 'PRD-005', 1, 'Aren Latte', 'Latte dengan gula aren, manis legit.', 22000, 13000, NULL, 1, 0, '2026-11-30 15:34:56'),
(6, 'PRD-006', 1, 'Mochaccino', 'Perpaduan espresso, cokelat, dan susu.', 23000, 14000, NULL, 1, 0, '2026-11-30 15:34:56'),
(7, 'PRD-007', 2, 'Chocolate', 'Cokelat pekat dengan susu, cocok untuk semua usia.', 20000, 12000, NULL, 1, 0, '2026-11-30 15:34:56'),
(8, 'PRD-008', 2, 'Matcha Latte', 'Matcha Jepang dengan susu.', 22000, 13000, NULL, 0, 0, '2026-11-30 15:34:56'),
(9, 'PRD-009', 2, 'Red Velvet', 'Minuman red velvet creamy dengan topping krim.', 21000, 12500, NULL, 1, 0, '2026-11-30 15:34:56'),
(10, 'PRD-010', 2, 'Taro Latte', 'Taro ungu yang manis dan creamy.', 20000, 12000, NULL, 1, 0, '2026-11-30 15:34:56'),
(11, 'PRD-011', 2, 'Strawberry Yakult', 'Segar, asam manis stroberi dan yakult.', 20000, 12000, NULL, 1, 0, '2026-11-30 15:34:56'),
(12, 'PRD-012', 3, 'Milk Tea Original', 'Teh hitam dengan susu, klasik.', 17000, 10000, NULL, 1, 0, '2026-11-30 15:34:56'),
(13, 'PRD-013', 3, 'Brown Sugar Milk Tea', 'Milk tea dengan sirup brown sugar.', 19000, 11500, NULL, 1, 0, '2026-11-30 15:34:56'),
(14, 'PRD-014', 3, 'Hokkaido Milk Tea', 'Milk tea gaya Hokkaido, creamy.', 20000, 12000, NULL, 1, 0, '2026-11-30 15:34:56'),
(15, 'PRD-015', 3, 'Oolong Milk Tea', 'Teh oolong harum dengan susu.', 20000, 12000, NULL, 1, 0, '2026-11-30 15:34:56'),
(16, 'PRD-016', 4, 'Thai Tea Original', 'Thai tea manis khas dengan susu.', 16000, 9500, NULL, 1, 0, '2026-11-30 15:34:56'),
(17, 'PRD-017', 4, 'Thai Green Tea', 'Teh hijau Thailand yang segar.', 17000, 10000, NULL, 1, 0, '2026-11-30 15:34:56'),
(18, 'PRD-018', 4, 'Thai Tea Milk', 'Thai tea dengan susu lebih creamy.', 18000, 11000, NULL, 1, 0, '2026-11-30 15:34:56'),
(19, 'PRD-019', 5, 'French Fries', 'Kentang goreng renyah dengan saus.', 15000, 9000, NULL, 1, 0, '2026-11-30 15:34:56'),
(20, 'PRD-020', 5, 'Roti Bakar Cokelat Keju', 'Roti bakar tebal, cokelat dan keju leleh.', 16000, 9500, NULL, 1, 0, '2026-11-30 15:34:56'),
(21, 'PRD-021', 5, 'Pisang Goreng Keju', 'Pisang goreng krispi dengan taburan keju.', 14000, 8500, NULL, 1, 0, '2026-11-30 15:34:56'),
(22, 'PRD-022', 5, 'Dimsum Ayam (4 pcs)', 'Dimsum ayam kukus dengan saus sambal.', 18000, 11000, NULL, 1, 0, '2026-11-30 15:34:56'),
(23, 'PRD-023', 5, 'Croissant Butter', 'Croissant berlapis dengan aroma butter.', 18000, 11000, NULL, 1, 0, '2026-11-30 15:34:56'),
(24, 'PRD-024', 6, 'Liberica Tubruk', 'Kopi Liberica khas Kalimantan Barat, aroma kuat.', 15000, 9000, NULL, 1, 0, '2026-11-30 15:34:56'),
(25, 'PRD-025', 6, 'Liberica Susu', 'Liberica dengan susu, rasa nangka dan floral.', 19000, 11500, NULL, 1, 0, '2026-11-30 15:34:56'),
(26, 'PRD-026', 6, 'Liberica Aren', 'Liberica dengan gula aren.', 20000, 12000, NULL, 1, 0, '2026-11-30 15:34:56'),
(27, 'PRD-027', 6, 'V60 Liberica', 'Seduh manual V60, bersih dan aromatik.', 22000, 13000, NULL, 1, 0, '2026-11-30 15:34:56'),
(28, 'PRD-028', 7, 'Black Sugar Boba Milk', 'Susu segar, boba, dan sirup black sugar.', 22000, 13000, NULL, 1, 0, '2026-11-30 15:34:56'),
(29, 'PRD-029', 7, 'Black Sugar Boba Coffee', 'Kopi susu dengan boba black sugar.', 24000, 14500, NULL, 1, 0, '2026-11-30 15:34:56'),
(30, 'PRD-030', 7, 'Black Sugar Boba Tea', 'Teh susu dengan boba black sugar.', 21000, 12500, NULL, 1, 0, '2026-11-30 15:34:56'),
(31, 'PRD-031', 7, 'Black Sugar Boba Matcha', 'Matcha latte dengan boba black sugar.', 25000, 15000, NULL, 1, 0, '2026-11-30 15:34:56'),
(32, 'PRD-032', 8, 'Nasi Goreng Spesial', 'Nasi goreng dengan telur, ayam, dan acar.', 25000, 15000, NULL, 1, 0, '2026-11-30 15:34:56'),
(33, 'PRD-033', 8, 'Mie Goreng', 'Mie goreng bumbu khas dengan telur dan sayur.', 22000, 13000, NULL, 1, 0, '2026-11-30 15:34:56'),
(34, 'PRD-034', 8, 'Ayam Geprek', 'Ayam crispy geprek sambal bawang dengan nasi.', 24000, 14500, NULL, 1, 0, '2026-11-30 15:34:56'),
(35, 'PRD-035', 8, 'Chicken Katsu Rice', 'Ayam katsu renyah dengan saus dan nasi.', 27000, 16000, NULL, 1, 0, '2026-11-30 15:34:56'),
(36, 'PRD-036', 8, 'Nasi Ayam Teriyaki', 'Ayam teriyaki dengan nasi dan sayuran.', 26000, 15500, NULL, 1, 0, '2026-11-30 15:34:56'),
(37, 'PRD-037', 8, 'Spaghetti Bolognese', 'Spaghetti saus daging bolognese.', 28000, 17000, NULL, 1, 0, '2026-11-30 15:34:56'),
(40, 'PRD-038', 1, 'kicau', NULL, 20000, 12000, NULL, 1, 0, '2026-11-30 16:27:43'),
(41, 'PRD-041', 11, 'dessert1', NULL, 20000, 10000, NULL, 1, 0, '2026-12-10 15:01:01');

-- --------------------------------------------------------

--
-- Table structure for table `product_option_groups`
--

CREATE TABLE `product_option_groups` (
  `product_id` int NOT NULL,
  `group_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `product_option_groups`
--

INSERT INTO `product_option_groups` (`product_id`, `group_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 1),
(10, 1),
(11, 1),
(12, 1),
(13, 1),
(14, 1),
(15, 1),
(16, 1),
(17, 1),
(18, 1),
(24, 1),
(25, 1),
(26, 1),
(27, 1),
(28, 1),
(29, 1),
(30, 1),
(31, 1),
(40, 1),
(1, 2),
(2, 2),
(3, 2),
(4, 2),
(5, 2),
(6, 2),
(7, 2),
(8, 2),
(9, 2),
(10, 2),
(11, 2),
(12, 2),
(13, 2),
(14, 2),
(15, 2),
(16, 2),
(17, 2),
(18, 2),
(24, 2),
(25, 2),
(26, 2),
(27, 2),
(28, 2),
(29, 2),
(30, 2),
(31, 2),
(1, 3),
(2, 3),
(3, 3),
(4, 3),
(5, 3),
(6, 3),
(7, 3),
(8, 3),
(9, 3),
(10, 3),
(11, 3),
(12, 3),
(13, 3),
(14, 3),
(15, 3),
(16, 3),
(17, 3),
(18, 3),
(24, 3),
(25, 3),
(26, 3),
(27, 3),
(28, 3),
(29, 3),
(30, 3),
(31, 3),
(1, 4),
(2, 4),
(3, 4),
(4, 4),
(5, 4),
(6, 4),
(7, 4),
(8, 4),
(9, 4),
(10, 4),
(11, 4),
(12, 4),
(13, 4),
(14, 4),
(15, 4),
(16, 4),
(17, 4),
(18, 4),
(24, 4),
(25, 4),
(26, 4),
(27, 4),
(28, 4),
(29, 4),
(30, 4),
(31, 4),
(7, 5),
(8, 5),
(9, 5),
(10, 5),
(11, 5),
(12, 5),
(13, 5),
(14, 5),
(15, 5),
(16, 5),
(17, 5),
(18, 5),
(32, 6),
(33, 6),
(34, 6),
(35, 6),
(36, 6),
(37, 6),
(32, 7),
(33, 7),
(34, 7),
(35, 7),
(36, 7),
(37, 7);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tanggal` (`tanggal`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `telepon` (`telepon`);

--
-- Indexes for table `options`
--
ALTER TABLE `options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `group_id` (`group_id`);

--
-- Indexes for table `option_groups`
--
ALTER TABLE `option_groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor` (`nomor`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_dibayar` (`dibayar_at`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `dikonfirmasi_oleh` (`dikonfirmasi_oleh`);

--
-- Indexes for table `order_counter`
--
ALTER TABLE `order_counter`
  ADD PRIMARY KEY (`tanggal`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `order_status_log`
--
ALTER TABLE `order_status_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `product_option_groups`
--
ALTER TABLE `product_option_groups`
  ADD PRIMARY KEY (`product_id`,`group_id`),
  ADD KEY `group_id` (`group_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `options`
--
ALTER TABLE `options`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `option_groups`
--
ALTER TABLE `option_groups`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=210;

--
-- AUTO_INCREMENT for table `order_status_log`
--
ALTER TABLE `order_status_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=340;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `options`
--
ALTER TABLE `options`
  ADD CONSTRAINT `options_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `option_groups` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`dikonfirmasi_oleh`) REFERENCES `employees` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_status_log`
--
ALTER TABLE `order_status_log`
  ADD CONSTRAINT `order_status_log_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_status_log_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `product_option_groups`
--
ALTER TABLE `product_option_groups`
  ADD CONSTRAINT `product_option_groups_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_option_groups_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `option_groups` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
