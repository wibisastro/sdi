-- phpMyAdmin SQL Dump
-- version 4.9.5deb2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 10 Des 2023 pada 04.51
-- Versi server: 8.0.35-0ubuntu0.20.04.1
-- Versi PHP: 7.4.3-4ubuntu2.19

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sdi_kukarkab`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `daftar_data`
--

CREATE TABLE `daftar_data` (
  `id` int NOT NULL,
  `parent_id` int NOT NULL DEFAULT '0',
  `dataset_id` int NOT NULL DEFAULT '0',
  `datafield_id` int NOT NULL DEFAULT '0',
  `level` tinyint NOT NULL,
  `level_label` enum('dataset','datafield') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `children` int NOT NULL DEFAULT '0',
  `opd_id` int DEFAULT '0',
  `nama` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `opd` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jenis` enum('sektoral','spasial') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `prioritas` enum('ya','tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `periode` enum('10_tahunan','5_tahunan','3_tahunan','tahunan','semesteran','caturwulanan','triwulanan','bulanan','mingguan','harian') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `akses` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nik` char(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `name` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jk` enum('L','P') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `bb_lahir` double DEFAULT '0',
  `tb_lahir` double NOT NULL DEFAULT '0',
  `nama_ortu` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `prov` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kota` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kec` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `puskesmas` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `desa` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `posyandu` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rt` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rw` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `usia_saat_ukur` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tanggal_pengukuran` date DEFAULT NULL,
  `berat` double DEFAULT '0',
  `tinggi` double NOT NULL DEFAULT '0',
  `bb_u` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tb_u` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bb_tb` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `naik_bb` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pending','valid','invalid') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT NULL,
  `created_by` smallint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` smallint NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `interop_data`
--

CREATE TABLE `interop_data` (
  `id` int NOT NULL,
  `meta_data_id` int NOT NULL,
  `protocol` enum('http','ftp','soap') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `data_endpoint` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `authtentication` enum('true','false') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `authorization_endpoint` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `format` enum('csv','json','xml') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `size` char(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `created_by` smallint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` smallint NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `klasifikasi_data`
--

CREATE TABLE `klasifikasi_data` (
  `id` int NOT NULL,
  `klasifikasi` enum('Sangat Rahasia','Rahasia','Terbatas','Terbuka') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pengertian` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `hak_akses` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kepala` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `deputi` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `direktur` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kasubdit` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kabag` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pegawai` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pengawas_internal` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `auditor_eksternal` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `penegak_hukum` enum('v','A','B','C','D','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `created_by` smallint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` smallint NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kode_referensi`
--

CREATE TABLE `kode_referensi` (
  `id` int NOT NULL,
  `parent_id` int NOT NULL DEFAULT '0',
  `arsitektur_id` int NOT NULL DEFAULT '0',
  `referensi_id` int NOT NULL DEFAULT '0',
  `taksonomi_id` int NOT NULL DEFAULT '0',
  `level` smallint NOT NULL,
  `level_label` enum('arsitektur','referensi','taksonomi') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `children` smallint NOT NULL DEFAULT '0',
  `kode` char(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `referensi_arsitektur` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi_referensi` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `created_by` smallint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` smallint NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `member`
--

CREATE TABLE `member` (
  `id` mediumint UNSIGNED NOT NULL,
  `account_id` char(18) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fullname` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `email` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `status` enum('pending','active','suspended') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `role` enum('guest','pimpinan','member','admin','webmaster','developer') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'guest',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lastlogin_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `counter` mediumint UNSIGNED NOT NULL DEFAULT '0',
  `kab_id` mediumint UNSIGNED NOT NULL DEFAULT '0',
  `prov_id` mediumint UNSIGNED NOT NULL DEFAULT '0',
  `kec_id` mediumint UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `meta_data`
--

CREATE TABLE `meta_data` (
  `id` int NOT NULL,
  `meta_data_id` int NOT NULL DEFAULT '0',
  `kode_referensi_id` int NOT NULL,
  `daftar_data_id` int NOT NULL,
  `produsen_opd_id` int NOT NULL,
  `wali_data_opd_id` int NOT NULL,
  `uraian` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `tujuan` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sifat` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `jenis` char(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `validitas` date NOT NULL,
  `informasi_keluar` char(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `informasi_masuk` char(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `interoperabilitas` json NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `created_by` smallint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` smallint NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `p3ke_bnba`
--

CREATE TABLE `p3ke_bnba` (
  `id` int NOT NULL,
  `keluarga_id` int NOT NULL DEFAULT '0',
  `individu_id` int NOT NULL DEFAULT '0',
  `wilayah_id` int NOT NULL DEFAULT '0',
  `opd_id` int NOT NULL DEFAULT '0',
  `kec_id` int NOT NULL DEFAULT '0',
  `kel_id` int NOT NULL DEFAULT '0',
  `provinsi` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kabupaten` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kecamatan` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kelurahan` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kode_dagri` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pemutakhiran` year DEFAULT NULL,
  `desil_kesejahteraan` smallint NOT NULL DEFAULT '0',
  `persentil` smallint NOT NULL DEFAULT '0',
  `alamat` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `prioritas_verval` enum('Normal','NIK Duplikat') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nik` char(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `nama` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `padan_dukcapil` enum('Padan','Tidak Padan') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_kelamin` enum('Laki - Laki','Perempuan') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `hubungan_kk` enum('Anak','Kepala Keluarga','Istri/Suami') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status_kawin` enum('Cerai Mati','Belum Kawin','Kawin') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pekerjaan` enum('Tidak/Belum Bekerja','Wiraswasta','Pekerja Lepas','Pegawai Swasta','Petani') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status_pekerjaan` enum('Kosong','Pekerja Bebas','Buruh/Karyawan/Pegawai','Berusaha Sendiri','Berusaha dibantu Buruh Tetap/Dibayar','Pekerja Keluarga/Tidak Dibayar') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pendidikan` enum('Tidak/Belum Sekolah','Masih SD/Sederajat','Tamat SD/Sederajat','Masih SLTP/Sederajat','Tamat SLTP/Sederajat','Masih SLTA/Sederajat','Tamat SLTA/Sederajat') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `usia` mediumint NOT NULL DEFAULT '0',
  `kelompok_usia` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bpnt` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `bpum` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `bst` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pkh` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sembako` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `prakerja` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kur` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` int NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `p3ke_keluarga`
--

CREATE TABLE `p3ke_keluarga` (
  `id` int NOT NULL,
  `keluarga_id` int NOT NULL DEFAULT '0',
  `wilayah_id` int NOT NULL DEFAULT '0',
  `opd_id` int NOT NULL DEFAULT '0',
  `kec_id` int NOT NULL DEFAULT '0',
  `kel_id` int NOT NULL DEFAULT '0',
  `provinsi` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kabupaten` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kecamatan` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kelurahan` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kode_dagri` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pemutakhiran` year DEFAULT NULL,
  `desil_kesejahteraan` smallint NOT NULL DEFAULT '0',
  `persentil` smallint NOT NULL DEFAULT '0',
  `alamat` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `prioritas_verval` enum('Normal','NIK Duplikat') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nik` char(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `nama` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nik_padan_kemdagri` enum('Padan','Tidak Padan') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('Laki - Laki','Perempuan') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status_kawin` enum('Cerai Mati','Belum Kawin','Kawin') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pekerjaan` enum('Tidak/Belum Bekerja','Wiraswasta','Pekerja Lepas','Pegawai Swasta','Petani','Pedagang','Pensiunan','Nelayan','PNS/TNI/Polri') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status_pekerjaan` enum('Kosong','Pekerja Bebas','Buruh/Karyawan/Pegawai','Berusaha Sendiri','Berusaha dibantu Buruh Tetap/Dibayar','Pekerja Keluarga/Tidak Dibayar') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pendidikan` enum('Tidak/Belum Sekolah','Masih SD/Sederajat','Tamat SD/Sederajat','Masih SLTP/Sederajat','Tamat SLTP/Sederajat','Masih SLTA/Sederajat','Tamat SLTA/Sederajat') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kepemilikan_rumah` enum('Milik Sendiri','Bebas Sewa/Menumpang','Kontrak/Sewa','Dinas','Lainnya') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `memiliki_simpanan` enum('Tidak','Ya') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_atap` enum('Asbes/Seng','Kayu/Sirap','Genteng','Beton','Lainnya') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kualitas_atap` enum('Kosong','Bagus/Kualitas Tinggi','Jelek/Kualitas Rendah') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_dinding` enum('Lainnya','Kayu/Papan','Seng','Tembok') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kualitas_dinding` enum('Kosong','Bagus/Kualitas Tinggi','Jelek/Kualitas Rendah') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_lantai` enum('Kayu/Papan','Semen','Keramik/Granit/Marmer/Ubin/Tegel/Teraso') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kualitas_lantai` enum('Kosong','Bagus/Kualitas Tinggi','Jelek/Kualitas Rendah') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sumber_penerangan` enum('Listrik PLN meteran','Listrik PLN non meteran','Listrik non-PLN','Bukan listrik') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `daya_listrik` enum('Kosong','> 900 watt','=< 900 watt') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `bahan_bakar` enum('Arang/Kayu','Listrik/Gas') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sumber_air_minum` enum('Air Permukaan (Sungai, Danau, dll)','Sumur Terlindung','Sumur Tidak Terlindung','Sumur Bor','Air Kemasan/Isi Ulang','Lainnya') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `fasilitas_bab` enum('Milik sendiri','Umum/Bersama','Lainnya') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `resiko_stunting` enum('Bukan Target Sasaran','Tidak Beresiko Stunting','Beresiko Stunting') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `bpnt` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `bpum` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `bst` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pkh` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sembako` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `prakerja` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `kur` enum('Ya','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` int NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `puskesmas`
--

CREATE TABLE `puskesmas` (
  `id` int NOT NULL,
  `wilayah_id` int NOT NULL DEFAULT '0',
  `name` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ditimbang` decimal(10,3) NOT NULL DEFAULT '0.000',
  `diukur_tb` decimal(10,3) NOT NULL DEFAULT '0.000',
  `diukur_tb_bb` decimal(10,3) NOT NULL DEFAULT '0.000',
  `stunting` decimal(10,3) NOT NULL DEFAULT '0.000',
  `wasting` decimal(10,3) NOT NULL DEFAULT '0.000',
  `underweight` decimal(10,3) NOT NULL DEFAULT '0.000',
  `stunting_percent` decimal(10,3) NOT NULL DEFAULT '0.000',
  `wasting_percent` decimal(10,3) NOT NULL DEFAULT '0.000',
  `underweight_percent` decimal(10,3) NOT NULL DEFAULT '0.000',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` smallint DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `ref_puskesmas`
--

CREATE TABLE `ref_puskesmas` (
  `id` int NOT NULL,
  `kec_id` int NOT NULL DEFAULT '0',
  `kel_id` int NOT NULL DEFAULT '0',
  `kode` char(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nama` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `alamat` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` mediumint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sekretariat`
--

CREATE TABLE `sekretariat` (
  `id` int NOT NULL,
  `parent_id` int NOT NULL DEFAULT '0',
  `pic_id` int NOT NULL DEFAULT '0',
  `opd_id` int NOT NULL DEFAULT '0',
  `level` tinyint NOT NULL,
  `level_label` enum('pic','personel') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `children` smallint NOT NULL DEFAULT '0',
  `sdi_role` enum('sekretaris','pembina_sektoral','pembina_spasial','walidata','walidata_pendukung','produsen') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pic` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `personel` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `created_by` smallint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` smallint NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `standar_data`
--

CREATE TABLE `standar_data` (
  `id` int NOT NULL,
  `konsep_indikator` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `definisi` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `klasifikasi` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ukuran` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `satuan` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `dasar_rujukan` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `created_by` int NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stunting`
--

CREATE TABLE `stunting` (
  `id` int NOT NULL,
  `wilayah_id` int NOT NULL DEFAULT '0',
  `puskesmas_id` int NOT NULL DEFAULT '0',
  `opd_id` int NOT NULL DEFAULT '0',
  `kec_id` int NOT NULL DEFAULT '0',
  `kel_id` int NOT NULL DEFAULT '0',
  `nik` char(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `name` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `jk` enum('L','P') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `tgl_lahir` date NOT NULL,
  `bb_lahir` double NOT NULL DEFAULT '0',
  `tb_lahir` double NOT NULL DEFAULT '0',
  `nama_ortu` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `prov` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kota` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kec` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `puskesmas` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `desa` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `posyandu` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rt` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rw` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `usia_saat_ukur` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tanggal_pengukuran` date NOT NULL,
  `berat` double NOT NULL DEFAULT '0',
  `tinggi` double NOT NULL DEFAULT '0',
  `bb_u` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tb_u` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bb_tb` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `naik_bb` char(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pending','valid','invalid') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` smallint DEFAULT NULL,
  `modify_at` datetime DEFAULT NULL,
  `verify_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tagging_wilayahmember`
--

CREATE TABLE `tagging_wilayahmember` (
  `id` int UNSIGNED NOT NULL,
  `account_id` int NOT NULL,
  `wilayah_id` int UNSIGNED NOT NULL,
  `wilayah_parent` int UNSIGNED NOT NULL,
  `wilayah_nama` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `wilayah_level` enum('kecamatan','kelurahan') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `member_id` int UNSIGNED NOT NULL,
  `member_fullname` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `daftar_data`
--
ALTER TABLE `daftar_data`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `interop_data`
--
ALTER TABLE `interop_data`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `klasifikasi_data`
--
ALTER TABLE `klasifikasi_data`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kode_referensi`
--
ALTER TABLE `kode_referensi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `member`
--
ALTER TABLE `member`
  ADD PRIMARY KEY (`id`,`kab_id`) USING BTREE,
  ADD KEY `email` (`email`),
  ADD KEY `kab_id` (`prov_id`,`kab_id`) USING BTREE;

--
-- Indeks untuk tabel `meta_data`
--
ALTER TABLE `meta_data`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `p3ke_bnba`
--
ALTER TABLE `p3ke_bnba`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `p3ke_keluarga`
--
ALTER TABLE `p3ke_keluarga`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `puskesmas`
--
ALTER TABLE `puskesmas`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `ref_puskesmas`
--
ALTER TABLE `ref_puskesmas`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `sekretariat`
--
ALTER TABLE `sekretariat`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `standar_data`
--
ALTER TABLE `standar_data`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `stunting`
--
ALTER TABLE `stunting`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tagging_wilayahmember`
--
ALTER TABLE `tagging_wilayahmember`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `daftar_data`
--
ALTER TABLE `daftar_data`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `interop_data`
--
ALTER TABLE `interop_data`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `klasifikasi_data`
--
ALTER TABLE `klasifikasi_data`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kode_referensi`
--
ALTER TABLE `kode_referensi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `member`
--
ALTER TABLE `member`
  MODIFY `id` mediumint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `meta_data`
--
ALTER TABLE `meta_data`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `p3ke_bnba`
--
ALTER TABLE `p3ke_bnba`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `p3ke_keluarga`
--
ALTER TABLE `p3ke_keluarga`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `puskesmas`
--
ALTER TABLE `puskesmas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `ref_puskesmas`
--
ALTER TABLE `ref_puskesmas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `sekretariat`
--
ALTER TABLE `sekretariat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `standar_data`
--
ALTER TABLE `standar_data`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stunting`
--
ALTER TABLE `stunting`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tagging_wilayahmember`
--
ALTER TABLE `tagging_wilayahmember`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;