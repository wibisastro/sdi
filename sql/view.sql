-- sdi_kukarkab.kementerian di-rename ke instansi oleh sql/instansi_kecamatan_kukar.sql (#11183)
DROP VIEW IF EXISTS instansi;
CREATE VIEW instansi AS SELECT * FROM sdi_kukarkab.instansi;

DROP VIEW IF EXISTS wilayah;
CREATE VIEW wilayah AS SELECT * FROM sdi_kukarkab.wilayah;

DROP VIEW IF EXISTS member;
CREATE VIEW member AS SELECT * FROM sdi_kukarkab.member;

DROP VIEW IF EXISTS tagging_opdmember;
CREATE VIEW tagging_opdmember AS SELECT * FROM sdi_kukarkab.tagging_opdmember;

DROP VIEW IF EXISTS tagging_wilayahmember;
CREATE VIEW tagging_wilayahmember AS SELECT * FROM sdi_kukarkab.tagging_wilayahmember;

DROP VIEW IF EXISTS tagging_datamember;
CREATE VIEW tagging_datamember AS SELECT * FROM sdi_kukarkab.tagging_datamember;

-- menu prinsip
DROP VIEW IF EXISTS daftar_data;
CREATE VIEW daftar_data AS SELECT * FROM sdi_kukarkab.daftar_data;

DROP VIEW IF EXISTS klasifikasi_data;
CREATE VIEW klasifikasi_data AS SELECT * FROM sdi_kukarkab.klasifikasi_data;

DROP VIEW IF EXISTS standar_data;
CREATE VIEW standar_data AS SELECT * FROM sdi_kukarkab.standar_data;

DROP VIEW IF EXISTS meta_data;
CREATE VIEW meta_data AS SELECT * FROM sdi_kukarkab.meta_data;

DROP VIEW IF EXISTS interop_data;
CREATE VIEW interop_data AS SELECT * FROM sdi_kukarkab.interop_data;

DROP VIEW IF EXISTS kode_referensi;
CREATE VIEW kode_referensi AS SELECT * FROM sdi_kukarkab.kode_referensi;

DROP VIEW IF EXISTS sekretariat;
CREATE VIEW sekretariat AS SELECT * FROM sdi_kukarkab.sekretariat;

DROP VIEW IF EXISTS stunting2;
CREATE VIEW stunting2 AS SELECT * FROM sdi_kukarkab.stunting2;

DROP VIEW IF EXISTS ref_puskesmas;
CREATE VIEW ref_puskesmas AS SELECT * FROM sdi_kukarkab.ref_puskesmas;

DROP VIEW IF EXISTS dataset;
CREATE VIEW dataset AS SELECT * FROM sdi_kukarkab.dataset;

DROP VIEW IF EXISTS telaah_daftar_data;
CREATE VIEW telaah_daftar_data AS SELECT * FROM sdi_kukarkab.telaah_daftar_data;

DROP VIEW IF EXISTS options;
CREATE VIEW options AS SELECT * FROM sdi_kukarkab.options;

DROP VIEW IF EXISTS chart_dashboard;
create view chart_dashboard as SELECT parent.id, parent.opd_id, dataset.periode_tahun
                            FROM daftar_data parent
                            JOIN dataset dataset ON dataset.daftar_data_id = parent.id
                            WHERE dataset.nilai IS NOT NULL 
                                AND dataset.nilai != ''
                                AND parent.jenis != 'Spasial'
                            GROUP BY parent.id, dataset.periode_tahun;

DROP VIEW IF EXISTS chart_dashboard;
CREATE VIEW chart_dashboard AS SELECT * FROM sdi_kukarkab.chart_dashboard;

DROP VIEW IF EXISTS sekretariat;
CREATE view sekretariat as
select member.account_id as id, member.fullname, member.role, tag_wilayah.wilayah_nama as wilayah, tag_opd.opd_nama as opd, member.lastlogin_at, member.created_at
from member
left join tagging_wilayahmember tag_wilayah ON tag_wilayah.account_id = member.account_id
left join tagging_opdmember tag_opd ON tag_opd.account_id = member.account_id;

DROP VIEW IF EXISTS view_status;
create view view_status AS 
    SELECT dd.id, dd.opd_id, IF(status.nama, status.nama, 'pending') as status, status.periode_tahun
    FROM `daftar_data` dd 
        LEFT JOIN status_daftar_data status ON status.daftar_data_id = dd.id 
        AND status.level_label='kabupaten'  
    ORDER BY `status` ASC;

DROP VIEW IF EXISTS view_dataset;
create view view_dataset AS SELECT parent.id, parent.opd_id, parent.referensi_id, parent.satuan_id,
                                    dataset.kab_id, dataset.kec_id, dataset.kel_id, dataset.level_label,
                                    parent.nama, dataset.nilai, dataset.periode_tahun 
                            FROM daftar_data parent JOIN dataset ON 
                                dataset.daftar_data_id = parent.id
                            WHERE dataset.nilai IS NOT NULL AND dataset.nilai != '' AND dataset.nilai > 0;

DROP VIEW IF EXISTS view_dataset_status;
create view view_dataset_status AS SELECT parent.id, parent.opd_id, status.wilayah_id, status.level_label, parent.nama,
                            kl.nama as opd, satuan.nama as satuan, sd.sifat,
                            dataset.nilai, status.periode_tahun
                            FROM daftar_data parent 
                            JOIN instansi kl ON kl.id = parent.opd_id
                            LEFT JOIN ref_satuan satuan ON satuan.id = parent.satuan_id
                            LEFT JOIN sifat_data sd ON sd.id = parent.sifat_data_id
                            JOIN status_daftar_data status ON status.daftar_data_id = parent.id
                            JOIN dataset ON dataset.daftar_data_id = status.daftar_data_id
                                AND dataset.level_label = status.level_label
                                AND dataset.periode_tahun = status.periode_tahun
                                AND (
                                    CASE 
                                        WHEN dataset.level_label = 'kecamatan' THEN dataset.kec_id
                                        WHEN dataset.level_label = 'kelurahan' THEN dataset.kel_id
                                        ELSE dataset.kab_id
                                    END
                                ) = status.wilayah_id
                            WHERE status.nama = 'approved' AND dataset.nilai IS NOT NULL AND dataset.nilai != '' AND dataset.nilai > 0;


DROP VIEW IF EXISTS view_dataset_status;
create view view_dataset_status AS 
SELECT status.daftar_data_id as id, status.wilayah_id, status.level_label, dataset.nilai, status.nama, status.periode_tahun
FROM status_daftar_data status
JOIN dataset ON dataset.daftar_data_id = status.daftar_data_id
    AND dataset.level_label = status.level_label
    AND dataset.periode_tahun = status.periode_tahun
    AND (
        CASE 
            WHEN dataset.level_label = 'kecamatan' THEN dataset.kec_id
            WHEN dataset.level_label = 'kelurahan' THEN dataset.kel_id
            ELSE dataset.kab_id
        END
    ) = status.wilayah_id
WHERE status.nama = 'approved' AND dataset.nilai IS NOT NULL AND dataset.nilai != '' AND dataset.nilai > 0;