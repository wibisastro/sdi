<?php

namespace App\sdi\model;

class apispatial extends \Gov2lib\crudHandler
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
        $this->tbl->meta_data=$this->tbl->meta_data;
    }

    function getDaftarDataByName($nama){
        global $doc;

        $query = "SELECT id, nama, jenis FROM {$this->tbl->table} WHERE nama LIKE '%{$nama}%' AND level_label='dataset'";
        try {
            $_response = \DB::queryFirstRow($query);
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
}