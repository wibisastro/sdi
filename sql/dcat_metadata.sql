-- Kolom metadata DCAT pada daftar_data (menu Perencanaan > Metadata; diterbitkan menu Penyebarluasan > DCAT,
-- endpoint /sdi/dcat/catalog). Kolom yang sama WAJIB ditambahkan ke history_daftar_data karena menu Metadata/Daftar
-- Data mengarsipkan baris terhapus dengan SELECT * -> INSERT (model metadata/daftardata::saveHistory) dan menu Data
-- Terhapus memulihkannya balik (datadelete::rollbackData) — beda kolom = error "Unknown column".
-- Idempoten (cek information_schema sebelum ALTER; MySQL 8 tidak punya ADD COLUMN IF NOT EXISTS).
-- Jalankan pada DB app: mysql kab_sdi_sumenepkab < sql/dcat_metadata.sql — lihat perangkat/staging/DEPLOY-sandbox.md §4d.
-- Rancangan: rencana/sdi-dcat.md (repo sdi).

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daftar_data' AND COLUMN_NAME = 'deskripsi') = 0,
  'ALTER TABLE `daftar_data` ADD COLUMN `deskripsi` text NULL DEFAULT NULL COMMENT ''DCAT description: uraian dataset untuk publik (fallback: standar_data.definisi, lalu nama)'' AFTER `cara_hitung`',
  'SELECT ''daftar_data.deskripsi sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daftar_data' AND COLUMN_NAME = 'kata_kunci') = 0,
  'ALTER TABLE `daftar_data` ADD COLUMN `kata_kunci` varchar(255) NULL DEFAULT NULL COMMENT ''DCAT keyword, dipisah koma (fallback: tema urusan + referensi)'' AFTER `deskripsi`',
  'SELECT ''daftar_data.kata_kunci sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daftar_data' AND COLUMN_NAME = 'lisensi') = 0,
  'ALTER TABLE `daftar_data` ADD COLUMN `lisensi` varchar(32) NULL DEFAULT NULL COMMENT ''DCAT license, kode di lib/DcatVocab.php: CC-BY-4.0 | CC-BY-SA-4.0 | CC0-1.0 | ODbL-1.0 (fallback xml/dcat.xml)'' AFTER `kata_kunci`',
  'SELECT ''daftar_data.lisensi sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daftar_data' AND COLUMN_NAME = 'kontak_nama') = 0,
  'ALTER TABLE `daftar_data` ADD COLUMN `kontak_nama` varchar(128) NULL DEFAULT NULL COMMENT ''DCAT contactPoint.fn (fallback xml/dcat.xml)'' AFTER `lisensi`',
  'SELECT ''daftar_data.kontak_nama sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daftar_data' AND COLUMN_NAME = 'kontak_email') = 0,
  'ALTER TABLE `daftar_data` ADD COLUMN `kontak_email` varchar(128) NULL DEFAULT NULL COMMENT ''DCAT contactPoint.hasEmail (fallback xml/dcat.xml)'' AFTER `kontak_nama`',
  'SELECT ''daftar_data.kontak_email sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daftar_data' AND COLUMN_NAME = 'tanggal_terbit') = 0,
  'ALTER TABLE `daftar_data` ADD COLUMN `tanggal_terbit` date NULL DEFAULT NULL COMMENT ''DCAT issued: tanggal pertama diterbitkan (fallback created_at)'' AFTER `kontak_email`',
  'SELECT ''daftar_data.tanggal_terbit sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'history_daftar_data' AND COLUMN_NAME = 'deskripsi') = 0,
  'ALTER TABLE `history_daftar_data` ADD COLUMN `deskripsi` text NULL DEFAULT NULL COMMENT ''DCAT description: uraian dataset untuk publik (fallback: standar_data.definisi, lalu nama)'' AFTER `cara_hitung`',
  'SELECT ''history_daftar_data.deskripsi sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'history_daftar_data' AND COLUMN_NAME = 'kata_kunci') = 0,
  'ALTER TABLE `history_daftar_data` ADD COLUMN `kata_kunci` varchar(255) NULL DEFAULT NULL COMMENT ''DCAT keyword, dipisah koma (fallback: tema urusan + referensi)'' AFTER `deskripsi`',
  'SELECT ''history_daftar_data.kata_kunci sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'history_daftar_data' AND COLUMN_NAME = 'lisensi') = 0,
  'ALTER TABLE `history_daftar_data` ADD COLUMN `lisensi` varchar(32) NULL DEFAULT NULL COMMENT ''DCAT license, kode di lib/DcatVocab.php: CC-BY-4.0 | CC-BY-SA-4.0 | CC0-1.0 | ODbL-1.0 (fallback xml/dcat.xml)'' AFTER `kata_kunci`',
  'SELECT ''history_daftar_data.lisensi sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'history_daftar_data' AND COLUMN_NAME = 'kontak_nama') = 0,
  'ALTER TABLE `history_daftar_data` ADD COLUMN `kontak_nama` varchar(128) NULL DEFAULT NULL COMMENT ''DCAT contactPoint.fn (fallback xml/dcat.xml)'' AFTER `lisensi`',
  'SELECT ''history_daftar_data.kontak_nama sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'history_daftar_data' AND COLUMN_NAME = 'kontak_email') = 0,
  'ALTER TABLE `history_daftar_data` ADD COLUMN `kontak_email` varchar(128) NULL DEFAULT NULL COMMENT ''DCAT contactPoint.hasEmail (fallback xml/dcat.xml)'' AFTER `kontak_nama`',
  'SELECT ''history_daftar_data.kontak_email sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'history_daftar_data' AND COLUMN_NAME = 'tanggal_terbit') = 0,
  'ALTER TABLE `history_daftar_data` ADD COLUMN `tanggal_terbit` date NULL DEFAULT NULL COMMENT ''DCAT issued: tanggal pertama diterbitkan (fallback created_at)'' AFTER `kontak_email`',
  'SELECT ''history_daftar_data.tanggal_terbit sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
