<?php

namespace App\sdi\model;

use DB;

class importxls extends \Gov2lib\crudHandler
{
    function __construct ()
    {
        global $config, $doc;
        $this->templateDir=__DIR__."/../view";
        $path=explode("\\",__CLASS__);
        $this->className=$path[sizeof($path)-1];
        $this->controller=__DIR__."/../".$this->className.".php";
        try {
            $cookies = $doc->envRead($_COOKIE['Gov2Session']);
            $this->dsn = $cookies['opd'];
            $this->dsn_id = $cookies['opd_id'];
            if (!$this->dsn) {
                $this->dsn      = $config->domain->attr['dsn'];
                $this->dsn_id   = $config->domain->attr['id'];
            }
        } catch (\Exception $e) {
            $this->dsn      = $config->domain->attr['dsn'];
            $this->dsn_id   = $config->domain->attr['id'];
        }
        parent::__construct(trim($config->domain->attr['dsn']));
        $this->tbl->puskesmas = $this->tbl->puskesmas;
        $this->tbl->desa = $this->tbl->desa;
        $this->tbl->stunting = $this->tbl->stunting;
        $this->tbl->daftar_data = $this->tbl->daftar_data;
        $this->tbl->ref_satuan = $this->tbl->ref_satuan;
        $this->tbl->ref_urusan = $this->tbl->ref_urusan;
        $this->tbl->standar_data = $this->tbl->standar_data;
        $this->tbl->ref_referensi = $this->tbl->ref_referensi;
        $this->tbl->kementerian=$this->tbl->kementerian;
        $this->tbl->klasifikasi_data=$this->tbl->klasifikasi_data;
    }

    function importDataPuskesmas ($list) : void
    {
        try {
            foreach ($list AS $key => $row) {
                $data = [
                    'name' => $row[0],
                    'ditimbang' => $row[1],
                    'diukur_tb' => $row[2],
                    'diukur_tb_bb' => $row[3],
                    'stunting' => $row[4],
                    'wasting' => $row[5],
                    'underweight' => $row[6],
                    'stunting_percent' => $row[7],
                    'wasting_percent' => $row[8],
                    'underweight_percent' => $row[9]
                ];

                $exists = \DB::queryFirstRow("SELECT name FROM {$this->tbl->puskesmas} WHERE name=%s", $row[0]);
                if ($exists) {
                    \DB::update($this->tbl->puskesmas, $data, 'name=%s', $row[0]);
                } else {
                    \DB::insert($this->tbl->puskesmas, $data);
                }
            }

        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }

    function importDataDesa ($list) : void
    {
        try {
            foreach ($list AS $key => $row) {
                $data = [
                    'name' => $row[0],
                    'desa' => $row[1],
                    'sangat_kurang' => round($row[2], 3),
                    'kurang' => round($row[3], 3),
                    'bb_normal' => round($row[4], 3),
                    'risiko_rendah' => round($row[5], 3),
                    'sangat_pendek' => round($row[6], 3),
                    'pendek' => round($row[7], 3),
                    'normal' => round($row[8], 3),
                    'tinggi' => round($row[9], 3),
                    'gizi_buruk' => round($row[10], 3),
                    'gizi_kurang' => round($row[11], 3),
                    'gizi_normal' => round($row[12], 3),
                    'risiko_gizi_lebih' => round($row[13], 3),
                    'gizi_lebih' => round($row[14], 3),
                    'obesitas' => round($row[15], 3),
                    'jumlah_balita_diukur_bb' => round($row[16], 3),
                    'balita_sangat_pendek' => round($row[17], 3),
                    'balita_pendek' => round($row[18], 3),
                    'jumlah_stunting' => round($row[19], 3),
                    'stunting_percent' => round($row[20], 3),
                    'jumlah_balita_diukur_tb_pb' => round($row[21], 3),
                    'wasting' => round($row[22], 3),
                    'wasting_percent' => round($row[23], 3),
                    'ditimbang' => round($row[24], 3),
                    'underweght' => round($row[25], 3),
                    'underweght_percent' => round($row[26], 3)
                ];

                \DB::insert($this->tbl->desa, $data);
            }

        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }

    function importDataStunting ($list) : void
    {
        try {
            foreach ($list AS $key => $row) {
                $data = [
                    'nik' => $row[0],
                    'name' => $row[1],
                    'jk' => $row[2],
                    'tgl_lahir' => $row[3],
                    'bb_lahir' => $row[4],
                    'tb_lahir' => $row[5],
                    'nama_ortu' => $row[6],
                    'prov' => $row[7],
                    'kota' => $row[8],
                    'kec' => $row[9],
                    'puskesmas' => $row[10],
                    'desa' => $row[11],
                    'posyandu' => $row[12],
                    'rt' => $row[13],
                    'rw' => $row[14],
                    'alamat' => $row[15],
                    'usia_saat_ukur' => $row[16],
                    'tanggal_pengukuran' => $row[17],
                    'berat' => $row[18],
                    'tinggi' => $row[19],
                    'bb_u' => $row[20],
                    'tb_u' => $row[21],
                    'bb_tb' => $row[22],
                    'naik_bb' => $row[23]
                ];
                // print_r($data);
                // exit;
                $exists = \DB::queryFirstRow("SELECT nik FROM {$this->tbl->stunting} WHERE nik=%s", $row[0]);
                if ($exists) {
                    \DB::update($this->tbl->stunting, $data, 'nik=%s', $row[0]);
                } else {
                    \DB::insert($this->tbl->stunting, $data);
                }
            }

        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }

    function importDataStatistik ($list) : void
    {
        $listExist = [];
        try {
            foreach ($list AS $key => $row) {
                $idDdp = $row['id_ddp'] ?? null;
                $kodeIndikator = $row['kode_indikator'] ?? null;
                $indikator = $row['indikator'] ?? null;
                $nama = $row['nama_data'] ?? null;
                $indikatorVariable = $row['indikator_variabel'] ?? null;

                $opd = $row['hasil_pembahasan_penetapan_instansi_produsen_data'] ?? null;
                $definisi = $row['definisi'] ?? null;
                $satuan = $row['satuan'] ?? null;
                $referensi = $row['sumber_referensi'] ?? null;
                $klasifikasi = $row['klasifikasi_data_sesuai_resiko'] ?? null;

                $qExistsData = "SELECT COUNT(*) AS total FROM {$this->tbl->daftar_data} WHERE nama LIKE %s";
                $existsData = \DB::queryFirstRow($qExistsData,'%' . $nama . '%');
                if(($existsData && $existsData['total'] > 0) || ($referensi && stripos($referensi, 'becik') !== false)){
                    continue;
                }

                $satuanId = null;
                if($satuan){
                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_satuan} WHERE nama=%s", $satuan);
                    if ($exists) {
                        $satuanId = $exists['id'];
                    } else {
                        $dataSatuan = [
                            'nama' => $satuan,
                            'rekap' => 'akumulasi'
                        ];

                        \DB::insert($this->tbl->ref_satuan, $dataSatuan);
                        $satuanId = \DB::insertId();
                    }
                }

                $referensiIds = [];
                if($referensi){
                    $arrReferensi = array_unique(
                        array_filter(
                            array_map('trim', explode(';', $referensi))
                        )
                    );

                    foreach($arrReferensi as $x){
                        $ref = $x;

                        if($ref){
                            $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_referensi} WHERE nama=%s", $ref);
                            if ($exists) {
                                $referensiId = $exists['id'];
                            } else {
                                \DB::insert($this->tbl->ref_referensi, ['nama' => $ref]);
                                $referensiId = \DB::insertId();
                            }

                            if($referensiId){
                                array_push($referensiIds, $referensiId);
                            }
                        }
                    }
                }

                $opdId = null;
                if($opd){
                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->kementerian} WHERE nama=%s", $opd);
                    if ($exists) {
                        $opdId = $exists['id'];
                    } else {
                        $dataOpd = [
                            'parent_id' => 35,
                            'eselon1_id' => 1,
                            'kode' => '007',
                            'nama' => $opd,
                            'tahun' => 2026
                        ];
                        
                        \DB::insert($this->tbl->kementerian, $dataOpd);
                        $opdId = \DB::insertId();
                    }
                }

                $klasifikasiId = null;
                if($klasifikasi){
                    $map = [
                        'Tertutup' => 3,
                        'Terbatas' => 4,
                        'Terbuka'  => 5,
                    ];

                    $klasifikasiId = $map[$klasifikasi] ?? null;
                }

                $data = [
                    'id_ddp' => $idDdp,
                    'satuan_id' => $satuanId,
                    'opd_id' => $opdId,
                    'sifat_data_id' => $klasifikasiId,
                    'referensi_id' => implode(',', $referensiIds),
                    'kodeindikator' => $kodeIndikator,
                    'nama' => $nama,
                    'indikator' => $indikator,
                    'indikator_variabel' => $indikatorVariable,
                    'cara_hitung' => null,
                    'jenis' => 'Statistik',
                    'type' => 'angka',
                    'periode' => 'tahunan',
                    'created_by' => 2,
                    'sumber_data' => 'RENCANA DAFTAR DATA SETELAH PRA FORUM Sheet Kesepakatan Statistik'
                ];

                \DB::insert($this->tbl->daftar_data, $data);
                $dataId = \DB::insertId();

                if($definisi){
                    $paramStandarData = [
                        'daftar_data_id' => $dataId,
                        'kode' => $kodeIndikator,
                        'definisi' => $definisi
                    ];
    
                    $qExistsData ="SELECT * FROM {$this->tbl->standar_data} WHERE daftar_data_id=%i";
                    $existsData = \DB::queryFirstRow($qExistsData, $dataId);
                    if(!$existsData) {
                        \DB::insert($this->tbl->standar_data, $paramStandarData);
                    }
                }
            }

        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }

    function importDataSpasial ($list) : void
    {
        $headerRow = array_values($list[0]);
        try {
            $result = [];
            foreach ($list as $i => $row) {
                if ($i === 0) continue; // skip header

                $rowValues = array_values($row);
                $result[] = array_combine($headerRow, $rowValues);
            }

            foreach ($result AS $key => $row) {
                $idDdp = $row['ID DDP'] ?? null;
                // $kodeIndikator = $row['Kode Indikator'] ?? null;
                // $indikator = $row['Indikator'] ?? null;
                $nama = $row['Nama Data'] ?? null;
                // $indikatorVariable = $row['indikator_variabel'] ?? null;

                $opd = $row['Hasil Pembahasan Penetapan Instansi Produsen Data'] ?? null;
                $definisi = $row['definisi operasional'] ?? null;
                $satuan = $row['satuan'] ?? null;
                $referensi = $row['Sumber Referensi'] ?? null;
                $klasifikasi = $row['Klasifikasi'] ?? null;

                $qExistsData = "SELECT COUNT(*) AS total FROM {$this->tbl->daftar_data} WHERE nama LIKE %s";
                $existsData = \DB::queryFirstRow($qExistsData,'%' . $nama . '%');
                if(($existsData && $existsData['total'] > 0) || ($referensi && stripos($referensi, 'becik') !== false)){
                    continue;
                }

                $satuanId = null;
                if($satuan){
                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_satuan} WHERE nama=%s", $satuan);
                    if ($exists) {
                        $satuanId = $exists['id'];
                    } else {
                        $dataSatuan = [
                            'nama' => $satuan,
                            'rekap' => 'akumulasi'
                        ];

                        \DB::insert($this->tbl->ref_satuan, $dataSatuan);
                        $satuanId = \DB::insertId();
                    }
                }

                $referensiIds = [];
                if($referensi){
                    $arrReferensi = array_unique(
                        array_filter(
                            array_map('trim', explode(';', $referensi))
                        )
                    );

                    foreach($arrReferensi as $x){
                        $ref = $x;

                        if($ref){
                            $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_referensi} WHERE nama=%s", $ref);
                            if ($exists) {
                                $referensiId = $exists['id'];
                            } else {
                                \DB::insert($this->tbl->ref_referensi, ['nama' => $ref]);
                                $referensiId = \DB::insertId();
                            }

                            if($referensiId){
                                array_push($referensiIds, $referensiId);
                            }
                        }
                    }
                }

                $opdId = null;
                if($opd){
                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->kementerian} WHERE nama=%s", $opd);
                    if ($exists) {
                        $opdId = $exists['id'];
                    } else {
                        $dataOpd = [
                            'parent_id' => 35,
                            'eselon1_id' => 1,
                            'kode' => '007',
                            'nama' => $opd,
                            'tahun' => 2026
                        ];
                        
                        \DB::insert($this->tbl->kementerian, $dataOpd);
                        $opdId = \DB::insertId();
                    }
                }

                $klasifikasiId = null;
                if($klasifikasi){
                    $map = [
                        'Tertutup' => 3,
                        'Terbatas' => 4,
                        'Terbuka'  => 5,
                    ];

                    $klasifikasiId = $map[$klasifikasi] ?? null;
                }

                $data = [
                    'id_ddp' => $idDdp,
                    'satuan_id' => $satuanId,
                    'opd_id' => $opdId,
                    'sifat_data_id' => $klasifikasiId,
                    'referensi_id' => implode(',', $referensiIds),
                    // 'kodeindikator' => $kodeIndikator,
                    'nama' => $nama,
                    // 'indikator' => $indikator,
                    // 'indikator_variabel' => $indikatorVariable,
                    'cara_hitung' => null,
                    'jenis' => 'Spasial',
                    'type' => 'angka',
                    'periode' => 'tahunan',
                    'created_by' => 2,
                    'sumber_data' => 'RENCANA DAFTAR DATA SETELAH PRA FORUM Sheet Kesepakatan Geospasial'
                ];

                \DB::insert($this->tbl->daftar_data, $data);
                $dataId = \DB::insertId();

                if($definisi){
                    $paramStandarData = [
                        'daftar_data_id' => $dataId,
                        // 'kode' => $kodeIndikator,
                        'definisi' => $definisi
                    ];
    
                    $qExistsData ="SELECT * FROM {$this->tbl->standar_data} WHERE daftar_data_id=%i";
                    $existsData = \DB::queryFirstRow($qExistsData, $dataId);
                    if(!$existsData) {
                        \DB::insert($this->tbl->standar_data, $paramStandarData);
                    }
                }
            }

        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }
}