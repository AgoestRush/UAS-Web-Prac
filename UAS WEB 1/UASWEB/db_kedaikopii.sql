-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Jun 13, 2026 at 04:15 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_kedaikopii`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_menu`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(1, 1, 1, 1, 15000.00, 15000.00),
(2, 1, 2, 1, 22000.00, 22000.00),
(3, 2, 2, 1, 22000.00, 22000.00),
(4, 3, 1, 1, 15000.00, 15000.00),
(5, 3, 2, 1, 22000.00, 22000.00),
(6, 5, 2, 1, 22000.00, 22000.00),
(7, 5, 1, 1, 15000.00, 15000.00),
(8, 5, 3, 1, 25000.00, 25000.00),
(22, 17, 3, 1, 25000.00, 25000.00),
(23, 17, 2, 1, 22000.00, 22000.00),
(24, 17, 1, 1, 15000.00, 15000.00),
(25, 18, 3, 1, 25000.00, 25000.00),
(26, 19, 1, 1, 15000.00, 15000.00),
(27, 19, 2, 1, 22000.00, 22000.00),
(28, 20, 3, 1, 25000.00, 25000.00),
(29, 21, 1, 1, 15000.00, 15000.00),
(30, 21, 2, 1, 22000.00, 22000.00),
(31, 22, 2, 1, 22000.00, 22000.00);

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id_menu` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(10,2) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `nama_menu`, `deskripsi`, `harga`, `kategori`, `is_active`) VALUES
(1, 'Espresso', 'Kopi hitam murni pekat', 15000.00, 'Coffee', 1),
(2, 'Cafe Latte', 'Espresso dengan susu murni', 22000.00, 'Coffee', 1),
(3, 'Caramel Macchiato', 'Kopi susu dengan sirup karamel', 25000.00, 'Coffee', 1);

-- --------------------------------------------------------

--
-- Table structure for table `poin_customer`
--

CREATE TABLE `poin_customer` (
  `id_poin` int(11) NOT NULL,
  `id_customer` int(11) NOT NULL,
  `total_poin` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `poin_customer`
--

INSERT INTO `poin_customer` (`id_poin`, `id_customer`, `total_poin`, `updated_at`) VALUES
(1, 3, 169, '2026-06-13 13:54:38'),
(2, 5, 129, '2026-06-13 13:57:10'),
(9, 7, 37, '2026-06-13 14:08:17');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_poin`
--

CREATE TABLE `riwayat_poin` (
  `id_riwayat` int(11) NOT NULL,
  `id_customer` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `poin_didapat` int(11) NOT NULL,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `riwayat_poin`
--

INSERT INTO `riwayat_poin` (`id_riwayat`, `id_customer`, `id_transaksi`, `poin_didapat`, `tanggal`) VALUES
(1, 3, 3, 37, '2026-06-12 10:33:53'),
(2, 5, 5, 62, '2026-06-13 08:22:59'),
(7, 3, 17, 62, '2026-06-13 13:54:18'),
(8, 3, 18, 25, '2026-06-13 13:54:38'),
(9, 5, 19, 37, '2026-06-13 13:57:10'),
(10, 7, 21, 37, '2026-06-13 14:08:17');

-- --------------------------------------------------------

--
-- Table structure for table `stok`
--

CREATE TABLE `stok` (
  `id_stok` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `jumlah_stok` int(11) DEFAULT 0,
  `stok_minimum` int(11) DEFAULT 5,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `stok`
--

INSERT INTO `stok` (`id_stok`, `id_menu`, `jumlah_stok`, `stok_minimum`, `updated_at`, `updated_by`) VALUES
(1, 1, 10, 5, '2026-06-13 14:11:24', 1),
(2, 2, 7, 5, '2026-06-13 14:08:38', 1),
(3, 3, 4, 5, '2026-06-13 13:57:29', 1);

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `id_kasir` int(11) DEFAULT NULL,
  `id_customer` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `total_harga` decimal(10,2) NOT NULL,
  `nominal_bayar` decimal(10,2) DEFAULT NULL,
  `kembalian` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','selesai','batal') DEFAULT 'selesai',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_kasir`, `id_customer`, `tanggal`, `total_harga`, `nominal_bayar`, `kembalian`, `status`, `created_at`) VALUES
(1, 2, NULL, '2026-06-06', 37000.00, 50000.00, 13000.00, 'selesai', '2026-06-05 22:52:52'),
(2, 2, NULL, '2026-06-06', 22000.00, 50000.00, 28000.00, 'selesai', '2026-06-05 22:54:57'),
(3, 2, 3, '2026-06-12', 37000.00, 38000.00, 1000.00, 'selesai', '2026-06-12 10:33:53'),
(5, 2, 5, '2026-06-13', 62000.00, 65000.00, 3000.00, 'selesai', '2026-06-13 08:22:59'),
(17, 2, 3, '2026-06-13', 62000.00, 100000.00, 38000.00, 'selesai', '2026-06-13 13:48:55'),
(18, 2, 3, '2026-06-13', 25000.00, 50000.00, 25000.00, 'selesai', '2026-06-13 13:52:29'),
(19, 2, 5, '2026-06-13', 37000.00, 50000.00, 13000.00, 'selesai', '2026-06-13 13:56:26'),
(20, 2, NULL, '2026-06-13', 25000.00, 30000.00, 5000.00, 'selesai', '2026-06-13 13:57:29'),
(21, 2, 7, '2026-06-13', 37000.00, 37000.00, 0.00, 'selesai', '2026-06-13 14:07:15'),
(22, 2, NULL, '2026-06-13', 22000.00, 25000.00, 3000.00, 'selesai', '2026-06-13 14:08:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_user` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir','pelanggan') NOT NULL DEFAULT 'pelanggan',
  `login_attempts` int(11) DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_user`, `username`, `email`, `password`, `role`, `login_attempts`, `lockout_until`, `created_at`) VALUES
(1, 'Agus Admin', 'admin', 'admin@kedai.com', 'admin123', 'admin', 0, NULL, '2026-06-05 22:35:53'),
(2, 'Didan Kasir', 'kasir', 'kasir@kedai.com', 'kasir123', 'kasir', 0, NULL, '2026-06-05 22:35:53'),
(3, 'Pelanggan Setia', 'pembeli', 'customer@gmail.com', 'pembeli123', 'pelanggan', 0, NULL, '2026-06-05 22:35:53'),
(5, 'zaka widada', 'jaka', 'jaka@gmail.com', 'jaka123', 'pelanggan', 0, NULL, '2026-06-12 11:46:57'),
(6, 'adee', 'adu', 'ade@gmail.com', 'ade123', 'pelanggan', 0, NULL, '2026-06-13 14:01:46'),
(7, 'naufal rafi', 'naufal', 'naufal@gmail.com', 'naufal123', 'pelanggan', 0, NULL, '2026-06-13 14:06:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_menu` (`id_menu`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`);

--
-- Indexes for table `poin_customer`
--
ALTER TABLE `poin_customer`
  ADD PRIMARY KEY (`id_poin`),
  ADD UNIQUE KEY `id_customer` (`id_customer`);

--
-- Indexes for table `riwayat_poin`
--
ALTER TABLE `riwayat_poin`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_customer` (`id_customer`),
  ADD KEY `id_transaksi` (`id_transaksi`);

--
-- Indexes for table `stok`
--
ALTER TABLE `stok`
  ADD PRIMARY KEY (`id_stok`),
  ADD KEY `id_menu` (`id_menu`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `id_kasir` (`id_kasir`),
  ADD KEY `id_customer` (`id_customer`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id_menu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `poin_customer`
--
ALTER TABLE `poin_customer`
  MODIFY `id_poin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `riwayat_poin`
--
ALTER TABLE `riwayat_poin`
  MODIFY `id_riwayat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `stok`
--
ALTER TABLE `stok`
  MODIFY `id_stok` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`);

--
-- Constraints for table `poin_customer`
--
ALTER TABLE `poin_customer`
  ADD CONSTRAINT `poin_customer_ibfk_1` FOREIGN KEY (`id_customer`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `riwayat_poin`
--
ALTER TABLE `riwayat_poin`
  ADD CONSTRAINT `riwayat_poin_ibfk_1` FOREIGN KEY (`id_customer`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `riwayat_poin_ibfk_2` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE;

--
-- Constraints for table `stok`
--
ALTER TABLE `stok`
  ADD CONSTRAINT `stok_ibfk_1` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE,
  ADD CONSTRAINT `stok_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_kasir`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`id_customer`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
