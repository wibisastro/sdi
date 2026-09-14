<?php

namespace App\sdi\model;

use DB;

class datamember extends \Gov2lib\crudHandler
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
        $this->tbl->source=$this->tbl->daftar_data;
        $this->tbl->table=$this->tbl->tagging_datamember;
        $this->tbl->target=$this->tbl->member;
        $this->tbl->opdmember=$this->tbl->tagging_opdmember;
        $this->tbl->kementerian=$this->tbl->kementerian;
    }

    function loadTable ($_scrollInterval="")
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage']=10;
        $GLOBALS['vueData']['interval']=array(10,50,100,200,300,400,500);
        $GLOBALS['vueData']['scrollInterval']=$this->scrollInterval;

        $GLOBALS['vueCreated'].='eventBus.$on("refreshTag", this.refreshTag);';
        $GLOBALS['vueMethods'].='refreshTag: function(data) { eventBus.$emit("refreshDatadaftar_data", data);},';

        $instances=[
            'daftar_data',
            'member'
        ];

        foreach($instances as $instance){
            $GLOBALS['vueData']['searchQuery'.$instance]='';
            $GLOBALS['vueCreated'].='eventBus.$on("searchQuery'.$instance.'", this.setQuery'.$instance.');';
            $GLOBALS['vueMethods'].='setQuery'.$instance.': function(data) {this.searchQuery'.$instance.'=data;},';

            $GLOBALS['vueData']['scrolls'.$instance]=1;
            $GLOBALS['vueCreated'].='eventBus.$on("setScrolls'.$instance.'", this.setScrolls'.$instance.');';
            $GLOBALS['vueMethods'].='setScrolls'.$instance.': function(data) {this.scrolls'.$instance.'=data;},';

            // this is itemPerPage section
            $GLOBALS['vueData']['itemPerPage'.$instance]=10;
            $GLOBALS['vueCreated'].='eventBus.$on("setItemPerPage'.$instance.'", this.setItemPerPage'.$instance.');';
            $GLOBALS['vueMethods'].='setItemPerPage'.$instance.': function(data) {this.itemPerPage'.$instance.'=data},';

        }
    }

    function browse ($id, $scrolls) {
        global $uri, $self;

        $scrolled=$this->scroll((int)($scrolls ?? 1));

        try {
            $where = '';
            if($self->ses->val['is_tagging_opd'] || $self->ses->val['change_portal'] == 1){
                $where = "WHERE parent.opd_id={$this->dsn_id}";
            }

            $_query ="SELECT parent.*, CONCAT('(', parent.id, ')', ' ', parent.nama) as nama, kl.nama as opd
                    FROM {$this->tbl->source} parent
                    LEFT JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                    {$where} LIMIT $scrolled";
            $_results = \DB::query($_query);
            $_response=$_results;
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }


    function count($id) {
        global $uri, $self;

        $limit = $this->scroll((int)($vars['scroll'] ?? 1));
        try {
            $where = '';
            if($self->ses->val['is_tagging_opd'] || $self->ses->val['change_portal'] == 1){
                $where = "WHERE opd_id={$this->dsn_id}";
            }

            $_query ="SELECT COUNT(*) as totalRecord FROM {$this->tbl->source} {$where} LIMIT {$limit}";
            $_results = \DB::queryFirstRow($_query, $label, $id);
            $_response=$_results;
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }

    function doTagging($data,$_source,$_target,$_target2,$_caption): ?int {
        try {
            if ($_target2) {
                $query="SELECT * FROM ".$this->tbl->table." WHERE ".$_source."_id=%i AND ".$_target."_id=%i AND ".$_target2."_id=%i";
                $_tagged=\DB::queryFirstRow($query,$data['source_id'],$data['target_id'],$this->ses->val[$_target2."_id"]);
            } else {
                $query="SELECT * FROM ".$this->tbl->table." WHERE ".$_source."_id=%i AND member_id=%i";
                $_tagged=\DB::queryFirstRow($query,$data['source_id'], $data['target_id']);
            }

            if ($_tagged['id']) {
                throw new \Exception('Notif: User '.$_tagged[$_target.'_'.$_caption].' sudah ada ditugaskan di '.$_tagged['data_nama']);
            } else {
                $query="SELECT * FROM ".$this->tbl->source." WHERE id=%i";

                $_sourceData=\DB::queryFirstRow($query,$data['source_id']);

                $query="SELECT * FROM ".$this->tbl->target." WHERE id=%i";
                $_targetData=\DB::queryFirstRow($query,$data['target_id']);

                $_insert[$_source.'_id']=$data['source_id'];
                $_insert[$_source.'_nama']=$_sourceData['nama'];

                $_insert[$_target.'_id']=$data['target_id'];
                $_insert['account_id']=$_targetData['account_id'];
                $_insert[$_target.'_'.$_caption]=$_targetData[$_caption];

                \DB::insert($this->tbl->table, $_insert);
                $_id = \DB::insertId();
                return $_id;
            }
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler('doTagging:'.$e->getMessage());
        } catch (\Exception $e) {
			$this->exceptionHandler($e->getMessage());
		}
	}

    function getBrowseTags($_id,$_source,$_target,$_target2="",$_caption=""): mixed {
        global $doc,$config,$self;

        $data=$this->doBrowseTags($_id, $_source,$_target,$_target2,$_caption);
        if (sizeof($data)==0) {$data=array("data"=>"empty");}
        return $doc->responseGet($data);
    }


    function doBrowseTags($source_id,$_source,$_target,$_target2="",$_caption=""): ?array {
        try {
            $query = "SELECT *,
                    member_fullname as target_fullname,
                    member_id as target_id,
                    data_id as source_id
                    FROM {$this->tbl->table}";

            $results = \DB::query($query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler('doBrowseTags:'.$e->getMessage());
		}
	    return $results ?? null;
	}

    function getMember ($scrolls) {
        global $uri, $self;

        $role = $self->ses->val['userRole'];

        $where = '';
        if($role == 'admin' && $self->ses->val['is_tagging_opd']){
            $getOpdMember = $this->getOpdMember();

            $arr = [];
            foreach($getOpdMember as $key => $value){
                $arr[$key] = $value['account_id'];
            }

            $strList = implode("','",$arr);
            $where = "WHERE role = 'member' AND account_id IN ('$strList')";
        }

        $scrolled=$this->scroll((int)($scrolls ?? 1));

        try {
            $_query ="SELECT * FROM {$this->tbl->target} {$where}";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }

    function getOpdMember () {
        global $uri, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->opdmember} WHERE opd_id=%i";
            $_response = \DB::query($_query, $this->dsn_id);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }
}