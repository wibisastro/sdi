<?php

namespace App\sdi\model;

class spatial extends \Gov2lib\crudHandler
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
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->meta_data=$this->tbl->meta_data;
        $this->tbl->stunting=$this->tbl->stunting;
    }

    function getDaftarData(){
        global $doc;

        $query = "SELECT id, nama, jenis FROM {$this->tbl->table} WHERE level_label = 'dataset' AND jenis = 'spasial'";
        try {
            $_response = \DB::query($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getDaftarDataByName($nama){
        global $doc;

        $query = "SELECT id, nama, jenis FROM {$this->tbl->table} WHERE nama LIKE '%{$nama}%'";
        try {
            $_response = \DB::queryFirstRow($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getWilayah($id){
        global $doc;

        $query = "SELECT id, nama FROM {$this->tbl->wilayah} WHERE parent_id=%i";
        try {
            $_response = \DB::query($query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getMetaDataById($id){
        global $doc;

        $query = "SELECT * FROM {$this->tbl->meta_data} WHERE daftar_data_id=%i";
        try {
            $_response = \DB::queryFirstRow($query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getWilayahById($id){
        global $doc;

        $query = "SELECT id, nama, level_label FROM {$this->tbl->wilayah} WHERE id=%i";
        try {
            $_response = \DB::queryFirstRow($query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getWilayahByParentId($id){
        global $doc;

        $query = "SELECT id, nama, level_label FROM {$this->tbl->wilayah} WHERE parent_id=%i";
        try {
            $_response = \DB::query($query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getStunting($wilayahId, $detail) {
        global $uri;

        $field = $detail['field'];
        $value = implode("','", $detail['value']);

        $getWilayah = $this->getWilayahById($wilayahId);

        $_response = [];
        $_query_wilayah = [];
        try {
            switch ($getWilayah['level_label']) {
                case "kelurahan":
                    $_query="SELECT t1.kel_id AS 'id', t2.nama, COUNT(t1.id) as total
                            FROM {$this->tbl->stunting} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kel_id = t2.id
                            WHERE t1.kel_id=%i AND t1.{$field} IN ('{$value}')";
                    $_results = \DB::query($_query,$wilayahId);
                break;
                case "kecamatan":
                    $_query="SELECT t1.kel_id AS 'id', t2.nama, COUNT(t1.id) as total
                            FROM {$this->tbl->stunting} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kel_id = t2.id
                            WHERE t1.kec_id=%i AND t1.{$field} IN ('{$value}')
                            GROUP BY t1.kel_id
                            ORDER BY t1.kel_id";

                    $_query_wilayah="SELECT id, nama, 0 as total FROM {$this->tbl->wilayah} WHERE parent_id=%i ORDER BY id";

                    $_results = \DB::query($_query,$wilayahId);
                break;
                default:
                    $_query="SELECT t1.kec_id AS 'id', t2.nama, COUNT(t1.id) as total
                            FROM {$this->tbl->stunting} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kec_id = t2.id
                            WHERE t1.{$field} IN ('{$value}')
                            GROUP BY t1.kec_id
                            ORDER BY total DESC";

                    $_query_wilayah="SELECT id, nama, 0 as 'total' FROM {$this->tbl->wilayah} WHERE parent_id=%i";

                    $_results = \DB::query($_query);
            }
            $_response = $_results;

            if($_query_wilayah){
                $_wilayah = \DB::query($_query_wilayah,$wilayahId);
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
}