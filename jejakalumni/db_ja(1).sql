-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 29, 2026 at 01:03 PM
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
-- Database: `db_ja`
--

-- --------------------------------------------------------

--
-- Table structure for table `alumni`
--

CREATE TABLE `alumni` (
  `id` int(11) NOT NULL,
  `nis` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alumni`
--

INSERT INTO `alumni` (`id`, `nis`, `password`, `created_at`) VALUES
(1, '1234567890', 'alumni123', '2026-03-26 14:43:18'),
(2, '0987654321', 'alumni456', '2026-03-26 14:43:18');

-- --------------------------------------------------------

--
-- Table structure for table `data_pribadi`
--

CREATE TABLE `data_pribadi` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `lulusan_tahun` varchar(4) DEFAULT NULL,
  `jurusan_sma` varchar(100) DEFAULT NULL,
  `nomor_hp` varchar(15) DEFAULT NULL,
  `medsos` varchar(100) DEFAULT NULL,
  `lulusan_terakhir` varchar(100) DEFAULT NULL,
  `status_pekerjaan` enum('kuliah','selesai_kuliah','wirausaha','bekerja') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `data_pribadi`
--

INSERT INTO `data_pribadi` (`id`, `alumni_id`, `nama`, `tanggal_lahir`, `alamat`, `status`, `lulusan_tahun`, `jurusan_sma`, `nomor_hp`, `medsos`, `lulusan_terakhir`, `status_pekerjaan`, `created_at`) VALUES
(1, 1, 'Budi Santoso', '2000-01-15', 'Jl. Merdeka No. 10', 'Belum Menikah', '2018', 'IPA', '08123456789', '@budisantoso', 'SMA Negeri 1', 'bekerja', '2026-03-26 14:43:18');

-- --------------------------------------------------------

--
-- Table structure for table `guru`
--

CREATE TABLE `guru` (
  `id` int(11) NOT NULL,
  `id_guru` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `guru`
--

INSERT INTO `guru` (`id`, `id_guru`, `password`, `created_at`) VALUES
(1, 'GURU001', 'guru123', '2026-03-26 14:43:18');

-- --------------------------------------------------------

--
-- Table structure for table `jawaban_alumni`
--

CREATE TABLE `jawaban_alumni` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `p1` text DEFAULT NULL,
  `p2` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jawaban_alumni`
--

INSERT INTO `jawaban_alumni` (`id`, `alumni_id`, `p1`, `p2`, `created_at`, `updated_at`) VALUES
(1, 1, 'sesuai', 'tidur', '2026-03-29 06:14:49', '2026-03-29 06:14:49');

-- --------------------------------------------------------

--
-- Table structure for table `status_bekerja`
--

CREATE TABLE `status_bekerja` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `negara_tempat_bekerja` varchar(50) NOT NULL,
  `nama_perusahaan` varchar(100) NOT NULL,
  `alamat_perusahaan` text DEFAULT NULL,
  `jabatan` varchar(100) NOT NULL,
  `mulai_bekerja` date NOT NULL,
  `gaji_perbulan` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `status_kuliah`
--

CREATE TABLE `status_kuliah` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `universitas` varchar(100) NOT NULL,
  `jurusan` varchar(100) NOT NULL,
  `semester` varchar(2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status_kuliah`
--

INSERT INTO `status_kuliah` (`id`, `alumni_id`, `universitas`, `jurusan`, `semester`, `created_at`) VALUES
(1, 1, '', '', '', '2026-03-29 06:14:49');

-- --------------------------------------------------------

--
-- Table structure for table `status_selesai_kuliah`
--

CREATE TABLE `status_selesai_kuliah` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `universitas` varchar(100) NOT NULL,
  `jurusan` varchar(100) NOT NULL,
  `semester` varchar(2) NOT NULL,
  `gelar_pendidikan` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `status_wirausaha`
--

CREATE TABLE `status_wirausaha` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `nama_usaha` varchar(100) NOT NULL,
  `bidang_usaha` varchar(100) NOT NULL,
  `mulai_usaha` date NOT NULL,
  `rata_penghasilan_perbulan` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alumni`
--
ALTER TABLE `alumni`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD UNIQUE KEY `nik_2` (`nis`),
  ADD UNIQUE KEY `nis_2` (`nis`);

--
-- Indexes for table `data_pribadi`
--
ALTER TABLE `data_pribadi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `alumni_id` (`alumni_id`);

--
-- Indexes for table `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `id_guru` (`id_guru`),
  ADD UNIQUE KEY `nik_2` (`id_guru`),
  ADD UNIQUE KEY `id_guru_2` (`id_guru`);

--
-- Indexes for table `jawaban_alumni`
--
ALTER TABLE `jawaban_alumni`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `alumni_id` (`alumni_id`);

--
-- Indexes for table `status_bekerja`
--
ALTER TABLE `status_bekerja`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alumni_id` (`alumni_id`);

--
-- Indexes for table `status_kuliah`
--
ALTER TABLE `status_kuliah`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alumni_id` (`alumni_id`);

--
-- Indexes for table `status_selesai_kuliah`
--
ALTER TABLE `status_selesai_kuliah`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alumni_id` (`alumni_id`);

--
-- Indexes for table `status_wirausaha`
--
ALTER TABLE `status_wirausaha`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alumni_id` (`alumni_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alumni`
--
ALTER TABLE `alumni`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `data_pribadi`
--
ALTER TABLE `data_pribadi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `guru`
--
ALTER TABLE `guru`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `jawaban_alumni`
--
ALTER TABLE `jawaban_alumni`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `status_bekerja`
--
ALTER TABLE `status_bekerja`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `status_kuliah`
--
ALTER TABLE `status_kuliah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `status_selesai_kuliah`
--
ALTER TABLE `status_selesai_kuliah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `status_wirausaha`
--
ALTER TABLE `status_wirausaha`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `data_pribadi`
--
ALTER TABLE `data_pribadi`
  ADD CONSTRAINT `data_pribadi_ibfk_1` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `jawaban_alumni`
--
ALTER TABLE `jawaban_alumni`
  ADD CONSTRAINT `jawaban_alumni_ibfk_1` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `status_bekerja`
--
ALTER TABLE `status_bekerja`
  ADD CONSTRAINT `status_bekerja_ibfk_1` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `status_kuliah`
--
ALTER TABLE `status_kuliah`
  ADD CONSTRAINT `status_kuliah_ibfk_1` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `status_selesai_kuliah`
--
ALTER TABLE `status_selesai_kuliah`
  ADD CONSTRAINT `status_selesai_kuliah_ibfk_1` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `status_wirausaha`
--
ALTER TABLE `status_wirausaha`
  ADD CONSTRAINT `status_wirausaha_ibfk_1` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;


--
-- Table structure for table `alumni_quotes`
--

CREATE TABLE IF NOT EXISTS `alumni_quotes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alumni_id` int(11) NOT NULL,
  `institusi_label` varchar(150) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `quote_text` text NOT NULL,
  `approval_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_alumni_quote` (`alumni_id`),
  KEY `idx_quote_status` (`approval_status`),
  CONSTRAINT `fk_alumni_quotes_alumni` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
--
-- Upgrade block untuk menyesuaikan database lama dengan project versi revisi.
-- Tidak menghapus tabel/data lama. Hanya menambah kolom yang dibutuhkan dan
-- menyesuaikan beberapa field supaya form baru tidak error.
--

ALTER TABLE `data_pribadi`
  ADD COLUMN IF NOT EXISTS `domisili` varchar(100) DEFAULT NULL AFTER `alamat`,
  ADD COLUMN IF NOT EXISTS `angkatan` varchar(20) DEFAULT NULL AFTER `lulusan_tahun`,
  ADD COLUMN IF NOT EXISTS `kelas` varchar(50) DEFAULT NULL AFTER `angkatan`,
  ADD COLUMN IF NOT EXISTS `email_kontak` varchar(100) DEFAULT NULL AFTER `status_pekerjaan`,
  ADD COLUMN IF NOT EXISTS `instagram` varchar(100) DEFAULT NULL AFTER `email_kontak`,
  ADD COLUMN IF NOT EXISTS `linkedin` varchar(150) DEFAULT NULL AFTER `instagram`,
  ADD COLUMN IF NOT EXISTS `whatsapp` varchar(30) DEFAULT NULL AFTER `linkedin`,
  ADD COLUMN IF NOT EXISTS `bio` text DEFAULT NULL AFTER `whatsapp`,
  ADD COLUMN IF NOT EXISTS `foto_profile` varchar(255) DEFAULT NULL AFTER `bio`,
  ADD COLUMN IF NOT EXISTS `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

ALTER TABLE `status_bekerja`
  MODIFY `mulai_bekerja` date DEFAULT NULL;

ALTER TABLE `status_wirausaha`
  MODIFY `mulai_usaha` date DEFAULT NULL;

ALTER TABLE `status_kuliah`
  MODIFY `semester` varchar(10) NOT NULL;

ALTER TABLE `status_selesai_kuliah`
  MODIFY `semester` varchar(10) NOT NULL;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
