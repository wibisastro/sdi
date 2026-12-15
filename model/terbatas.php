<?php

namespace App\sdi\model;

use DB;

class terbatas extends \Gov2lib\crudHandler
{
    use \Gov2lib\Traits\FilterPanel;
    use \App\sdi\lib\FilterReferensiOptions;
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
        } catch (\Exception $e) {
            $this->dsn = $cookies['opd'];
            $this->dsn_id = $cookies['opd_id'];
        }
        parent::__construct(trim($config->domain->attr['dsn']));
        $this->tbl->table=$this->tbl->dataset;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->instansi=$this->tbl->instansi;
        $this->tbl->tagging_wilayahmember=$this->tbl->tagging_wilayahmember;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->options=$this->tbl->options;
        $this->tbl->status_daftar_data=$this->tbl->status_daftar_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
        $this->tbl->dataset_snapshot=$this->tbl->dataset_snapshot;
        $this->tbl->status_daftar_data=$this->tbl->status_daftar_data;
    }

    function loadTable (): void
    {
        global $self;

        $qOptions = "SELECT child.nama
                    FROM {$this->tbl->options} parent
                    JOIN {$this->tbl->options} child ON child.parent_id = parent.id
                    WHERE parent.nama LIKE '%Tahun%' ORDER BY nama ASC";
        $rOptions = \DB::query($qOptions);

        $column = ['id', 'nama', 'sifat', 'satuan', 'referensi'];
        foreach($rOptions as $key => $value){
            array_push($column, $value['nama']);
        }

        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $GLOBALS['vueData']['is_rekapkab'] = true;
        $GLOBALS['vueData']['is_rekapkec'] = false;
        $GLOBALS['vueData']['is_rekapkel'] = false;
        $GLOBALS['vueData']['columns'] = $column;
        $GLOBALS['vueData']['is_snapshot'] = $profile == 'Walidata Daerah' ? false : true;

        $GLOBALS['vueCreated'] .= 'eventBus.$on("lastLevel", this.switchTable);';
        $GLOBALS['vueMethods'] .= 'switchTable: function(data){
            var parent;
            if(data.data) {
                parent = data.parent;
                data = data.data;
            }

            if(data.hasOwnProperty("level_label") && data.level_label == "kecamatan") {
                this.is_rekapkab = false;
                this.is_rekapkec = true;
                this.is_rekapkel = false;
                eventBus.$emit("refreshDataterbatas_kec",data["id"]);
            }else if(data.hasOwnProperty("level_label") && data.level_label == "kelurahan") {
                this.is_rekapkab = false;
                this.is_rekapkec = false;
                this.is_rekapkel = true;
                eventBus.$emit("refreshDataterbatas_kel",data["id"]);
            } else {
                this.is_rekapkab = true;
                this.is_rekapkec = false;
                this.is_rekapkel = false;
                eventBus.$emit("refreshDataterbatas_kab",data["id"]);
            }
        },
        ';
        $instances = ['terbatas_kab', 'terbatas_kec', 'terbatas_kel'];

        foreach($instances as $instance){
            $GLOBALS['vueData']['searchQuery'.$instance]='';
            $GLOBALS['vueCreated'].='eventBus.$on("searchQuery'.$instance.'", this.setQuery'.$instance.');';
            $GLOBALS['vueMethods'].='setQuery'.$instance.': function(data) {this.searchQuery'.$instance.'=data;},';

            $GLOBALS['vueData']['scrolls'.$instance]=1;
            $GLOBALS['vueCreated'].='eventBus.$on("setScrolls'.$instance.'", this.setScrolls'.$instance.');';
            $GLOBALS['vueMethods'].='setScrolls'.$instance.': function(data) {this.scrolls'.$instance.'=data;},';

            $GLOBALS['vueData']['itemPerPage'.$instance]=40;
            $GLOBALS['vueCreated'].='eventBus.$on("setItemPerPage'.$instance.'", this.setItemPerPage'.$instance.');';
            $GLOBALS['vueMethods'].='setItemPerPage'.$instance.': function(data) {this.itemPerPage'.$instance.'=data},';

        }
    }

    public function getOptionsTahun(){
        global $doc, $self, $config;

        $response = [];
        try {
            $query = "SELECT child.nama
                    FROM {$this->tbl->options} parent
                    JOIN {$this->tbl->options} child ON child.parent_id = parent.id
                    WHERE parent.nama LIKE '%Tahun%'";
            $response = \DB::query($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function browse($vars) {
        global $uri,$config,$self, $scriptID;

        $limit = $this->scroll((int)($vars['scroll'] ?? 1));
        $parentId = $this->setRememberId((int)($vars['id'] ?? 0));
        $activeYear = $self->opt->getActiveYear();
        $role = $self->ses->val['userRole'];
        $dsnId = (int) $this->dsn_id;

        $getColumnTahun = $this->getOptionsTahun();

        $wilayah = $this->getWilayah($parentId);

        $_response = [];
        try {
            $where = "";
            if($dsnId){
                $where = " AND t1.opd_id={$dsnId}";
            }

            $isLimit = "";
            if(($vars['type'] ?? '') != 'all'){
                $isLimit = "LIMIT {$limit}";
            }

            $search = $this->searchField();

            $_query_dataset="SELECT t1.id, t1.kodeindikator, t1.referensi_id, t1.jenis, t1.urusan, t1.nama, t4.sifat,
                            satuan.nama as satuan, t1.cara_hitung
                            FROM {$this->tbl->daftar_data} t1
                            JOIN {$this->tbl->instansi} t2 ON t2.id = t1.opd_id
                            JOIN {$this->tbl->sifat_data} t4 ON t4.id = t1.sifat_data_id
                            LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id
                            WHERE t4.sifat = 'Terbatas' {$where} AND %l {$isLimit}";
            $result = \DB::query($_query_dataset, $search);
            $ids = array_column($result, 'id');

            $dataset = $this->fetchDataset($ids, $wilayah['id'], $wilayah['parent_id'], $wilayah['level_label']);

            $_response = [];
            foreach ($result AS $key=>$val) {
                $id = $val['id'];
                $_response[$key]=$val;

                $val['referensi'] = $this->getReferensi($val);
                $val['wilayah_id'] = $parentId;

                $arrTahun = [];
                foreach($getColumnTahun as $i => $x){
                    $tahun = $x['nama'];

                    $searchDataset = array_filter($dataset[$id] ?? [], function($x) use ($tahun) {
                        return $x['periode_tahun'] == $tahun;
                    });

                    $nilai = null;
                    if($searchDataset){
                        $foundDataset = reset($searchDataset);
                        $nilai = $foundDataset['nilai'];
                    }

                    $arrTahun[$tahun] = $nilai;
                }

                $_response[$key] = $val + $arrTahun;

                unset($_response[$key]['referensi_id']);
            }
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    /** Filter panel M9 (json/terbatas_filter.json); nilai lewat placeholder, field digabung AND. */
    function searchField(){
        return $this->filterWhere('');
    }

    function fetchDataset($ids, $wilayahId, $wilayahParentId, $wilayahLevel) {
        if (empty($ids)) {
            return [];
        }
        if (!in_array($wilayahLevel, ['kelurahan', 'kecamatan', 'kabupaten'], true)) {
            return [];
        }
        $wilayahId = (int) $wilayahId;
        $wilayahParentId = (int) $wilayahParentId;

        $ids = implode(',', array_map('intval', $ids));
        
        $where = "";
        if($wilayahLevel == 'kelurahan'){
            $where = "AND kec_id={$wilayahParentId}";
        }else if($wilayahLevel == 'kecamatan'){
            $where = "AND kec_id={$wilayahId}";
        }else if($wilayahLevel == 'kabupaten'){
            $where = "AND kab_id={$wilayahId}";
        }

        $query = "SELECT * FROM {$this->tbl->dataset} WHERE daftar_data_id IN ({$ids}) AND level_label = '{$wilayahLevel}' {$where}";
    
        $result = \DB::query($query);
        $groupedResult = [];
        foreach ($result as $row) {
            $groupedResult[$row['daftar_data_id']][] = $row;
        }
        return $groupedResult;
    }

    // function browse($vars) {
    //     global $uri,$config,$self, $scriptID;

    //     $limit = $this->scroll((int)($vars['scroll'] ?? 1));
    //     $parentId = $this->setRememberId((int)($vars['id'] ?? 0));
    //     $activeYear = $self->opt->getActiveYear();
    //     $role = $self->ses->val['userRole'];
    //     $dsnId = (int) $this->dsn_id;

    //     $getColumnTahun = $this->getOptionsTahun();

    //     $wilayah = $this->getWilayah($parentId);

    //     $_response = [];
    //     try {
    //         $where = "";
    //         if($dsnId){
    //             $where = " AND t1.opd_id={$dsnId}";
    //         }

    //         $isLimit = "";
    //         if($vars['type'] != 'all'){
    //             $isLimit = "LIMIT {$limit}";
    //         }

    //         $_query_dataset="SELECT t1.id, t1.kodeindikator, t1.referensi_id, t1.jenis, t1.urusan, t1.nama, t4.sifat,
    //                         satuan.nama as satuan, t1.cara_hitung
    //                         FROM {$this->tbl->daftar_data} t1
    //                         JOIN {$this->tbl->instansi} t2 ON t2.id = t1.opd_id
    //                         JOIN {$this->tbl->sifat_data} t4 ON t4.id = t1.sifat_data_id
    //                         LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id
    //                         WHERE t4.sifat = 'Terbatas' {$where} {$isLimit}";
    //         $result = \DB::query($_query_dataset);
    //         $ids = array_column($result, 'id');

    //         $dataset = $this->fetchDataset($ids, $wilayah['id'], $wilayah['parent_id'], $wilayah['level_label']);

    //         $_response = [];
    //         foreach ($result AS $key=>$val) {
    //             $id = $val['id'];
    //             $_response[$key]=$val;

    //             $val['wilayah_id'] = $wilayahId;

    //             $arrTahun = [];
    //             foreach($getColumnTahun as $i => $x){
    //                 $tahun = $x['nama'];

    //                 $searchDataset = array_filter($dataset[$id], function($x) use ($tahun) {
    //                     return $x['periode_tahun'] == $tahun;
    //                 });

    //                 $nilai = null;
    //                 if($searchDataset){
    //                     $foundDataset = reset($searchDataset);
    //                     $nilai = $foundDataset['nilai'];
    //                 }

    //                 $arrTahun[$tahun] = $nilai;
    //             }

    //             $_response[$key] = $val + $arrTahun;

    //             unset($_response[$key]['referensi_id']);
    //         }
    //     } catch (\MeekroDBException $e) {
	// 		$this->exceptionHandler($e->getMessage().":".$uri);
	// 	}
	//     return $_response;
    // }

    // function fetchDataset($ids, $wilayahId, $wilayahParentId, $wilayahLevel) {
    //     $ids = implode(',', array_map('intval', $ids));
        
    //     $where = "";
    //     if($wilayahLevel == 'kelurahan'){
    //         $where = "AND kec_id={$wilayahParentId}";
    //     }else if($wilayahLevel == 'kecamatan'){
    //         $where = "AND kec_id={$wilayahId}";
    //     }else if($wilayahLevel == 'kabupaten'){
    //         $where = "AND kab_id={$wilayahId}";
    //     }

    //     $query = "SELECT * FROM {$this->tbl->dataset} WHERE daftar_data_id IN ({$ids}) AND level_label = '{$wilayahLevel}' {$where}";
    
    //     $result = \DB::query($query);
    //     $groupedResult = [];
    //     foreach ($result as $row) {
    //         $groupedResult[$row['daftar_data_id']][] = $row;
    //     }
    //     return $groupedResult;
    // }

    function getReferensi ($vars)
    {
        global $uri, $self;

        // referensi_id boleh NULL/kosong: explode(null) di PHP 8 mencetak notice Deprecated
        // ke body sehingga respons /table bukan JSON valid (#11235).
        $referensiId = array_filter(array_map('trim', explode(",", (string) ($vars['referensi_id'] ?? ''))), 'strlen');

        $arrList = [];
        foreach($referensiId as $key => $value){
            $getReferensiById = $this->getReferensiById($value);
            if (!empty($getReferensiById['nama'])) {
                $arrList[] = $getReferensiById['nama'];
            }
        }

        $referensi = implode(",", $arrList);

        return $referensi;
    }

    function getReferensiById($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_referensi} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getCounts ()
    {
        global $self, $scriptID;

        $dsnId = (int) $this->dsn_id;
        $result = [];

        try {
            $where = "";
            if($dsnId){
                $where = " AND t1.opd_id={$dsnId}";
            }

            $_query="SELECT COUNT(t1.id) as totalRecord
                    FROM {$this->tbl->daftar_data} t1
                    JOIN {$this->tbl->sifat_data} t2 ON t2.id = t1.sifat_data_id
                    WHERE t2.sifat = 'Terbatas' {$where}";
            $result = \DB::queryFirstRow($_query);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.jadwal_rilis, parent.periode, parent.referensi_id, opd.nama as opd,
                        parent.type, parent.formula, parent.cara_hitung, satuan.rekap,
                        parent.deskripsi, parent.kata_kunci, parent.lisensi, parent.kontak_nama, parent.kontak_email, parent.tanggal_terbit,
                        CASE parent.tingkat_produsen WHEN 'kecamatan' THEN 'Kecamatan — tiap kecamatan mengisi nilainya' ELSE 'Kabupaten — pengampu mengisi per desa, direkap' END AS tingkat_produsen,
                        parent.jenis, parent.urusan, kd.sifat, member.fullname as member,
                        pertumbuhan.nama as pertumbuhan,
                        parent.created_at as tanggal_buat
                        FROM {$this->tbl->daftar_data} parent
                        JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->instansi} opd ON opd.id = parent.opd_id
                        LEFT JOIN {$this->tbl->member} member ON member.account_id = parent.created_by
                        LEFT JOIN {$this->tbl->daftar_data} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
                        LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                        WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getWilayahById($id)
    {
        global $doc;

        $_response = null;
        try {
            $query = "SELECT * FROM {$this->tbl->wilayah} WHERE id=%i";
            $_response = \DB::queryFirstRow($query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getTaggingWilayah() {
        global $self;

        $accountId = $self->ses->val['account_id'];

        $response = null;
        $query = "SELECT * FROM {$this->tbl->tagging_wilayahmember} WHERE account_id=%i";
        try {
            $response = \DB::queryFirstRow($query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getWilayah($wilayahId)
    {
        global $doc;

        $_response = null;
        $query = "SELECT id, parent_id, level_label, nama FROM {$this->tbl->wilayah} WHERE id=%i";

        try {
            $_response = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function snapshotDataset($levelLabel){
        global $self;

        $response = [];
        try {
            $dsnId = (int) $this->dsn_id;

            $where = "";
            if($dsnId){
                $where = "AND parent.opd_id = {$dsnId}";
            }

            $qOptions = "SELECT child.nama
                        FROM {$this->tbl->options} parent
                        JOIN {$this->tbl->options} child ON child.parent_id = parent.id
                        WHERE parent.nama LIKE '%Tahun%'";
            $rOptions = \DB::query($qOptions);

            $q = "SELECT parent.id, dataset.nilai, dataset.periode_tahun as tahun,
                dataset.kab_id, dataset.kec_id, dataset.kel_id, dataset.level_label
                FROM {$this->tbl->daftar_data} parent
                JOIN {$this->tbl->table} dataset ON
                    dataset.daftar_data_id = parent.id AND
                    dataset.level_label = %s
                WHERE dataset.nilai IS NOT NULL {$where}";
            $rData = \DB::query($q, $levelLabel);

            foreach($rData as $value){

                $listTahun = [];
                foreach($rOptions as $x){
                    $tahun = $x['nama'];

                    $nilai = null;
                    if($value['tahun'] == $tahun){
                         $nilai = $value['nilai'];
                    }

                    $listTahun[$tahun] = $nilai;
                }
                $jsonTahun = json_encode($listTahun);

                $data = [
                    'daftar_data_id' => $value['id'],
                    'level_label' => $levelLabel,
                    'tahun' => $jsonTahun,
                    'created_by' => $self->ses->val['account_id']
                ];

                if($value['level_label'] == 'kelurahan'){
                    $wilayahId = $value['kel_id'];
                    $data['wilayah_id'] = $wilayahId;
                }else if($value['level_label'] == 'kecamatan'){
                    $wilayahId = $value['kec_id'];
                    $data['wilayah_id'] = $wilayahId;
                }else{
                    $wilayahId = $value['kab_id'];
                    $data['wilayah_id'] = $wilayahId;
                }

                $qExists = "SELECT id FROM {$this->tbl->dataset_snapshot}
                            WHERE daftar_data_id=%i AND level_label=%s AND wilayah_id = %i";
                $exists = \DB::queryFirstRow($qExists, $value['id'], $levelLabel, $wilayahId);

                if ($exists['id']) {
                    \DB::update($this->tbl->dataset_snapshot, $data, 'id=%i', $exists['id']);
                } else {
                    \DB::insert($this->tbl->dataset_snapshot, $data);
                }
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => "Snapshot {$levelLabel} Selesai !"
            ];
        } catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

        return $response;
    }
}