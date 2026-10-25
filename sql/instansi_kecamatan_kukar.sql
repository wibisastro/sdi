-- Produsen data kecamatan (#11183) — padanan Kukar untuk instansi_kecamatan.sql (T0 #11184 + T2 #11186).
-- Target: sdi_kukarkab. DIJALANKAN BERSAMA deploy kode baru di portal Kukar, BUKAN sekarang: app Kukar yang
-- sedang jalan masih memakai bendera referensi 'kec' + penugasan wilayah; view kompatibilitas kementerian
-- (1c) hanya menjaga nama tabel, bukan perilaku produsen kecamatan.
-- Rancangan: sdi.git rencana/sdi-produsen-kecamatan.md §6.2.
--
-- Catatan data (dibaca 2026-10-25): 22 baris level 0 'eselon1' parent 35 BUKAN sampah — masih dirujuk
-- daftar_data (1–52 per baris, total 181). Dibiarkan; konsolidasi OPD ganda Kukar di luar lingkup #11183.

-- 1. kementerian -> instansi
RENAME TABLE kementerian TO instansi;
ALTER TABLE instansi
  ADD COLUMN wilayah_id INT UNSIGNED NULL DEFAULT NULL AFTER nama,
  ADD COLUMN singkatan CHAR(32) NOT NULL DEFAULT 'kukarkab' AFTER wilayah_id,
  ADD KEY idx_parent (parent_id),
  ADD UNIQUE KEY uk_wilayah (wilayah_id);
CREATE OR REPLACE VIEW kementerian AS
SELECT id, parent_id, eselon1_id, children, level, level_label, portal, kode, nama, tahun,
       created_at, created_by, modify_at, modify_by
FROM instansi;

-- 2. tingkat produsen
ALTER TABLE daftar_data
  ADD COLUMN tingkat_produsen ENUM('kabupaten','kecamatan','kelurahan') NOT NULL DEFAULT 'kabupaten' AFTER opd_id,
  ADD KEY idx_tingkat_produsen (tingkat_produsen);
ALTER TABLE history_daftar_data
  ADD COLUMN tingkat_produsen ENUM('kabupaten','kecamatan','kelurahan') NOT NULL DEFAULT 'kabupaten' AFTER opd_id;

-- 3. seed 20 kecamatan (2 kecamatan pemekaran tanpa kode_kec memakai id wilayah sebagai kode)
INSERT INTO instansi (parent_id, eselon1_id, children, level, level_label, portal, kode, nama, wilayah_id, tahun, singkatan)
SELECT 0, 0, 20, 1, 'eselon1', 'kecamatan', 'KEC', 'Kecamatan', NULL, 2026, 'kukarkab'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM instansi WHERE portal = 'kecamatan' AND parent_id = 0);
SET @akar = (SELECT id FROM instansi WHERE portal = 'kecamatan' AND parent_id = 0);

INSERT IGNORE INTO instansi (parent_id, eselon1_id, children, level, level_label, portal, kode, nama, wilayah_id, tahun, singkatan) VALUES
  (@akar, @akar, 0, 2, 'eselon2', 'kec-samboja-barat', '999051', 'Kecamatan Samboja Barat', 999051, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-kota-bangun-darat', '999053', 'Kecamatan Kota Bangun Darat', 999053, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-muara-muntai', '640201', 'Kecamatan Muara Muntai', 64249, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-loa-kulu', '640202', 'Kecamatan Loa Kulu', 64263, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-loa-janan', '640203', 'Kecamatan Loa Janan', 64276, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-anggana', '640204', 'Kecamatan Anggana', 64285, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-muara-badak', '640205', 'Kecamatan Muara Badak', 64294, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-tenggarong', '640206', 'Kecamatan Tenggarong', 64308, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-sebulu', '640207', 'Kecamatan Sebulu', 64322, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-kota-bangun', '640208', 'Kecamatan Kota Bangun', 64336, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-kenohan', '640209', 'Kecamatan Kenohan', 64357, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-kembang-janggut', '640210', 'Kecamatan Kembang Janggut', 64366, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-muara-kaman', '640211', 'Kecamatan Muara Kaman', 64378, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-tabang', '640212', 'Kecamatan Tabang', 64398, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-samboja', '640213', 'Kecamatan Samboja', 64418, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-muara-jawa', '640214', 'Kecamatan Muara Jawa', 64442, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-sanga-sanga', '640215', 'Kecamatan Sanga Sanga', 64451, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-tenggarong-seberang', '640216', 'Kecamatan Tenggarong Seberang', 64457, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-marang-kayu', '640217', 'Kecamatan Marang Kayu', 64476, 2026, 'kukarkab'),
  (@akar, @akar, 0, 2, 'eselon2', 'kec-muara-wis', '640218', 'Kecamatan Muara Wis', 64488, 2026, 'kukarkab');

-- 4. migrasi bendera 'kec' -> tingkat_produsen (11 daftar data; FIND_IN_SET, bukan LIKE — LIKE '%5%' salah tangkap 19)
UPDATE daftar_data d JOIN ref_referensi r ON r.nama = 'kec'
   SET d.tingkat_produsen = 'kecamatan'
 WHERE FIND_IN_SET(r.id, d.referensi_id);

-- 5. penugasan wilayah kecamatan -> penugasan instansi kecamatan (36 akun). Akun yang sudah punya penugasan OPD
--    dilewati (1 akun: account_id 33, Dinas PPKB + Muara Muntai) — putuskan manual.
INSERT INTO tagging_opdmember (account_id, opd_id, opd_parent, opd_nama, opd_level, opd_portal, member_id, member_fullname, created_at, updated_at)
SELECT w.account_id, i.id, i.parent_id, i.nama, i.level_label, i.portal, w.member_id, w.member_fullname, NOW(), NOW()
  FROM tagging_wilayahmember w
  JOIN instansi i ON i.wilayah_id = w.wilayah_id
 WHERE w.wilayah_level = 'kecamatan'
   AND NOT EXISTS (SELECT 1 FROM tagging_opdmember o WHERE o.account_id = w.account_id);
-- Baris tagging_wilayahmember kecamatan dibiarkan (tidak lagi dibaca untuk kecamatan); hapus setelah uji terima.

-- Verifikasi:
-- SELECT COUNT(*) FROM instansi WHERE wilayah_id IS NOT NULL;                     -> 20
-- SELECT tingkat_produsen, COUNT(*) FROM daftar_data GROUP BY 1;                  -> kecamatan = 11
-- SELECT COUNT(*) FROM tagging_opdmember o JOIN instansi i ON i.id = o.opd_id WHERE i.wilayah_id IS NOT NULL;  -> 35

-- Rollback: DELETE FROM tagging_opdmember WHERE opd_id IN (SELECT id FROM instansi WHERE wilayah_id IS NOT NULL);
--           lalu urutan rollback instansi_kecamatan.sql.
