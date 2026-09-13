<?php

namespace App\sdi\model;

use DB;
use App\sdi\model\index;

class ref_urusan extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->ref_urusan;
        $this->tbl->kementerian=$this->tbl->kementerian;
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

        $GLOBALS['vueData']['is_kategori'] = true;
        $GLOBALS['vueData']['is_urusan'] = false;

        $GLOBALS['vueCreated'] .= 'eventBus.$on("lastLevel", this.switchTable);';
        $GLOBALS['vueMethods'] .= 'switchTable: function(data){
            var parent;
            if(data.data) {
                parent = data.parent;
                data = data.data;
            }

            if(data.id > 0) {
                eventBus.$emit("refreshDataurusan",data["id"]);
                this.is_kategori = false;
                this.is_urusan = true;
            } else {
                eventBus.$emit("refreshDatakategori");
                this.is_kategori = true;
                this.is_urusan = false;
            }
        },';
        $instances = ['kategori', 'urusan'];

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
        $where = new \WhereClause('and');

        $result = [];

        switch ($scriptID) {
            case 'instance_urusan':
                $where->add('parent.parent_id=%i', $id);
                $where->add('parent.level=%i', 2);
                $where->add('parent.level_label=%s', 'urusan');
                $q = "SELECT parent.*, kl.nama as opd
                    FROM {$this->tbl->table} parent
                    LEFT JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                    WHERE %l LIMIT %l";
            break;
            default:
                $where->add('parent_id=%i', $id);
                $where->add('level=%i', 1);
                $where->add('level_label=%s', 'kategori');
                $q = "SELECT * FROM {$this->tbl->table} WHERE %l LIMIT %l";
        }

        try {
            $result = \DB::query($q, $where, $limit);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function getUrusanAll() {
        global $uri,$config,$self;

        $_response = [];
        try {
            $_query ="SELECT parent.id, parent.kode, parent.nama, opd.portal as opd
                    FROM {$this->tbl->table} parent
                    LEFT JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    WHERE parent.level_label = 'urusan'";
            $_response = DB::query($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getCount($id): mixed
    {
        global $self;

        $dsnId = (int) $this->dsn_id;

        $q = "SELECT COUNT(*) as totalRecord FROM {$this->tbl->table}";

        $result = [];
        try {
            $result = \DB::queryFirstRow($q);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }
}