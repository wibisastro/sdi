<?php

namespace App\sdi\model;

use DB;
use App\sdi\model\index;

class klasifikasidata extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->klasifikasi_data;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
    }

    function loadTable (): void
    {
        global $self;

        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $GLOBALS['vueData']['is_daftardata'] = true;
        $GLOBALS['vueData']['is_klasifikasidata'] = false;

        $GLOBALS['vueCreated'] .= 'eventBus.$on("lastLevel", this.switchTable);';
        $GLOBALS['vueMethods'] .= 'switchTable: function(data){
            var parent;
            if(data.data) {
                parent = data.parent;
                data = data.data;
            }
                
            if(data.hasOwnProperty("level_label") && data.level_label === "Daftar Data") {
                eventBus.$emit("refreshDataklasifikasidata",data["id"]);
                this.is_daftardata = false;
                this.is_klasifikasidata = true;
            } else {
                eventBus.$emit("refreshDatadaftardata");
                this.is_daftardata = true;
                this.is_klasifikasidata = false;
            }
        },';
        $instances = ['daftardata', 'klasifikasidata'];

        foreach($instances as $instance){
            $GLOBALS['vueData']['searchQuery'.$instance]='';
            $GLOBALS['vueCreated'].='eventBus.$on("searchQuery'.$instance.'", this.setQuery'.$instance.');';
            $GLOBALS['vueMethods'].='setQuery'.$instance.': function(data) {this.searchQuery'.$instance.'=data;},';

            $GLOBALS['vueData']['scrolls'.$instance]=1;
            $GLOBALS['vueCreated'].='eventBus.$on("setScrolls'.$instance.'", this.setScrolls'.$instance.');';
            $GLOBALS['vueMethods'].='setScrolls'.$instance.': function(data) {this.scrolls'.$instance.'=data;},';

            $GLOBALS['vueData']['itemPerPage'.$instance]=50;
            $GLOBALS['vueCreated'].='eventBus.$on("setItemPerPage'.$instance.'", this.setItemPerPage'.$instance.');';
            $GLOBALS['vueMethods'].='setItemPerPage'.$instance.': function(data) {this.itemPerPage'.$instance.'=data},';

        }
    }

    function browse ($vars, $scriptID): array
    {
        global $self;

        $id = intval($this->ses->val["{$this->className}_id"]);
        $limit = $this->scroll((int)($vars['scroll'] ?? 1));
        $dsnId = (int) $this->dsn_id;

        $where = "";
        $result = [];
        switch ($scriptID) {
            case 'instance_klasifikasidata':
                $q = "SELECT * FROM {$this->tbl->table} WHERE daftar_data_id={$id} LIMIT %l";
            break;
            default:
                if($dsnId){
                    $where = "WHERE opd_id = {$dsnId}";
                }

                $q = "SELECT * FROM {$this->tbl->daftar_data} {$where} LIMIT %l";
        }

        try {
            $result = \DB::query($q, $limit);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function getCount($id): mixed
    {
        global $self;

        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = "WHERE opd_id={$dsnId}";
        }

        $q = "SELECT COUNT(*) as totalRecord
                FROM {$this->tbl->daftar_data} {$where}";

        $result = [];
        try {
            $result = \DB::queryFirstRow($q);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function getDaftarData ($id)
    {
        global $self;

        $result = [];
        try {
            $result = \DB::queryFirstRow("SELECT * FROM {$this->tbl->daftar_data} WHERE id=%i", $id);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }
}