-- Produsen data kecamatan (#11183) — T0 DDL (#11184) + T2 seed Sumenep (#11186).
-- Rancangan: sdi.git rencana/sdi-produsen-kecamatan.md §3, §5.1, §6.1.
-- Target: kab_sdi_sumenepkab SAJA. JANGAN dijalankan di kabupaten_sumenep (app legacy produksi masih membaca
-- tabel kementerian) maupun sdi_kukarkab (lihat instansi_kecamatan_kukar.sql, dijalankan saat deploy Kukar).
--
-- Urutan aman: jalankan berkas ini DULU, baru deploy kode sdi-staging yang membaca tabel instansi. View
-- kompatibilitas kementerian (langkah 1c) menjaga kode yang sedang jalan tetap bekerja selama jeda itu;
-- drop setelah kode baru terpasang (langkah 4).

-- 1. kementerian -> instansi -------------------------------------------------------------------------------
-- 1a. view instansi (patch topbar 2026-09-13, diratakan parent 0) diganti tabel aslinya.
DROP VIEW IF EXISTS instansi;
RENAME TABLE kementerian TO instansi;

-- 1b. kolom baru: wilayah_id (kecamatan yang diwakili instansi; NULL untuk OPD), singkatan (slug portal, dibaca
--     panel Instansi framework gov2option). Satu instansi per kecamatan (UNIQUE; NULL boleh berulang).
ALTER TABLE instansi
  ADD COLUMN wilayah_id INT UNSIGNED NULL DEFAULT NULL AFTER nama,
  ADD COLUMN singkatan CHAR(32) NOT NULL DEFAULT 'sumenepkab' AFTER wilayah_id,
  ADD KEY idx_parent (parent_id),
  ADD UNIQUE KEY uk_wilayah (wilayah_id);

-- 1c. view kompatibilitas bentuk lama (kolom persis tabel kementerian) — single-table, bisa INSERT/UPDATE.
CREATE OR REPLACE VIEW kementerian AS
SELECT id, parent_id, eselon1_id, children, level, level_label, portal, kode, nama, tahun,
       created_at, created_by, modify_at, modify_by
FROM instansi;

-- 2. tingkat produsen nilai ---------------------------------------------------------------------------------
-- kabupaten = OPD pengampu memproduksi nilai (perilaku sekarang); kecamatan = instansi kecamatan yang
-- memproduksi nilai di wilayahnya. history_daftar_data ikut karena arsip hapus menyalin seluruh baris.
ALTER TABLE daftar_data
  ADD COLUMN tingkat_produsen ENUM('kabupaten','kecamatan','kelurahan') NOT NULL DEFAULT 'kabupaten' AFTER opd_id,
  ADD KEY idx_tingkat_produsen (tingkat_produsen);
ALTER TABLE history_daftar_data
  ADD COLUMN tingkat_produsen ENUM('kabupaten','kecamatan','kelurahan') NOT NULL DEFAULT 'kabupaten' AFTER opd_id;

-- 3. seed instansi kecamatan (T2 #11186) --------------------------------------------------------------------
-- Akar "Kecamatan" (setara akar "Bupati" id 35) + 27 kecamatan eselon2; id wilayah = gov3_central.wilayah.
INSERT INTO instansi (parent_id, eselon1_id, children, level, level_label, portal, kode, nama, wilayah_id, tahun, singkatan)
SELECT 0, 0, 27, 1, 'eselon1', 'kecamatan', 'KEC', 'Kecamatan', NULL, 2026, 'sumenepkab'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM instansi WHERE portal = 'kecamatan' AND parent_id = 0);
SET @akar = (SELECT id FROM instansi WHERE portal = 'kecamatan' AND parent_id = 0);

INSERT IGNORE INTO instansi (parent_id, eselon1_id, children, level, level_label, portal, kode, nama, wilayah_id, tahun, singkatan) VALUES
  (@akar, @akar, 0, 2, 'eselon2', 'kec-kota-sumenep', '352901', 'Kecamatan Kota Sumenep', 50736, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-kalianget', '352902', 'Kecamatan Kalianget', 50753, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-manding', '352903', 'Kecamatan Manding', 50761, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-talango', '352904', 'Kecamatan Talango', 50773, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-bluto', '352905', 'Kecamatan Bluto', 50782, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-saronggi', '352906', 'Kecamatan Saronggi', 50803, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-lenteng', '352907', 'Kecamatan Lenteng', 50818, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-gili-ginting', '352908', 'Kecamatan Gili Ginting', 50839, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-guluk-guluk', '352909', 'Kecamatan Guluk-Guluk', 50848, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-ganding', '352910', 'Kecamatan Ganding', 50861, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-pragaan', '352911', 'Kecamatan Pragaan', 50876, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-ambunten', '352912', 'Kecamatan Ambunten', 50891, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-pasongsongan', '352913', 'Kecamatan Pasongsongan', 50907, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-dasuk', '352914', 'Kecamatan Dasuk', 50918, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-rubaru', '352915', 'Kecamatan Rubaru', 50934, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-batang-batang', '352916', 'Kecamatan Batang Batang', 50946, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-batu-putih', '352917', 'Kecamatan Batu Putih', 50963, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-dungkek', '352918', 'Kecamatan Dungkek', 50978, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-gapura', '352919', 'Kecamatan Gapura', 50994, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-gayam', '352920', 'Kecamatan Gayam', 51012, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-nonggunong', '352921', 'Kecamatan Nonggunong', 51023, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-raas', '352922', 'Kecamatan Ra''as', 51032, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-masalembu', '352923', 'Kecamatan Masalembu', 51042, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-arjasa', '352924', 'Kecamatan Arjasa', 51047, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-sapeken', '352925', 'Kecamatan Sapeken', 51067, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-batuan', '352926', 'Kecamatan Batuan', 51077, 2026, 'sumenepkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-kangayan', '352927', 'Kecamatan Kangayan', 51085, 2026, 'sumenepkab');

-- 4. SESUDAH kode sdi-staging baru terpasang dan grep kementerian = 0 di app:
-- DROP VIEW IF EXISTS kementerian;

-- Verifikasi:
-- SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('instansi','kementerian');
--   -> instansi BASE TABLE, kementerian VIEW
-- SELECT level_label, (wilayah_id IS NOT NULL) AS kec, COUNT(*) FROM instansi GROUP BY 1, 2;
--   -> eselon1/0 = 2 (Bupati, Kecamatan); eselon2/0 = 28 OPD; eselon2/1 = 27 kecamatan
-- SELECT COUNT(*) FROM instansi i JOIN wilayah w ON w.id = i.wilayah_id AND w.level_label = 'kecamatan';  -> 27
-- SELECT COUNT(*) FROM kementerian;  -> 57 (view kompatibilitas)
-- SELECT tingkat_produsen, COUNT(*) FROM daftar_data GROUP BY 1;  -> kabupaten = 4486

-- Rollback (urut terbalik):
-- DELETE FROM instansi WHERE wilayah_id IS NOT NULL OR (portal = 'kecamatan' AND parent_id = 0);
-- ALTER TABLE history_daftar_data DROP COLUMN tingkat_produsen;
-- ALTER TABLE daftar_data DROP KEY idx_tingkat_produsen, DROP COLUMN tingkat_produsen;
-- DROP VIEW IF EXISTS kementerian;
-- ALTER TABLE instansi DROP KEY uk_wilayah, DROP KEY idx_parent, DROP COLUMN singkatan, DROP COLUMN wilayah_id;
-- RENAME TABLE instansi TO kementerian;
-- lalu jalankan ulang bagian 1 perangkat/staging/patch_topbar_instansi_wilayah.sql (sdi.git) untuk view instansi lama.
