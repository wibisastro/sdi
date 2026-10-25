-- Indeks tambahan SDI (tabel inti `dataset`, `status_daftar_data`, riwayat) — bukan bagian dump lama.
-- Sudah diterapkan agen_kelinci di kab_sdi_sumenepkab dan kabupaten_sumenep (kelinci), 25 Okt 2026.
-- Jalankan sekali saat instalasi/restore baru (setelah tabel dibuat). ALGORITHM=INPLACE, LOCK=NONE = online di InnoDB.
-- Backup DDL sebelum/sesudah di kelinci: /root/bak/sdi-index-20261025/ dan /root/bak/sdi-index-20261025-2/.

-- #11160 — pola join dataset ⨝ daftar_data per level/tahun, wilayah kecamatan/kelurahan, snapshot per data/wilayah.
-- kab_id sengaja tidak diindeks (satu kabupaten per DB → selektivitas nol).
ALTER TABLE dataset
  ADD INDEX idx_dd_level_tahun (daftar_data_id, level_label, periode_tahun),
  ADD INDEX idx_kel (kel_id, daftar_data_id),
  ADD INDEX idx_kec (kec_id, daftar_data_id),
  ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE dataset_snapshot
  ADD INDEX idx_dd_wil_level (daftar_data_id, wilayah_id, level_label),
  ALGORITHM=INPLACE, LOCK=NONE;

-- #11163 — dashboard per grup menu yang dibaca live (MVC pantau, #11162).
-- status_daftar_data: dump lama MyISAM → konversi ke InnoDB (salin tabel + kunci tulis singkat) sekaligus indeks.
ALTER TABLE status_daftar_data
  ENGINE=InnoDB,
  ADD INDEX idx_dd_level_tahun (daftar_data_id, level_label, periode_tahun, nama),
  ADD INDEX idx_level_tahun_nama (level_label, periode_tahun, nama, daftar_data_id),
  ADD INDEX idx_created (created_at);
ALTER TABLE dataset
  ADD INDEX idx_modify (modify_at),
  ADD INDEX idx_modify_by (modify_by, modify_at),
  ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE history_dataset
  ADD INDEX idx_created (created_at),
  ADD INDEX idx_created_by (created_by, created_at),
  ADD INDEX idx_dd_tahun (daftar_data_id, periode_tahun),
  ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE history_ewalidata
  ADD INDEX idx_dd_tahun (daftar_data_id, periode_tahun),
  ADD INDEX idx_pushed (pushed_at),
  ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE standar_data ADD INDEX idx_dd (daftar_data_id), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE daftar_data ADD INDEX idx_kode (kodeindikator), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE dssd_ref ADD INDEX idx_kode (kodeindikator), ALGORITHM=INPLACE, LOCK=NONE;

-- Sengaja TIDAK diindeks: telaah_daftar_data (MyISAM ±9,3 GB; ALTER menyalin seluruh tabel, disk kelinci tidak cukup) —
-- bagian desain ulang (konversi InnoDB, arsip baris lama). Dashboard pantau hanya membacanya lewat indeks transaction_id per id.
