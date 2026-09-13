<?php

namespace App\sdi\model;

use DB;

class interopdata extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->interop_data;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
        $this->tbl->klasifikasi_data=$this->tbl->klasifikasi_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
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
                t2.id as interop_data_id, t2.protocol, t2.data_endpoint, t2.authtentication,
                t2.authorization_endpoint, t2.format, t2.size, satuan.nama as satuan, t2.keterangan
                FROM {$this->tbl->daftar_data} t1
                LEFT JOIN {$this->tbl->table} t2 ON t2.daftar_data_id = t1.id
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id
                {$where}
                LIMIT $scrolled";

            $_response = DB::query($_query);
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
                t2.protocol, t2.data_endpoint, IF(t2.authtentication='true','Ya','Tidak') as authtentication,
                t2.authorization_endpoint, t2.format, t2.size
                FROM {$this->tbl->daftar_data} t1
                LEFT JOIN {$this->tbl->table} t2 ON t2.daftar_data_id = t1.id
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
                $auth = trim($row[6]) == 'Ya' ? 'true' : 'false';

                $data = [
                    'daftar_data_id' => $daftarDataId,
                    'protocol' => trim($row[4]),
                    'data_endpoint' => trim($row[5]),
                    'authtentication' => $auth,
                    'authorization_endpoint' => trim($row[7]),
                    'format' => trim($row[8]),
                    'size' => trim($row[9]),
                    'keterangan' => trim($row[10]),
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
}