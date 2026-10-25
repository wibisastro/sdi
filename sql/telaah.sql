-- Telaah (approval) model baru — #11190 / D1 #11192. Rancangan: sdi.git rencana/sdi-telaah-redesign.md §3, §6.1, §7.
--
-- Satu keputusan = satu baris di level tempat diputuskan (bukan 363 salinan per wilayah). Wilayah di bawahnya
-- MEWARISI saat dibaca (desa ← kecamatan ← kabupaten); baris eksplisit di level bawah meng-override.
-- `telaah` = keadaan terkini (UPSERT); `telaah_log` = riwayat append-only (popup History, audit).
-- Status gabungan TIDAK disimpan: dihitung dari telaah efektif (lib/TelaahTrait.php, CTE v_status di model/kueri.php).
--
-- Menggantikan: telaah_daftar_data (MyISAM ±9,3 GB), status_daftar_data, telaah_pembina_data, status_pembina_data.
-- Tabel lama TIDAK diubah oleh berkas ini (tanpa ALTER; sisa disk kelinci tidak cukup untuk menyalin 9,3 GB).
--
-- Urutan pakai (per database: kab_sdi_sumenepkab, kabupaten_sumenep, sdi_kukarkab):
--   1. Bagian A (DDL)              — sekali.
--   2. Bagian B (prosedur)         — sekali.
--   3. Bagian C (jalankan backfill)— malam hari; diulang SESAAT SEBELUM deploy kode K1 (#11193) supaya telaah yang
--                                    masuk lewat kode lama ikut terbawa. Idempoten (mengosongkan lalu mengisi ulang).
--   4. Bagian D (verifikasi)       — tempel hasil di tiket.
-- Rollback: DROP TABLE telaah, telaah_log; DROP PROCEDURE telaah_backfill_potong, telaah_backfill_semua.

-- ============================================================================================================
-- A. DDL
-- ============================================================================================================

CREATE TABLE IF NOT EXISTS telaah (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  daftar_data_id    INT NOT NULL,
  periode_tahun     SMALLINT NOT NULL,
  level_label       ENUM('kabupaten','kecamatan','kelurahan') NOT NULL,
  wilayah_id        INT NOT NULL,                     -- wilayah tempat keputusan dibuat
  wilayah_parent_id INT NOT NULL DEFAULT 0,           -- induk wilayah (kabupaten: 0) — pencabutan & hitung anak
  jenjang           ENUM('pendukung','daerah','pembina') NOT NULL,
  penelaah_id       INT NOT NULL,                     -- instansi.id
  review            ENUM('approved','advise','rejected','pending') NOT NULL,
  catatan           VARCHAR(500) NULL,
  diputuskan_oleh   VARCHAR(18) NOT NULL DEFAULT '0', -- account_id
  diputuskan_nama   VARCHAR(64) NULL,
  diputuskan_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_keputusan (daftar_data_id, periode_tahun, level_label, wilayah_id, jenjang),
  KEY ix_induk (daftar_data_id, periode_tahun, jenjang, wilayah_parent_id),
  KEY ix_wilayah (periode_tahun, level_label, wilayah_id, jenjang, review),
  KEY ix_penelaah (penelaah_id, periode_tahun)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='Telaah walidata keadaan terkini: satu baris per keputusan, pewarisan ke wilayah bawah saat dibaca (#11190)';

CREATE TABLE IF NOT EXISTS telaah_log (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  telaah_id         INT UNSIGNED NULL,                -- baris telaah terkait (NULL untuk impor & yang sudah dicabut)
  aksi              ENUM('putus','ganti','cabut','impor') NOT NULL,
  daftar_data_id    INT NOT NULL,
  periode_tahun     SMALLINT NULL,
  level_label       ENUM('kabupaten','kecamatan','kelurahan') NOT NULL,
  wilayah_id        INT NOT NULL,
  wilayah_parent_id INT NOT NULL DEFAULT 0,
  jenjang           ENUM('pendukung','daerah','pembina') NOT NULL,
  penelaah_id       INT NOT NULL,
  review            ENUM('approved','advise','rejected','pending') NOT NULL,
  catatan           VARCHAR(500) NULL,
  diputuskan_oleh   VARCHAR(18) NOT NULL DEFAULT '0',
  diputuskan_nama   VARCHAR(64) NULL,
  diputuskan_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_data (daftar_data_id, periode_tahun, diputuskan_at),
  KEY ix_oleh (diputuskan_oleh, diputuskan_at),
  KEY ix_waktu (diputuskan_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='Riwayat telaah append-only; impor = keputusan dari telaah_daftar_data (salinan fan-out dibuang) (#11190)';

-- ============================================================================================================
-- B. Prosedur backfill dari tabel lama
-- ============================================================================================================
-- Pemetaan jenjang (dari kolom `walidata`, BUKAN penelaah_id — Diskominfo id 14 juga muncul sebagai Pendukung
-- untuk data miliknya sendiri):
--   'Walidata Daerah' → daerah;  'Pembina Data' → pembina;
--   data Spasial yang ditelaah PUTR (@putr_id, pembinaspasial) → pembina;  selain itu → pendukung.
-- Keadaan terkini = baris status='active'. Baris kecamatan/desa yang identik dengan induknya (review, penelaah,
-- catatan, waktu sama = salinan fan-out satu klik) dibuang; yang berbeda dipertahankan sebagai override eksplisit.
-- Riwayat = satu baris per keputusan (kelompok transaction_id, tahun, penelaah, walidata, created_at), diambil
-- dari level tertinggi kelompok itu.

DROP PROCEDURE IF EXISTS telaah_backfill_potong;
DELIMITER //
CREATE PROCEDURE telaah_backfill_potong(IN p_lo INT, IN p_hi INT)
BEGIN
  -- 1. keadaan terkini dari baris aktif; urut waktu → baris paling baru menang bila kunci bertabrakan
  INSERT INTO telaah (daftar_data_id, periode_tahun, level_label, wilayah_id, wilayah_parent_id, jenjang, penelaah_id,
                      review, catatan, diputuskan_oleh, diputuskan_nama, diputuskan_at)
  SELECT t.transaction_id, t.periode_tahun, t.level_label, t.wilayah_id,
         IF(t.level_label = 'kabupaten', 0, t.wilayah_parent_id),
         CASE WHEN t.walidata = 'Walidata Daerah' THEN 'daerah'
              WHEN t.walidata = 'Pembina Data' THEN 'pembina'
              WHEN d.jenis = 'Spasial' AND t.penelaah_id = @putr_id THEN 'pembina'
              ELSE 'pendukung' END,
         t.penelaah_id, t.review, NULLIF(TRIM(t.notes), ''), COALESCE(NULLIF(TRIM(t.created_by), ''), '0'),
         t.created_name, t.created_at
    FROM telaah_daftar_data t
    LEFT JOIN daftar_data d ON d.id = t.transaction_id
   WHERE t.transaction_id BETWEEN p_lo AND p_hi AND t.status = 'active' AND t.periode_tahun IS NOT NULL
   ORDER BY t.created_at, t.id
  ON DUPLICATE KEY UPDATE wilayah_parent_id = VALUES(wilayah_parent_id), penelaah_id = VALUES(penelaah_id),
                          review = VALUES(review), catatan = VALUES(catatan), diputuskan_oleh = VALUES(diputuskan_oleh),
                          diputuskan_nama = VALUES(diputuskan_nama), diputuskan_at = VALUES(diputuskan_at);

  -- 2a. desa identik dengan baris kecamatan induknya
  DELETE c FROM telaah c
    JOIN telaah p ON p.daftar_data_id = c.daftar_data_id AND p.periode_tahun = c.periode_tahun AND p.jenjang = c.jenjang
                 AND p.level_label = 'kecamatan' AND p.wilayah_id = c.wilayah_parent_id
   WHERE c.daftar_data_id BETWEEN p_lo AND p_hi AND c.level_label = 'kelurahan'
     AND c.review = p.review AND c.penelaah_id = p.penelaah_id AND c.diputuskan_at = p.diputuskan_at
     AND c.catatan <=> p.catatan;
  -- 2b. desa tanpa baris kecamatan, identik dengan baris kabupaten
  DELETE c FROM telaah c
    JOIN telaah p ON p.daftar_data_id = c.daftar_data_id AND p.periode_tahun = c.periode_tahun AND p.jenjang = c.jenjang
                 AND p.level_label = 'kabupaten'
    LEFT JOIN telaah k ON k.daftar_data_id = c.daftar_data_id AND k.periode_tahun = c.periode_tahun AND k.jenjang = c.jenjang
                      AND k.level_label = 'kecamatan' AND k.wilayah_id = c.wilayah_parent_id
   WHERE c.daftar_data_id BETWEEN p_lo AND p_hi AND c.level_label = 'kelurahan' AND k.id IS NULL
     AND c.review = p.review AND c.penelaah_id = p.penelaah_id AND c.diputuskan_at = p.diputuskan_at
     AND c.catatan <=> p.catatan;
  -- 2c. kecamatan identik dengan baris kabupaten
  DELETE c FROM telaah c
    JOIN telaah p ON p.daftar_data_id = c.daftar_data_id AND p.periode_tahun = c.periode_tahun AND p.jenjang = c.jenjang
                 AND p.level_label = 'kabupaten'
   WHERE c.daftar_data_id BETWEEN p_lo AND p_hi AND c.level_label = 'kecamatan'
     AND c.review = p.review AND c.penelaah_id = p.penelaah_id AND c.diputuskan_at = p.diputuskan_at
     AND c.catatan <=> p.catatan;

  -- 3. riwayat: satu baris per keputusan, dari level tertinggi kelompoknya (aktif + arsip)
  DELETE FROM telaah_log WHERE aksi = 'impor' AND daftar_data_id BETWEEN p_lo AND p_hi;
  INSERT INTO telaah_log (telaah_id, aksi, daftar_data_id, periode_tahun, level_label, wilayah_id, wilayah_parent_id,
                          jenjang, penelaah_id, review, catatan, diputuskan_oleh, diputuskan_nama, diputuskan_at)
  SELECT NULL, 'impor', t.transaction_id, t.periode_tahun, t.level_label, t.wilayah_id,
         IF(t.level_label = 'kabupaten', 0, t.wilayah_parent_id),
         CASE WHEN t.walidata = 'Walidata Daerah' THEN 'daerah'
              WHEN t.walidata = 'Pembina Data' THEN 'pembina'
              WHEN d.jenis = 'Spasial' AND t.penelaah_id = @putr_id THEN 'pembina'
              ELSE 'pendukung' END,
         t.penelaah_id, t.review, NULLIF(TRIM(t.notes), ''), COALESCE(NULLIF(TRIM(t.created_by), ''), '0'),
         t.created_name, t.created_at
    FROM telaah_daftar_data t
    JOIN (SELECT transaction_id, periode_tahun, penelaah_id, walidata, created_at,
                 MIN(FIELD(level_label, 'kabupaten', 'kecamatan', 'kelurahan')) AS puncak
            FROM telaah_daftar_data
           WHERE transaction_id BETWEEN p_lo AND p_hi
           GROUP BY transaction_id, periode_tahun, penelaah_id, walidata, created_at) g
      ON g.transaction_id = t.transaction_id AND g.periode_tahun <=> t.periode_tahun AND g.penelaah_id = t.penelaah_id
     AND g.walidata = t.walidata AND g.created_at = t.created_at
     AND FIELD(t.level_label, 'kabupaten', 'kecamatan', 'kelurahan') = g.puncak
    LEFT JOIN daftar_data d ON d.id = t.transaction_id
   WHERE t.transaction_id BETWEEN p_lo AND p_hi
   ORDER BY t.created_at, t.id;
END //
DELIMITER ;

DROP PROCEDURE IF EXISTS telaah_backfill_semua;
DELIMITER //
-- p_langkah: jumlah transaction_id per potongan (disarankan 25 → ±25 × 1.000 baris telaah lama per baca).
-- Set @putr_id dan @kab_id sebelum CALL (lihat bagian C).
CREATE PROCEDURE telaah_backfill_semua(IN p_langkah INT)
BEGIN
  DECLARE v_lo INT DEFAULT 0;
  DECLARE v_maks INT DEFAULT 0;
  SELECT COALESCE(MAX(transaction_id), 0) INTO v_maks FROM telaah_daftar_data;
  TRUNCATE TABLE telaah;
  DELETE FROM telaah_log WHERE aksi = 'impor';
  WHILE v_lo <= v_maks DO
    CALL telaah_backfill_potong(v_lo, v_lo + p_langkah - 1);
    SET v_lo = v_lo + p_langkah;
  END WHILE;

  -- Pembina Data lama (menu Pembina Data, telaah_pembina_data): satu keputusan BPS per data per tahun di kabupaten.
  INSERT INTO telaah (daftar_data_id, periode_tahun, level_label, wilayah_id, wilayah_parent_id, jenjang, penelaah_id,
                      review, catatan, diputuskan_oleh, diputuskan_nama, diputuskan_at)
  SELECT p.transaction_id, p.periode_tahun, 'kabupaten', @kab_id, 0, 'pembina', p.penelaah_id, p.review,
         NULLIF(TRIM(p.notes), ''), COALESCE(NULLIF(TRIM(p.created_by), ''), '0'), p.created_name, p.created_at
    FROM telaah_pembina_data p
   WHERE p.status = 'active' AND p.periode_tahun IS NOT NULL
   ORDER BY p.created_at, p.id
  ON DUPLICATE KEY UPDATE penelaah_id = IF(VALUES(diputuskan_at) >= diputuskan_at, VALUES(penelaah_id), penelaah_id),
                          review = IF(VALUES(diputuskan_at) >= diputuskan_at, VALUES(review), review),
                          catatan = IF(VALUES(diputuskan_at) >= diputuskan_at, VALUES(catatan), catatan),
                          diputuskan_oleh = IF(VALUES(diputuskan_at) >= diputuskan_at, VALUES(diputuskan_oleh), diputuskan_oleh),
                          diputuskan_nama = IF(VALUES(diputuskan_at) >= diputuskan_at, VALUES(diputuskan_nama), diputuskan_nama),
                          diputuskan_at = GREATEST(VALUES(diputuskan_at), diputuskan_at);
  INSERT INTO telaah_log (telaah_id, aksi, daftar_data_id, periode_tahun, level_label, wilayah_id, wilayah_parent_id,
                          jenjang, penelaah_id, review, catatan, diputuskan_oleh, diputuskan_nama, diputuskan_at)
  SELECT NULL, 'impor', p.transaction_id, p.periode_tahun, 'kabupaten', @kab_id, 0, 'pembina', p.penelaah_id, p.review,
         NULLIF(TRIM(p.notes), ''), COALESCE(NULLIF(TRIM(p.created_by), ''), '0'), p.created_name, p.created_at
    FROM telaah_pembina_data p;
END //
DELIMITER ;

-- ============================================================================================================
-- C. Jalankan (per database)
-- ============================================================================================================
-- Sumenep (kab_sdi_sumenepkab / kabupaten_sumenep): kabupaten = wilayah 50735.
-- Kukar (sdi_kukarkab): @kab_id = id wilayah kabupaten Kukar di config domain portal itu.
-- Tabel instansi: Sumenep sesudah #11197 = `instansi`; DB yang masih `kementerian` → ganti nama tabel di baris @putr_id.
--
--   SET @kab_id  = 50735;
--   SET @putr_id = (SELECT id FROM instansi WHERE portal = 'putr' LIMIT 1);   -- Sumenep: 18
--   SELECT @kab_id, @putr_id;                                                 -- PERIKSA: keduanya angka
--   CALL telaah_backfill_semua(25);
--   ANALYZE TABLE telaah, telaah_log;

-- ============================================================================================================
-- D. Verifikasi (tempel hasil di tiket)
-- ============================================================================================================
-- D1. Ukuran.
--   SELECT jenjang, level_label, COUNT(*) FROM telaah GROUP BY 1, 2;
--   SELECT COUNT(*) FROM telaah_log;
--
-- D2. Status gabungan level kabupaten per tahun, dibandingkan dengan status_daftar_data lama.
--     Aturan: dihitung = pendukung, daerah, (+ pembina untuk data Spasial); rejected bila ada rejected;
--     approved bila ≥ 2 approved; selain itu pending. Harapan 2025 Sumenep: 1.641 approved / 737 pending / 19 rejected.
--   SELECT b.periode_tahun, b.status, COUNT(*) AS baru,
--          SUM(b.status = COALESCE(s.nama, 'belum')) AS sama
--     FROM (SELECT t.daftar_data_id, t.periode_tahun,
--                  CASE WHEN SUM(x.dihitung AND t.review = 'rejected') > 0 THEN 'rejected'
--                       WHEN SUM(x.dihitung AND t.review = 'approved') >= 2 THEN 'approved' ELSE 'pending' END AS status
--             FROM telaah t
--             JOIN (SELECT t2.id, (t2.jenjang IN ('pendukung', 'daerah') OR (t2.jenjang = 'pembina' AND d.jenis = 'Spasial')) AS dihitung
--                     FROM telaah t2 LEFT JOIN daftar_data d ON d.id = t2.daftar_data_id) x ON x.id = t.id
--            WHERE t.level_label = 'kabupaten'
--            GROUP BY t.daftar_data_id, t.periode_tahun) b
--     LEFT JOIN status_daftar_data s ON s.daftar_data_id = b.daftar_data_id AND s.periode_tahun = b.periode_tahun
--                                    AND s.level_label = 'kabupaten'
--    GROUP BY b.periode_tahun, b.status ORDER BY 1, 2;
--
-- D3. Override eksplisit yang tersisa di bawah kabupaten (harus sedikit — hanya telaah per kecamatan/desa sungguhan).
--   SELECT periode_tahun, level_label, jenjang, COUNT(*) FROM telaah WHERE level_label <> 'kabupaten' GROUP BY 1, 2, 3;
--
-- D4. Riwayat satu data (bandingkan dengan popup History lama):
--   SELECT diputuskan_at, level_label, wilayah_id, jenjang, penelaah_id, review, catatan, diputuskan_nama
--     FROM telaah_log WHERE daftar_data_id = 274 ORDER BY diputuskan_at DESC;
