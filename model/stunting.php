<?php

namespace App\sdi\model;

use DB;

class stunting extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->stunting2;
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->tagging_wilayahmember=$this->tbl->tagging_wilayahmember;
        $this->tbl->tagging_opdmember=$this->tbl->tagging_opdmember;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
        $this->tbl->kementerian=$this->tbl->kementerian;
    }

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 10;
        $GLOBALS['vueData']['interval'] = array(10, 25, 50, 100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $GLOBALS['vueData']['is_rekapkab'] = true;
        $GLOBALS['vueData']['is_rekapkec'] = false;
        $GLOBALS['vueData']['is_rekapkel'] = false;
        $GLOBALS['vueData']['is_webgrid'] = false;
        // mode = tab (vue/mode-tabs.vue): daftar | input. Tab Input hanya tampil di level wilayah yang punya webgrid (lihat view)
        $GLOBALS['vueData']['tab'] = 'daftar';
        $GLOBALS['vueData']['grid_dirty'] = false; // isian webgrid belum tersimpan → mode-tabs minta konfirmasi
        $GLOBALS['vueData']['wilayah_data'] = null;

        $GLOBALS['vueCreated'] .= 'eventBus.$on("lastLevel", this.switchTable);';
        $GLOBALS['vueMethods'] .= 'switchTable: function(data){
            var parent;
            if(data.data) {
                parent = data.parent;
                data = data.data;
            }

            this.wilayah_data = data;

            if(data.hasOwnProperty("level_label") && data.level_label == "kecamatan") {
                this.is_rekapkab = false;
                this.is_rekapkec = true;
                this.is_rekapkel = false;
                this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
                eventBus.$emit("refreshDatarekapkec",data["id"]);
            }else if(data.hasOwnProperty("level_label") && data.level_label == "kelurahan") {
                this.is_rekapkab = false;
                this.is_rekapkec = false;
                this.is_rekapkel = true;
                this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
                eventBus.$emit("refreshDatarekapkel",data["id"]);
            } else {
                this.is_rekapkab = true;
                this.is_rekapkec = false;
                this.is_rekapkel = false;
                this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
                eventBus.$emit("refreshDatarekapkab",data["id"]);
            }
        },
        setWebgrid: function(){
            this.is_webgrid = true; this.tab = "input";
            this.is_rekapkec = false;
        },
        setRekapKec: function(){
            this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
            this.is_rekapkec = true;
        },
        setMode: function(key){
            this.grid_dirty = false;
            if (key === "input") { this.setWebgrid(); } else { this.setRekapKec(); }
        },
        ';
        $instances = ['rekapkab', 'rekapkec', 'rekapkel'];

        foreach($instances as $instance){
            $GLOBALS['vueData']['searchQuery'.$instance]='';
            $GLOBALS['vueCreated'].='eventBus.$on("searchQuery'.$instance.'", this.setQuery'.$instance.');';
            $GLOBALS['vueMethods'].='setQuery'.$instance.': function(data) {this.searchQuery'.$instance.'=data;},';

            $GLOBALS['vueData']['scrolls'.$instance]=1;
            $GLOBALS['vueCreated'].='eventBus.$on("setScrolls'.$instance.'", this.setScrolls'.$instance.');';
            $GLOBALS['vueMethods'].='setScrolls'.$instance.': function(data) {this.scrolls'.$instance.'=data;},';

            $GLOBALS['vueData']['itemPerPage'.$instance]=10;
            $GLOBALS['vueCreated'].='eventBus.$on("setItemPerPage'.$instance.'", this.setItemPerPage'.$instance.');';
            $GLOBALS['vueMethods'].='setItemPerPage'.$instance.': function(data) {this.itemPerPage'.$instance.'=data},';

        }
    }

    function browse($vars) {
        global $uri,$config,$self, $scriptID;

        $wilayah_id = $this->setRememberId((int)($vars['id'] ?? 0));

        $_response = [];
        $_query_wilayah = [];
        try {
            switch ($scriptID) {
                case "instance_rekapkel":
                    $_query="SELECT id, nik, name, status FROM {$this->tbl->table} WHERE kel_id=%i";
                    $_results = \DB::query($_query,$wilayah_id);
                break;
                case "instance_rekapkec":
                    $_query="
                        COUNT(t1.id) as balita_diukur_tb,
                        COUNT(IF(t1.tb_u='Sangat Pendek',1,null)) AS balita_sangat_pendek,
                        COUNT(IF(t1.tb_u='Pendek',1,null)) AS balita_pendek,
                        COUNT(t1.id) as balita_diukur_tb_bb,
                        COUNT(IF(t1.bb_tb='Gizi Buruk',1,null)) + COUNT(IF(t1.bb_tb='Gizi Kurang',1,null)) as wasting,
                        COUNT(t1.id) as ditimbang,
                        COUNT(IF(t1.bb_u='Sangat Kurang',1,null)) + COUNT(IF(t1.bb_u='Kurang',1,null)) as underweight
                    ";

                    $_query="SELECT t1.kel_id AS 'id', t2.nama AS 'kelurahan', t1.puskesmas, $_query
                            FROM {$this->tbl->table} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kel_id = t2.id
                            WHERE t1.kec_id=%i
                            GROUP BY t1.kel_id, t1.puskesmas
                            ORDER BY t1.kel_id";

                    $_query_wilayah="SELECT id, nama AS kelurahan, '' as puskesmas,
                                    0 as balita_diukur_tb, 0 as balita_sangat_pendek, 0 as balita_pendek,
                                    0 as balita_diukur_tb_bb, 0 as wasting, 0 as ditimbang, 0 as underweight,
                                    0 as jumlah_stunting, 0 AS 'stunting_percent', 0 AS 'wasting_percent', 0 AS 'underweight_percent'
                                    FROM {$this->tbl->wilayah} WHERE parent_id=%i ORDER BY id";

                    $_results = \DB::query($_query,$wilayah_id);
                break;
                default:
                    $_query="
                        COUNT(t1.id) as ditimbang,
                        COUNT(t1.id) as diukur_tb,
                        COUNT(t1.id) as diukur_tb_bb,
                        COUNT(IF(t1.tb_u='Pendek',1,null)) + COUNT(IF(t1.tb_u='Sangat Pendek',1,null)) AS stunting,
                        COUNT(IF(t1.bb_tb='Gizi Buruk',1,null)) + COUNT(IF(t1.bb_tb='Gizi Kurang',1,null)) as wasting,
                        COUNT(IF(t1.bb_u='Sangat Kurang',1,null)) + COUNT(IF(t1.bb_u='Kurang',1,null)) as underweight,
                        0 as stunting_percent,
                        0 as wasting_percent,
                        0 as underweight_percent
                    ";

                    $_query="SELECT t1.kec_id AS 'id', t2.nama AS 'kecamatan', t1.puskesmas, $_query
                            FROM {$this->tbl->table} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kec_id = t2.id
                            GROUP BY t1.kec_id, t1.puskesmas
                            ORDER BY t1.kec_id";

                    $_query_wilayah="SELECT id, nama AS kecamatan, '' as puskesmas, 0 AS 'ditimbang', 0 AS 'diukur_tb', 0 AS 'diukur_tb_bb',
                        0 AS 'stunting', 0 AS 'wasting', 0 AS 'underweight', 0 AS 'stunting_percent', 0 AS 'wasting_percent', 0 AS 'underweight_percent'
                        FROM {$this->tbl->wilayah} WHERE parent_id=%i ORDER BY id";

                    $_results = \DB::query($_query);
            }

            $_response = $_results;

            if($_query_wilayah){
                $_wilayah = \DB::query($_query_wilayah,$wilayah_id);
                foreach ($_wilayah AS $key=>$val) {
                    $_response[$key]=$val;
                    foreach ($_results AS $key2=>$val2) {
                        if ($val['id'] == $val2['id']) {
                            if($scriptID == 'instance_rekapkab'){
                                $stuntingPercent = $val2['stunting'] / $val2['diukur_tb'] * 100;
                                $wastingPercent = $val2['wasting'] / $val2['diukur_tb_bb'] * 100;
                                $underweightPercent = $val2['underweight'] / $val2['ditimbang'] * 100;

                                $val2['stunting_percent'] = round($stuntingPercent, 2);
                                $val2['wasting_percent'] = round($wastingPercent, 2);
                                $val2['underweight_percent'] = round($underweightPercent, 2);
                            }else if($scriptID == 'instance_rekapkec'){
                                $jumlahStunting = $val2['balita_sangat_pendek'] + $val2['balita_pendek'];

                                $val2['jumlah_stunting'] = $jumlahStunting;
                                $val2['stunting_percent'] = round($jumlahStunting / $val2['balita_diukur_tb'] * 100, 2);
                                $val2['wasting_percent'] = round($val2['wasting'] / $val2['balita_diukur_tb_bb'] * 100, 2);
                                $val2['underweight_percent'] = round($val2['underweight'] / $val2['ditimbang'] , 2);
                            }
                            $_response[$key]=$val2;
                            break;
                        }
                    }
                }
            }
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getKecamatan($wilayahId)
    {
        global $doc;

        $_response = null;
        $query = "SELECT nama FROM {$this->tbl->wilayah} WHERE id=%i";

        try {
            $_response['data'] = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getKelurahan($wilayahId)
    {
        global $doc;

        $_response = null;
        $query = "SELECT id, nama FROM {$this->tbl->wilayah} WHERE parent_id=%i";

        try {
            $_response['data'] = \DB::query($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }
    
    function getKelurahanByName($nama){
        global $doc;

        $query = "SELECT id, nama FROM {$this->tbl->wilayah} WHERE nama LIKE '%{$nama}%'";
        try {
            $_response = \DB::queryFirstRow($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function save ($list, $wilayahId)
    {
        $response = [];

        $wilayah = $this->getWilayahParentChild($wilayahId)['data'];

        try {
            foreach ($list AS $key => $row) {
                $kec = trim($row[9]);
                $kel = trim($row[11]);

                $kelurahan = $this->getKelurahanByName($kel);

                $data = [
                    'wilayah_id' => $wilayah['kec_id'],
                    'kec_id' => $wilayah['kec_id'],
                    'kel_id' => $kelurahan['id'],
                    'nik' => trim($row[0]),
                    'name' => trim($row[1]),
                    'jk' => trim($row[2]),
                    'tgl_lahir' => trim($row[3]),
                    'bb_lahir' => trim($row[4]),
                    'tb_lahir' => trim($row[5]),
                    'nama_ortu' => trim($row[6]),
                    'prov' => trim($row[7]),
                    'kota' => trim($row[8]),
                    'kec' => trim($row[9]),
                    'puskesmas' => trim($row[10]),
                    'desa' => trim($row[11]),
                    'posyandu' => trim($row[12]),
                    'rt' => trim($row[13]),
                    'rw' => trim($row[14]),
                    'alamat' => trim($row)[15],
                    'usia_saat_ukur' => trim($row[16]),
                    'tanggal_pengukuran' => trim($row[17]),
                    'berat' => trim($row[18]),
                    'tinggi' => trim($row[19]),
                    'bb_u' => trim($row[20]),
                    'tb_u' => trim($row[21]),
                    'bb_tb' => trim($row[22]),
                    'naik_bb' => trim($row[23])
                ];

                $exists = \DB::queryFirstRow("SELECT nik FROM {$this->tbl->table} WHERE nik=%s", $row[0]);
                if ($exists) {
                    \DB::update($this->tbl->table, $data, 'nik=%s', $row[0]);
                } else {
                    \DB::insert($this->tbl->table, $data);
                }
            }
            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Berhasil disimpan'
            );
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
            $response = array(
                'class'         => 'error',
                'callback'      => 'infoSnackbar',
                'notification'  => $e->getMessage()
            );
        }

        return $response;
    }

    function saveStatus ($id, $status)
    {
        $response = [];
        try {
            $data = [
                'status' => $status,
                'verify_at' => new \DateTime()
            ];

            \DB::update($this->tbl->table, $data, 'id=%i', $id);

            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Status berhasil disimpan.'
            );
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
            \DB::rollback();
            $this->exceptionHandler($e->getMessage());
            $response = array(
                'class'         => 'error',
                'callback'      => 'infoSnackbar',
                'notification'  => $e->getMessage()
            );
        }

        return $response;
    }

    function getWilayahParentChild($wilayahId)
    {
        global $doc;

        $_response = null;
        $query = "SELECT kec.id as kec_id, prov.nama as prov, kab.nama as kab, kec.nama as kec
                    FROM {$this->tbl->wilayah} kec
                    JOIN {$this->tbl->wilayah} kab ON kab.id = kec.parent_id AND kab.level_label = 'kabupaten'
                    JOIN {$this->tbl->wilayah} prov ON prov.id = kab.parent_id AND prov.level_label = 'provinsi'
                    WHERE kec.id=%i AND kec.level_label = 'kecamatan'";

        try {
            $_response['data'] = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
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

    function getDaftarDataByOpd(){
        global $doc, $self;

        try {
            $_query ="SELECT t2.portal as opd FROM {$this->tbl->daftar_data} t1
                        JOIN {$this->tbl->kementerian} t2 ON t2.id = t1.opd_id
                        WHERE t1.level_label='dataset' AND t1.nama LIKE '%stunting%'";
            $_response = \DB::queryFirstRow($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }
}