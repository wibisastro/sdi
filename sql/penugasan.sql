-- Penugasan akun (OPD / wilayah / daftar data) — port dari aisakip penugasan (Lebah #11237/#11238)
-- ke SDI. Target: DB DSN app sdi (kab_sdi_sumenepkab, sdi_kukarkab) — jalankan SEKALI per portal.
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
-- Rollback: langkah 6 di bagian bawah (view di-drop, tabel lama dikembalikan).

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

-- 2. kolom baru pada tabel lama yang dipertahankan -----------------------------------------------------

ALTER TABLE `tagging_wilayahmember`
  ADD COLUMN `wilayah_slug` varchar(64) NOT NULL DEFAULT '' AFTER `wilayah_level`,
  ADD COLUMN `member_email` varchar(128) NOT NULL DEFAULT '' AFTER `member_fullname`,
  ADD COLUMN `dibuat_oleh` varchar(128) NOT NULL DEFAULT '' AFTER `member_email`,
  ADD UNIQUE KEY `uniq_member_wilayah` (`member_id`, `wilayah_slug`),
  ADD KEY `idx_wilayah_slug` (`wilayah_slug`),
  ADD KEY `idx_member_email` (`member_email`);

ALTER TABLE `tagging_datamember`
  ADD COLUMN `data_slug` varchar(64) NOT NULL DEFAULT '' AFTER `data_nama`,
  ADD COLUMN `member_email` varchar(128) NOT NULL DEFAULT '' AFTER `member_fullname`,
  ADD COLUMN `dibuat_oleh` varchar(128) NOT NULL DEFAULT '' AFTER `member_email`,
  ADD UNIQUE KEY `uniq_member_data` (`member_id`, `data_slug`),
  ADD KEY `idx_data_slug` (`data_slug`),
  ADD KEY `idx_member_email` (`member_email`);

-- 3. migrasi tagging_opdmember -> tagging_instansimember -------------------------------------------------

INSERT IGNORE INTO `tagging_instansimember`
  (`account_id`, `instansi_id`, `instansi_parent`, `instansi_nama`, `instansi_slug`, `instansi_level`,
   `member_id`, `member_fullname`, `member_email`, `dibuat_oleh`, `created_at`, `updated_at`)
SELECT CAST(o.`account_id` AS CHAR), o.`opd_id`, o.`opd_parent`, o.`opd_nama`,
       COALESCE(NULLIF(o.`opd_portal`, ''), CONCAT('instansi-', o.`opd_id`)), o.`opd_level`,
       o.`member_id`, o.`member_fullname`, '', '', o.`created_at`, o.`updated_at`
  FROM `tagging_opdmember` o;

-- 4. backfill slug + member_email ------------------------------------------------------------------------

UPDATE `tagging_instansimember` t JOIN `member` m ON m.`id` = t.`member_id`
   SET t.`member_email` = LOWER(m.`email`);
UPDATE `tagging_wilayahmember` t JOIN `member` m ON m.`id` = t.`member_id`
   SET t.`member_email` = LOWER(m.`email`);
UPDATE `tagging_datamember` t JOIN `member` m ON m.`id` = t.`member_id`
   SET t.`member_email` = LOWER(m.`email`);

UPDATE `tagging_wilayahmember` t JOIN `wilayah` w ON w.`id` = t.`wilayah_id`
   SET t.`wilayah_slug` = LOWER(COALESCE(NULLIF(w.`kode_kel`, ''), NULLIF(w.`kode_kec`, ''),
                                          NULLIF(w.`kode_kab`, ''), CONCAT('wilayah-', t.`wilayah_id`)))
 WHERE t.`wilayah_slug` = '';
UPDATE `tagging_wilayahmember` t SET t.`wilayah_slug` = CONCAT('wilayah-', t.`wilayah_id`)
 WHERE t.`wilayah_slug` = '';
UPDATE `tagging_datamember` t SET t.`data_slug` = CONCAT('data-', t.`data_id`)
 WHERE t.`data_slug` = '';

-- 5. tagging_opdmember -> view kompatibilitas (tabel lama disimpan sebagai backup) ------------------------

RENAME TABLE `tagging_opdmember` TO `tagging_opdmember_lama`;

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
--   SELECT * FROM tagging_log ORDER BY id DESC LIMIT 5;

-- 6. Rollback (bila diperlukan):
--   DROP VIEW tagging_opdmember;
--   RENAME TABLE tagging_opdmember_lama TO tagging_opdmember;
--   -- tagging_wilayahmember / tagging_datamember: kolom baru dibiarkan (kode lama tidak membacanya).
