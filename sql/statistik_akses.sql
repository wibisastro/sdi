-- Statistik akses per daftar data (#11171; DDL diajukan ke agen_kelinci #11173, permintaan SDI Sumenep #11167).
-- Agregat harian (tanggal WIB) jumlah dilihat/diunduh. Tanpa IP, sesi, atau akun. Ditulis lib/StatistikAkses.php.
CREATE TABLE IF NOT EXISTS statistik_akses (
  daftar_data_id INT NOT NULL,
  tanggal        DATE NOT NULL,
  jenis          ENUM('lihat','unduh') NOT NULL,
  format         VARCHAR(8) NOT NULL DEFAULT '',      -- '' untuk lihat; csv | xlsx | json untuk unduh
  jumlah         INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (daftar_data_id, tanggal, jenis, format),
  KEY idx_tanggal_jenis (tanggal, jenis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='Agregat harian jumlah dilihat/diunduh per daftar data (#11171). Tanpa data pribadi.';

-- Rollback: DROP TABLE IF EXISTS statistik_akses;
