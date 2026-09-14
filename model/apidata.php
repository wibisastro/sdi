<?php

namespace App\sdi\model;

use DB;

/**
 * Endpoint JSON referensi (URI tetap /sdi/api/...). Dulu bernama `api`;
 * diganti karena `api` adalah properti bertipe `dsnSource::$api` (?array):
 * `Gov2lib\role` memuat semua model app ke objek sesi via takeAll(), dan
 * assignment objek ke properti itu = TypeError 500 di /sdi/role/{role}.
 */
class apidata extends \Gov2lib\crudHandler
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
        $this->tbl->puskesmas=$this->tbl->puskesmas;
    }

    function getPuskesmas() {
        global $uri,$config,$self;

        try {
            $_query ="SELECT * FROM {$this->tbl->puskesmas}";
            $_response = DB::query($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }
}