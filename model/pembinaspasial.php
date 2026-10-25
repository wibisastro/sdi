<?php

namespace App\sdi\model;

use DB;
use App\sdi\model\index;

class pembinaspasial extends \Gov2lib\crudHandler
{
    use \App\sdi\lib\TelaahTrait;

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
        $this->tbl->instansi=$this->tbl->instansi;
        $this->tbl->tagging_opdmember=$this->tbl->tagging_opdmember;
        $this->tbl->dataset=$this->tbl->dataset;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->ref_urusan=$this->tbl->ref_urusan;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
    }

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $permission = index::getPermissionCrud();
        $GLOBALS['vueData']['approval'] = $permission['approvalSpasial'];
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
                eventBus.$emit("refreshDatapembinaspasial_kec",data["id"]);
            }else if(data.hasOwnProperty("level_label") && data.level_label == "kelurahan") {
                this.is_rekapkab = false;
                this.is_rekapkec = false;
                this.is_rekapkel = true;
                this.is_webgrid = false;
                eventBus.$emit("refreshDatapembinaspasial_kel",data["id"]);
            } else {
                this.is_rekapkab = true;
                this.is_rekapkec = false;
                this.is_rekapkel = false;
                this.is_webgrid = false;
                eventBus.$emit("refreshDatapembinaspasial_kab",data["id"]);
            }
        },
        ';
        $instances = ['pembinaspasial_kab', 'pembinaspasial_kec', 'pembinaspasial_kel'];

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

    /**
     * Daftar telaah data Spasial per wilayah konteks (#11193): status & badge dari tabel telaah dengan pewarisan
     * (lib/TelaahTrait.php). Penelaah: PUTR = Pembina Spasial, Diskominfo = Walidata Daerah, OPD pemilik = Pendukung.
     */
    function browse($vars) {
        global $uri;

        $limit = $this->scroll((int)($vars['scroll'] ?? 1));
        $activeYear = (int) $this->opt->getActiveYear();

        $wilayahId = $this->setRememberId((int)($vars['id'] ?? 0));
        $wilayah = $this->getWilayah($wilayahId);
        $wilayahLevel = $wilayah['level_label'];
        $p = $this->penelaahSesi('Spasial');

        $_response = [];
        try {
            $where = $this->saringanTelaah('t1', $p, $wilayah);

            $_query_dataset="SELECT t1.id, t1.opd_id, t1.nama, t1.jenis, satuan.nama as satuan, satuan.rekap, t2.nama as opd
                            FROM {$this->tbl->daftar_data} t1
                            JOIN {$this->tbl->instansi} t2 ON t2.id = t1.opd_id
                            LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id
                            WHERE t1.jenis = 'Spasial' {$where} LIMIT {$limit}";
            $_dataset = \DB::query($_query_dataset);

            $efektif = $this->telaahEfektif(array_column($_dataset, 'id'), $activeYear, $wilayah);

            foreach ($_dataset AS $key=>$val) {
                $ef = $efektif[(int) $val['id']] ?? [];
                $_response[$key]=$val;
                $_response[$key]['status'] = $this->statusGabungan($ef, 'Spasial') ?? 'pending';

                $_response[$key]['wilayah_id'] = $wilayahId;
                $_response[$key]['wilayah_parent_id'] = $wilayah['parent_id'];
                $_response[$key]['wilayah_level'] = $wilayahLevel;
                $_response[$key]['wilayah_nama'] = $wilayah['nama'];

                $_response[$key]['penelaah_id'] = $p['penelaah_id'];
                $_response[$key]['penelaah'] = $p['label'];
                $_response[$key]['penelaah_nama'] = $p['jenjang'];

                $_response[$key]['detail_telaah'] = $this->telaahBadge($ef, 'Spasial');
            }
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getCounts ()
    {
        $result = ['totalRecord' => 0];
        try {
            $where = $this->saringanTelaah('t1', $this->penelaahSesi('Spasial'));
            $result['totalRecord'] = (int) \DB::queryFirstField(
                "SELECT COUNT(*) FROM {$this->tbl->daftar_data} t1 WHERE t1.jenis = 'Spasial' {$where}");
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }


    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.id, parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.jenis, urusan.nama as urusan,
                        kd.sifat, member.fullname as member,
                        pertumbuhan.nama as pertumbuhan,
                        parent.created_at as tanggal_buat
                        FROM {$this->tbl->table} parent
                        JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->member} member ON member.account_id = parent.created_by
                        LEFT JOIN {$this->tbl->table} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
                        LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = parent.urusan_id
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
            $_query ="SELECT * FROM {$this->tbl->instansi} WHERE portal=%s";
            $_response = \DB::queryFirstRow($_query, $name);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getOpd($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->instansi} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getWilayahParent($wilayahId, $levelLabel)
    {
        global $doc;

        $_response = null;
        $query = "SELECT id, parent_id, level_label, nama FROM {$this->tbl->wilayah} WHERE parent_id=%i AND level_label=%s";

        try {
            $_response = \DB::query($query, $wilayahId, $levelLabel);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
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

}