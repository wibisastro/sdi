<?php

namespace App\sdi\model;

use DB;
use App\sdi\model\index;

class walidata extends \Gov2lib\crudHandler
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
        } catch (\Exception $e) {
            $this->dsn = $cookies['opd'];
            $this->dsn_id = $cookies['opd_id'];
        }
        parent::__construct(trim($config->domain->attr['dsn']));

        $this->tbl->table=$this->tbl->daftar_data;
        $this->tbl->kementerian=$this->tbl->kementerian;
        $this->tbl->telaah=$this->tbl->telaah_daftar_data;
        $this->tbl->tagging_opdmember=$this->tbl->tagging_opdmember;
        $this->tbl->dataset=$this->tbl->dataset;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->status_daftar_data=$this->tbl->status_daftar_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->ref_urusan=$this->tbl->ref_urusan;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
        $this->tbl->standar_data=$this->tbl->standar_data;
    }

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50,100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $permission = index::getPermissionCrud();
        $GLOBALS['vueData']['approval'] = $permission['approval'];
        $GLOBALS['vueData']['is_rekapkab'] = true;
        $GLOBALS['vueData']['is_rekapkec'] = false;
        $GLOBALS['vueData']['is_rekapkel'] = false;

        $GLOBALS['vueCreated'] .= 'eventBus.$on("lastLevel", this.switchTable);';
        $GLOBALS['vueMethods'] .= 'switchTable: function(data){
            var parent;
            if(data.data) {
                parent = data.parent;
                data = data.data;
            }

            this.wilayah_data = data;
            this.id = data["id"];

            if(data.hasOwnProperty("level_label") && data.level_label == "kecamatan") {
                this.is_rekapkab = false;
                this.is_rekapkec = true;
                this.is_rekapkel = false;
                this.is_webgrid = false;
                eventBus.$emit("refreshDatawalidata_kec",data["id"]);
            }else if(data.hasOwnProperty("level_label") && data.level_label == "kelurahan") {
                this.is_rekapkab = false;
                this.is_rekapkec = false;
                this.is_rekapkel = true;
                this.is_webgrid = false;
                eventBus.$emit("refreshDatawalidata_kel",data["id"]);
            } else {
                this.is_rekapkab = true;
                this.is_rekapkec = false;
                this.is_rekapkel = false;
                this.is_webgrid = false;
                eventBus.$emit("refreshDatawalidata_kab",data["id"]);
            }
        },
        ';
        $instances = ['walidata_kab', 'walidata_kec', 'walidata_kel'];

        foreach($instances as $instance){
            $GLOBALS['vueData']['searchQuery'.$instance]='';
            $GLOBALS['vueCreated'].='eventBus.$on("searchQuery'.$instance.'", this.setQuery'.$instance.');';
            $GLOBALS['vueMethods'].='setQuery'.$instance.': function(data) {this.searchQuery'.$instance.'=data;},';

            $GLOBALS['vueData']['scrolls'.$instance]=1;
            $GLOBALS['vueCreated'].='eventBus.$on("setScrolls'.$instance.'", this.setScrolls'.$instance.');';
            $GLOBALS['vueMethods'].='setScrolls'.$instance.': function(data) {this.scrolls'.$instance.'=data;},';

            $GLOBALS['vueData']['itemPerPage'.$instance]=50;
            $GLOBALS['vueCreated'].='eventBus.$on("setItemPerPage'.$instance.'", this.setItemPerPage'.$instance.');';
            $GLOBALS['vueMethods'].='setItemPerPage'.$instance.': function(data) {this.itemPerPage'.$instance.'=data},';

        }
    }

    function browse($vars) {
        global $uri,$config,$self, $scriptID;

        $limit = $this->scroll((int)($vars['scroll'] ?? 1));
        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;
        $activeYear = $this->opt->getActiveYear();

        $wilayahId = $this->setRememberId((int)($vars['id'] ?? 0));
        $wilayah = $this->getWilayah($wilayahId);
        $wilayahLevel = $wilayah['level_label'];

        $_response = [];
        try {
            $where = $dsnId ? " AND t1.opd_id={$dsnId}" : "";

            $dataTagging = $self->ses->val['data_tagging_opd'];
            if($self->ses->val['is_tagging_opd'] && $dataTagging['portal'] != 'bps'){
                $penelaahId = $dsnId;
                $penelaah = "Walidata Pendukung";
                $penelaahNama = $dsn;
            }else if($dataTagging['portal'] == 'bps'){
                $penelaahId = 42;
                $penelaah = 'Pembina Data';
                $penelaahNama = 'bps';
            }else{
                $penelaahId = 14;
                $penelaah = 'Walidata Daerah';
                $penelaahNama = 'diskominfo';
            }

            if($wilayahLevel == 'kecamatan'){
                $whereDataset = " AND dataset.kec_id = {$wilayahId}";
            }else if($wilayahLevel == 'kelurahan'){
                $whereDataset = " AND dataset.kel_id = {$wilayahId}";
            }else{
                $whereDataset = " AND dataset.kab_id = {$wilayahId}";
            }

            $_query_dataset="SELECT t1.id, t1.opd_id, t1.nama, satuan.nama as satuan, t2.nama as opd, t2.portal,
                            IF(status.nama, status.nama, 'pending') as status,
                            IF(dataset.nilai, dataset.nilai, 'kosong') as nilai
                            FROM {$this->tbl->daftar_data} t1
                            LEFT JOIN {$this->tbl->kementerian} t2 ON t2.id = t1.opd_id
                            LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id
                            LEFT JOIN {$this->tbl->dataset} dataset
                                ON dataset.daftar_data_id = t1.id
                                AND dataset.periode_tahun = '{$activeYear}'
                                AND dataset.level_label = '{$wilayahLevel}'
                                {$whereDataset}
                            LEFT JOIN {$this->tbl->status_daftar_data} status
                                ON status.daftar_data_id = t1.id
                                    AND status.opd_id = t1.opd_id
                                    AND status.wilayah_id = '{$wilayahId}'
                                    AND status.level_label = '{$wilayahLevel}'
                                    AND status.periode_tahun = '{$activeYear}'
                            WHERE t1.jenis != 'Spasial' {$where} LIMIT {$limit}";
            $_dataset = \DB::query($_query_dataset);

            $ids = array_column($_dataset, 'id');
            $opdIds = array_column($_dataset, 'opd_id');
            $telaahData = $this->fetchTelaahData($ids, $opdIds, $wilayahId, $wilayahLevel, $activeYear);

            foreach ($_dataset AS $key=>$val) {
                $_response[$key]=$val;

                $_response[$key]['wilayah_id'] = $wilayahId;
                $_response[$key]['wilayah_parent_id'] = $wilayah['parent_id'];
                $_response[$key]['wilayah_level'] = $wilayahLevel;
                $_response[$key]['wilayah_nama'] = $wilayah['nama'];

                $_response[$key]['penelaah_id'] = $penelaahId;
                $_response[$key]['penelaah'] = $penelaah;
                $_response[$key]['penelaah_nama'] = $penelaahNama;

                $_response[$key]['detail_telaah'] = $telaahData[$val['id']] ?? [];
            }
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function fetchTelaahData($ids, $opdIds, $wilayahId, $wilayahLevel, $activeYear) {
        $ids = implode(',', array_map('intval', $ids));
        $opdIds = implode(',', array_map('intval', $opdIds));
    
        $query = "SELECT telaah.transaction_id AS id, kl.nama AS opd, telaah.walidata AS label, telaah.review 
                  FROM {$this->tbl->telaah} telaah
                  JOIN {$this->tbl->kementerian} kl ON kl.id = telaah.penelaah_id
                  WHERE telaah.status = 'active'
                    AND telaah.transaction_id IN ({$ids})
                    AND telaah.opd_id IN ({$opdIds})
                    AND telaah.wilayah_id = '{$wilayahId}'
                    AND telaah.level_label = '{$wilayahLevel}'
                    AND telaah.periode_tahun = '{$activeYear}'";
    
        $result = \DB::query($query);
        $groupedResult = [];
        foreach ($result as $row) {
            $groupedResult[$row['id']][] = $row;
        }
        return $groupedResult;
    }

    function getApproval($id, $wilayahId, $wilayahLevel){
        global $doc, $self;

        $_response = [];
        try {
            $activeYear = $this->opt->getActiveYear();

            $dataTagging = $self->ses->val['data_tagging_opd'];
            if($self->ses->val['is_tagging_opd'] && $dataTagging['portal'] != 'bps'){
                $klId = (int) $this->dsn_id;
                $penelaah = "Walidata Pendukung";
            }else if($dataTagging['portal'] == 'bps'){
                $klId = 42;
                $penelaah = 'Pembina Data';
            }else{
                $klId = 14;
                $penelaah = 'Walidata Daerah';
            }

            $whereApproval = " AND p.walidata='Walidata Pendukung'";
            if($dataTagging['portal'] == 'bps'){
                $whereApproval .= " AND p.penelaah_id != 14";
            }

            $_query ="SELECT parent.id, parent.nama, approval.review as approval, p.walidata as pendukung
                    FROM {$this->tbl->table} parent
                    LEFT JOIN {$this->tbl->telaah} approval
                        ON approval.transaction_id = parent.id
                            AND approval.opd_id = parent.opd_id
                            AND approval.status = 'active'
                            AND approval.wilayah_id = '{$wilayahId}'
                            AND approval.level_label = '{$wilayahLevel}'
                            AND approval.periode_tahun = '{$activeYear}'
                            AND approval.penelaah_id = {$klId}
                            AND approval.walidata='{$penelaah}'
                    LEFT JOIN {$this->tbl->telaah} p
                        ON p.transaction_id = parent.id
                            AND p.opd_id = parent.opd_id
                            AND p.wilayah_id = '{$wilayahId}'
                            AND p.level_label = '{$wilayahLevel}'
                            AND p.periode_tahun = '{$activeYear}'
                            {$whereApproval}
                            AND p.status = 'active'
                    WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    // function getColumnTelaah ($param, $wilayahId, $wilayahLevel)
    // {
    //     global $uri, $self;

    //     $activeYear = $this->opt->getActiveYear();

    //     $result = [];
    //     try {
    //         $id = $param['id'];
    //         $opdId = $param['opd_id'];

    //         $q = "SELECT telaah.transaction_id as id, kl.nama AS opd, telaah.walidata as label, telaah.review 
    //             FROM {$this->tbl->telaah} telaah
    //             JOIN {$this->tbl->kementerian} kl ON kl.id = telaah.penelaah_id
    //             WHERE telaah.status='active'
    //                 AND telaah.transaction_id='{$id}'
    //                 AND telaah.opd_id='{$opdId}'
    //                 AND telaah.wilayah_id='{$wilayahId}'
    //                 AND telaah.level_label='{$wilayahLevel}'
    //                 AND telaah.periode_tahun = '{$activeYear}'";
    //         $result = \DB::query($q);
    //     } catch (\MeekroDBException $e) {
    //         $this->exceptionHandler($e->getMessage().':'.$uri);
    //     }

    //     return $result;
    // }

    function getCounts ()
    {
        global $self, $scriptID;

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;
        $activeYear = $this->opt->getActiveYear();
        $qResult = [];

        try {
            $where = "";
            if($self->ses->val['is_tagging_opd'] && $dsn == 'bps'){

            }else{
                if($dsnId){
                    $where = "AND t1.opd_id={$dsnId}";
                }
            }

            $_query="SELECT t1.id
                    FROM {$this->tbl->table} t1
                    WHERE t1.jenis != 'Spasial' {$where}
                    GROUP BY t1.id";
            $qResult = \DB::query($_query);

            $arrTotal = [];
            foreach($qResult as $key => $value){
                $arrTotal[$key] = $value['id'];
            }
            $result['totalRecord'] = count($arrTotal);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.id, parent.kodeindikator as kode_indikator, parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.jenis, urusan.nama as urusan, satuan.rekap,
                        kd.sifat, member.fullname as member,
                        pertumbuhan.nama as pertumbuhan, sd.definisi,
                        parent.created_at as tanggal_buat
                        FROM {$this->tbl->table} parent
                        JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->member} member ON member.account_id = parent.created_by
                        LEFT JOIN {$this->tbl->table} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
                        LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = parent.urusan_id
                        LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                        LEFT JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                        WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTaggingOpd(){
        global $doc, $self;

        $accountId = $self->ses->val['account_id'];

        try {
            $_query ="SELECT * FROM {$this->tbl->tagging_opdmember} WHERE account_id=%i AND opd_id=%i";
            $_response = \DB::queryFirstRow($_query, $accountId, $this->dsn_id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getKlByBame($name){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->kementerian} WHERE portal=%s";
            $_response = \DB::queryFirstRow($_query, $name);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getOpd($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->kementerian} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTotalWilayahParent($wilayahId, $levelLabel)
    {
        global $doc;

        $_response = null;
        $query = "SELECT count(id) as total FROM {$this->tbl->wilayah} WHERE parent_id=%i AND level_label=%s";

        try {
            $_response = \DB::queryFirstRow($query, $wilayahId, $levelLabel);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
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

    function getDaftarData($id)
    {
        global $doc;

        $_response = null;
        $query = "SELECT id, opd_id, nama FROM {$this->tbl->table} WHERE id=%i";

        try {
            $_response = \DB::queryFirstRow($query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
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

    function getWilayahByParent($id, $level='kelurahan')
    {
        global $doc, $config;

        $_response = [];

        try {
            $query = "SELECT * FROM {$this->tbl->wilayah} WHERE parent_id=%i AND level_label=%s";
            $_response = \DB::query($query, $id, $level);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getListKecamatan(){
        global $doc, $config;

        $kabId = trim($config->domain->attr['id']);
        $_response = [];
        try {
            $query = "SELECT id, parent_id, nama, level_label FROM {$this->tbl->wilayah} WHERE parent_id=%i AND level_label=%s";
            $_response = \DB::query($query, $kabId, 'kecamatan');
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getAllWilayah(){
        global $doc, $config;

        $kabId = trim($config->domain->attr['id']);
        $_response = [];
        try {
            $query = "SELECT id, parent_id, level_label, nama FROM {$this->tbl->wilayah} WHERE kabupaten_id=%i";
            $_response = \DB::query($query, $kabId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function deleteStatusAll($id, $wilayahId=null){
        global $doc, $self;

        $activeYear = $this->opt->getActiveYear();
        
        $res = [];
        try {
            $where = "";
            if($wilayahId){
                $where = " AND (wilayah_id='{$wilayahId}' OR wilayah_parent_id='{$wilayahId}')"; // kurung wajib: tanpa itu OR lepas dari semua syarat lain → full scan + sentuh dataset lain (#11191)
            }

            \DB::delete($this->tbl->status_daftar_data, "daftar_data_id='{$id}' AND periode_tahun='{$activeYear}' {$where}");
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $res = array('error' => $doc->response('danger', 'infoSnackbar'));
        }
        return $res;
    }

    function saveStatusBatch($dataBatch){
        $insertedIds = [];
        try {
            \DB::insert($this->tbl->status_daftar_data, $dataBatch);

            $insertedIds = \DB::insertIdList();
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }

        return $insertedIds;
    }
    
    function saveApprovalBatch($dataBatch){
        $insertedIds = [];
        try {
            \DB::insert($this->tbl->telaah, $dataBatch);

            $insertedIds = \DB::insertIdList();
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }

        return $insertedIds;
    }

    function arciveAllApproval ($item, $wilayahId=null)
    {
        global $uri, $self;

        $activeYear = $this->opt->getActiveYear();
        $id = $item['id'];
        $penelaahId = $item['penelaah_id'];
        $penelaah = $item['penelaah'];

        $result = 1;
        try {
            $where = "";
            if($wilayahId){
                $where = " AND (wilayah_id='{$wilayahId}' OR wilayah_parent_id='{$wilayahId}')"; // kurung wajib: tanpa itu OR lepas dari semua syarat lain → full scan + sentuh dataset lain (#11191)
            }

            \DB::update($this->tbl->telaah, array('status'=>'archived'),
            "transaction_id=%i AND penelaah_id=%i AND status=%s AND periode_tahun=%i AND walidata=%s {$where}", $id, $penelaahId, 'active', $activeYear, $penelaah);
        } catch (\MeekroDBException $DBException) {
            $result = $DBException->getMessage();
        }
        return $result;
    }

    function save_approval ($data)
    {
        $insert_id = 0;
        try {
            \DB::insert($this->tbl->telaah, $data);
            $insert_id = \DB::insertId();
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $insert_id;
    }

    function archive_old_approval ($id, $row)
    {
        global $uri, $self;

        $activeYear = $this->opt->getActiveYear();

        $affected_rows = 0;
        try {
            \DB::update($this->tbl->telaah, array('status'=>'archived'),
                "id!=%i AND transaction_id=%i AND opd_id=%i AND penelaah_id=%i AND wilayah_id=%i AND level_label=%s AND status=%s AND walidata=%s AND periode_tahun=%i",
                $id,
                $row['transaction_id'],
                $row['opd_id'],
                $row['penelaah_id'],
                $row['wilayah_id'],
                $row['level_label'],
                'active',
                $row['walidata'],
                $activeYear);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage() . " : ". $uri);
        }
        return $affected_rows;
    }

    function get_approval_history ($id, $wilayah) {
        global $uri;

        $daftarData = $this->getDaftarData($id);
        $activeYear = $this->opt->getActiveYear();

        $results = array(
            'fields' => ['timestamp', 'penelaah', 'member', 'review', 'note'],
            'data' => []
        );

        $query = "SELECT telaah.created_at as timestamp, kl.nama as penelaah,
                        telaah.created_name AS member, telaah.review, telaah.notes AS note
                    FROM {$this->tbl->table} t1
                    LEFT JOIN {$this->tbl->telaah} telaah
                        ON telaah.transaction_id = t1.id
                        AND telaah.opd_id=%i
                        AND telaah.wilayah_id=%i
                        AND telaah.level_label=%s
                        AND telaah.periode_tahun='{$activeYear}'
                    LEFT JOIN {$this->tbl->kementerian} kl ON kl.id = telaah.penelaah_id 
                    WHERE t1.id=%i
                    ORDER BY telaah.created_at DESC
        ";

        try {
            $results['data'] = \DB::query($query, $daftarData['opd_id'], $wilayah['id'], $wilayah['level_label'], $id);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $results;
    }

    function resaveStatus ($data)
    {
        global $uri;

        $activeYear = $this->opt->getActiveYear();

        $affected_rows = 0;
        try {
            $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->status_daftar_data}
                                        WHERE daftar_data_id=%i
                                            AND opd_id=%i 
                                            AND wilayah_id=%i 
                                            AND level_label=%s 
                                            AND periode_tahun=%i",
                                        $data['daftar_data_id'], $data['opd_id'], $data['wilayah_id'], $data['level_label'], $activeYear);
            if ($exists) {
                \DB::update($this->tbl->status_daftar_data, $data, 'id=%i', $exists['id']);
            } else {
                \DB::insert($this->tbl->status_daftar_data, $data);
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $affected_rows;
    }

    function getTelaah($id, $opdId, $wilayahId, $wilayahLevel, $review=null, $penelaahId=null, $child=null) {
        global $uri,$config,$self;

        $activeYear = $this->opt->getActiveYear();

        $_response = 0;
        try {
            $where = " AND wilayah_id={$wilayahId}";
            if($child){
                $where = " AND wilayah_parent_id={$wilayahId}";
            }

            if($penelaahId){
                $where .= " AND penelaah_id={$penelaahId}";
            }

            if($review){
                $where .= " AND review='{$review}'";
            }

            $_query ="SELECT * FROM {$this->tbl->telaah}
                        WHERE transaction_id={$id}
                            AND opd_id={$opdId}
                            AND level_label='{$wilayahLevel}'
                            AND status='active'
                            AND penelaah_id!=42
                            AND periode_tahun={$activeYear}
                            {$where}";
            $_response = DB::query($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getStatus($id, $wilayahId, $wilayahLevel){
        global $doc, $self;

        $activeYear = $this->opt->getActiveYear();

        $_response = null;
        try {
            $_query ="SELECT * FROM {$this->tbl->status_daftar_data} WHERE daftar_data_id=%i AND wilayah_id=%i AND level_label=%s AND periode_tahun=%i";
            $_response = \DB::queryFirstRow($_query, $id, $wilayahId, $wilayahLevel, $activeYear);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function updateStatus ($id, $status)
    {
        global $uri, $self;

        $activeYear = $this->opt->getActiveYear();

        $result = 1;
        try {
            \DB::update($this->tbl->status_daftar_data, ['nama' => $status],
            "daftar_data_id=%i AND periode_tahun=%i", $id, $activeYear);
        } catch (\MeekroDBException $DBException) {
            $result = $DBException->getMessage();
        }
        return $result;
    }
}