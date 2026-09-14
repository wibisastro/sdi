-- Tabel log perubahan metadata daftar_data (menu Metadata & Daftar Data) — meniru history_dataset di produsendata.
-- Satu baris per perubahan: ringkasan field lama->baru (FK sudah diterjemahkan ke nama), snapshot JSON sebelum &
-- sesudah (dipakai tombol "Pulihkan" untuk mengembalikan ke versi tertentu), siapa, kapan.
-- Catatan: `history_daftar_data` yang sudah ada BUKAN log perubahan — itu arsip baris terhapus (menu Data Terhapus).
-- Idempoten. Jalankan pada DB app (sandbox: kab_sdi_sumenepkab). Lihat perangkat/staging/DEPLOY-sandbox.md §4c.
CREATE TABLE IF NOT EXISTS `history_metadata` (
  `id` int NOT NULL AUTO_INCREMENT,
  `daftar_data_id` int NOT NULL,
  `aksi` enum('tambah','ubah','webgrid','pulihkan') NOT NULL DEFAULT 'ubah',
  `sumber` char(32) DEFAULT NULL COMMENT 'modul asal: metadata | daftardata',
  `perubahan` json DEFAULT NULL COMMENT '[{field,label,lama,baru}] ringkasan perubahan, FK diterjemahkan ke nama',
  `sebelum` json DEFAULT NULL COMMENT 'snapshot baris daftar_data sebelum perubahan (NULL untuk aksi tambah)',
  `sesudah` json DEFAULT NULL COMMENT 'snapshot baris daftar_data sesudah perubahan',
  `pulih_dari_id` int DEFAULT NULL COMMENT 'aksi pulihkan: id history_metadata yang dijadikan acuan',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `created_by` char(18) DEFAULT NULL COMMENT 'member.account_id',
  PRIMARY KEY (`id`),
  KEY `daftar_data_id` (`daftar_data_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
