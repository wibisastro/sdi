<?php

namespace App\sdi\model;

use App\sdi\model\index;

class opd extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->kementerian;
    }

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 10;
        $GLOBALS['vueData']['interval'] = array(10, 25, 50, 100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $permission = index::getPermissionCrud();
        $GLOBALS['vueData']['readonly'] = $permission;
    }

    function getOpd(){
        global $doc, $self, $config;

        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = "AND id = {$dsnId}";
        }

        $_response = null;
        try {
            $_query ="SELECT * FROM {$this->tbl->table} WHERE level_label='eselon2' {$where}";
            $_response = \DB::query($_query);

        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function bulk() {
        global $uri;

        $response = [];
        try {
            $_query="SELECT id, portal, nama FROM {$this->tbl->table} WHERE level_label='eselon2'";
            $response = \DB::query($_query);
        } catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

	    return $response;
    }
}