<?php

namespace App\sdi\model;

use DB;

class sekretariat extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->sekretariat;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->tagging_datamember=$this->tbl->tagging_datamember;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
    }

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default
    }

    function getRecords(array $vars, string $parentName = ''): mixed {

        $scrolls = (int) ($vars['scroll'] ?? 1);
        global $uri,$config,$self;

        $scrolled=$this->scroll($scrolls);
        try {
            $_query ="SELECT * FROM {$this->tbl->table} LIMIT $scrolled";
            $_response = DB::query($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getDetail($accountId){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT member.lastlogin_at as terakhir_login, member.counter, member.email
                        FROM {$this->tbl->member} member
                        WHERE member.account_id = %i";
            $_response = \DB::queryFirstRow($_query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTaggingData($accountId){
        global $doc, $self;

        try {
            $_query ="SELECT daftar_data.nama
                    FROM {$this->tbl->tagging_datamember} tag_data
                    JOIN {$this->tbl->daftar_data} daftar_data ON daftar_data.id = tag_data.data_id
                    WHERE tag_data.account_id = %i";
            $_response = \DB::query($_query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function bulk() {
        global $uri,$self;

        $response = [];
        try {
            $_query ="SELECT * FROM {$this->tbl->table}";
            $response = DB::query($_query);
        } catch (\MeekroDBException $e) {
            print_r($e->getMessage());exit;
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $response;
    }
}