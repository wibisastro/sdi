-- Penugasan akun (OPD / wilayah / daftar data) — port dari aisakip penugasan (Lebah #11237/#11238)
-- ke SDI. Target: DB DSN app sdi (kab_sdi_sumenepkab, sdi_kukarkab) — jalankan sekali per portal.
--
-- v2 (revisi blocker Lebah #11483, ERROR 1062 '404-'):
--   * Backfill slug/email didahulukan SEBELUM unique key ditambah (data nyata Sumenep: 121 baris
--     tagging_datamember untuk 7 member — unique (member_id,'') mustahil).
--   * Duplikat persis (member_id, target_id) dibuang dulu (simpan baris tertua).
--   * Semua langkah IDEMPOTEN via guard information_schema — aman di-re-run pada DB yang sebagian
--     sudah ter-migrasi (keadaan Sumenep saat ini: tagging_instansimember/tagging_log sudah terbuat
--     kosong, tagging_wilayahmember sudah punya kolom+key baru, tagging_opdmember masih tabel asli).
--
-- Yang berubah:
--   1. Tabel baru ber-slug: tagging_instansimember (menggantikan tagging_opdmember) + tagging_log.
--   2. Kolom baru di tagging_wilayahmember / tagging_datamember: slug + member_email + dibuat_oleh.
--   3. Migrasi baris tagging_opdmember -> tagging_instansimember, lalu tagging_opdmember diganti
--      VIEW kompatibilitas (kolom opd_* alias instansi_*) sehingga ~10 pembaca lama
--      (model/index.php getTaggingOpd, p3ke*, walidata, pembinaspasial, stunting, perdataset, pantau)
--      tetap bekerja tanpa perubahan kode — pola yang sama dengan kementerian -> instansi
--      (sql/instansi_kecamatan.sql langkah 1c).
--
-- Rollback: langkah 7 di bagian bawah (view di-drop, tabel lama dikembalikan).

-- 1. tabel baru --------------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tagging_instansimember` (
    `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
    `account_id` char(18) DEFAULT NULL,
    `instansi_id` int UNSIGNED NOT NULL DEFAULT 0,
    `instansi_parent` int UNSIGNED NOT NULL DEFAULT 0,
    `instansi_nama` varchar(255) NOT NULL DEFAULT '',
    `instansi_slug` varchar(64) NOT NULL COMMENT 'kolom portal tabel instansi (setda, kec-ambunten, …)',
    `instansi_level` varchar(32) NOT NULL DEFAULT '' COMMENT 'eselon1 / eselon2',
    `member_id` int UNSIGNED NOT NULL,
    `member_fullname` varchar(255) NOT NULL DEFAULT '',
    `member_email` varchar(128) NOT NULL DEFAULT '',
    `dibuat_oleh` varchar(128) NOT NULL DEFAULT '' COMMENT 'email webmaster penugas',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_member_instansi` (`member_id`, `instansi_slug`),
    KEY `idx_instansi_slug` (`instansi_slug`),
    KEY `idx_member_email` (`member_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Penugasan akun ke OPD/instansi kecamatan (sdi/opdmember)';

-- Riwayat append-only: siapa menugaskan/melepas/mengubah role siapa, kapan.
CREATE TABLE IF NOT EXISTS `tagging_log` (
    `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
    `aksi` varchar(16) NOT NULL COMMENT 'tag / lepas / role',
    `jenis` varchar(16) NOT NULL DEFAULT '' COMMENT 'instansi / wilayah / data / role',
    `member_id` int UNSIGNED NOT NULL DEFAULT 0,
    `member_email` varchar(128) NOT NULL DEFAULT '',
    `target_id` int UNSIGNED NOT NULL DEFAULT 0,
    `target_slug` varchar(64) NOT NULL DEFAULT '' COMMENT 'slug; untuk aksi role = role baru',
    `oleh_account_id` char(18) DEFAULT NULL,
    `oleh_email` varchar(128) NOT NULL DEFAULT '',
    `catatan` varchar(255) NOT NULL DEFAULT '',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_member` (`member_id`),
    KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Riwayat penugasan (sdi)';

-- 2. kolom baru pada tabel lama (guard: dilewati bila sudah ada) ---------------------------------------
-- Catatan: satu ALTER menambah ketiga kolom sekaligus (atomik) — guard cukup cek kolom pertama.

SET @s := (SELECT IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tagging_wilayahmember' AND COLUMN_NAME = 'wilayah_slug'),
  'SELECT 1',
  'ALTER TABLE `tagging_wilayahmember`
     ADD COLUMN `wilayah_slug` varchar(64) NOT NULL DEFAULT '''' AFTER `wilayah_level`,
     ADD COLUMN `member_email` varchar(128) NOT NULL DEFAULT '''' AFTER `member_fullname`,
     ADD COLUMN `dibuat_oleh` varchar(128) NOT NULL DEFAULT '''' AFTER `member_email`'));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s := (SELECT IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tagging_datamember' AND COLUMN_NAME = 'data_slug'),
  'SELECT 1',
  'ALTER TABLE `tagging_datamember`
     ADD COLUMN `data_slug` varchar(64) NOT NULL DEFAULT '''' AFTER `data_nama`,
     ADD COLUMN `member_email` varchar(128) NOT NULL DEFAULT '''' AFTER `member_fullname`,
     ADD COLUMN `dibuat_oleh` varchar(128) NOT NULL DEFAULT '''' AFTER `member_email`'));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 3. backfill member_email + slug (WAJIB sebelum unique key — blocker #11483) --------------------------

UPDATE `tagging_wilayahmember` t JOIN `member` m ON m.`id` = t.`member_id`
   SET t.`member_email` = LOWER(m.`email`)
 WHERE t.`member_email` = '';
UPDATE `tagging_datamember` t JOIN `member` m ON m.`id` = t.`member_id`
   SET t.`member_email` = LOWER(m.`email`)
 WHERE t.`member_email` = '';

-- Slug wilayah mengikuti model\penugasan::slugWilayah: kode_kel > kode_kec > kode_kab > wilayah-{id}.
UPDATE `tagging_wilayahmember` t JOIN `wilayah` w ON w.`id` = t.`wilayah_id`
   SET t.`wilayah_slug` = LOWER(COALESCE(NULLIF(w.`kode_kel`, ''), NULLIF(w.`kode_kec`, ''),
                                         NULLIF(w.`kode_kab`, ''), CONCAT('wilayah-', t.`wilayah_id`)))
 WHERE t.`wilayah_slug` = '';
UPDATE `tagging_wilayahmember` t SET t.`wilayah_slug` = CONCAT('wilayah-', t.`wilayah_id`)
 WHERE t.`wilayah_slug` = '';
-- Slug data mengikuti model\penugasan (pohon data): data-{id daftar_data}.
UPDATE `tagging_datamember` t SET t.`data_slug` = CONCAT('data-', t.`data_id`)
 WHERE t.`data_slug` = '';

-- 3b. buang duplikat persis (member, target) — simpan baris tertua; prasyarat unique key ---------------

DELETE d FROM `tagging_wilayahmember` d
  JOIN `tagging_wilayahmember` k
    ON k.`member_id` = d.`member_id` AND k.`wilayah_id` = d.`wilayah_id` AND k.`id` < d.`id`;
DELETE d FROM `tagging_datamember` d
  JOIN `tagging_datamember` k
    ON k.`member_id` = d.`member_id` AND k.`data_id` = d.`data_id` AND k.`id` < d.`id`;

-- 4. indeks + unique key (guard: dilewati bila sudah ada) ----------------------------------------------
-- Satu ALTER menambah ketiga key sekaligus (atomik) — guard cukup cek nama unique key.

SET @s := (SELECT IF(EXISTS(
    SELECT 1 FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tagging_wilayahmember' AND INDEX_NAME = 'uniq_member_wilayah'),
  'SELECT 1',
  'ALTER TABLE `tagging_wilayahmember`
     ADD UNIQUE KEY `uniq_member_wilayah` (`member_id`, `wilayah_slug`),
     ADD KEY `idx_wilayah_slug` (`wilayah_slug`),
     ADD KEY `idx_member_email` (`member_email`)'));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s := (SELECT IF(EXISTS(
    SELECT 1 FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tagging_datamember' AND INDEX_NAME = 'uniq_member_data'),
  'SELECT 1',
  'ALTER TABLE `tagging_datamember`
     ADD UNIQUE KEY `uniq_member_data` (`member_id`, `data_slug`),
     ADD KEY `idx_data_slug` (`data_slug`),
     ADD KEY `idx_member_email` (`member_email`)'));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 5. migrasi tagging_opdmember -> tagging_instansimember (hanya bila masih tabel asli) ------------------
-- Re-run setelah rename (tagging_opdmember = view): dilewati — INSERT IGNORE pun akan men-skip semua,
-- tetapi guard TABLE_TYPE membuat niatnya eksplisit dan tidak menyentuh view.

SET @s := (SELECT IF((SELECT TABLE_TYPE FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tagging_opdmember') = 'BASE TABLE',
  'INSERT IGNORE INTO `tagging_instansimember`
     (`account_id`, `instansi_id`, `instansi_parent`, `instansi_nama`, `instansi_slug`, `instansi_level`,
      `member_id`, `member_fullname`, `member_email`, `dibuat_oleh`, `created_at`, `updated_at`)
   SELECT CAST(o.`account_id` AS CHAR), o.`opd_id`, o.`opd_parent`, o.`opd_nama`,
          COALESCE(NULLIF(o.`opd_portal`, ''''), CONCAT(''instansi-'', o.`opd_id`)), o.`opd_level`,
          o.`member_id`, o.`member_fullname`, '''', '''', o.`created_at`, o.`updated_at`
     FROM `tagging_opdmember` o',
  'SELECT 1'));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

UPDATE `tagging_instansimember` t JOIN `member` m ON m.`id` = t.`member_id`
   SET t.`member_email` = LOWER(m.`email`)
 WHERE t.`member_email` = '';

-- 6. tagging_opdmember -> view kompatibilitas (tabel lama disimpan sebagai backup) ----------------------

SET @s := (SELECT IF((SELECT TABLE_TYPE FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tagging_opdmember') = 'BASE TABLE',
  'RENAME TABLE `tagging_opdmember` TO `tagging_opdmember_lama`',
  'SELECT 1'));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

CREATE OR REPLACE VIEW `tagging_opdmember` AS
SELECT `id`, CAST(`account_id` AS UNSIGNED) AS `account_id`,
       `instansi_id` AS `opd_id`, `instansi_parent` AS `opd_parent`,
       `instansi_nama` AS `opd_nama`, `instansi_level` AS `opd_level`,
       `instansi_slug` AS `opd_portal`,
       `member_id`, `member_fullname`, `created_at`, `updated_at`
  FROM `tagging_instansimember`;

-- Catatan: view satu-tabel di atas tetap INSERT/UPDATE-able, tetapi penulisan penugasan kini hanya
-- lewat model\penugasan (halaman Penugasan) yang menulis tagging_instansimember langsung.

-- Verifikasi:
--   SELECT COUNT(*) FROM tagging_instansimember;                     -- = jumlah baris tagging_opdmember_lama
--   SELECT * FROM tagging_opdmember WHERE account_id = <id akun uji>; -- view mengembalikan kolom opd_*
--   SELECT member_id, COUNT(*) c FROM tagging_datamember GROUP BY member_id HAVING c > 1; -- boleh ada (slug beda)
--   SELECT * FROM tagging_log ORDER BY id DESC LIMIT 5;

-- 7. Rollback (bila diperlukan):
--   DROP VIEW tagging_opdmember;
--   RENAME TABLE tagging_opdmember_lama TO tagging_opdmember;
--   -- tagging_wilayahmember / tagging_datamember: kolom baru dibiarkan (kode lama tidak membacanya).
