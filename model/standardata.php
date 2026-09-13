<?php

namespace App\sdi\model;

use DB;

class standardata extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->standar_data;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->klasifikasi_data=$this->tbl->klasifikasi_data;
    }

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $GLOBALS['vueData']['is_table'] = true;
        $GLOBALS['vueData']['is_webgrid'] = false;

        $GLOBALS['vueMethods'] .= '
            setWebgrid: function(){
                this.is_webgrid = true;
                this.is_table = false;
            },
            setTable: function(){
                this.is_webgrid = false;
                this.is_table = true;
                eventBus.$emit("refreshData", 0);
            }'
        ;

    }

    function browse($scrolls) {
        global $uri,$config,$self;

        $scrolled=$this->scroll((int)($scrolls ?? 1));
        $dsnId = (int) $this->dsn_id;

        try {
            $where = "";
            if($dsnId){
                $where = "WHERE t1.opd_id = {$dsnId}";
            }

            $_query ="SELECT t1.id, t1.nama, t1.id as daftar_data_id, t1.nama as konsep_data,
                t2.id as standar_data_id, t2.definisi, t2.ukuran, t2.dasar_rujukan, satuan.nama as satuan, t3.nama_klasifikasi as klasifikasi
                FROM {$this->tbl->daftar_data} t1
                LEFT JOIN {$this->tbl->table} t2 ON t2.daftar_data_id = t1.id
                LEFT JOIN {$this->tbl->klasifikasi_data} t3 ON t3.id = t2.klasifikasi_data_id
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id
                {$where}
                LIMIT $scrolled";

            $_response = DB::query($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return (array) $_response;
    }

    function getRecord($id): array {
        global $uri,$config,$self;

        try {
            $_query ="SELECT t1.id, t1.id as daftar_data_id, t1.nama as konsep_data,
                t2.id as standar_data_id, t2.definisi, t2.klasifikasi, t2.ukuran, t2.dasar_rujukan
                FROM {$this->tbl->daftar_data} t1
                LEFT JOIN {$this->tbl->table} t2 ON t2.daftar_data_id = t1.id
                WHERE t1.id=%i";

            $_response = DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getCounts($id) {
        global $uri,$config,$self;

        $dsnId = (int) $this->dsn_id;

        try {
            $where = "";
            if($dsnId){
                $where = "WHERE opd_id = {$dsnId}";
            }

            $_query ="SELECT COUNT(*) as totalRecord FROM {$this->tbl->daftar_data} {$where}";

            $_response = DB::queryFirstRow($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getDetail($id) {
        global $uri,$config,$self;

        try {
            $_query ="SELECT t1.nama as konsep_data,
                t2.definisi,  t2.ukuran, t2.dasar_rujukan, t3.nama_klasifikasi as klasifikasi
                FROM {$this->tbl->daftar_data} t1
                LEFT JOIN {$this->tbl->table} t2 ON t2.daftar_data_id = t1.id
                LEFT JOIN {$this->tbl->klasifikasi_data} t3 ON t3.id = t2.klasifikasi_data_id
                WHERE t1.id=%i";

            $_response = DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function save ($list)
    {
        global $self;

        $response = [];

        $accountId = $self->ses->val['account_id'];

        try {
            foreach ($list AS $key => $row) {
                $id = $row[0];
                $daftarDataId = $row[1];
                $klasifikasi = trim($row[5]);

                $klasifikasiId = $this->getKlasifikasiByName($klasifikasi);

                $data = [
                    'daftar_data_id' => $daftarDataId,
                    'klasifikasi_data_id' => $klasifikasiId['id'],
                    'definisi' => trim($row[4]),
                    'ukuran' => trim($row[6]),
                    'dasar_rujukan' => trim($row[7]),
                    'created_by' => $accountId
                ];

                $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                            WHERE id=%i", $id);
                if ($exists) {
                    \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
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

    function getKlasifikasiByName($name) {
        global $uri,$config,$self;

        $_response = null;
        try {
            $_query ="SELECT * FROM {$this->tbl->klasifikasi_data} WHERE nama_klasifikasi=%s";

            $_response = DB::queryFirstRow($_query, $name);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getAllKlasifikasi($id) {
        global $uri,$config,$self;

        $_response = [];
        try {
            $_query ="SELECT * FROM {$this->tbl->klasifikasi_data} WHERE daftar_data_id=%i";

            $_response = DB::query($_query, $id);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }
}