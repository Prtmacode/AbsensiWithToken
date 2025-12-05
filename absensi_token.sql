-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2025 at 04:08 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `absensi_token`
--

-- --------------------------------------------------------

--
-- Table structure for table `absensi`
--

CREATE TABLE `absensi` (
  `id` int(11) NOT NULL,
  `nim` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(100) DEFAULT NULL,
  `waktu_absen` datetime DEFAULT current_timestamp(),
  `tanggal` date NOT NULL,
  `token_code` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `absensi`
--

INSERT INTO `absensi` (`id`, `nim`, `nama`, `kelas`, `waktu_absen`, `tanggal`, `token_code`) VALUES
(1, '221011403055', 'Fito', NULL, '2025-12-02 10:22:20', '2025-12-02', 'FN7CDX'),
(2, '54545454', 'olaolaolaola', NULL, '2025-12-02 10:27:55', '2025-12-02', '5PH9LC'),
(3, '45454545457', 'kintantan', NULL, '2025-12-02 13:39:19', '2025-12-02', 'PXB27G'),
(4, '2222', 'Handika', NULL, '2025-12-02 14:00:10', '2025-12-02', '2NS9PZ'),
(5, '12121212', 'Udin', '07 TPLP 021', '2025-12-05 09:32:58', '2025-12-05', 'GJ7VW4');

-- --------------------------------------------------------

--
-- Table structure for table `dosen_users`
--

CREATE TABLE `dosen_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('master','dosen') NOT NULL DEFAULT 'dosen',
  `kelas` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dosen_users`
--

INSERT INTO `dosen_users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `kelas`, `created_at`) VALUES
(1, 'dosen', 'dosen123', 'Dosen Default', 'dosen', '07TPLP021', '2025-12-04 10:40:17'),
(2, 'master', 'master123', 'Master Admin', 'master', NULL, '2025-12-04 10:51:44'),
(5, 'Handika', 'handika123', 'Handika', 'dosen', '08 TPLM 001', '2025-12-05 02:32:26');

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `id` int(11) NOT NULL,
  `nama_kelas` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kelas`
--

INSERT INTO `kelas` (`id`, `nama_kelas`) VALUES
(1, '07 TPLP 021'),
(2, '08 TPLM 001');

-- --------------------------------------------------------

--
-- Table structure for table `tokens`
--

CREATE TABLE `tokens` (
  `id` int(11) NOT NULL,
  `token_code` varchar(20) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `kelas` varchar(100) DEFAULT NULL,
  `dosen` varchar(100) DEFAULT NULL,
  `valid_until` datetime NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tokens`
--

INSERT INTO `tokens` (`id`, `token_code`, `description`, `kelas`, `dosen`, `valid_until`, `is_active`, `created_by`, `created_at`) VALUES
(1, 'FN7CDX', NULL, NULL, NULL, '2025-12-02 10:31:45', 0, NULL, '2025-12-02 03:21:45'),
(2, '5PH9LC', '', NULL, NULL, '2025-12-02 10:28:12', 0, NULL, '2025-12-02 03:27:12'),
(3, 'PXB27G', '', NULL, NULL, '2025-12-02 13:47:38', 0, NULL, '2025-12-02 06:37:38'),
(4, 'CT9YJP', '', NULL, NULL, '2025-12-02 13:44:56', 0, NULL, '2025-12-02 06:43:56'),
(5, 'J289YA', '', NULL, NULL, '2025-12-02 13:48:27', 0, NULL, '2025-12-02 06:47:27'),
(6, 'BAHGQ6', '', NULL, NULL, '2025-12-02 13:58:14', 0, NULL, '2025-12-02 06:57:14'),
(7, '2NS9PZ', 'Pertemuan11', NULL, NULL, '2025-12-02 14:01:49', 0, NULL, '2025-12-02 06:59:49'),
(8, 'KMZBS5', 'Pertemuan 1', NULL, NULL, '2025-12-02 14:04:40', 0, NULL, '2025-12-02 07:03:40'),
(9, 'DVTYRE', 'Pertemuan1', '07 TPLP 021', NULL, '2025-12-02 14:41:27', 0, NULL, '2025-12-02 07:40:27'),
(10, '5EUCF9', 'Coding', '07 TPLP 021', 'Dosen Default', '2025-12-04 22:09:55', 0, 'dosen', '2025-12-04 15:08:55'),
(11, 'GJ7VW4', 'Pertemuan 2', '07 TPLP 021', 'Handika', '2025-12-05 09:33:46', 1, 'Handika', '2025-12-05 02:32:46');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dosen_users`
--
ALTER TABLE `dosen_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tokens`
--
ALTER TABLE `tokens`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `dosen_users`
--
ALTER TABLE `dosen_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tokens`
--
ALTER TABLE `tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
