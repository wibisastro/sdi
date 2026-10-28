-- Statistik halaman publik /publik (#11221; DDL dijalankan agen_kelinci). Agregat harian (tanggal WIB), tanpa IP, sesi, atau akun.
-- Ditulis lib/StatistikAkses.php::catatPortal(): kunjungan (kunci = halaman beranda|dataset|insight|publikasi|tentang) dan
-- unduh (kunci = nama berkas publikasi CSV, mis. katalog-30.csv). Dilihat/diunduh per daftar data tetap di statistik_akses.
CREATE TABLE IF NOT EXISTS statistik_portal (
  jenis   ENUM('kunjungan','unduh') NOT NULL,
  kunci   VARCHAR(64) NOT NULL,
  tanggal DATE NOT NULL,
  jumlah  INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (jenis, kunci, tanggal),
  KEY idx_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='Agregat harian kunjungan halaman & unduhan publikasi portal publik (#11221). Tanpa data pribadi.';

-- Rollback: DROP TABLE IF EXISTS statistik_portal;
