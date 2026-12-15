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

    /** Daftar nama kolom tabel stunting (untuk memeriksa nama kolom saringan). */
    private function kolomStunting(): array
    {
        try {
            $kolom = \DB::columnList($this->tbl->stunting);
        } catch (\MeekroDBException $e) {
            return [];
        }
        $kolom = (array) $kolom;
        return array_is_list($kolom) ? array_map('strval', $kolom) : array_map('strval', array_keys($kolom));
    }

    function getStunting($wilayahId, $detail) {
        global $uri;

        // nama kolom harus kolom tabel stunting; nilai dikirim sebagai parameter (%ls)
        $field = (string) ($detail['field'] ?? '');
        $nilai = array_values(array_map('strval', array_filter((array) ($detail['value'] ?? []), 'is_scalar')));
        if (!$nilai || !preg_match('/\A[a-z_][a-z0-9_]{0,63}\z/i', $field) || !in_array($field, $this->kolomStunting(), true)) {
            return [];
        }
        $wilayahId = (int) $wilayahId;

        $getWilayah = $this->getWilayahById($wilayahId);

        $_response = [];
        $_query_wilayah = [];
        try {
            switch ($getWilayah['level_label']) {
                case "kelurahan":
                    $_query="SELECT t1.kel_id AS 'id', t2.nama, COUNT(t1.id) as total
                            FROM {$this->tbl->stunting} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kel_id = t2.id
                            WHERE t1.kel_id=%i AND t1.{$field} IN %ls";
                    $_results = \DB::query($_query, $wilayahId, $nilai);
                break;
                case "kecamatan":
                    $_query="SELECT t1.kel_id AS 'id', t2.nama, COUNT(t1.id) as total
                            FROM {$this->tbl->stunting} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kel_id = t2.id
                            WHERE t1.kec_id=%i AND t1.{$field} IN %ls
                            GROUP BY t1.kel_id
                            ORDER BY t1.kel_id";

                    $_query_wilayah="SELECT id, nama, 0 as total FROM {$this->tbl->wilayah} WHERE parent_id=%i ORDER BY id";

                    $_results = \DB::query($_query, $wilayahId, $nilai);
                break;
                default:
                    $_query="SELECT t1.kec_id AS 'id', t2.nama, COUNT(t1.id) as total
                            FROM {$this->tbl->stunting} t1
                            JOIN {$this->tbl->wilayah} t2 ON t1.kec_id = t2.id
                            WHERE t1.{$field} IN %ls
                            GROUP BY t1.kec_id
                            ORDER BY total DESC";

                    $_query_wilayah="SELECT id, nama, 0 as 'total' FROM {$this->tbl->wilayah} WHERE parent_id=%i";

                    $_results = \DB::query($_query, $nilai);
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