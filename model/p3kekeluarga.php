<?php

namespace App\sdi\model;

use DB;

class p3kekeluarga extends \Gov2lib\crudHandler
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
        parent::__construct($config->domain->attr['dsn']);
        $this->tbl->table=$this->tbl->p3ke_keluarga;
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->tagging_wilayahmember=$this->tbl->tagging_wilayahmember;
        $this->tbl->tagging_opdmember=$this->tbl->tagging_opdmember;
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
                this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
                eventBus.$emit("refreshDatap3kekeluarga_kec",data["id"]);
            }else if(data.hasOwnProperty("level_label") && data.level_label == "kelurahan") {
                this.is_rekapkab = false;
                this.is_rekapkec = false;
                this.is_rekapkel = true;
                this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
                eventBus.$emit("refreshDatap3kekeluarga_kel",data["id"]);
            } else {
                this.is_rekapkab = true;
                this.is_rekapkec = false;
                this.is_rekapkel = false;
                this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
                eventBus.$emit("refreshDatap3kekeluarga_kab",data["id"]);
            }
        },
        setWebgrid: function(){
            this.is_webgrid = true; this.tab = "input";
            this.is_rekapkel = false;
        },
        setRekapKec: function(){
            this.is_webgrid = false; this.tab = "daftar"; this.grid_dirty = false;
            this.is_rekapkel = true;
        },
        setMode: function(key){
            this.grid_dirty = false;
            if (key === "input") { this.setWebgrid(); } else { this.setRekapKec(); }
        },
        ';
        $instances = ['p3kekeluarga_kab', 'p3kekeluarga_kec', 'p3kekeluarga_kel'];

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
            $_query="
                COUNT(IF(t1.bpnt='Ya',1,null)) AS bpnt_ya,
                COUNT(IF(t1.bpnt='Tidak',1,null)) AS bpnt_tidak,
                COUNT(IF(t1.bpum='Ya',1,null)) AS bpum_ya,
                COUNT(IF(t1.bpum='Tidak',1,null)) AS bpum_tidak,
                COUNT(IF(t1.bst='Ya',1,null)) AS bst_ya,
                COUNT(IF(t1.bst='Tidak',1,null)) AS bst_tidak,
                COUNT(IF(t1.pkh='Ya',1,null)) AS pkh_ya,
                COUNT(IF(t1.pkh='Tidak',1,null)) AS pkh_tidak,
                COUNT(IF(t1.sembako='Ya',1,null)) AS sembako_ya,
                COUNT(IF(t1.sembako='Tidak',1,null)) AS sembako_tidak,
                COUNT(IF(t1.prakerja='Ya',1,null)) AS prakerja_ya,
                COUNT(IF(t1.prakerja='Tidak',1,null)) AS prakerja_tidak,
                COUNT(IF(t1.kur='Ya',1,null)) AS kur_ya,
                COUNT(IF(t1.kur='Tidak',1,null)) AS kur_tidak
            ";

            switch ($scriptID) {
                case "instance_p3kekeluarga_kel":
                    $_query="SELECT id, nik, nama FROM {$this->tbl->table} WHERE kel_id=%i";
                    $_results = \DB::query($_query,$wilayah_id);
                break;
                case "instance_p3kekeluarga_kec":
                    $_query="SELECT t1.kel_id AS 'id', t2.nama AS 'kelurahan', $_query
                            FROM {$this->tbl->table} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kel_id = t2.id
                            WHERE t1.kec_id=%i
                            GROUP BY t1.kel_id
                            ORDER BY t1.kel_id";

                    $_query_wilayah="SELECT id, nama AS kelurahan,
                                    0 as bpnt_ya, 0 as bpnt_tidak, 0 as bpum_ya, 0 as bpum_tidak,
                                    0 as bst_ya, 0 as bst_tidak, 0 as pkh_ya, 0 as pkh_tidak,
                                    0 as sembako_ya, 0 as sembako_tidak, 0 as prakerja_ya, 0 as prakerja_tidak,
                                    0 as kur_ya, 0 as kur_tidak
                                    FROM {$this->tbl->wilayah} WHERE parent_id=%i ORDER BY id";

                    $_results = \DB::query($_query,$wilayah_id);
                break;
                default:
                    $_query="SELECT t1.kec_id AS 'id', t2.nama AS 'kecamatan', $_query
                            FROM {$this->tbl->table} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kec_id = t2.id
                            GROUP BY t1.kec_id
                            ORDER BY t1.kec_id";

                    $_query_wilayah="SELECT id, nama AS kecamatan,
                                    0 as bpnt_ya, 0 as bpnt_tidak, 0 as bpum_ya, 0 as bpum_tidak,
                                    0 as bst_ya, 0 as bst_tidak, 0 as pkh_ya, 0 as pkh_tidak,
                                    0 as sembako_ya, 0 as sembako_tidak, 0 as prakerja_ya, 0 as prakerja_tidak,
                                    0 as kur_ya, 0 as kur_tidak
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

    function getWilayahWebgrid($wilayahId)
    {
        global $doc;

        $_response = null;
        $query = "SELECT kec.nama as kecamatan, kel.nama as kelurahan
                    FROM {$this->tbl->wilayah} kel
                    JOIN {$this->tbl->wilayah} kec ON kec.id = kel.parent_id AND kec.level_label = 'kecamatan'
                    WHERE kel.id=%i AND kel.level_label='kelurahan'";

        try {
            $_response['data'] = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function save ($list, $wilayahId)
    {
        $wilayah = $this->getWilayahParentChild($wilayahId)['data'];

        $response = [];
        try {
            foreach ($list AS $key => $row) {
                $nik = $row[12];

                $data = [
                    'wilayah_id' => $wilayah['kel_id'],
                    'kec_id' => $wilayah['kec_id'],
                    'kel_id' => $wilayah['kel_id'],
                    'keluarga_id' => $row[0],
                    'pemutakhiran' => $row[1],
                    'provinsi' => $wilayah['prov'],
                    'kabupaten' => $wilayah['kab'],
                    'kecamatan' => $wilayah['kec'],
                    'kelurahan' => $wilayah['kel'],
                    'kode_dagri' => $row[6],
                    'desil_kesejahteraan' => $row[7],
                    'persentil' => $row[8],
                    'alamat' => $row[9],
                    'prioritas_verval' => $row[10],
                    'nama' => $row[11],
                    'nik' => $nik,
                    'nik_padan_kemdagri' => $row[13],
                    'jenis_kelamin' => $row[14],
                    'tgl_lahir' => $row[15],
                    'pekerjaan' => $row[16],
                    'status_pekerjaan' => $row[17],
                    'pendidikan' => $row[18],
                    'status_kawin' => $row[19],
                    'kepemilikan_rumah' => $row[20],
                    'memiliki_simpanan' => $row[21],
                    'jenis_atap' => $row[22],
                    'kualitas_atap' => $row[23],
                    'jenis_dinding' => $row[24],
                    'kualitas_dinding' => $row[25],
                    'jenis_lantai' => $row[26],
                    'kualitas_lantai' => $row[27],
                    'sumber_penerangan' => $row[28],
                    'daya_listrik' => $row[29],
                    'bahan_bakar' => $row[30],
                    'sumber_air_minum' => $row[31],
                    'fasilitas_bab' => $row[32],
                    'resiko_stunting' => $row[33],
                    'bpnt' => $row[34],
                    'bpum' => $row[35],
                    'bst' => $row[36],
                    'pkh' => $row[37],
                    'sembako' => $row[38],
                    'prakerja' => $row[39],
                    'kur' => $row[40]
                ];

                $exists = \DB::queryFirstRow("SELECT nik FROM {$this->tbl->table} WHERE nik=%s", $nik);
                if ($exists) {
                    \DB::update($this->tbl->table, $data, 'nik=%s', $nik);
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
        $query = "SELECT kec.id as kec_id, kel.id as kel_id, prov.nama as prov, kab.nama as kab, kec.nama as kec, kel.nama as kel
                    FROM {$this->tbl->wilayah} kel
                    JOIN {$this->tbl->wilayah} kec ON kec.id = kel.parent_id AND kec.level_label = 'kecamatan'
                    JOIN {$this->tbl->wilayah} kab ON kab.id = kec.parent_id AND kab.level_label = 'kabupaten'
                    JOIN {$this->tbl->wilayah} prov ON prov.id = kab.parent_id AND prov.level_label = 'provinsi'
                    WHERE kel.id=%i AND kel.level_label = 'kelurahan'";

        try {
            $_response['data'] = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getTaggingWilayah() {
        global $uri,$config,$self;

        $accountId = $self->ses->val['account_id'];

        $conn = new \Gov2lib\DBConnector('master');
        try {
            $_query ="SELECT * FROM {$this->tbl->tagging_wilayahmember} WHERE account_id=%i";
            $_response = $conn->db->queryFirstRow($_query, $accountId);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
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
}