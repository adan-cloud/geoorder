-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 08, 2026 at 04:32 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `geoorder`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id_admin` int NOT NULL,
  `nama_admin` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('owner','staff') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `nama_admin`, `username`, `password`, `role`) VALUES
(1, 'Damil', 'gogomil', '$2y$10$hncrcXYaOMANv1KthNfu2uuU9jbfu13OZUX7vP1s4uIwuoBTxjEQu', 'owner');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int NOT NULL,
  `id_pesanan` int NOT NULL,
  `id_menu` int NOT NULL,
  `jumlah` int NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_pesanan`, `id_menu`, `jumlah`, `harga`, `subtotal`) VALUES
(1, 1, 4, 1, 13000.00, 13000.00),
(2, 1, 72, 1, 5000.00, 5000.00),
(3, 2, 56, 1, 10000.00, 10000.00),
(4, 2, 53, 2, 10000.00, 20000.00),
(5, 3, 66, 1, 12000.00, 12000.00),
(6, 4, 53, 1, 10000.00, 10000.00),
(7, 5, 53, 1, 10000.00, 10000.00),
(8, 6, 55, 1, 10000.00, 10000.00);

-- --------------------------------------------------------

--
-- Table structure for table `lokasi_pesanan`
--

CREATE TABLE `lokasi_pesanan` (
  `id_lokasi` int NOT NULL,
  `id_pesanan` int NOT NULL,
  `alamat_pengantaran` text NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `lokasi` point NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `lokasi_pesanan`
--

INSERT INTO `lokasi_pesanan` (`id_lokasi`, `id_pesanan`, `alamat_pengantaran`, `latitude`, `longitude`, `lokasi`) VALUES
(1, 1, 'Alamat Simulasi Pelanggan', 2.0700000, 106.0900000, 0x000000000101000000f6285c8fc2855a408fc2f5285c8f0040),
(2, 2, 'kos santo', -2.0591370, 106.0751880, 0x0000000001010000004e4354e1cf845a4051dec7d11c7900c0),
(3, 3, 'kos pink', -2.0655210, 106.0779520, 0x00000000010100000019aa622afd845a40179cc1df2f8600c0),
(4, 4, 'kos santo', -2.0655210, 106.0779520, 0x00000000010100000019aa622afd845a40179cc1df2f8600c0),
(5, 5, 'kos santo', -2.0655210, 106.0779520, 0x00000000010100000019aa622afd845a40179cc1df2f8600c0),
(6, 6, 'kos 1', -2.0655210, 106.0779520, 0x00000000010100000019aa622afd845a40179cc1df2f8600c0);

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id_menu` int NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `harga` decimal(12,2) NOT NULL,
  `deskripsi` text,
  `gambar` varchar(255) DEFAULT NULL,
  `status_menu` enum('tersedia','habis') NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `nama_menu`, `kategori`, `harga`, `deskripsi`, `gambar`, `status_menu`) VALUES
(4, 'Nasi Goreng Biasa', 'Nasi Goreng', 13000.00, NULL, NULL, 'tersedia'),
(5, 'Nasi Goreng Telur', 'Nasi Goreng', 15000.00, NULL, NULL, 'tersedia'),
(6, 'Nasi Goreng Ayam', 'Nasi Goreng', 17000.00, NULL, NULL, 'tersedia'),
(7, 'Nasi Goreng Ikan Teri', 'Nasi Goreng', 15000.00, NULL, NULL, 'tersedia'),
(8, 'Nasi Goreng Bakso', 'Nasi Goreng', 15000.00, NULL, NULL, 'tersedia'),
(9, 'Nasi Goreng Sosis', 'Nasi Goreng', 15000.00, NULL, NULL, 'tersedia'),
(10, 'Nasi Goreng Hongkong Biasa', 'Nasi Goreng Hongkong', 13000.00, NULL, NULL, 'tersedia'),
(11, 'Nasi Goreng Hongkong Ayam', 'Nasi Goreng Hongkong', 17000.00, NULL, NULL, 'tersedia'),
(12, 'Nasi Goreng Hongkong Telur', 'Nasi Goreng Hongkong', 15000.00, NULL, NULL, 'tersedia'),
(13, 'Mie Goreng Biasa', 'Mie Goreng', 13000.00, NULL, NULL, 'tersedia'),
(14, 'Mie Goreng Telur', 'Mie Goreng', 15000.00, NULL, NULL, 'tersedia'),
(15, 'Mie Goreng Ayam', 'Mie Goreng', 17000.00, NULL, NULL, 'tersedia'),
(16, 'Mie Goreng Bakso', 'Mie Goreng', 15000.00, NULL, NULL, 'tersedia'),
(17, 'Mie Goreng Sosis', 'Mie Goreng', 15000.00, NULL, NULL, 'tersedia'),
(18, 'Kwetiaw Goreng Biasa', 'Kwetiaw Goreng', 13000.00, NULL, NULL, 'tersedia'),
(19, 'Kwetiaw Goreng Telur', 'Kwetiaw Goreng', 15000.00, NULL, NULL, 'tersedia'),
(20, 'Kwetiaw Goreng Ayam', 'Kwetiaw Goreng', 17000.00, NULL, NULL, 'tersedia'),
(21, 'Kwetiaw Goreng Bakso', 'Kwetiaw Goreng', 15000.00, NULL, NULL, 'tersedia'),
(22, 'Kwetiaw Goreng Sosis', 'Kwetiaw Goreng', 15000.00, NULL, NULL, 'tersedia'),
(23, 'Indomie Single Biasa', 'Indomie', 8000.00, 'Kuah atau goreng', NULL, 'tersedia'),
(24, 'Indomie Single Telur', 'Indomie', 10000.00, 'Kuah atau goreng', NULL, 'tersedia'),
(25, 'Indomie Double Telur', 'Indomie', 15000.00, 'Kuah atau goreng', NULL, 'tersedia'),
(26, 'Indomie Single Sosis Telur', 'Indomie', 15000.00, 'Kuah atau goreng', NULL, 'tersedia'),
(27, 'Nasi Putih', 'Nasi', 5000.00, NULL, NULL, 'tersedia'),
(28, 'Rice Bowl Chicken Mercon', 'Rice Bowl', 18000.00, NULL, NULL, 'tersedia'),
(29, 'Rice Bowl Chicken Teriyaki', 'Rice Bowl', 18000.00, NULL, NULL, 'tersedia'),
(30, 'Rice Bowl Chicken Katsu', 'Rice Bowl', 15000.00, NULL, NULL, 'tersedia'),
(31, 'Rice Bowl Cumi Asin', 'Rice Bowl', 18000.00, NULL, NULL, 'tersedia'),
(32, 'Nasi Ayam Goreng Sambal Geprek', 'Menu Spesial', 15000.00, NULL, NULL, 'tersedia'),
(33, 'Nasi Telur Ketua 1 Telur', 'Nasi Telur Ketua', 12000.00, NULL, NULL, 'tersedia'),
(34, 'Nasi Telur Ketua 2 Telur', 'Nasi Telur Ketua', 15000.00, NULL, NULL, 'tersedia'),
(35, 'Pempek', 'Snack', 10000.00, NULL, NULL, 'tersedia'),
(36, 'Bakwan Kampung', 'Snack', 10000.00, NULL, NULL, 'tersedia'),
(37, 'Bakwan Ayam', 'Snack', 10000.00, NULL, NULL, 'tersedia'),
(38, 'Nugget Goreng', 'Snack', 10000.00, NULL, NULL, 'tersedia'),
(39, 'Sosis Goreng', 'Snack', 10000.00, NULL, NULL, 'tersedia'),
(40, 'Pentol', 'Snack', 10000.00, NULL, NULL, 'tersedia'),
(41, 'Snack Platter', 'Snack', 15000.00, NULL, NULL, 'tersedia'),
(42, 'Pisang Goreng Original', 'Pisang Goreng', 10000.00, NULL, NULL, 'tersedia'),
(43, 'Pisang Goreng Keju', 'Pisang Goreng', 10000.00, NULL, NULL, 'tersedia'),
(44, 'Pisang Goreng Coklat', 'Pisang Goreng', 10000.00, NULL, NULL, 'tersedia'),
(45, 'Pisang Goreng Coklat Keju', 'Pisang Goreng', 12000.00, NULL, NULL, 'tersedia'),
(46, 'Kentang Goreng Original', 'Kentang Goreng', 10000.00, NULL, NULL, 'tersedia'),
(47, 'Kentang Goreng BBQ', 'Kentang Goreng', 12000.00, NULL, NULL, 'tersedia'),
(48, 'Kentang Goreng Jagung Bakar', 'Kentang Goreng', 12000.00, NULL, NULL, 'tersedia'),
(49, 'Ropang Mentega Gula', 'Ropang', 10000.00, NULL, NULL, 'tersedia'),
(50, 'Ropang Keju', 'Ropang', 10000.00, NULL, NULL, 'tersedia'),
(51, 'Ropang Coklat', 'Ropang', 10000.00, NULL, NULL, 'tersedia'),
(52, 'Ropang Coklat Keju', 'Ropang', 12000.00, NULL, NULL, 'tersedia'),
(53, 'Americano Ice', 'Coffee Series', 10000.00, NULL, NULL, 'tersedia'),
(54, 'Kopi Susu Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(55, 'Kopi Susu Hot', 'Coffee Series', 10000.00, NULL, NULL, 'tersedia'),
(56, 'Kopi Hitam Ice', 'Coffee Series', 10000.00, NULL, NULL, 'tersedia'),
(57, 'Kopi Hitam Hot', 'Coffee Series', 8000.00, NULL, NULL, 'tersedia'),
(58, 'Kopi Gula Aren Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(59, 'Vanilla Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(60, 'Vanilla Latte Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(61, 'Caramel Coffee Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(62, 'Hazelnut Coffee Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(63, 'Tiramisu Coffee Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(64, 'Cappuccino Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(65, 'Cappuccino Hot', 'Coffee Series', 10000.00, NULL, NULL, 'tersedia'),
(66, 'Coffee Latte Ice', 'Coffee Series', 12000.00, NULL, NULL, 'tersedia'),
(67, 'Teh Tarik Ice', 'Tea Series', 10000.00, NULL, NULL, 'tersedia'),
(68, 'Teh Tarik Hot', 'Tea Series', 8000.00, NULL, NULL, 'tersedia'),
(69, 'Teh Manis Ice', 'Tea Series', 5000.00, NULL, NULL, 'tersedia'),
(70, 'Teh Hijau Ice', 'Tea Series', 5000.00, NULL, NULL, 'tersedia'),
(71, 'Lemon Tea Ice', 'Tea Series', 8000.00, NULL, NULL, 'tersedia'),
(72, 'Es Jeruk Manis', 'Tea Series', 5000.00, NULL, NULL, 'tersedia'),
(73, 'Wedang Uwuh', 'Tea Series', 8000.00, NULL, NULL, 'tersedia'),
(74, 'Wedang Uwuh Susu', 'Tea Series', 10000.00, NULL, NULL, 'tersedia'),
(75, 'Extra Joss Susu', 'Energy Drink Series', 10000.00, NULL, NULL, 'tersedia'),
(76, 'Kuku Bima Susu', 'Energy Drink Series', 10000.00, NULL, NULL, 'tersedia'),
(77, 'Kuku Bima / Extra Joss', 'Energy Drink Series', 8000.00, NULL, NULL, 'tersedia'),
(78, 'Susu Ice', 'Milk Series', 10000.00, NULL, NULL, 'tersedia'),
(79, 'Susu Gula Aren Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(80, 'Greentea Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(81, 'Thaitea Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(82, 'Red Velvet Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(83, 'Matcha Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(84, 'Bubblegum Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(85, 'Milo Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(86, 'Susu Caramel Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(87, 'Dark Chocolate Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(88, 'Teh Susu Ice', 'Milk Series', 12000.00, NULL, NULL, 'tersedia'),
(89, 'Jus Alpukat', 'Juice Series', 10000.00, NULL, NULL, 'tersedia'),
(90, 'Jus Naga', 'Juice Series', 10000.00, NULL, NULL, 'tersedia'),
(91, 'Jus Mangga', 'Juice Series', 10000.00, NULL, NULL, 'tersedia'),
(92, 'Jus Semangka', 'Juice Series', 10000.00, NULL, NULL, 'tersedia'),
(93, 'Jus Melon', 'Juice Series', 10000.00, NULL, NULL, 'tersedia'),
(94, 'Jus Wortel', 'Juice Series', 10000.00, NULL, NULL, 'tersedia'),
(95, 'Air Mineral', 'Minuman Lainnya', 5000.00, NULL, NULL, 'tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` int NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `no_telepon` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama_pelanggan`, `no_telepon`) VALUES
(1, 'Pelanggan Contoh', '081234567890'),
(2, 'damil', '083189181260'),
(3, 'alna', '083189181260'),
(4, 'damil', '083189181260'),
(5, 'damil', '083189181260'),
(6, 'damil', '083189181260');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int NOT NULL,
  `id_warkop` int NOT NULL,
  `id_pelanggan` int NOT NULL,
  `id_admin` int DEFAULT NULL,
  `tanggal_pesanan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_harga` decimal(12,2) NOT NULL DEFAULT '0.00',
  `metode_pembayaran` enum('COD','Transfer') NOT NULL,
  `status_pembayaran` enum('belum_bayar','menunggu_konfirmasi','lunas') NOT NULL DEFAULT 'belum_bayar',
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `status_pesanan` enum('menunggu','diproses','diantar','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_warkop`, `id_pelanggan`, `id_admin`, `tanggal_pesanan`, `total_harga`, `metode_pembayaran`, `status_pembayaran`, `bukti_transfer`, `status_pesanan`) VALUES
(1, 1, 1, 1, '2026-11-03 14:16:12', 18000.00, 'COD', 'lunas', NULL, 'menunggu'),
(2, 1, 2, 1, '2026-12-08 04:50:36', 30000.00, 'Transfer', 'lunas', 'assets/uploads/bukti_pembayaran/bukti_20261207_215036_3d6639a480.jpg', 'menunggu'),
(3, 1, 3, 1, '2026-12-08 21:29:59', 12000.00, 'COD', 'lunas', NULL, 'menunggu'),
(4, 1, 4, 1, '2026-12-08 23:17:57', 10000.00, 'COD', 'lunas', NULL, 'menunggu'),
(5, 1, 5, NULL, '2026-12-08 23:23:17', 10000.00, 'COD', 'belum_bayar', NULL, 'menunggu'),
(6, 1, 6, NULL, '2026-12-08 23:26:14', 10000.00, 'COD', 'belum_bayar', NULL, 'menunggu');

-- --------------------------------------------------------

--
-- Table structure for table `warkop`
--

CREATE TABLE `warkop` (
  `id_warkop` int NOT NULL,
  `nama_warkop` varchar(100) NOT NULL,
  `alamat` text NOT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `lokasi` point NOT NULL,
  `batas_pengantaran` decimal(5,2) NOT NULL DEFAULT '5.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `warkop`
--

INSERT INTO `warkop` (`id_warkop`, `nama_warkop`, `alamat`, `no_telepon`, `lokasi`, `batas_pengantaran`) VALUES
(1, 'Warkop Ketua', 'Balun Ijuk, Kecamatan Merawang, Kabupaten Bangka', NULL, 0x0000000001010000004d3705cf70855a404a5770e31f7b00c0, 5.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_pesanan` (`id_pesanan`),
  ADD KEY `fk_detail_menu` (`id_menu`);

--
-- Indexes for table `lokasi_pesanan`
--
ALTER TABLE `lokasi_pesanan`
  ADD PRIMARY KEY (`id_lokasi`),
  ADD UNIQUE KEY `id_pesanan` (`id_pesanan`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `fk_pesanan_pelanggan` (`id_pelanggan`),
  ADD KEY `fk_pesanan_admin` (`id_admin`),
  ADD KEY `fk_pesanan_warkop` (`id_warkop`);

--
-- Indexes for table `warkop`
--
ALTER TABLE `warkop`
  ADD PRIMARY KEY (`id_warkop`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `lokasi_pesanan`
--
ALTER TABLE `lokasi_pesanan`
  MODIFY `id_lokasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id_menu` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `warkop`
--
ALTER TABLE `warkop`
  MODIFY `id_warkop` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`),
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE;

--
-- Constraints for table `lokasi_pesanan`
--
ALTER TABLE `lokasi_pesanan`
  ADD CONSTRAINT `fk_lokasi_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`),
  ADD CONSTRAINT `fk_pesanan_warkop` FOREIGN KEY (`id_warkop`) REFERENCES `warkop` (`id_warkop`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
