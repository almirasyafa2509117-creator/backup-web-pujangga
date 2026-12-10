-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 11:48 PM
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
-- Database: `db_glam`
--

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` int(11) NOT NULL,
  `nama` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `hp` varchar(13) NOT NULL,
  `tgl_lahir` date NOT NULL,
  `provinsi` varchar(40) NOT NULL,
  `keperluan` varchar(20) NOT NULL,
  `kategori_anggota` varchar(20) NOT NULL,
  `minat` varchar(100) DEFAULT NULL,
  `catatan` varchar(200) DEFAULT NULL,
  `tgl_daftar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `anggota`
--

INSERT INTO `anggota` (`id_anggota`, `nama`, `email`, `hp`, `tgl_lahir`, `provinsi`, `keperluan`, `kategori_anggota`, `minat`, `catatan`, `tgl_daftar`) VALUES
(1, 'ALMIRA SYAFA', 'almira.syafa.2509117@students.um.ac.id', '085143656845', '2006-12-25', 'jawa-timur', 'tugas', 'pelajar', 'buku-langka', '', '2026-11-25 08:24:15'),
(2, 'Almira Syafa Az Zahra', 'almira.zahra@gmail.com', '085143656845', '2006-12-25', 'jawa-timur', 'tugas', 'pelajar', 'buku-langka', '', '2026-11-28 15:12:29'),
(3, 'Almira Syafa Az Zahra', 'almira.zahra2006@gmail.com', '0812345678', '2000-11-23', 'jawa-tengah', 'penelitian', 'pelajar', 'naskah-kuno', '', '2026-11-28 15:16:30');

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Buku Langka'),
(2, 'Naskah Kuno'),
(3, 'Surat Kabar'),
(4, 'Arsip Sejarah'),
(8, 'Peta Kuno'),
(9, 'Buku Langka'),
(10, 'Naskah Kuno'),
(11, 'Surat Kabar'),
(12, 'Arsip Sejarah'),
(13, 'Buku Langka'),
(14, 'Naskah Kuno'),
(15, 'Surat Kabar'),
(16, 'Arsip Sejarah');

-- --------------------------------------------------------

--
-- Table structure for table `koleksi`
--

CREATE TABLE `koleksi` (
  `id_koleksi` int(10) UNSIGNED NOT NULL,
  `nomor_inventaris` varchar(30) NOT NULL,
  `judul_koleksi` varchar(150) NOT NULL,
  `tahun_perolehan` year(4) DEFAULT NULL,
  `kategori_koleksi` enum('Buku Langka','Naskah Kuno','Surat Kabar','Arsip Sejarah') NOT NULL,
  `tanggal_masuk` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_kategori_fk` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `koleksi`
--

INSERT INTO `koleksi` (`id_koleksi`, `nomor_inventaris`, `judul_koleksi`, `tahun_perolehan`, `kategori_koleksi`, `tanggal_masuk`, `id_kategori_fk`) VALUES
(1, 'PJG-BL-001', 'Buku Langka', '2004', 'Buku Langka', '2026-10-31 10:26:26', 1),
(2, 'PJG-NK-001', 'Naskah Kuno', '2009', 'Naskah Kuno', '2026-10-31 10:26:26', 2),
(3, 'PJG-SK-001', 'Surat Kabar Lama', '1940', 'Surat Kabar', '2026-10-31 10:26:26', 3),
(4, 'PJG-AS-001', 'Arsip Sejarah', '1950', 'Arsip Sejarah', '2026-10-31 10:26:26', 4),
(5, 'PJG-NK-002', 'Serat Centhini', '2012', 'Naskah Kuno', '2026-11-11 04:38:48', 2),
(6, 'PJG-NK-003', 'Babad Tanah Jawi', '2015', 'Naskah Kuno', '2026-11-11 04:38:48', 2),
(7, 'PJG-NK-004', 'Serat Wedhatama', '2018', 'Naskah Kuno', '2026-11-11 04:38:48', 2),
(8, 'PJG-BL-002', 'Primbon Betaljemur', '2007', 'Buku Langka', '2026-11-11 04:38:48', 1),
(9, 'PJG-SK-002', 'Bromartani Edisi Awal', '2010', 'Surat Kabar', '2026-11-11 04:38:48', 3),
(11, 'PJG-PK-001', 'Peta Karesidenan Semarang', '2016', 'Buku Langka', '2026-11-11 04:43:26', 1),
(31, 'PJG-UJ-001', 'Coba Hapus', NULL, 'Buku Langka', '2026-11-28 16:05:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$ofI/3yMD7sU6pvwKwxDWK.9GpKQR.qk.st/.cbhIpamS9Vmwrr7Wm'),
(2, 'almira', '$2y$10$.vm9GszpC5k9P85jA11gFOrKaR246bpjaFl3R.btFYdTZqqNxRftW'),
(3, 'zahra', '$2y$10$87jOdfa1y5IlHuW8.tbigeHH8rsNmYS711KrsEOsoryagy284kUIG'),
(4, 'almirasy', '$2y$10$IKQYBGCvqQkz1yn7tKgPMuEDzmtT6YrMkSmZuZ8fRX3hKDSfW8d.G'),
(5, 'mira', '$2y$10$UhZFkaKnSujbeBMTISXH4.GgXFQfBaw/Rfp7a/0auvBd1m/zvE1dS');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `koleksi`
--
ALTER TABLE `koleksi`
  ADD PRIMARY KEY (`id_koleksi`),
  ADD UNIQUE KEY `nomor_inventaris` (`nomor_inventaris`),
  ADD KEY `fk_koleksi_kategori` (`id_kategori_fk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id_anggota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `koleksi`
--
ALTER TABLE `koleksi`
  MODIFY `id_koleksi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `koleksi`
--
ALTER TABLE `koleksi`
  ADD CONSTRAINT `fk_koleksi_kategori` FOREIGN KEY (`id_kategori_fk`) REFERENCES `kategori` (`id_kategori`);
-- Kolom tambahan koleksi (dipakai Beranda, Katalog, dan Detail).
-- Catatan: kolom ini juga dibuat otomatis oleh aplikasi bila belum ada.
ALTER TABLE `koleksi`
  ADD COLUMN IF NOT EXISTS `wilayah` varchar(40) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `deskripsi` varchar(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `media` varchar(20) NOT NULL DEFAULT 'digital',
  ADD COLUMN IF NOT EXISTS `foto` varchar(120) DEFAULT NULL;

UPDATE `koleksi` SET `wilayah`='Semarang',  `media`='cetak-digital', `deskripsi`='Buku langka dan bersejarah.' WHERE `nomor_inventaris`='PJG-BL-001';
UPDATE `koleksi` SET `wilayah`='Surakarta', `media`='digital',       `deskripsi`='Naskah kuno dari berbagai wilayah Jawa Tengah.' WHERE `nomor_inventaris`='PJG-NK-001';
UPDATE `koleksi` SET `wilayah`='Semarang',  `media`='cetak-digital', `deskripsi`='Surat kabar bersejarah.' WHERE `nomor_inventaris`='PJG-SK-001';
UPDATE `koleksi` SET `wilayah`='Magelang',  `media`='digital',       `deskripsi`='Arsip dan dokumen bersejarah Jawa Tengah.' WHERE `nomor_inventaris`='PJG-AS-001';
UPDATE `koleksi` SET `foto`='buku lama.jpg' WHERE `nomor_inventaris`='PJG-BL-001' AND `foto` IS NULL;
UPDATE `koleksi` SET `foto`='naskah kuno.jpg' WHERE `nomor_inventaris`='PJG-NK-001' AND `foto` IS NULL;
UPDATE `koleksi` SET `foto`='surat kabar lama.jpg' WHERE `nomor_inventaris`='PJG-SK-001' AND `foto` IS NULL;
UPDATE `koleksi` SET `foto`='arsip sejarah.jpg' WHERE `nomor_inventaris`='PJG-AS-001' AND `foto` IS NULL;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;