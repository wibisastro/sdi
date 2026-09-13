<?php namespace App\sdi\model;

use App\sdi\model\index;

class ref_wilayah extends \Gov2lib\crudHandler {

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
        $this->tbl->tagging_wilayahmember = $this->tbl->tagging_wilayahmember;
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
        $GLOBALS['vueData']['readonly'] = $permission['readonly'];
    }


    function getAllWilayah() {
        $query = "SELECT id,parent_id,nama,level FROM ".$this->tbl->table. " ORDER BY id,parent_id";
        $response = 0;
        try {
            $response = \DB::query($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getTagging() {
        global $self;

        $accountId = $self->ses->val['account_id'];

        $response = null;
        $query = "SELECT * FROM {$this->tbl->tagging_wilayahmember} WHERE account_id=%i";
        try {
            $response = \DB::queryFirstRow($query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function bulk(){
        global $doc, $config;

        $kabId = trim($config->domain->attr['id']);
        $_response = [];
        try {
            $query = "SELECT id, parent_id, level_label, nama FROM {$this->tbl->table} WHERE kabupaten_id=%i";
            $_response = \DB::query($query, $kabId);
        } catch (\MeekroDBException $e) {
            $_response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $_response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }
        return $_response;
    }

}
?>
