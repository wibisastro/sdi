<?php namespace App\sdi\model;

class wilayah extends \Gov2lib\crudHandler {

    function __construct () {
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
        $this->tbl->table = $this->tbl->wilayah;
        $this->tbl->daftar_data = $this->tbl->daftar_data;
	}

    function getDaftarDataByName($nama){
        global $doc;

        $query = "SELECT id, nama, jenis FROM {$this->tbl->daftar_data} WHERE nama = %s";
        try {
            $_response = \DB::queryFirstRow($query, $nama);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getWilayahByParentId($id){
        global $doc;

        $query = "SELECT id, nama, level_label FROM {$this->tbl->table} WHERE parent_id=%i";
        try {
            $_response = \DB::query($query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }
}
?>
