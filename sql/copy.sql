-- DROP TABLE IF EXISTS daftar_data;
-- CREATE TABLE daftar_data LIKE sdi_kukarkab.daftar_data;

DROP TABLE IF EXISTS dataset;
CREATE TABLE dataset LIKE sdi_kukarkab.dataset;

DROP TABLE IF EXISTS dataset_snapshot;
CREATE TABLE dataset_snapshot LIKE sdi_kukarkab.dataset_snapshot;

DROP TABLE IF EXISTS interop_data;
CREATE TABLE interop_data LIKE sdi_kukarkab.interop_data;

-- DROP TABLE IF EXISTS klasifikasi_data;
-- CREATE TABLE klasifikasi_data LIKE sdi_kukarkab.klasifikasi_data;

DROP TABLE IF EXISTS kode_referensi;
CREATE TABLE kode_referensi LIKE sdi_kukarkab.kode_referensi;

-- DROP TABLE IF EXISTS member;
-- CREATE TABLE member LIKE sdi_kukarkab.member;

DROP TABLE IF EXISTS meta_data;
CREATE TABLE meta_data LIKE sdi_kukarkab.meta_data;

-- DROP TABLE IF EXISTS ref_referensi;
-- CREATE TABLE ref_referensi LIKE sdi_kukarkab.ref_referensi;

-- DROP TABLE IF EXISTS ref_satuan;
-- CREATE TABLE ref_satuan LIKE sdi_kukarkab.ref_satuan;

-- DROP TABLE IF EXISTS ref_urusan;
-- CREATE TABLE ref_urusan LIKE sdi_kukarkab.ref_urusan;

DROP TABLE IF EXISTS standar_data;
CREATE TABLE standar_data LIKE sdi_kukarkab.standar_data;

DROP TABLE IF EXISTS status_daftar_data;
CREATE TABLE status_daftar_data LIKE sdi_kukarkab.status_daftar_data;

DROP TABLE IF EXISTS status_pembina_data;
CREATE TABLE status_pembina_data LIKE sdi_kukarkab.status_pembina_data;

DROP TABLE IF EXISTS tagging_datamember;
CREATE TABLE tagging_datamember LIKE sdi_kukarkab.tagging_datamember;

-- DROP TABLE IF EXISTS tagging_opdmember;
-- CREATE TABLE tagging_opdmember LIKE sdi_kukarkab.tagging_opdmember;

DROP TABLE IF EXISTS tagging_wilayahmember;
CREATE TABLE tagging_wilayahmember LIKE sdi_kukarkab.tagging_wilayahmember;

DROP TABLE IF EXISTS telaah_daftar_data;
CREATE TABLE telaah_daftar_data LIKE sdi_kukarkab.telaah_daftar_data;

DROP TABLE IF EXISTS telaah_pembina_data;
CREATE TABLE telaah_pembina_data LIKE sdi_kukarkab.telaah_pembina_data;

DROP VIEW IF EXISTS options;
CREATE VIEW options AS SELECT * FROM sdi_kukarkab.options;

-- sdi_kukarkab.kementerian di-rename ke instansi oleh sql/instansi_kecamatan_kukar.sql (#11183)
DROP VIEW IF EXISTS instansi;
CREATE VIEW instansi AS SELECT * FROM sdi_kukarkab.instansi;

DROP VIEW IF EXISTS wilayah;
CREATE VIEW wilayah AS SELECT * FROM sdi_kukarkab.wilayah;

DROP VIEW IF EXISTS chart_dashboard;
CREATE VIEW chart_dashboard AS SELECT * FROM sdi_kukarkab.chart_dashboard;

DROP VIEW IF EXISTS sekretariat;
CREATE view sekretariat as
select member.account_id as id, member.fullname, member.role, tag_wilayah.wilayah_nama as wilayah, tag_opd.opd_nama as opd
from member
left join tagging_wilayahmember tag_wilayah ON tag_wilayah.account_id = member.account_id
left join tagging_opdmember tag_opd ON tag_opd.account_id = member.account_id;
