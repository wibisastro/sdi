-- --------------------------------------------------------
--
-- Struktur dari tabel `pelatihan`
--
-- Dipakai oleh MVC app=sdi, mvc=pelatihan (Pola P1, L3).
-- Pola CRUD sederhana: tambah/ubah/hapus data peserta pelatihan.
-- Konvensi audit mengikuti 4AGENT-DEVELOP §8 (id AI, created_at/by,
-- modify_at/by). Baris pertama harus dijalankan manual oleh
-- administrator pada DB sdi_staging.
--

CREATE TABLE `pelatihan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_peserta` varchar(255) NOT NULL DEFAULT '',
  `jabatan` varchar(255) NOT NULL DEFAULT '',
  `unit_kerja` varchar(255) NOT NULL DEFAULT '',
  `tanggal` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` mediumint NOT NULL DEFAULT '0',
  `modify_at` datetime DEFAULT NULL,
  `modify_by` mediumint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
