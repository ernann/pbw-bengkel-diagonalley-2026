-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2026 at 12:17 PM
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
-- Database: `bengkel_diagon_alley`
--

-- --------------------------------------------------------

--
-- Table structure for table `invoice`
--

CREATE TABLE `invoice` (
  `id` int(10) UNSIGNED NOT NULL,
  `servis_id` int(10) UNSIGNED NOT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_dibayar` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status_bayar` enum('Unpaid','Partial','Paid') NOT NULL DEFAULT 'Unpaid',
  `metode_dipilih` enum('QRIS','Transfer Bank','Tunai') DEFAULT NULL COMMENT 'pilihan pelanggan sebelum admin konfirmasi',
  `dibuat_oleh` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `dibuat_oleh_nama_snapshot` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `invoice`
--

INSERT INTO `invoice` (`id`, `servis_id`, `total`, `total_dibayar`, `status_bayar`, `metode_dipilih`, `dibuat_oleh`, `created_at`, `dibuat_oleh_nama_snapshot`) VALUES
(1, 1, 300000.00, 300000.00, 'Paid', 'Tunai', 3, '2026-12-03 18:02:54', NULL),
(2, 2, 850000.00, 850000.00, 'Paid', 'QRIS', 3, '2026-12-06 18:02:54', NULL),
(3, 3, 300000.00, 300000.00, 'Paid', 'Tunai', 3, '2026-12-07 18:02:54', NULL),
(4, 4, 94000.00, 94000.00, 'Paid', NULL, 3, '2026-12-08 17:24:01', NULL),
(5, 5, 300000.00, 300000.00, 'Paid', 'Tunai', 3, '2026-12-08 22:59:38', NULL),
(6, 6, 237500.00, 237500.00, 'Paid', NULL, 3, '2026-12-08 23:16:33', NULL),
(7, 7, 500000.00, 500000.00, 'Paid', 'Tunai', 3, '2026-12-08 23:25:57', NULL),
(8, 8, 500000.00, 500000.00, 'Paid', 'Tunai', 3, '2026-12-09 01:41:52', NULL),
(9, 9, 850000.00, 850000.00, 'Paid', 'Tunai', 3, '2026-12-09 14:26:36', NULL),
(10, 10, 65000.00, 65000.00, 'Paid', 'QRIS', 3, '2026-12-09 14:56:27', NULL),
(11, 11, 300000.00, 300000.00, 'Paid', 'QRIS', 3, '2026-12-09 17:23:52', NULL),
(12, 12, 125000.00, 125000.00, 'Paid', 'Transfer Bank', 3, '2026-12-09 17:41:47', NULL),
(13, 13, 125000.00, 125000.00, 'Paid', 'QRIS', 3, '2026-12-10 03:39:56', NULL),
(14, 15, 5575099.00, 5575099.00, 'Paid', 'QRIS', 3, '2026-12-12 10:28:02', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `invoice_item`
--

CREATE TABLE `invoice_item` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `tipe` enum('Jasa','Sparepart') NOT NULL,
  `deskripsi` varchar(255) NOT NULL,
  `sparepart_id` int(10) UNSIGNED DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) GENERATED ALWAYS AS (`jumlah` * `harga_satuan`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_item`
--

INSERT INTO `invoice_item` (`id`, `invoice_id`, `tipe`, `deskripsi`, `sparepart_id`, `jumlah`, `harga_satuan`) VALUES
(1, 1, 'Jasa', 'Ganti oli (jasa)', NULL, 1, 50000.00),
(2, 1, 'Sparepart', 'Oli mesin (liter)', 2, 4, 62500.00),
(3, 2, 'Jasa', 'Servis rem (jasa)', NULL, 1, 150000.00),
(4, 2, 'Sparepart', 'Kampas rem', 1, 2, 350000.00),
(5, 3, 'Jasa', 'Tune up (jasa)', NULL, 1, 200000.00),
(6, 3, 'Sparepart', 'Busi', 4, 4, 25000.00),
(7, 4, 'Jasa', 'Servis Komponen Mesin (jasa)', NULL, 1, 19000.00),
(8, 4, 'Sparepart', 'Filter oli', 3, 1, 75000.00),
(9, 5, 'Jasa', 'GIMANA (jasa)', NULL, 1, 50000.00),
(10, 5, 'Jasa', 'y (jasa)', NULL, 1, 150000.00),
(11, 5, 'Sparepart', 'Filter oli', 3, 1, 75000.00),
(12, 5, 'Sparepart', 'Busi', 4, 1, 25000.00),
(13, 6, 'Jasa', 'ganti oli mesin (jasa)', NULL, 1, 50000.00),
(14, 6, 'Jasa', 'penambahan filter (jasa)', NULL, 1, 50000.00),
(15, 6, 'Sparepart', 'Oli mesin (liter)', 2, 1, 62500.00),
(16, 6, 'Sparepart', 'Filter oli', 3, 1, 75000.00),
(17, 7, 'Jasa', 'ganti kampas rem (jasa)', NULL, 1, 150000.00),
(18, 7, 'Sparepart', 'Kampas rem', 1, 1, 350000.00),
(19, 8, 'Jasa', 'ganti kampas rem (jasa)', NULL, 1, 150000.00),
(20, 8, 'Sparepart', 'Kampas rem', 1, 1, 350000.00),
(21, 9, 'Jasa', 'ganti kampas rem (jasa)', NULL, 1, 150000.00),
(22, 9, 'Sparepart', 'Kampas rem', 1, 2, 350000.00),
(23, 10, 'Jasa', 'slsklsksl (jasa)', NULL, 1, 15000.00),
(24, 10, 'Sparepart', 'Minyak Rem', NULL, 1, 50000.00),
(25, 11, 'Jasa', 'ganti oli (jasa)', NULL, 1, 50000.00),
(26, 11, 'Sparepart', 'Oli mesin (liter)', 2, 4, 62500.00),
(27, 12, 'Jasa', 'cuci (jasa)', NULL, 1, 50000.00),
(28, 12, 'Sparepart', 'Filter oli', 3, 1, 75000.00),
(29, 13, 'Jasa', 'nak (jasa)', NULL, 1, 50000.00),
(30, 13, 'Sparepart', 'Filter oli', 3, 1, 75000.00),
(31, 14, 'Jasa', 'A (jasa)', NULL, 1, 500000.00),
(32, 14, 'Jasa', '000pp (jasa)', NULL, 1, 5000099.00),
(33, 14, 'Sparepart', 'Filter oli', 3, 1, 75000.00);

-- --------------------------------------------------------

--
-- Table structure for table `jasa`
--

CREATE TABLE `jasa` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ;

--
-- Dumping data for table `jasa`
--

INSERT INTO `jasa` (`id`, `nama`, `harga`, `is_active`) VALUES
(1, 'Servis rem', 150000.00, 1),
(2, 'Ganti oliii', 5000099.00, 1),
(4, 'Tune up', 200000.00, 1),
(5, 'Minyak Rem', 15000.00, 1),
(9, 'service berkala', 500000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `kendaraan`
--

CREATE TABLE `kendaraan` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `plat_nomor` varchar(15) NOT NULL,
  `merek_model` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pemilik_nama_snapshot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kendaraan`
--

INSERT INTO `kendaraan` (`id`, `user_id`, `plat_nomor`, `merek_model`, `created_at`, `pemilik_nama_snapshot`) VALUES
(1, 1, 'B 1234 ABC', 'Toyota AvanzaJJ', '2026-12-08 16:22:54', NULL),
(2, 2, 'B 5678 XYZ', 'Honda Brio', '2026-12-08 16:22:54', NULL),
(3, NULL, 'D 4455 KL', 'Suzuki Ertiga', '2026-12-08 16:22:54', NULL),
(4, 1, 'B 4532 BCA', 'HRV', '2026-12-08 17:09:52', NULL),
(5, 2, 'Z 000 PIO', 'CRV', '2026-12-08 22:31:33', NULL),
(6, 2, 'B 7890', 'Honda Civic', '2026-12-08 23:05:09', NULL),
(7, NULL, 'V 7800 UUD', 'Honda Civiccc', '2026-12-08 23:08:53', NULL),
(8, 1, 'B 5261 ABN', 'Honda CRV', '2026-12-09 01:36:38', NULL),
(9, NULL, 'P 9900 BRI', 'Honda Jazz', '2026-12-09 17:20:26', NULL),
(10, 1, 'S 7778 VVV', 'Honda CRVNN', '2026-12-12 08:50:02', NULL),
(11, NULL, 'B 9898 AHH', 'Honda Civic', '2026-12-12 09:54:05', NULL),
(12, 1, 'Z 6666 GGG', 'Toyota Rush', '2026-12-12 10:06:06', NULL),
(13, NULL, 'B 5555 NNE', 'Toyota aww', '2026-12-12 10:09:53', NULL),
(14, 1, 'B 5555 BBB', 'hONDA HPO', '2026-12-12 10:55:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `konfigurasi_pembayaran`
--

CREATE TABLE `konfigurasi_pembayaran` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `qris_file` varchar(255) DEFAULT NULL,
  `nama_bank` varchar(80) DEFAULT NULL,
  `nomor_rekening` varchar(80) DEFAULT NULL,
  `nama_pemilik` varchar(120) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `konfigurasi_pembayaran`
--

INSERT INTO `konfigurasi_pembayaran` (`id`, `qris_file`, `nama_bank`, `nomor_rekening`, `nama_pemilik`, `updated_at`) VALUES
(1, 'qris_7b042a557d500137768048eff90b1ef1.jpg', NULL, NULL, NULL, '2026-12-12 10:11:43');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'penerima; NULL setelah akun dihapus',
  `servis_id` int(10) UNSIGNED DEFAULT NULL,
  `judul` varchar(150) NOT NULL,
  `pesan` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_nama_snapshot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `servis_id`, `judul`, `pesan`, `is_read`, `created_at`, `user_nama_snapshot`) VALUES
(1, 2, 1, 'Pembayaran lunas', 'Struk DA-2026-000001 tersedia.', 1, '2026-12-03 18:22:54', NULL),
(2, 1, 2, 'Pembayaran lunas', 'Struk DA-2026-000002 tersedia.', 1, '2026-12-06 18:22:54', NULL),
(3, 3, 4, 'Booking baru', 'Booking WO-2026-000004 menunggu pemeriksaan.', 1, '2026-12-08 17:09:52', NULL),
(4, 1, 4, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-08 17:11:20', NULL),
(5, 5, 4, 'Tugas baru', 'Servis WO-2026-000004 ditugaskan kepada Anda.', 1, '2026-12-08 17:11:20', NULL),
(6, 1, 4, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-08 17:11:29', NULL),
(7, 5, 4, 'Tugas baru', 'Servis WO-2026-000004 ditugaskan kepada Anda.', 1, '2026-12-08 17:11:29', NULL),
(8, 3, 4, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000004.', 1, '2026-12-08 17:18:12', NULL),
(9, 1, 4, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-08 17:18:12', NULL),
(10, 1, 4, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 1, '2026-12-08 17:19:20', NULL),
(11, 3, 4, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000004.', 1, '2026-12-08 17:19:57', NULL),
(12, 5, 4, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000004.', 1, '2026-12-08 17:19:57', NULL),
(13, 5, 4, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 1, '2026-12-08 17:20:46', NULL),
(14, 3, 4, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000004.', 1, '2026-12-08 17:22:58', NULL),
(15, 1, 4, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 0, '2026-12-08 17:23:54', NULL),
(16, 5, 4, 'Pekerjaan diterima', 'WO-2026-000004 diterima admin.', 1, '2026-12-08 17:23:54', NULL),
(17, 1, 4, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 0, '2026-12-08 17:24:01', NULL),
(18, 1, 4, 'Pembayaran lunas', 'Struk DA-2026-000004 tersedia.', 1, '2026-12-08 17:24:43', NULL),
(19, 1, 4, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 1, '2026-12-08 17:24:58', NULL),
(20, 3, 5, 'Booking baru', 'Booking WO-2026-000005 menunggu pemeriksaan.', 1, '2026-12-08 22:31:34', NULL),
(21, 2, 5, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 1, '2026-12-08 22:32:41', NULL),
(22, 4, 5, 'Tugas baru', 'Servis WO-2026-000005 ditugaskan kepada Anda.', 1, '2026-12-08 22:32:41', NULL),
(23, 3, 5, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000005.', 1, '2026-12-08 22:36:10', NULL),
(24, 2, 5, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 1, '2026-12-08 22:36:10', NULL),
(25, 2, 5, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 1, '2026-12-08 22:37:03', NULL),
(26, 3, 5, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000005.', 1, '2026-12-08 22:38:16', NULL),
(27, 4, 5, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000005.', 1, '2026-12-08 22:38:16', NULL),
(28, 4, 5, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 1, '2026-12-08 22:52:07', NULL),
(29, 3, 5, 'Pekerjaan tambahan diusulkan', 'Beri harga item tambahan pada WO-2026-000005.', 1, '2026-12-08 22:53:30', NULL),
(30, 2, 5, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 1, '2026-12-08 22:54:21', NULL),
(31, 3, 5, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000005.', 1, '2026-12-08 22:55:15', NULL),
(32, 4, 5, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000005.', 0, '2026-12-08 22:55:15', NULL),
(33, 2, 5, 'Penjelasan dari admin', 'Baca penjelasan lalu putuskan kembali.', 1, '2026-12-08 22:55:58', NULL),
(34, 3, 5, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000005.', 1, '2026-12-08 22:56:46', NULL),
(35, 4, 5, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000005.', 1, '2026-12-08 22:56:46', NULL),
(36, 3, 5, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000005.', 1, '2026-12-08 22:58:38', NULL),
(37, 2, 5, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 1, '2026-12-08 22:59:20', NULL),
(38, 4, 5, 'Pekerjaan diterima', 'WO-2026-000005 diterima admin.', 0, '2026-12-08 22:59:20', NULL),
(39, 2, 5, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 1, '2026-12-08 22:59:38', NULL),
(40, 2, 5, 'Pembayaran lunas', 'Struk DA-2026-000005 tersedia.', 1, '2026-12-08 23:03:02', NULL),
(41, 2, 5, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 1, '2026-12-08 23:03:15', NULL),
(42, 5, 6, 'Tugas baru', 'Servis WO-2026-000006 ditugaskan kepada Anda.', 1, '2026-12-08 23:08:53', NULL),
(43, 3, 6, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000006.', 1, '2026-12-08 23:12:24', NULL),
(44, 5, 6, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000006.', 1, '2026-12-08 23:14:00', NULL),
(45, 5, 6, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 1, '2026-12-08 23:14:06', NULL),
(46, 3, 6, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000006.', 1, '2026-12-08 23:15:55', NULL),
(47, 5, 6, 'Pekerjaan diterima', 'WO-2026-000006 diterima admin.', 0, '2026-12-08 23:16:28', NULL),
(48, 3, 7, 'Booking baru', 'Booking WO-2026-000007 menunggu pemeriksaan.', 1, '2026-12-08 23:20:16', NULL),
(49, 1, 7, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-08 23:21:03', NULL),
(50, 4, 7, 'Tugas baru', 'Servis WO-2026-000007 ditugaskan kepada Anda.', 1, '2026-12-08 23:21:03', NULL),
(51, 3, 7, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000007.', 1, '2026-12-08 23:22:10', NULL),
(52, 1, 7, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-08 23:22:10', NULL),
(53, 1, 7, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 1, '2026-12-08 23:23:01', NULL),
(54, 3, 7, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000007.', 1, '2026-12-08 23:23:49', NULL),
(55, 4, 7, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000007.', 0, '2026-12-08 23:23:49', NULL),
(56, 4, 7, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 1, '2026-12-08 23:24:23', NULL),
(57, 3, 7, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000007.', 1, '2026-12-08 23:25:22', NULL),
(58, 1, 7, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 0, '2026-12-08 23:25:51', NULL),
(59, 4, 7, 'Pekerjaan diterima', 'WO-2026-000007 diterima admin.', 0, '2026-12-08 23:25:51', NULL),
(60, 1, 7, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 1, '2026-12-08 23:25:57', NULL),
(61, 1, 7, 'Pembayaran lunas', 'Struk DA-2026-000007 tersedia.', 0, '2026-12-08 23:27:44', NULL),
(62, 1, 7, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 1, '2026-12-08 23:27:53', NULL),
(63, 3, 8, 'Booking baru', 'Booking WO-2026-000008 menunggu pemeriksaan.', 1, '2026-12-09 01:36:38', NULL),
(65, 1, 8, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-09 01:37:19', NULL),
(66, 4, 8, 'Tugas baru', 'Servis WO-2026-000008 ditugaskan kepada Anda.', 1, '2026-12-09 01:37:19', NULL),
(67, 3, 8, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000008.', 1, '2026-12-09 01:38:39', NULL),
(69, 1, 8, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-09 01:38:39', NULL),
(70, 1, 8, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 1, '2026-12-09 01:39:11', NULL),
(71, 3, 8, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000008.', 1, '2026-12-09 01:39:51', NULL),
(73, 4, 8, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000008.', 0, '2026-12-09 01:39:51', NULL),
(74, 4, 8, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 1, '2026-12-09 01:40:17', NULL),
(75, 3, 8, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000008.', 1, '2026-12-09 01:41:18', NULL),
(77, 1, 8, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 0, '2026-12-09 01:41:45', NULL),
(78, 4, 8, 'Pekerjaan diterima', 'WO-2026-000008 diterima admin.', 0, '2026-12-09 01:41:45', NULL),
(79, 1, 8, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 1, '2026-12-09 01:41:52', NULL),
(80, 1, 8, 'Pembayaran lunas', 'Struk DA-2026-000008 tersedia.', 0, '2026-12-09 01:47:00', NULL),
(81, 1, 8, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 1, '2026-12-09 01:47:10', NULL),
(82, 3, 9, 'Booking baru', 'Booking WO-2026-000009 menunggu pemeriksaan.', 1, '2026-12-09 14:14:50', NULL),
(84, 1, 9, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-09 14:15:30', NULL),
(85, 4, 9, 'Tugas baru', 'Servis WO-2026-000009 ditugaskan kepada Anda.', 1, '2026-12-09 14:15:30', NULL),
(86, 3, 9, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000009.', 1, '2026-12-09 14:16:59', NULL),
(88, 1, 9, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-09 14:16:59', NULL),
(89, 1, 9, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 1, '2026-12-09 14:18:04', NULL),
(90, 3, 9, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000009.', 1, '2026-12-09 14:19:01', NULL),
(92, 4, 9, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000009.', 0, '2026-12-09 14:19:01', NULL),
(93, 4, 9, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 1, '2026-12-09 14:19:41', NULL),
(94, 3, 9, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000009.', 1, '2026-12-09 14:25:36', NULL),
(96, 1, 9, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 0, '2026-12-09 14:26:32', NULL),
(97, 4, 9, 'Pekerjaan diterima', 'WO-2026-000009 diterima admin.', 0, '2026-12-09 14:26:32', NULL),
(98, 1, 9, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 1, '2026-12-09 14:26:36', NULL),
(99, 1, 9, 'Pembayaran lunas', 'Struk DA-2026-000009 tersedia.', 0, '2026-12-09 14:27:46', NULL),
(100, 1, 9, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 1, '2026-12-09 14:27:54', NULL),
(101, 3, 10, 'Booking baru', 'Booking WO-2026-000010 menunggu pemeriksaan.', 0, '2026-12-09 14:52:41', NULL),
(103, 1, 10, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-09 14:53:12', NULL),
(104, 4, 10, 'Tugas baru', 'Servis WO-2026-000010 ditugaskan kepada Anda.', 0, '2026-12-09 14:53:12', NULL),
(105, 3, 10, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000010.', 0, '2026-12-09 14:53:50', NULL),
(107, 1, 10, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-09 14:53:50', NULL),
(108, 1, 10, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 0, '2026-12-09 14:54:21', NULL),
(109, 3, 10, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000010.', 0, '2026-12-09 14:54:46', NULL),
(111, 4, 10, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000010.', 0, '2026-12-09 14:54:46', NULL),
(112, 4, 10, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 0, '2026-12-09 14:55:04', NULL),
(113, 3, 10, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000010.', 0, '2026-12-09 14:55:47', NULL),
(115, 1, 10, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 0, '2026-12-09 14:56:21', NULL),
(116, 4, 10, 'Pekerjaan diterima', 'WO-2026-000010 diterima admin.', 0, '2026-12-09 14:56:21', NULL),
(117, 1, 10, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 0, '2026-12-09 14:56:27', NULL),
(118, 3, 10, 'Pembayaran menunggu verifikasi', 'Bukti pembayaran WO-2026-000010 perlu diperiksa.', 0, '2026-12-09 15:05:01', NULL),
(120, 1, 10, 'Pembayaran dikonfirmasi', 'Pembayaran Anda telah diverifikasi admin.', 0, '2026-12-09 15:05:48', NULL),
(121, 1, 10, 'Pembayaran lunas', 'Struk DA-2026-000010 tersedia.', 0, '2026-12-09 15:05:48', NULL),
(122, 1, 10, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 0, '2026-12-09 15:05:56', NULL),
(123, 4, 11, 'Tugas baru', 'Servis WO-2026-000011 ditugaskan kepada Anda.', 0, '2026-12-09 17:20:26', NULL),
(124, 3, 11, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000011.', 0, '2026-12-09 17:21:54', NULL),
(126, 4, 11, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000011.', 0, '2026-12-09 17:22:44', NULL),
(127, 4, 11, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 0, '2026-12-09 17:22:50', NULL),
(128, 3, 11, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000011.', 0, '2026-12-09 17:23:23', NULL),
(130, 4, 11, 'Pekerjaan diterima', 'WO-2026-000011 diterima admin.', 0, '2026-12-09 17:23:47', NULL),
(131, 3, 11, 'Pembayaran menunggu verifikasi', 'Bukti pembayaran WO-2026-000011 perlu diperiksa.', 0, '2026-12-09 17:36:29', NULL),
(133, 3, 12, 'Booking baru', 'Booking WO-2026-000012 menunggu pemeriksaan.', 0, '2026-12-09 17:37:59', NULL),
(135, 1, 12, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-09 17:38:40', NULL),
(136, 4, 12, 'Tugas baru', 'Servis WO-2026-000012 ditugaskan kepada Anda.', 0, '2026-12-09 17:38:40', NULL),
(137, 3, 12, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000012.', 0, '2026-12-09 17:39:23', NULL),
(139, 1, 12, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-09 17:39:23', NULL),
(140, 1, 12, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 0, '2026-12-09 17:39:52', NULL),
(141, 3, 12, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000012.', 0, '2026-12-09 17:40:17', NULL),
(143, 4, 12, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000012.', 0, '2026-12-09 17:40:17', NULL),
(144, 4, 12, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 0, '2026-12-09 17:40:34', NULL),
(145, 3, 12, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000012.', 0, '2026-12-09 17:41:25', NULL),
(147, 1, 12, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 0, '2026-12-09 17:41:44', NULL),
(148, 4, 12, 'Pekerjaan diterima', 'WO-2026-000012 diterima admin.', 0, '2026-12-09 17:41:44', NULL),
(149, 1, 12, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 0, '2026-12-09 17:41:47', NULL),
(150, 3, 12, 'Pembayaran menunggu verifikasi', 'Bukti pembayaran WO-2026-000012 perlu diperiksa.', 0, '2026-12-09 17:42:57', NULL),
(152, 1, 12, 'Pembayaran dikonfirmasi', 'Pembayaran Anda telah diverifikasi admin.', 0, '2026-12-09 17:43:34', NULL),
(153, 1, 12, 'Pembayaran lunas', 'Struk DA-2026-000012 tersedia.', 0, '2026-12-09 17:43:34', NULL),
(154, 1, 12, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 0, '2026-12-09 17:43:41', NULL),
(155, 3, 13, 'Booking baru', 'Booking WO-2026-000013 menunggu pemeriksaan.', 0, '2026-12-10 02:20:07', NULL),
(157, 1, 13, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-10 02:20:42', NULL),
(158, 4, 13, 'Tugas baru', 'Servis WO-2026-000013 ditugaskan kepada Anda.', 0, '2026-12-10 02:20:42', NULL),
(159, 1, 13, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-10 02:20:47', NULL),
(160, 4, 13, 'Tugas baru', 'Servis WO-2026-000013 ditugaskan kepada Anda.', 0, '2026-12-10 02:20:47', NULL),
(161, 3, 13, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000013.', 0, '2026-12-10 02:22:04', NULL),
(163, 1, 13, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-10 02:22:04', NULL),
(164, 1, 13, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 0, '2026-12-10 02:22:20', NULL),
(165, 3, 13, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000013.', 0, '2026-12-10 02:22:35', NULL),
(167, 4, 13, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000013.', 0, '2026-12-10 02:22:35', NULL),
(168, 4, 13, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 0, '2026-12-10 02:22:50', NULL),
(169, 3, 13, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000013.', 0, '2026-12-10 02:23:21', NULL),
(171, 1, 13, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.', 0, '2026-12-10 03:39:50', NULL),
(172, 4, 13, 'Pekerjaan diterima', 'WO-2026-000013 diterima admin.', 0, '2026-12-10 03:39:50', NULL),
(173, 1, 13, 'Invoice tersedia', 'Silakan pilih metode pembayaran.', 0, '2026-12-10 03:39:56', NULL),
(174, 3, 13, 'Pembayaran menunggu verifikasi', 'Bukti pembayaran WO-2026-000013 perlu diperiksa.', 0, '2026-12-10 03:49:52', NULL),
(176, 1, 13, 'Pembayaran dikonfirmasi', 'Pembayaran Anda telah diverifikasi admin.', 0, '2026-12-10 03:50:38', NULL),
(177, 1, 13, 'Pembayaran lunas', 'Struk DA-2026-000013 tersedia.', 0, '2026-12-10 03:50:38', NULL),
(178, 1, 13, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.', 1, '2026-12-10 03:50:50', NULL),
(179, 3, 14, 'Booking baru', 'Booking WO-2026-000014 menunggu pemeriksaan.', 0, '2026-12-12 09:02:05', NULL),
(180, 4, 15, 'Tugas baru', 'Servis WO-2026-000015 ditugaskan kepada Anda.', 0, '2026-12-12 09:54:16', NULL),
(181, 4, 15, 'Tugas baru', 'Servis WO-2026-000015 ditugaskan kepada Anda.', 0, '2026-12-12 09:54:24', NULL),
(182, 3, 16, 'Booking baru', 'Booking WO-2026-000016 menunggu pemeriksaan.', 0, '2026-12-12 10:06:25', NULL),
(183, 3, 16, 'Booking dibatalkan pelanggan', 'WO-2026-000016: sjsj', 0, '2026-12-12 10:06:35', NULL),
(184, 1, 14, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-12 10:08:20', NULL),
(185, 4, 14, 'Tugas baru', 'Servis WO-2026-000014 ditugaskan kepada Anda.', 0, '2026-12-12 10:08:20', NULL),
(186, 1, 14, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-12 10:08:46', NULL),
(187, 5, 14, 'Tugas baru', 'Servis WO-2026-000014 ditugaskan kepada Anda.', 0, '2026-12-12 10:08:46', NULL),
(188, 3, 18, 'Booking baru', 'Booking WO-2026-000018 menunggu pemeriksaan.', 0, '2026-12-12 10:15:14', NULL),
(189, 3, 15, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000015.', 0, '2026-12-12 10:17:30', NULL),
(190, 4, 15, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000015.', 0, '2026-12-12 10:20:54', NULL),
(191, 4, 15, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 0, '2026-12-12 10:20:59', NULL),
(192, 3, 15, 'Pekerjaan tambahan diusulkan', 'Beri harga item tambahan pada WO-2026-000015.', 0, '2026-12-12 10:21:40', NULL),
(193, 4, 15, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000015.', 0, '2026-12-12 10:23:36', NULL),
(194, 3, 15, 'Pekerjaan lulus QC', 'Verifikasi hasil WO-2026-000015.', 0, '2026-12-12 10:27:13', NULL),
(195, 4, 15, 'Pekerjaan diterima', 'WO-2026-000015 diterima admin.', 0, '2026-12-12 10:27:59', NULL),
(196, 3, 15, 'Pembayaran menunggu verifikasi', 'Bukti pembayaran WO-2026-000015 perlu diperiksa.', 0, '2026-12-12 10:28:43', NULL),
(197, 1, 18, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-12 10:58:41', NULL),
(198, 4, 18, 'Tugas baru', 'Servis WO-2026-000018 ditugaskan kepada Anda.', 0, '2026-12-12 10:58:41', NULL),
(199, 3, 18, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000018.', 0, '2026-12-12 10:59:10', NULL),
(200, 1, 18, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 0, '2026-12-12 10:59:10', NULL),
(201, 3, 14, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000014.', 0, '2026-12-12 11:01:18', NULL),
(202, 1, 14, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.', 1, '2026-12-12 11:01:18', NULL),
(203, 1, 14, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.', 1, '2026-12-12 11:02:07', NULL),
(204, 4, 17, 'Tugas baru', 'Servis WO-2026-000017 ditugaskan kepada Anda.', 0, '2026-12-12 11:02:43', NULL),
(205, 3, 17, 'Hasil inspeksi tersedia', 'Susun estimasi untuk WO-2026-000017.', 1, '2026-12-12 11:03:31', NULL),
(206, 3, 14, 'Keputusan pelanggan masuk', 'Pelanggan memutuskan item pada WO-2026-000014.', 1, '2026-12-13 06:34:14', NULL),
(207, 5, 14, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000014.', 1, '2026-12-13 06:34:14', NULL),
(208, 5, 14, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 0, '2026-12-13 06:35:13', NULL),
(209, 4, 17, 'Keputusan pelanggan masuk', 'Ada keputusan item pada WO-2026-000017.', 0, '2026-12-13 06:49:58', NULL),
(210, 4, 17, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.', 0, '2026-12-13 06:50:02', NULL),
(211, 3, 19, 'Booking baru', 'Booking WO-2026-000019 menunggu pemeriksaan.', 0, '2026-12-13 07:04:09', NULL),
(212, 1, 19, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-13 07:13:15', NULL),
(213, 5, 19, 'Tugas baru', 'Servis WO-2026-000019 ditugaskan kepada Anda.', 0, '2026-12-13 07:13:15', NULL),
(214, 3, 20, 'Booking baru', 'Booking WO-2026-000020 menunggu pemeriksaan.', 0, '2026-12-13 07:16:20', NULL),
(215, 1, 20, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-13 07:25:49', NULL),
(216, 5, 20, 'Tugas baru', 'Servis WO-2026-000020 ditugaskan kepada Anda.', 0, '2026-12-13 07:25:49', NULL),
(217, 3, 21, 'Booking baru', 'Booking WO-2026-000021 menunggu pemeriksaan.', 0, '2026-12-13 07:34:48', NULL),
(218, 1, 21, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.', 0, '2026-12-13 07:47:18', NULL),
(219, 5, 21, 'Tugas baru', 'Servis WO-2026-000021 ditugaskan kepada Anda.', 0, '2026-12-13 07:47:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pemakaian_sparepart`
--

CREATE TABLE `pemakaian_sparepart` (
  `id` int(10) UNSIGNED NOT NULL,
  `servis_id` int(10) UNSIGNED NOT NULL,
  `rekomendasi_id` int(10) UNSIGNED DEFAULT NULL,
  `sparepart_id` int(10) UNSIGNED DEFAULT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `dicatat_oleh` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sparepart_kode_snapshot` varchar(20) DEFAULT NULL,
  `sparepart_nama_snapshot` varchar(100) DEFAULT NULL,
  `dicatat_oleh_nama_snapshot` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `pemakaian_sparepart`
--

INSERT INTO `pemakaian_sparepart` (`id`, `servis_id`, `rekomendasi_id`, `sparepart_id`, `jumlah`, `harga_satuan`, `dicatat_oleh`, `created_at`, `sparepart_kode_snapshot`, `sparepart_nama_snapshot`, `dicatat_oleh_nama_snapshot`) VALUES
(1, 1, 1, 2, 4, 62500.00, 4, '2026-12-03 16:22:54', NULL, NULL, NULL),
(2, 2, 2, 1, 2, 350000.00, 4, '2026-12-06 16:22:54', NULL, NULL, NULL),
(3, 3, 3, 4, 4, 25000.00, 5, '2026-12-07 16:22:54', NULL, NULL, NULL),
(4, 4, 4, 3, 1, 75000.00, 5, '2026-12-08 17:22:39', NULL, NULL, NULL),
(5, 5, 5, 3, 1, 75000.00, 4, '2026-12-08 22:58:27', NULL, NULL, NULL),
(6, 5, 6, 4, 1, 25000.00, 4, '2026-12-08 22:58:27', NULL, NULL, NULL),
(7, 6, 7, 2, 1, 62500.00, 5, '2026-12-08 23:15:46', NULL, NULL, NULL),
(8, 6, 8, 3, 1, 75000.00, 5, '2026-12-08 23:15:46', NULL, NULL, NULL),
(9, 7, 9, 1, 1, 350000.00, 4, '2026-12-08 23:25:04', NULL, NULL, NULL),
(10, 8, 10, 1, 1, 350000.00, 4, '2026-12-09 01:41:01', NULL, NULL, NULL),
(11, 9, 11, 1, 2, 350000.00, 4, '2026-12-09 14:24:54', NULL, NULL, NULL),
(12, 10, 12, NULL, 1, 50000.00, 4, '2026-12-09 14:55:33', 'SP=0005', 'Minyak Rem', NULL),
(13, 11, 13, 2, 4, 62500.00, 4, '2026-12-09 17:23:15', NULL, NULL, NULL),
(14, 12, 14, 3, 1, 75000.00, 4, '2026-12-09 17:41:04', NULL, NULL, NULL),
(15, 13, 15, 3, 1, 75000.00, 4, '2026-12-10 02:23:08', NULL, NULL, NULL),
(16, 15, 17, 3, 1, 75000.00, 4, '2026-12-12 10:27:01', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `metode` enum('QRIS','Transfer Bank','Tunai') NOT NULL,
  `rekening_bank_id` int(10) UNSIGNED DEFAULT NULL,
  `nominal` decimal(12,2) NOT NULL,
  `status_verifikasi` enum('Menunggu Verifikasi','Dikonfirmasi','Ditolak') NOT NULL DEFAULT 'Dikonfirmasi',
  `bukti_file` varchar(255) DEFAULT NULL,
  `alasan_penolakan` varchar(255) DEFAULT NULL,
  `dikonfirmasi_oleh` int(10) UNSIGNED DEFAULT NULL,
  `dibayar_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `diajukan_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `diverifikasi_at` timestamp NULL DEFAULT NULL,
  `diverifikasi_oleh` int(10) UNSIGNED DEFAULT NULL,
  `dibatalkan_at` timestamp NULL DEFAULT NULL,
  `dibatalkan_oleh` int(10) UNSIGNED DEFAULT NULL,
  `alasan_batal` varchar(255) DEFAULT NULL,
  `dikonfirmasi_oleh_nama_snapshot` varchar(100) DEFAULT NULL,
  `diverifikasi_oleh_nama_snapshot` varchar(100) DEFAULT NULL,
  `dibatalkan_oleh_nama_snapshot` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `invoice_id`, `metode`, `rekening_bank_id`, `nominal`, `status_verifikasi`, `bukti_file`, `alasan_penolakan`, `dikonfirmasi_oleh`, `dibayar_at`, `diajukan_at`, `diverifikasi_at`, `diverifikasi_oleh`, `dibatalkan_at`, `dibatalkan_oleh`, `alasan_batal`, `dikonfirmasi_oleh_nama_snapshot`, `diverifikasi_oleh_nama_snapshot`, `dibatalkan_oleh_nama_snapshot`) VALUES
(1, 1, 'Tunai', NULL, 300000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-03 18:22:54', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 2, 'QRIS', NULL, 850000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-06 18:22:54', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 3, 'Tunai', NULL, 300000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-07 18:22:54', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 4, 'QRIS', NULL, 94000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-08 17:24:43', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 5, 'QRIS', NULL, 300000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-08 23:03:02', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 6, 'QRIS', NULL, 237500.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-08 23:16:48', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 7, 'Tunai', NULL, 500000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-08 23:27:44', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 8, 'Tunai', NULL, 500000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-09 01:47:00', '2026-12-09 13:56:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 9, 'Tunai', NULL, 850000.00, 'Dikonfirmasi', NULL, NULL, 3, '2026-12-09 14:27:46', '2026-12-09 14:27:46', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(11, 10, 'QRIS', NULL, 65000.00, 'Dikonfirmasi', 'bukti_63fd9a0fddefb9fda60f359d7b2dfd5f.png', NULL, 3, '2026-12-09 15:05:48', '2026-12-09 15:05:01', '2026-12-09 15:05:48', 3, NULL, NULL, NULL, NULL, NULL, NULL),
(12, 11, 'QRIS', NULL, 300000.00, 'Dikonfirmasi', 'bukti_a68dc6637466a88ac1293ea0faecefa4.png', NULL, 3, '2026-12-09 17:36:38', '2026-12-09 17:36:29', '2026-12-09 17:36:38', 3, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 12, 'Transfer Bank', 1, 125000.00, 'Dikonfirmasi', 'bukti_7255525ae9e74efea9217187e91a3a2a.png', NULL, 3, '2026-12-09 17:43:34', '2026-12-09 17:42:57', '2026-12-09 17:43:34', 3, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 13, 'QRIS', NULL, 125000.00, 'Dikonfirmasi', 'bukti_74e24ea3e0d1ec623dc6d6d40cc67885.png', NULL, 3, '2026-12-10 03:50:38', '2026-12-10 03:49:52', '2026-12-10 03:50:38', 3, NULL, NULL, NULL, NULL, NULL, NULL),
(15, 14, 'QRIS', NULL, 5575099.00, 'Dikonfirmasi', 'bukti_282ce8a2d9bc5cba79a328ee55dd7115.png', NULL, 3, '2026-12-12 10:28:57', '2026-12-12 10:28:43', '2026-12-12 10:28:57', 3, NULL, NULL, NULL, NULL, NULL, NULL);

--
-- Triggers `pembayaran`
--
DELIMITER $$
CREATE TRIGGER `trg_pembayaran_ai` AFTER INSERT ON `pembayaran` FOR EACH ROW BEGIN
  DECLARE v_bayar DECIMAL(12,2);
  SELECT COALESCE(SUM(nominal), 0) INTO v_bayar
  FROM pembayaran
  WHERE invoice_id = NEW.invoice_id
    AND status_verifikasi = 'Dikonfirmasi'
    AND dibatalkan_at IS NULL;

  UPDATE invoice
  SET total_dibayar = v_bayar,
      status_bayar = CASE
        WHEN v_bayar >= total THEN 'Paid'
        WHEN v_bayar > 0 THEN 'Partial'
        ELSE 'Unpaid'
      END
  WHERE id = NEW.invoice_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_pembayaran_au` AFTER UPDATE ON `pembayaran` FOR EACH ROW BEGIN
  DECLARE v_bayar DECIMAL(12,2);
  SELECT COALESCE(SUM(nominal), 0) INTO v_bayar
  FROM pembayaran
  WHERE invoice_id = NEW.invoice_id
    AND status_verifikasi = 'Dikonfirmasi'
    AND dibatalkan_at IS NULL;

  UPDATE invoice
  SET total_dibayar = v_bayar,
      status_bayar = CASE
        WHEN v_bayar >= total THEN 'Paid'
        WHEN v_bayar > 0 THEN 'Partial'
        ELSE 'Unpaid'
      END
  WHERE id = NEW.invoice_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `penomoran`
--

CREATE TABLE `penomoran` (
  `jenis` enum('WO','STRUK') NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `terakhir` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penomoran`
--

INSERT INTO `penomoran` (`jenis`, `tahun`, `terakhir`) VALUES
('WO', 2026, 21),
('STRUK', 2026, 14);

-- --------------------------------------------------------

--
-- Table structure for table `qc_servis`
--

CREATE TABLE `qc_servis` (
  `id` int(10) UNSIGNED NOT NULL,
  `servis_id` int(10) UNSIGNED NOT NULL,
  `pemeriksa_id` int(10) UNSIGNED DEFAULT NULL,
  `jenis` enum('Mekanik','Admin') NOT NULL DEFAULT 'Admin',
  `checklist` text DEFAULT NULL COMMENT 'opsional: butir checklist QC',
  `hasil` enum('Lulus','Dikembalikan') NOT NULL,
  `catatan` text DEFAULT NULL COMMENT 'wajib bila Dikembalikan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pemeriksa_nama_snapshot` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `qc_servis`
--

INSERT INTO `qc_servis` (`id`, `servis_id`, `pemeriksa_id`, `jenis`, `checklist`, `hasil`, `catatan`, `created_at`, `pemeriksa_nama_snapshot`) VALUES
(1, 1, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-03 17:52:54', NULL),
(2, 2, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-06 17:52:54', NULL),
(3, 3, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-07 17:52:54', NULL),
(4, 4, 5, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-08 17:22:58', NULL),
(5, 4, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-08 17:23:54', NULL),
(6, 5, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-08 22:58:38', NULL),
(7, 5, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-08 22:59:20', NULL),
(8, 6, 5, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-08 23:15:55', NULL),
(9, 6, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-08 23:16:28', NULL),
(10, 7, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-08 23:25:22', NULL),
(11, 7, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-08 23:25:51', NULL),
(12, 8, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-09 01:41:18', NULL),
(13, 8, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-09 01:41:45', NULL),
(14, 9, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-09 14:25:36', NULL),
(15, 9, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-09 14:26:32', NULL),
(16, 10, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-09 14:55:47', NULL),
(17, 10, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-09 14:56:21', NULL),
(18, 11, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-09 17:23:23', NULL),
(19, 11, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-09 17:23:47', NULL),
(20, 12, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-09 17:41:25', NULL),
(21, 12, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-09 17:41:44', NULL),
(22, 13, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-10 02:23:21', NULL),
(23, 13, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-10 03:39:50', NULL),
(24, 15, 4, 'Mekanik', '[{\"butir\":\"Semua pekerjaan yang disetujui sudah selesai\",\"ok\":true},{\"butir\":\"Tidak ada kebocoran oli atau cairan\",\"ok\":true},{\"butir\":\"Rem berfungsi normal\",\"ok\":true},{\"butir\":\"Mesin hidup dan bersuara normal\",\"ok\":true},{\"butir\":\"Lampu dan kelistrikan berfungsi\",\"ok\":true},{\"butir\":\"Kendaraan bersih dan tidak ada alat tertinggal\",\"ok\":true}]', 'Lulus', NULL, '2026-12-12 10:27:13', NULL),
(25, 15, 3, 'Admin', NULL, 'Lulus', NULL, '2026-12-12 10:27:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rekening_bank`
--

CREATE TABLE `rekening_bank` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama_bank` varchar(80) NOT NULL,
  `nomor_rekening` varchar(80) NOT NULL,
  `nama_pemilik` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rekening_bank`
--

INSERT INTO `rekening_bank` (`id`, `nama_bank`, `nomor_rekening`, `nama_pemilik`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'BCA', '88899922', 'Yanto', 1, '2026-12-09 14:59:26', '2026-12-09 14:59:26'),
(3, 'Permata', '62626262', 'SUMANTO', 1, '2026-12-12 10:12:08', '2026-12-12 10:12:08');

-- --------------------------------------------------------

--
-- Table structure for table `rekomendasi_servis`
--

CREATE TABLE `rekomendasi_servis` (
  `id` int(10) UNSIGNED NOT NULL,
  `servis_id` int(10) UNSIGNED NOT NULL,
  `temuan` varchar(255) NOT NULL,
  `tindakan` varchar(255) NOT NULL,
  `urgensi` enum('Keselamatan','Disarankan','Bisa ditunda') NOT NULL DEFAULT 'Disarankan',
  `sparepart_id` int(10) UNSIGNED DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `jasa_id` int(10) UNSIGNED DEFAULT NULL,
  `harga_jasa` decimal(12,2) DEFAULT NULL COMMENT 'NULL = belum diberi harga admin',
  `harga_sparepart` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_tambahan` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = pekerjaan tambahan usulan mekanik saat pengerjaan',
  `dikirim_at` timestamp NULL DEFAULT NULL COMMENT 'waktu estimasi item dikirim ke pelanggan',
  `keputusan` enum('Setuju','Tidak','Tanya') DEFAULT NULL COMMENT 'NULL = belum diputuskan',
  `penjelasan_admin` text DEFAULT NULL COMMENT 'jawaban admin bila pelanggan memilih Tanya',
  `diputuskan_at` timestamp NULL DEFAULT NULL,
  `diputuskan_oleh` int(10) UNSIGNED DEFAULT NULL,
  `sudah_dikerjakan` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sparepart_kode_snapshot` varchar(20) DEFAULT NULL,
  `sparepart_nama_snapshot` varchar(100) DEFAULT NULL,
  `jasa_nama_snapshot` varchar(100) DEFAULT NULL,
  `diputuskan_oleh_nama_snapshot` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `rekomendasi_servis`
--

INSERT INTO `rekomendasi_servis` (`id`, `servis_id`, `temuan`, `tindakan`, `urgensi`, `sparepart_id`, `jumlah`, `jasa_id`, `harga_jasa`, `harga_sparepart`, `is_tambahan`, `dikirim_at`, `keputusan`, `penjelasan_admin`, `diputuskan_at`, `diputuskan_oleh`, `sudah_dikerjakan`, `created_at`, `sparepart_kode_snapshot`, `sparepart_nama_snapshot`, `jasa_nama_snapshot`, `diputuskan_oleh_nama_snapshot`) VALUES
(1, 1, 'Oli sudah waktunya diganti', 'Ganti oli', 'Disarankan', 2, 4, 2, 50000.00, 62500.00, 0, '2026-12-03 16:22:54', 'Setuju', NULL, '2026-12-03 16:22:54', NULL, 1, '2026-12-08 16:22:54', NULL, NULL, NULL, NULL),
(2, 2, 'Servis rem', 'Servis rem', 'Disarankan', 1, 2, 1, 150000.00, 350000.00, 0, '2026-12-06 16:22:54', 'Setuju', NULL, '2026-12-06 16:22:54', NULL, 1, '2026-12-08 16:22:54', NULL, NULL, NULL, NULL),
(3, 3, 'Tune up', 'Tune up', 'Disarankan', 4, 4, 4, 200000.00, 25000.00, 0, '2026-12-07 16:22:54', 'Setuju', NULL, '2026-12-07 16:22:54', NULL, 1, '2026-12-08 16:22:54', NULL, NULL, NULL, NULL),
(4, 4, 'Suara mesin kasar', 'Servis Komponen Mesin', 'Disarankan', 3, 1, 2, 19000.00, 75000.00, 0, '2026-12-08 17:19:20', 'Setuju', NULL, '2026-12-08 17:19:57', 1, 1, '2026-12-08 17:18:12', NULL, NULL, NULL, NULL),
(5, 5, 'APA', 'GIMANA', 'Disarankan', 3, 1, 2, 50000.00, 75000.00, 0, '2026-12-08 22:37:03', 'Setuju', NULL, '2026-12-08 22:38:16', 2, 1, '2026-12-08 22:36:10', NULL, NULL, NULL, NULL),
(6, 5, 'AAKAK', 'y', 'Keselamatan', 4, 1, 1, 150000.00, 25000.00, 1, '2026-12-08 22:54:21', 'Setuju', 'ini sangat penting untuk keselamatan', '2026-12-08 22:56:46', 2, 1, '2026-12-08 22:53:30', NULL, NULL, NULL, NULL),
(7, 6, 'oli mesin kotor', 'ganti oli mesin', 'Disarankan', 2, 1, 2, 50000.00, 62500.00, 0, '2026-12-08 23:13:26', 'Setuju', NULL, '2026-12-08 23:14:00', 3, 1, '2026-12-08 23:12:24', NULL, NULL, NULL, NULL),
(8, 6, 'filter rusak', 'penambahan filter', 'Disarankan', 3, 1, 2, 50000.00, 75000.00, 0, '2026-12-08 23:13:26', 'Setuju', NULL, '2026-12-08 23:14:00', 3, 1, '2026-12-08 23:12:24', NULL, NULL, NULL, NULL),
(9, 7, 'kampas rem', 'ganti kampas rem', 'Disarankan', 1, 1, 1, 150000.00, 350000.00, 0, '2026-12-08 23:23:01', 'Setuju', NULL, '2026-12-08 23:23:49', 1, 1, '2026-12-08 23:22:10', NULL, NULL, NULL, NULL),
(10, 8, 'kampas rem tipis', 'ganti kampas rem', 'Disarankan', 1, 1, 1, 150000.00, 350000.00, 0, '2026-12-09 01:39:11', 'Setuju', NULL, '2026-12-09 01:39:51', 1, 1, '2026-12-09 01:38:39', NULL, NULL, NULL, NULL),
(11, 9, 'kampas rem tipis', 'ganti kampas rem', 'Disarankan', 1, 2, 1, 150000.00, 350000.00, 0, '2026-12-09 14:18:04', 'Setuju', NULL, '2026-12-09 14:19:01', 1, 1, '2026-12-09 14:16:59', NULL, NULL, NULL, NULL),
(12, 10, 'kakksp', 'slsklsksl', 'Disarankan', NULL, 1, 5, 15000.00, 50000.00, 0, '2026-12-09 14:54:21', 'Setuju', NULL, '2026-12-09 14:54:46', 1, 1, '2026-12-09 14:53:50', 'SP=0005', 'Minyak Rem', NULL, NULL),
(13, 11, 'oli mesin kotor', 'ganti oli', 'Disarankan', 2, 4, 2, 50000.00, 62500.00, 0, '2026-12-09 17:22:30', 'Setuju', NULL, '2026-12-09 17:22:44', 3, 1, '2026-12-09 17:21:54', NULL, NULL, NULL, NULL),
(14, 12, 'hann', 'cuci', 'Keselamatan', 3, 1, 2, 50000.00, 75000.00, 0, '2026-12-09 17:39:52', 'Setuju', NULL, '2026-12-09 17:40:17', 1, 1, '2026-12-09 17:39:23', NULL, NULL, NULL, NULL),
(15, 13, 'ahh', 'nak', 'Disarankan', 3, 1, 2, 50000.00, 75000.00, 0, '2026-12-10 02:22:20', 'Setuju', NULL, '2026-12-10 02:22:35', 1, 1, '2026-12-10 02:22:04', NULL, NULL, NULL, NULL),
(16, 15, 'I', 'A', 'Disarankan', NULL, 0, 9, 500000.00, 0.00, 0, '2026-12-12 10:20:44', 'Setuju', NULL, '2026-12-12 10:20:54', 3, 1, '2026-12-12 10:17:30', NULL, NULL, NULL, NULL),
(17, 15, 'kkk', '000pp', 'Keselamatan', 3, 1, 2, 5000099.00, 75000.00, 1, '2026-12-12 10:22:52', 'Setuju', NULL, '2026-12-12 10:23:36', 3, 1, '2026-12-12 10:21:40', NULL, NULL, NULL, NULL),
(18, 18, 'A', 'AXAPO', 'Disarankan', 3, 1, NULL, NULL, 0.00, 0, NULL, NULL, NULL, NULL, NULL, 0, '2026-12-12 10:59:10', NULL, NULL, NULL, NULL),
(19, 14, 'APOAPOP', 'AOAIAIPI', 'Keselamatan', 2, 7, 2, 5000099.00, 62500.00, 0, '2026-12-12 11:02:07', 'Setuju', NULL, '2026-12-13 06:34:14', 1, 0, '2026-12-12 11:01:18', NULL, NULL, NULL, NULL),
(20, 17, 'SJJSJS', 'SJSHHKDSK', 'Disarankan', 4, 3, 2, 5000099.00, 25000.00, 0, '2026-12-13 06:47:13', 'Setuju', NULL, '2026-12-13 06:49:58', 3, 0, '2026-12-12 11:03:31', 'SP-0004', 'Busi', 'Ganti oliii', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_status`
--

CREATE TABLE `riwayat_status` (
  `id` int(10) UNSIGNED NOT NULL,
  `servis_id` int(10) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_nama_snapshot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_status`
--

INSERT INTO `riwayat_status` (`id`, `servis_id`, `status`, `user_id`, `created_at`, `user_nama_snapshot`) VALUES
(1, 1, 'Waiting', 2, '2026-12-03 16:22:54', NULL),
(2, 1, 'Assigned', 3, '2026-12-03 16:27:54', NULL),
(3, 1, 'Inspection', 4, '2026-12-03 16:37:54', NULL),
(4, 1, 'Estimation', 4, '2026-12-03 16:52:54', NULL),
(5, 1, 'In Progress', 3, '2026-12-03 17:07:54', NULL),
(6, 1, 'Admin Review', 4, '2026-12-03 17:42:54', NULL),
(7, 1, 'Ready for Pickup', 3, '2026-12-03 17:57:54', NULL),
(8, 1, 'Completed', 3, '2026-12-03 18:27:54', NULL),
(9, 2, 'Waiting', 1, '2026-12-06 16:22:54', NULL),
(10, 2, 'Assigned', 3, '2026-12-06 16:27:54', NULL),
(11, 2, 'Inspection', 4, '2026-12-06 16:37:54', NULL),
(12, 2, 'Estimation', 4, '2026-12-06 16:52:54', NULL),
(13, 2, 'In Progress', 3, '2026-12-06 17:07:54', NULL),
(14, 2, 'Admin Review', 4, '2026-12-06 17:42:54', NULL),
(15, 2, 'Ready for Pickup', 3, '2026-12-06 17:57:54', NULL),
(16, 2, 'Completed', 3, '2026-12-06 18:27:54', NULL),
(17, 3, 'Waiting', 3, '2026-12-07 16:22:54', NULL),
(18, 3, 'Assigned', 3, '2026-12-07 16:27:54', NULL),
(19, 3, 'Inspection', 5, '2026-12-07 16:37:54', NULL),
(20, 3, 'Estimation', 5, '2026-12-07 16:52:54', NULL),
(21, 3, 'In Progress', 3, '2026-12-07 17:07:54', NULL),
(22, 3, 'Admin Review', 5, '2026-12-07 17:42:54', NULL),
(23, 3, 'Ready for Pickup', 3, '2026-12-07 17:57:54', NULL),
(24, 3, 'Completed', 3, '2026-12-07 18:27:54', NULL),
(25, 4, 'Waiting', 1, '2026-12-08 17:09:52', NULL),
(26, 4, 'Assigned', 3, '2026-12-08 17:11:20', NULL),
(27, 4, 'Assigned', 3, '2026-12-08 17:11:29', NULL),
(28, 4, 'Inspection', 5, '2026-12-08 17:14:42', NULL),
(29, 4, 'Estimation', 5, '2026-12-08 17:18:12', NULL),
(30, 4, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-08 17:19:20', NULL),
(31, 4, 'Persetujuan pelanggan dikirim', 1, '2026-12-08 17:19:57', NULL),
(32, 4, 'Estimasi difinalisasi', 3, '2026-12-08 17:20:46', NULL),
(33, 4, 'In Progress', 3, '2026-12-08 17:20:46', NULL),
(34, 4, 'Pengerjaan dan pemakaian sparepart dicatat', 5, '2026-12-08 17:22:39', NULL),
(35, 4, 'Admin Review', 5, '2026-12-08 17:22:58', NULL),
(36, 4, 'Ready for Pickup', 3, '2026-12-08 17:23:54', NULL),
(37, 4, 'Invoice dibuat', 3, '2026-12-08 17:24:01', NULL),
(38, 4, 'Lunas, struk DA-2026-000004 dibuat', 3, '2026-12-08 17:24:43', NULL),
(39, 4, 'Completed', 3, '2026-12-08 17:24:58', NULL),
(40, 5, 'Waiting', 2, '2026-12-08 22:31:33', NULL),
(41, 5, 'Assigned', 3, '2026-12-08 22:32:41', NULL),
(42, 5, 'Inspection', 4, '2026-12-08 22:35:42', NULL),
(43, 5, 'Estimation', 4, '2026-12-08 22:36:10', NULL),
(44, 5, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-08 22:37:03', NULL),
(45, 5, 'Persetujuan pelanggan dikirim', 2, '2026-12-08 22:38:16', NULL),
(46, 5, 'Estimasi difinalisasi', 3, '2026-12-08 22:52:07', NULL),
(47, 5, 'In Progress', 3, '2026-12-08 22:52:07', NULL),
(48, 5, 'Pekerjaan tambahan diusulkan', 4, '2026-12-08 22:53:30', NULL),
(49, 5, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-08 22:54:21', NULL),
(50, 5, 'Persetujuan pelanggan dikirim', 2, '2026-12-08 22:55:15', NULL),
(51, 5, 'Persetujuan pelanggan dikirim', 2, '2026-12-08 22:56:46', NULL),
(52, 5, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-08 22:58:27', NULL),
(53, 5, 'Admin Review', 4, '2026-12-08 22:58:38', NULL),
(54, 5, 'Ready for Pickup', 3, '2026-12-08 22:59:20', NULL),
(55, 5, 'Invoice dibuat', 3, '2026-12-08 22:59:38', NULL),
(56, 5, 'Lunas, struk DA-2026-000005 dibuat', 3, '2026-12-08 23:03:02', NULL),
(57, 5, 'Completed', 3, '2026-12-08 23:03:15', NULL),
(58, 6, 'Waiting', 3, '2026-12-08 23:08:53', NULL),
(59, 6, 'Assigned', 3, '2026-12-08 23:08:53', NULL),
(60, 6, 'Inspection', 5, '2026-12-08 23:09:48', NULL),
(61, 6, 'Estimation', 5, '2026-12-08 23:12:24', NULL),
(62, 6, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-08 23:13:26', NULL),
(63, 6, 'Persetujuan pelanggan walk-in dicatat admin', 3, '2026-12-08 23:14:00', NULL),
(64, 6, 'Estimasi difinalisasi', 3, '2026-12-08 23:14:06', NULL),
(65, 6, 'In Progress', 3, '2026-12-08 23:14:06', NULL),
(66, 6, 'Pengerjaan dan pemakaian sparepart dicatat', 5, '2026-12-08 23:15:46', NULL),
(67, 6, 'Admin Review', 5, '2026-12-08 23:15:55', NULL),
(68, 6, 'Ready for Pickup', 3, '2026-12-08 23:16:28', NULL),
(69, 6, 'Invoice dibuat', 3, '2026-12-08 23:16:33', NULL),
(70, 6, 'Lunas, struk DA-2026-000006 dibuat', 3, '2026-12-08 23:16:48', NULL),
(71, 6, 'Completed', 3, '2026-12-08 23:16:58', NULL),
(72, 7, 'Waiting', 1, '2026-12-08 23:20:16', NULL),
(73, 7, 'Assigned', 3, '2026-12-08 23:21:03', NULL),
(74, 7, 'Inspection', 4, '2026-12-08 23:21:26', NULL),
(75, 7, 'Estimation', 4, '2026-12-08 23:22:10', NULL),
(76, 7, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-08 23:23:01', NULL),
(77, 7, 'Persetujuan pelanggan dikirim', 1, '2026-12-08 23:23:49', NULL),
(78, 7, 'Estimasi difinalisasi', 3, '2026-12-08 23:24:23', NULL),
(79, 7, 'In Progress', 3, '2026-12-08 23:24:23', NULL),
(80, 7, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-08 23:25:04', NULL),
(81, 7, 'Admin Review', 4, '2026-12-08 23:25:22', NULL),
(82, 7, 'Ready for Pickup', 3, '2026-12-08 23:25:51', NULL),
(83, 7, 'Invoice dibuat', 3, '2026-12-08 23:25:57', NULL),
(84, 7, 'Lunas, struk DA-2026-000007 dibuat', 3, '2026-12-08 23:27:44', NULL),
(85, 7, 'Completed', 3, '2026-12-08 23:27:53', NULL),
(86, 8, 'Waiting', 1, '2026-12-09 01:36:38', NULL),
(87, 8, 'Assigned', 3, '2026-12-09 01:37:19', NULL),
(88, 8, 'Inspection', 4, '2026-12-09 01:37:46', NULL),
(89, 8, 'Estimation', 4, '2026-12-09 01:38:39', NULL),
(90, 8, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-09 01:39:11', NULL),
(91, 8, 'Persetujuan pelanggan dikirim', 1, '2026-12-09 01:39:51', NULL),
(92, 8, 'Estimasi difinalisasi', 3, '2026-12-09 01:40:17', NULL),
(93, 8, 'In Progress', 3, '2026-12-09 01:40:17', NULL),
(94, 8, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-09 01:41:01', NULL),
(95, 8, 'Admin Review', 4, '2026-12-09 01:41:18', NULL),
(96, 8, 'Ready for Pickup', 3, '2026-12-09 01:41:45', NULL),
(97, 8, 'Invoice dibuat', 3, '2026-12-09 01:41:52', NULL),
(98, 8, 'Lunas, struk DA-2026-000008 dibuat', 3, '2026-12-09 01:47:00', NULL),
(99, 8, 'Completed', 3, '2026-12-09 01:47:10', NULL),
(100, 9, 'Waiting', 1, '2026-12-09 14:14:50', NULL),
(101, 9, 'Assigned', 3, '2026-12-09 14:15:30', NULL),
(102, 9, 'Inspection', 4, '2026-12-09 14:16:16', NULL),
(103, 9, 'Estimation', 4, '2026-12-09 14:16:59', NULL),
(104, 9, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-09 14:18:04', NULL),
(105, 9, 'Persetujuan pelanggan dikirim', 1, '2026-12-09 14:19:01', NULL),
(106, 9, 'Estimasi difinalisasi', 3, '2026-12-09 14:19:41', NULL),
(107, 9, 'In Progress', 3, '2026-12-09 14:19:41', NULL),
(108, 9, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-09 14:24:54', NULL),
(109, 9, 'Admin Review', 4, '2026-12-09 14:25:36', NULL),
(110, 9, 'Ready for Pickup', 3, '2026-12-09 14:26:32', NULL),
(111, 9, 'Invoice dibuat', 3, '2026-12-09 14:26:36', NULL),
(112, 9, 'Lunas, struk DA-2026-000009 dibuat', 3, '2026-12-09 14:27:46', NULL),
(113, 9, 'Completed', 3, '2026-12-09 14:27:54', NULL),
(114, 10, 'Waiting', 1, '2026-12-09 14:52:41', NULL),
(115, 10, 'Assigned', 3, '2026-12-09 14:53:12', NULL),
(116, 10, 'Inspection', 4, '2026-12-09 14:53:33', NULL),
(117, 10, 'Estimation', 4, '2026-12-09 14:53:50', NULL),
(118, 10, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-09 14:54:21', NULL),
(119, 10, 'Persetujuan pelanggan dikirim', 1, '2026-12-09 14:54:46', NULL),
(120, 10, 'Estimasi difinalisasi', 3, '2026-12-09 14:55:04', NULL),
(121, 10, 'In Progress', 3, '2026-12-09 14:55:04', NULL),
(122, 10, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-09 14:55:33', NULL),
(123, 10, 'Admin Review', 4, '2026-12-09 14:55:47', NULL),
(124, 10, 'Ready for Pickup', 3, '2026-12-09 14:56:21', NULL),
(125, 10, 'Invoice dibuat', 3, '2026-12-09 14:56:27', NULL),
(126, 10, 'Bukti pembayaran dikirim, menunggu verifikasi admin', 1, '2026-12-09 15:05:01', NULL),
(127, 10, 'Pembayaran dikonfirmasi admin', 3, '2026-12-09 15:05:48', NULL),
(128, 10, 'Lunas, struk DA-2026-000010 dibuat', 3, '2026-12-09 15:05:48', NULL),
(129, 10, 'Completed', 3, '2026-12-09 15:05:56', NULL),
(130, 11, 'Waiting', 3, '2026-12-09 17:20:26', NULL),
(131, 11, 'Assigned', 3, '2026-12-09 17:20:26', NULL),
(132, 11, 'Inspection', 4, '2026-12-09 17:20:45', NULL),
(133, 11, 'Estimation', 4, '2026-12-09 17:21:54', NULL),
(134, 11, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-09 17:22:30', NULL),
(135, 11, 'Persetujuan pelanggan walk-in dicatat admin', 3, '2026-12-09 17:22:44', NULL),
(136, 11, 'Estimasi difinalisasi', 3, '2026-12-09 17:22:50', NULL),
(137, 11, 'In Progress', 3, '2026-12-09 17:22:50', NULL),
(138, 11, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-09 17:23:15', NULL),
(139, 11, 'Admin Review', 4, '2026-12-09 17:23:23', NULL),
(140, 11, 'Ready for Pickup', 3, '2026-12-09 17:23:47', NULL),
(141, 11, 'Invoice dibuat', 3, '2026-12-09 17:23:52', NULL),
(142, 11, 'Bukti pembayaran dikirim, menunggu verifikasi admin', 3, '2026-12-09 17:36:29', NULL),
(143, 11, 'Pembayaran dikonfirmasi admin', 3, '2026-12-09 17:36:38', NULL),
(144, 11, 'Lunas, struk DA-2026-000011 dibuat', 3, '2026-12-09 17:36:38', NULL),
(145, 11, 'Completed', 3, '2026-12-09 17:36:44', NULL),
(146, 12, 'Waiting', 1, '2026-12-09 17:37:59', NULL),
(147, 12, 'Assigned', 3, '2026-12-09 17:38:40', NULL),
(148, 12, 'Inspection', 4, '2026-12-09 17:39:02', NULL),
(149, 12, 'Estimation', 4, '2026-12-09 17:39:23', NULL),
(150, 12, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-09 17:39:52', NULL),
(151, 12, 'Persetujuan pelanggan dikirim', 1, '2026-12-09 17:40:17', NULL),
(152, 12, 'Estimasi difinalisasi', 3, '2026-12-09 17:40:34', NULL),
(153, 12, 'In Progress', 3, '2026-12-09 17:40:34', NULL),
(154, 12, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-09 17:41:04', NULL),
(155, 12, 'Admin Review', 4, '2026-12-09 17:41:25', NULL),
(156, 12, 'Ready for Pickup', 3, '2026-12-09 17:41:44', NULL),
(157, 12, 'Invoice dibuat', 3, '2026-12-09 17:41:47', NULL),
(158, 12, 'Bukti pembayaran dikirim, menunggu verifikasi admin', 1, '2026-12-09 17:42:57', NULL),
(159, 12, 'Pembayaran dikonfirmasi admin', 3, '2026-12-09 17:43:34', NULL),
(160, 12, 'Lunas, struk DA-2026-000012 dibuat', 3, '2026-12-09 17:43:34', NULL),
(161, 12, 'Completed', 3, '2026-12-09 17:43:41', NULL),
(162, 13, 'Waiting', 1, '2026-12-10 02:20:07', NULL),
(163, 13, 'Assigned', 3, '2026-12-10 02:20:42', NULL),
(164, 13, 'Assigned', 3, '2026-12-10 02:20:47', NULL),
(165, 13, 'Inspection', 4, '2026-12-10 02:21:43', NULL),
(166, 13, 'Estimation', 4, '2026-12-10 02:22:04', NULL),
(167, 13, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-10 02:22:20', NULL),
(168, 13, 'Persetujuan pelanggan dikirim', 1, '2026-12-10 02:22:35', NULL),
(169, 13, 'Estimasi difinalisasi', 3, '2026-12-10 02:22:50', NULL),
(170, 13, 'In Progress', 3, '2026-12-10 02:22:50', NULL),
(171, 13, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-10 02:23:08', NULL),
(172, 13, 'Admin Review', 4, '2026-12-10 02:23:21', NULL),
(173, 13, 'Ready for Pickup', 3, '2026-12-10 03:39:50', NULL),
(174, 13, 'Invoice dibuat', 3, '2026-12-10 03:39:56', NULL),
(175, 13, 'Bukti pembayaran dikirim, menunggu verifikasi admin', 1, '2026-12-10 03:49:52', NULL),
(176, 13, 'Pembayaran dikonfirmasi admin', 3, '2026-12-10 03:50:38', NULL),
(177, 13, 'Lunas, struk DA-2026-000013 dibuat', 3, '2026-12-10 03:50:38', NULL),
(178, 13, 'Completed', 3, '2026-12-10 03:50:50', NULL),
(179, 14, 'Waiting', 1, '2026-12-12 09:02:05', NULL),
(180, 15, 'Waiting', 3, '2026-12-12 09:54:05', NULL),
(181, 15, 'Assigned', 3, '2026-12-12 09:54:16', NULL),
(182, 15, 'Assigned', 3, '2026-12-12 09:54:24', NULL),
(183, 16, 'Waiting', 1, '2026-12-12 10:06:25', NULL),
(184, 16, 'Cancelled', 1, '2026-12-12 10:06:35', NULL),
(185, 14, 'Assigned', 3, '2026-12-12 10:08:20', NULL),
(186, 14, 'Assigned', 3, '2026-12-12 10:08:46', NULL),
(187, 17, 'Waiting', 3, '2026-12-12 10:09:53', NULL),
(188, 18, 'Waiting', 1, '2026-12-12 10:15:14', NULL),
(189, 15, 'Inspection', 4, '2026-12-12 10:17:05', NULL),
(190, 15, 'Estimation', 4, '2026-12-12 10:17:30', NULL),
(191, 15, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-12 10:20:44', NULL),
(192, 15, 'Persetujuan pelanggan walk-in dicatat admin', 3, '2026-12-12 10:20:54', NULL),
(193, 15, 'Estimasi difinalisasi', 3, '2026-12-12 10:20:59', NULL),
(194, 15, 'In Progress', 3, '2026-12-12 10:20:59', NULL),
(195, 15, 'Pekerjaan tambahan diusulkan', 4, '2026-12-12 10:21:40', NULL),
(196, 15, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-12 10:22:52', NULL),
(197, 15, 'Persetujuan pelanggan walk-in dicatat admin', 3, '2026-12-12 10:23:36', NULL),
(198, 15, 'Pengerjaan dan pemakaian sparepart dicatat', 4, '2026-12-12 10:27:01', NULL),
(199, 15, 'Admin Review', 4, '2026-12-12 10:27:13', NULL),
(200, 15, 'Ready for Pickup', 3, '2026-12-12 10:27:59', NULL),
(201, 15, 'Invoice dibuat', 3, '2026-12-12 10:28:02', NULL),
(202, 15, 'Bukti pembayaran dikirim, menunggu verifikasi admin', 3, '2026-12-12 10:28:43', NULL),
(203, 15, 'Pembayaran dikonfirmasi admin', 3, '2026-12-12 10:28:57', NULL),
(204, 15, 'Lunas, struk DA-2026-000014 dibuat', 3, '2026-12-12 10:28:57', NULL),
(205, 18, 'Assigned', 3, '2026-12-12 10:58:41', NULL),
(206, 18, 'Inspection', 4, '2026-12-12 10:58:54', NULL),
(207, 18, 'Estimation', 4, '2026-12-12 10:59:10', NULL),
(208, 14, 'Inspection', 5, '2026-12-12 11:00:51', NULL),
(209, 14, 'Estimation', 5, '2026-12-12 11:01:18', NULL),
(210, 14, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-12 11:02:07', NULL),
(211, 17, 'Assigned', 3, '2026-12-12 11:02:43', NULL),
(212, 17, 'Inspection', 4, '2026-12-12 11:03:09', NULL),
(213, 17, 'Estimation', 4, '2026-12-12 11:03:31', NULL),
(214, 14, 'Persetujuan pelanggan dikirim', 1, '2026-12-13 06:34:14', NULL),
(215, 14, 'Estimasi difinalisasi', 3, '2026-12-13 06:35:13', NULL),
(216, 14, 'In Progress', 3, '2026-12-13 06:35:13', NULL),
(217, 17, 'Estimasi dikirim, menunggu persetujuan', 3, '2026-12-13 06:47:13', NULL),
(218, 17, 'Persetujuan pelanggan walk-in dicatat admin', 3, '2026-12-13 06:49:58', NULL),
(219, 17, 'Estimasi difinalisasi', 3, '2026-12-13 06:50:02', NULL),
(220, 17, 'In Progress', 3, '2026-12-13 06:50:02', NULL),
(221, 19, 'Waiting', 1, '2026-12-13 07:04:09', NULL),
(222, 19, 'Assigned', 3, '2026-12-13 07:13:15', NULL),
(223, 20, 'Waiting', 1, '2026-12-13 07:16:20', NULL),
(224, 20, 'Assigned', 3, '2026-12-13 07:25:49', NULL),
(225, 21, 'Waiting', 1, '2026-12-13 07:34:48', NULL),
(226, 21, 'Assigned', 3, '2026-12-13 07:47:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `servis`
--

CREATE TABLE `servis` (
  `id` int(10) UNSIGNED NOT NULL,
  `no_wo` varchar(20) NOT NULL COMMENT 'format WO-2026-000001',
  `pelanggan_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'NULL = walk-in tanpa akun',
  `nama_walkin` varchar(100) DEFAULT NULL COMMENT 'nama pelanggan walk-in',
  `no_hp_walkin` varchar(20) DEFAULT NULL,
  `kendaraan_id` int(10) UNSIGNED NOT NULL,
  `mekanik_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'diisi admin saat booking diterima',
  `jenis_kedatangan` enum('Online','Walk-in') NOT NULL DEFAULT 'Online',
  `prioritas` enum('Normal','Urgent') NOT NULL DEFAULT 'Normal',
  `keluhan` text NOT NULL,
  `tgl_booking` date DEFAULT NULL COMMENT 'hanya booking online',
  `slot_id` tinyint(3) UNSIGNED DEFAULT NULL COMMENT 'hanya booking online',
  `status` enum('Waiting','Assigned','Inspection','Estimation','In Progress','Waiting for Parts','Admin Review','Ready for Pickup','Completed','Cancelled') NOT NULL DEFAULT 'Waiting',
  `alasan_penolakan` text DEFAULT NULL COMMENT 'wajib bila status Cancelled',
  `diagnosis` text DEFAULT NULL COMMENT 'ringkasan diagnosis mekanik',
  `estimasi_final` tinyint(1) NOT NULL DEFAULT 0,
  `catatan_revisi` text DEFAULT NULL COMMENT 'catatan admin saat dikembalikan ke mekanik',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `pelanggan_nama_snapshot` varchar(100) DEFAULT NULL,
  `mekanik_nama_snapshot` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `servis`
--

INSERT INTO `servis` (`id`, `no_wo`, `pelanggan_id`, `nama_walkin`, `no_hp_walkin`, `kendaraan_id`, `mekanik_id`, `jenis_kedatangan`, `prioritas`, `keluhan`, `tgl_booking`, `slot_id`, `status`, `alasan_penolakan`, `diagnosis`, `estimasi_final`, `catatan_revisi`, `created_at`, `updated_at`, `pelanggan_nama_snapshot`, `mekanik_nama_snapshot`) VALUES
(1, 'WO-2026-000001', 2, NULL, NULL, 2, 4, 'Online', 'Normal', 'Ganti oli rutin', NULL, NULL, 'Completed', NULL, 'Oli sudah waktunya diganti.', 1, NULL, '2026-12-03 16:22:54', '2026-12-08 16:22:54', NULL, NULL),
(2, 'WO-2026-000002', 1, NULL, NULL, 1, 4, 'Online', 'Normal', 'Servis rem', NULL, NULL, 'Completed', NULL, 'Servis rem', 1, NULL, '2026-12-06 16:22:54', '2026-12-08 16:22:54', NULL, NULL),
(3, 'WO-2026-000003', NULL, 'Rudi Hartono', NULL, 3, 5, 'Walk-in', 'Normal', 'Tune up', NULL, NULL, 'Completed', NULL, 'Tune up', 1, NULL, '2026-12-07 16:22:54', '2026-12-08 16:22:54', NULL, NULL),
(4, 'WO-2026-000004', 1, NULL, NULL, 4, 5, 'Online', 'Urgent', 'MESIN BUNYI', '2026-12-10', 2, 'Completed', NULL, 'indikasi kerusakan komponen mesin', 1, NULL, '2026-12-08 17:09:52', '2026-12-08 17:24:58', NULL, NULL),
(5, 'WO-2026-000005', 2, NULL, NULL, 5, 4, 'Online', 'Normal', 'hmm', '2026-12-11', 3, 'Completed', NULL, 'KAKAKA', 1, NULL, '2026-12-08 22:31:33', '2026-12-08 23:03:15', NULL, NULL),
(6, 'WO-2026-000006', NULL, 'Sandi', '081454129219', 7, 5, 'Walk-in', 'Urgent', 'mesin kasar', NULL, NULL, 'Completed', NULL, 'oli udah kotor perlu di ganti', 1, NULL, '2026-12-08 23:08:53', '2026-12-08 23:16:58', NULL, NULL),
(7, 'WO-2026-000007', 1, NULL, NULL, 1, 4, 'Online', 'Normal', 'rem bunyi', '2026-12-19', 4, 'Completed', NULL, 'kampas rem abis', 1, NULL, '2026-12-08 23:20:16', '2026-12-08 23:27:53', NULL, NULL),
(8, 'WO-2026-000008', 1, NULL, NULL, 8, 4, 'Online', 'Normal', 'rem berbunyi', '2026-12-11', 2, 'Completed', NULL, 'kampas rem tipiz', 1, NULL, '2026-12-09 01:36:38', '2026-12-09 01:47:10', NULL, NULL),
(9, 'WO-2026-000009', 1, NULL, NULL, 1, 4, 'Online', 'Normal', 'rem berbunyi', '2026-12-10', 3, 'Completed', NULL, 'kampas rem kurang', 1, NULL, '2026-12-09 14:14:50', '2026-12-09 14:27:54', NULL, NULL),
(10, 'WO-2026-000010', 1, NULL, NULL, 8, 4, 'Online', 'Urgent', 'REM BLONG', '2026-12-14', 1, 'Completed', NULL, 'SASSS', 1, NULL, '2026-12-09 14:52:41', '2026-12-09 15:05:56', NULL, NULL),
(11, 'WO-2026-000011', NULL, 'sumanto', '081010101010', 9, 4, 'Walk-in', 'Normal', 'mesin ga nyala', NULL, NULL, 'Completed', NULL, 'oli mesin kurang', 1, NULL, '2026-12-09 17:20:26', '2026-12-09 17:36:44', NULL, NULL),
(12, 'WO-2026-000012', 1, NULL, NULL, 8, 4, 'Online', 'Normal', 'jskjakasaj', '2026-12-13', 2, 'Completed', NULL, 'djskasiduyiurowqpupo', 1, NULL, '2026-12-09 17:37:59', '2026-12-09 17:43:41', NULL, NULL),
(13, 'WO-2026-000013', 1, NULL, NULL, 4, 4, 'Online', 'Normal', 'SSJSHJ', '2026-12-17', 2, 'Completed', NULL, 'JHKJHHH rere', 1, NULL, '2026-12-10 02:20:07', '2026-12-10 03:50:50', NULL, NULL),
(14, 'WO-2026-000014', 1, NULL, NULL, 4, 5, 'Online', 'Normal', 'A', '2026-12-13', 3, 'In Progress', NULL, 'XJJJJJJ', 1, NULL, '2026-12-12 09:02:05', '2026-12-13 06:35:13', NULL, NULL),
(15, 'WO-2026-000015', NULL, 'yyyy', '012323323323', 11, 4, 'Walk-in', 'Normal', 'AA', NULL, NULL, 'Ready for Pickup', NULL, 'JSJSJSJ', 1, NULL, '2026-12-12 09:54:05', '2026-12-12 10:27:59', NULL, NULL),
(16, 'WO-2026-000016', 1, NULL, NULL, 12, NULL, 'Online', 'Normal', 'zz', '2026-12-26', 1, 'Cancelled', 'sjsj', NULL, 0, NULL, '2026-12-12 10:06:25', '2026-12-12 10:06:35', NULL, NULL),
(17, 'WO-2026-000017', NULL, 'jjjj', '081168168171', 13, 4, 'Walk-in', 'Normal', 'JJJJJ', NULL, NULL, 'In Progress', NULL, 'SDAphdpiahdihqi', 1, NULL, '2026-12-12 10:09:53', '2026-12-13 06:50:02', NULL, NULL),
(18, 'WO-2026-000018', 1, NULL, NULL, 12, 4, 'Online', 'Normal', 'JJJJ', '2026-12-13', 2, 'Estimation', NULL, 'SWDIQJPI', 0, NULL, '2026-12-12 10:15:14', '2026-12-12 10:59:10', NULL, NULL),
(19, 'WO-2026-000019', 1, NULL, NULL, 8, 5, 'Online', 'Normal', 'sk', '2026-12-14', 3, 'Assigned', NULL, NULL, 0, NULL, '2026-12-13 07:04:09', '2026-12-13 07:13:15', NULL, NULL),
(20, 'WO-2026-000020', 1, NULL, NULL, 12, 5, 'Online', 'Normal', 'kkk', '2026-12-15', 2, 'Assigned', NULL, NULL, 0, NULL, '2026-12-13 07:16:20', '2026-12-13 07:25:49', NULL, NULL),
(21, 'WO-2026-000021', 1, NULL, NULL, 1, 5, 'Online', 'Normal', 'dhdhlka', '2026-12-14', 4, 'Assigned', NULL, NULL, 0, NULL, '2026-12-13 07:34:48', '2026-12-13 07:47:18', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `slot_jam`
--

CREATE TABLE `slot_jam` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `jam` time NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `slot_jam`
--

INSERT INTO `slot_jam` (`id`, `jam`, `is_active`) VALUES
(1, '08:00:00', 1),
(2, '10:00:00', 1),
(3, '13:00:00', 1),
(4, '15:00:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `sparepart`
--

CREATE TABLE `sparepart` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `harga_jual` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok_awal` int(11) NOT NULL DEFAULT 0,
  `stok` int(11) NOT NULL DEFAULT 0 COMMENT 'sisa stok, jangan diubah manual',
  `stok_minimum` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `sparepart`
--

INSERT INTO `sparepart` (`id`, `kode`, `nama`, `harga_jual`, `stok_awal`, `stok`, `stok_minimum`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'SP-0001', 'Kampas rem', 350000.00, 7, 16, 3, 0, '2026-12-08 16:22:54', '2026-12-12 10:53:08'),
(2, 'SP-0002', 'Oli mesin (liter)', 62500.00, 24, 15, 5, 1, '2026-12-08 16:22:54', '2026-12-12 09:51:49'),
(3, 'SP-0003', 'Filter oli', 75000.00, 2, 8, 3, 1, '2026-12-08 16:22:54', '2026-12-12 10:27:01'),
(4, 'SP-0004', 'Busi', 25000.00, 20, 15, 4, 1, '2026-12-08 16:22:54', '2026-12-13 06:48:11'),
(9, 'SP-0005', 'aki', 700000.00, 10, 39, 10, 1, '2026-12-16 07:34:26', '2026-12-16 07:34:47');

-- --------------------------------------------------------

--
-- Table structure for table `stok_log`
--

CREATE TABLE `stok_log` (
  `id` int(10) UNSIGNED NOT NULL,
  `sparepart_id` int(10) UNSIGNED DEFAULT NULL,
  `jenis` enum('Masuk','Keluar') NOT NULL,
  `jumlah` int(11) NOT NULL,
  `servis_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'pelaku (admin / mekanik)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sparepart_kode_snapshot` varchar(20) DEFAULT NULL,
  `sparepart_nama_snapshot` varchar(100) DEFAULT NULL,
  `pelaku_nama_snapshot` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `stok_log`
--

INSERT INTO `stok_log` (`id`, `sparepart_id`, `jenis`, `jumlah`, `servis_id`, `user_id`, `created_at`, `sparepart_kode_snapshot`, `sparepart_nama_snapshot`, `pelaku_nama_snapshot`) VALUES
(1, 2, 'Keluar', 4, 1, 4, '2026-12-03 16:22:54', NULL, NULL, NULL),
(2, 1, 'Keluar', 2, 2, 4, '2026-12-06 16:22:54', NULL, NULL, NULL),
(3, 4, 'Keluar', 4, 3, 5, '2026-12-07 16:22:54', NULL, NULL, NULL),
(4, 1, 'Masuk', 5, NULL, 3, '2026-12-04 16:22:54', NULL, NULL, NULL),
(5, 3, 'Keluar', 1, 4, 5, '2026-12-08 17:22:39', NULL, NULL, NULL),
(6, 3, 'Masuk', 12, NULL, 3, '2026-12-08 17:28:26', NULL, NULL, NULL),
(7, 3, 'Keluar', 1, 5, 4, '2026-12-08 22:58:27', NULL, NULL, NULL),
(8, 4, 'Keluar', 1, 5, 4, '2026-12-08 22:58:27', NULL, NULL, NULL),
(9, 2, 'Keluar', 1, 6, 5, '2026-12-08 23:15:46', NULL, NULL, NULL),
(10, 3, 'Keluar', 1, 6, 5, '2026-12-08 23:15:46', NULL, NULL, NULL),
(11, 1, 'Keluar', 1, 7, 4, '2026-12-08 23:25:04', NULL, NULL, NULL),
(12, NULL, 'Masuk', 10, NULL, 3, '2026-12-08 23:34:11', 'SP=0005', 'Minyak Rem', NULL),
(13, 1, 'Keluar', 1, 8, 4, '2026-12-09 01:41:01', NULL, NULL, NULL),
(14, 1, 'Masuk', 10, NULL, 3, '2026-12-09 01:48:53', NULL, NULL, NULL),
(15, NULL, 'Masuk', 10, NULL, 3, '2026-12-09 01:49:58', 'SP-0006', 'Radiator', NULL),
(16, 1, 'Keluar', 2, 9, 4, '2026-12-09 14:24:54', NULL, NULL, NULL),
(17, NULL, 'Keluar', 1, 10, 4, '2026-12-09 14:55:33', 'SP=0005', 'Minyak Rem', NULL),
(18, 2, 'Keluar', 4, 11, 4, '2026-12-09 17:23:15', NULL, NULL, NULL),
(19, 3, 'Keluar', 1, 12, 4, '2026-12-09 17:41:04', NULL, NULL, NULL),
(20, 3, 'Keluar', 1, 13, 4, '2026-12-10 02:23:08', NULL, NULL, NULL),
(21, NULL, 'Masuk', 10, NULL, 3, '2026-12-12 09:21:44', 'IIIII', 'yann', NULL),
(22, NULL, 'Masuk', 10, NULL, 3, '2026-12-12 09:21:48', 'IIIII', 'yann', NULL),
(23, 3, 'Keluar', 1, 15, 4, '2026-12-12 10:27:01', NULL, NULL, NULL),
(24, 9, 'Masuk', 29, NULL, 3, '2026-12-16 07:34:47', NULL, NULL, NULL);

--
-- Triggers `stok_log`
--
DELIMITER $$
CREATE TRIGGER `trg_stok_log_ai` AFTER INSERT ON `stok_log` FOR EACH ROW BEGIN
  UPDATE sparepart
     SET stok = stok + IF(NEW.jenis = 'Masuk', NEW.jumlah, -NEW.jumlah)
   WHERE id = NEW.sparepart_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `struk`
--

CREATE TABLE `struk` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `no_struk` varchar(20) NOT NULL,
  `terbit_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `struk`
--

INSERT INTO `struk` (`id`, `invoice_id`, `no_struk`, `terbit_at`) VALUES
(1, 1, 'DA-2026-000001', '2026-12-03 18:22:54'),
(2, 2, 'DA-2026-000002', '2026-12-06 18:22:54'),
(3, 3, 'DA-2026-000003', '2026-12-07 18:22:54'),
(4, 4, 'DA-2026-000004', '2026-12-08 17:24:43'),
(5, 5, 'DA-2026-000005', '2026-12-08 23:03:02'),
(6, 6, 'DA-2026-000006', '2026-12-08 23:16:48'),
(7, 7, 'DA-2026-000007', '2026-12-08 23:27:44'),
(8, 8, 'DA-2026-000008', '2026-12-09 01:47:00'),
(9, 9, 'DA-2026-000009', '2026-12-09 14:27:46'),
(10, 10, 'DA-2026-000010', '2026-12-09 15:05:48'),
(11, 11, 'DA-2026-000011', '2026-12-09 17:36:38'),
(12, 12, 'DA-2026-000012', '2026-12-09 17:43:34'),
(13, 13, 'DA-2026-000013', '2026-12-10 03:50:38'),
(14, 14, 'DA-2026-000014', '2026-12-12 10:28:57');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL COMMENT 'hash password_hash() CI4, bukan teks asli',
  `role` enum('admin','mekanik','pelanggan','owner') NOT NULL DEFAULT 'pelanggan',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `email`, `no_hp`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Andi Pratama', 'andi', 'andi@example.com', '081200000001', '$2b$12$nw5HWPO89eKqO0OdC41Zte7vCBZrPXYbVef2LHUIaNqktBa25qPwG', 'pelanggan', 1, '2026-12-08 16:22:54', '2026-12-08 16:22:54'),
(2, 'Siti Rahma', 'siti', 'siti@example.com', '081200000002', '$2b$12$nw5HWPO89eKqO0OdC41Zte7vCBZrPXYbVef2LHUIaNqktBa25qPwG', 'pelanggan', 0, '2026-12-08 16:22:54', '2026-12-12 09:11:16'),
(3, 'Admin Bengkel', 'admin', 'admin@diagon.test', '081200000003', '$2b$12$nw5HWPO89eKqO0OdC41Zte7vCBZrPXYbVef2LHUIaNqktBa25qPwG', 'admin', 1, '2026-12-08 16:22:54', '2026-12-08 16:22:54'),
(4, 'Budi Santoso', 'budi', 'budi@diagon.test', '081200000004', '$2b$12$nw5HWPO89eKqO0OdC41Zte7vCBZrPXYbVef2LHUIaNqktBa25qPwG', 'mekanik', 1, '2026-12-08 16:22:54', '2026-12-08 16:22:54'),
(5, 'Dedi Kurniawan', 'dedi', 'dedi@diagon.test', '081200000005', '$2b$12$nw5HWPO89eKqO0OdC41Zte7vCBZrPXYbVef2LHUIaNqktBa25qPwG', 'mekanik', 1, '2026-12-08 16:22:54', '2026-12-08 16:22:54'),
(6, 'Pemilik Bengkel', 'owner', 'owner@diagon.test', '081200000006', '$2b$12$nw5HWPO89eKqO0OdC41Zte7vCBZrPXYbVef2LHUIaNqktBa25qPwG', 'owner', 1, '2026-12-08 16:22:54', '2026-12-08 16:22:54'),
(9, 'ABABABABB', 'jiah', 'ernan@gmail.com', '081010101012', '$2y$10$roYG74Dm4ylIxXY2hQyYMeWj9fwDUeBmNPkW/feEuIwS3JMxSkhna', 'pelanggan', 1, '2026-12-12 10:04:02', '2026-12-12 10:04:02');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_antrean`
-- (See below for the actual view)
--
CREATE TABLE `v_antrean` (
`id` int(10) unsigned
,`no_wo` varchar(20)
,`status` enum('Waiting','Assigned','Inspection','Estimation','In Progress','Waiting for Parts','Admin Review','Ready for Pickup','Completed','Cancelled')
,`prioritas` enum('Normal','Urgent')
,`jenis_kedatangan` enum('Online','Walk-in')
,`pelanggan` varchar(100)
,`plat_nomor` varchar(15)
,`merek_model` varchar(100)
,`mekanik` varchar(100)
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_pendapatan_harian`
-- (See below for the actual view)
--
CREATE TABLE `v_pendapatan_harian` (
`tanggal` date
,`jumlah_transaksi` bigint(21)
,`pendapatan` decimal(34,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_slot_terpakai`
-- (See below for the actual view)
--
CREATE TABLE `v_slot_terpakai` (
`tanggal` date
,`slot_id` tinyint(3) unsigned
,`jam` time
,`terpakai` bigint(21)
,`kapasitas` bigint(21)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_stok_sparepart`
-- (See below for the actual view)
--
CREATE TABLE `v_stok_sparepart` (
`id` int(10) unsigned
,`kode` varchar(20)
,`nama` varchar(100)
,`stok_awal` int(11)
,`total_masuk` decimal(32,0)
,`total_keluar` decimal(32,0)
,`sisa` int(11)
,`stok_minimum` int(11)
,`harga_jual` decimal(12,2)
,`menipis` int(1)
);

-- --------------------------------------------------------

--
-- Structure for view `v_antrean`
--
DROP TABLE IF EXISTS `v_antrean`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_antrean`  AS SELECT `s`.`id` AS `id`, `s`.`no_wo` AS `no_wo`, `s`.`status` AS `status`, `s`.`prioritas` AS `prioritas`, `s`.`jenis_kedatangan` AS `jenis_kedatangan`, coalesce(`u`.`nama`,`s`.`nama_walkin`) AS `pelanggan`, `k`.`plat_nomor` AS `plat_nomor`, `k`.`merek_model` AS `merek_model`, `m`.`nama` AS `mekanik`, `s`.`created_at` AS `created_at` FROM (((`servis` `s` join `kendaraan` `k` on(`k`.`id` = `s`.`kendaraan_id`)) left join `users` `u` on(`u`.`id` = `s`.`pelanggan_id`)) left join `users` `m` on(`m`.`id` = `s`.`mekanik_id`)) WHERE `s`.`status` not in ('Completed','Cancelled') ORDER BY `s`.`prioritas`= 'Urgent' DESC, `s`.`created_at` ASC ;

-- --------------------------------------------------------

--
-- Structure for view `v_pendapatan_harian`
--
DROP TABLE IF EXISTS `v_pendapatan_harian`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_pendapatan_harian`  AS SELECT cast(`pembayaran`.`dibayar_at` as date) AS `tanggal`, count(0) AS `jumlah_transaksi`, sum(`pembayaran`.`nominal`) AS `pendapatan` FROM `pembayaran` WHERE `pembayaran`.`status_verifikasi` = 'Dikonfirmasi' AND `pembayaran`.`dibatalkan_at` is null GROUP BY cast(`pembayaran`.`dibayar_at` as date) ;

-- --------------------------------------------------------

--
-- Structure for view `v_slot_terpakai`
--
DROP TABLE IF EXISTS `v_slot_terpakai`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_slot_terpakai`  AS SELECT `s`.`tgl_booking` AS `tanggal`, `s`.`slot_id` AS `slot_id`, `sj`.`jam` AS `jam`, count(0) AS `terpakai`, (select count(0) from `users` where `users`.`role` = 'mekanik' and `users`.`is_active` = 1) AS `kapasitas` FROM (`servis` `s` join `slot_jam` `sj` on(`sj`.`id` = `s`.`slot_id`)) WHERE `s`.`tgl_booking` is not null AND `s`.`status` <> 'Cancelled' GROUP BY `s`.`tgl_booking`, `s`.`slot_id`, `sj`.`jam` ;

-- --------------------------------------------------------

--
-- Structure for view `v_stok_sparepart`
--
DROP TABLE IF EXISTS `v_stok_sparepart`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_stok_sparepart`  AS SELECT `sp`.`id` AS `id`, `sp`.`kode` AS `kode`, `sp`.`nama` AS `nama`, `sp`.`stok_awal` AS `stok_awal`, coalesce(sum(case when `l`.`jenis` = 'Masuk' then `l`.`jumlah` end),0) AS `total_masuk`, coalesce(sum(case when `l`.`jenis` = 'Keluar' then `l`.`jumlah` end),0) AS `total_keluar`, `sp`.`stok` AS `sisa`, `sp`.`stok_minimum` AS `stok_minimum`, `sp`.`harga_jual` AS `harga_jual`, `sp`.`stok`<= `sp`.`stok_minimum` AS `menipis` FROM (`sparepart` `sp` left join `stok_log` `l` on(`l`.`sparepart_id` = `sp`.`id`)) GROUP BY `sp`.`id`, `sp`.`kode`, `sp`.`nama`, `sp`.`stok_awal`, `sp`.`stok`, `sp`.`stok_minimum`, `sp`.`harga_jual` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `invoice`
--
ALTER TABLE `invoice`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_invoice_servis` (`servis_id`),
  ADD KEY `idx_invoice_status` (`status_bayar`),
  ADD KEY `fk_invoice_user` (`dibuat_oleh`);

--
-- Indexes for table `invoice_item`
--
ALTER TABLE `invoice_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_item_invoice` (`invoice_id`),
  ADD KEY `fk_item_sparepart` (`sparepart_id`);

--
-- Indexes for table `jasa`
--
ALTER TABLE `jasa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_jasa_nama` (`nama`);

--
-- Indexes for table `kendaraan`
--
ALTER TABLE `kendaraan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kendaraan_plat` (`plat_nomor`),
  ADD KEY `idx_kendaraan_user` (`user_id`);

--
-- Indexes for table `konfigurasi_pembayaran`
--
ALTER TABLE `konfigurasi_pembayaran`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user` (`user_id`,`is_read`,`created_at`),
  ADD KEY `fk_notif_servis` (`servis_id`);

--
-- Indexes for table `pemakaian_sparepart`
--
ALTER TABLE `pemakaian_sparepart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pakai_servis` (`servis_id`),
  ADD KEY `idx_pakai_sparepart` (`sparepart_id`),
  ADD KEY `fk_pakai_rek` (`rekomendasi_id`),
  ADD KEY `fk_pakai_user` (`dicatat_oleh`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bayar_invoice` (`invoice_id`),
  ADD KEY `idx_bayar_waktu` (`dibayar_at`),
  ADD KEY `fk_bayar_user` (`dikonfirmasi_oleh`),
  ADD KEY `fk_bayar_pembatal` (`dibatalkan_oleh`),
  ADD KEY `idx_bayar_verifikasi` (`status_verifikasi`),
  ADD KEY `fk_bayar_verifikasi` (`diverifikasi_oleh`),
  ADD KEY `idx_pembayaran_rekening_bank` (`rekening_bank_id`);

--
-- Indexes for table `penomoran`
--
ALTER TABLE `penomoran`
  ADD PRIMARY KEY (`jenis`,`tahun`);

--
-- Indexes for table `qc_servis`
--
ALTER TABLE `qc_servis`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_qc_servis` (`servis_id`),
  ADD KEY `fk_qc_pemeriksa` (`pemeriksa_id`);

--
-- Indexes for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rekening_bank` (`nama_bank`,`nomor_rekening`),
  ADD KEY `idx_rekening_bank_active` (`is_active`);

--
-- Indexes for table `rekomendasi_servis`
--
ALTER TABLE `rekomendasi_servis`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_rek_servis` (`servis_id`),
  ADD KEY `idx_rek_sparepart` (`sparepart_id`),
  ADD KEY `fk_rek_jasa` (`jasa_id`),
  ADD KEY `fk_rek_pemutus` (`diputuskan_oleh`);

--
-- Indexes for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_riwayat_servis` (`servis_id`,`created_at`),
  ADD KEY `fk_riwayat_user` (`user_id`);

--
-- Indexes for table `servis`
--
ALTER TABLE `servis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_servis_wo` (`no_wo`),
  ADD KEY `idx_servis_pelanggan` (`pelanggan_id`),
  ADD KEY `idx_servis_kendaraan` (`kendaraan_id`),
  ADD KEY `idx_servis_mekanik` (`mekanik_id`,`status`),
  ADD KEY `idx_servis_status` (`status`,`prioritas`,`created_at`),
  ADD KEY `idx_servis_slot` (`tgl_booking`,`slot_id`),
  ADD KEY `fk_servis_slot` (`slot_id`);

--
-- Indexes for table `slot_jam`
--
ALTER TABLE `slot_jam`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_slot_jam` (`jam`);

--
-- Indexes for table `sparepart`
--
ALTER TABLE `sparepart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sparepart_kode` (`kode`);

--
-- Indexes for table `stok_log`
--
ALTER TABLE `stok_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stoklog_sp` (`sparepart_id`,`created_at`),
  ADD KEY `idx_stoklog_servis` (`servis_id`),
  ADD KEY `fk_stoklog_user` (`user_id`);

--
-- Indexes for table `struk`
--
ALTER TABLE `struk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_struk_invoice` (`invoice_id`),
  ADD UNIQUE KEY `uq_struk_no` (`no_struk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `invoice`
--
ALTER TABLE `invoice`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_item`
--
ALTER TABLE `invoice_item`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `jasa`
--
ALTER TABLE `jasa`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kendaraan`
--
ALTER TABLE `kendaraan`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=220;

--
-- AUTO_INCREMENT for table `pemakaian_sparepart`
--
ALTER TABLE `pemakaian_sparepart`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qc_servis`
--
ALTER TABLE `qc_servis`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rekomendasi_servis`
--
ALTER TABLE `rekomendasi_servis`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=227;

--
-- AUTO_INCREMENT for table `servis`
--
ALTER TABLE `servis`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `slot_jam`
--
ALTER TABLE `slot_jam`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `sparepart`
--
ALTER TABLE `sparepart`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stok_log`
--
ALTER TABLE `stok_log`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `struk`
--
ALTER TABLE `struk`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `invoice`
--
ALTER TABLE `invoice`
  ADD CONSTRAINT `fk_invoice_servis` FOREIGN KEY (`servis_id`) REFERENCES `servis` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_invoice_user` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `invoice_item`
--
ALTER TABLE `invoice_item`
  ADD CONSTRAINT `fk_item_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_item_sparepart` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `kendaraan`
--
ALTER TABLE `kendaraan`
  ADD CONSTRAINT `fk_kendaraan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notif_servis` FOREIGN KEY (`servis_id`) REFERENCES `servis` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pemakaian_sparepart`
--
ALTER TABLE `pemakaian_sparepart`
  ADD CONSTRAINT `fk_pakai_rek` FOREIGN KEY (`rekomendasi_id`) REFERENCES `rekomendasi_servis` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pakai_servis` FOREIGN KEY (`servis_id`) REFERENCES `servis` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pakai_sparepart` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pakai_user` FOREIGN KEY (`dicatat_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_bayar_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bayar_pembatal` FOREIGN KEY (`dibatalkan_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bayar_user` FOREIGN KEY (`dikonfirmasi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bayar_verifikasi` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_rekening_bank` FOREIGN KEY (`rekening_bank_id`) REFERENCES `rekening_bank` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `qc_servis`
--
ALTER TABLE `qc_servis`
  ADD CONSTRAINT `fk_qc_pemeriksa` FOREIGN KEY (`pemeriksa_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_qc_servis` FOREIGN KEY (`servis_id`) REFERENCES `servis` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rekomendasi_servis`
--
ALTER TABLE `rekomendasi_servis`
  ADD CONSTRAINT `fk_rek_jasa` FOREIGN KEY (`jasa_id`) REFERENCES `jasa` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rek_pemutus` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rek_servis` FOREIGN KEY (`servis_id`) REFERENCES `servis` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rek_sparepart` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD CONSTRAINT `fk_riwayat_servis` FOREIGN KEY (`servis_id`) REFERENCES `servis` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `servis`
--
ALTER TABLE `servis`
  ADD CONSTRAINT `fk_servis_kendaraan` FOREIGN KEY (`kendaraan_id`) REFERENCES `kendaraan` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_servis_mekanik` FOREIGN KEY (`mekanik_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_servis_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_servis_slot` FOREIGN KEY (`slot_id`) REFERENCES `slot_jam` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `stok_log`
--
ALTER TABLE `stok_log`
  ADD CONSTRAINT `fk_stoklog_servis` FOREIGN KEY (`servis_id`) REFERENCES `servis` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stoklog_sp` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stoklog_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `struk`
--
ALTER TABLE `struk`
  ADD CONSTRAINT `fk_struk_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
