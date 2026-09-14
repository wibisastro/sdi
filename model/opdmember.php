<?php

namespace App\sdi\model;

use DB;

class opdmember extends \Gov2lib\crudHandler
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
        $this->tbl->source=$this->tbl->kementerian;
        $this->tbl->table=$this->tbl->tagging_opdmember;
        $this->tbl->target=$this->tbl->member;
    }

    function loadTable ($_scrollInterval="")
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage']=10;
        $GLOBALS['vueData']['interval']=array(10,50,100,200,300, 400, 500);
        $GLOBALS['vueData']['scrollInterval']=$this->scrollInterval;

        $GLOBALS['vueCreated'].='eventBus.$on("refreshTag", this.refreshTag);';
        $GLOBALS['vueMethods'].='refreshTag: function(data) { eventBus.$emit("refreshDataopd", data);},';

        $instances=[
            'opd',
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

        $role = $self->ses->val['userRole'];
        $label = 'eselon1';
        $where = "";

        if ($id > 0) {
            if(($self->ses->val['is_tagging_opd'] || $self->ses->val['change_portal'] == 1) && $role != 'webmaster'){
                $where = "AND id={$this->dsn_id}";
            }

            $rq = "SELECT level_label FROM {$this->tbl->source} WHERE id=%i";
            $row = \DB::queryFirstRow($rq, $id);

            switch ($row['level_label']) {
                case 'eselon1':
                    $label = 'eselon2';
                    break;
            }
        } else {
            $id = 0;
        }

        try {
            $_query ="SELECT * FROM {$this->tbl->source} WHERE level_label=%s AND parent_id=%i {$where} LIMIT $scrolled";
            $_results = \DB::query($_query, $label, $id,$scrolls);
            $_response=$_results;
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }


    function count($id) {
        global $uri;

        $label = 'eselon1';
        if ($id > 0) {
            $rq = 'SELECT level_label FROM ' . $this->tbl->source . ' WHERE id=%i';
            $row = \DB::queryFirstRow($rq, $id);

            switch ($row['level_label']) {
                case 'eselon1':
                    $label = 'eselon2';
                    break;
            }
        } else {
            $id = 0;
        }

        try {
            $_query ="SELECT COUNT(*) as totalRecord FROM " . $this->tbl->source . " WHERE level_label=%s AND parent_id=%i ";
            $_results = \DB::query($_query, $label, $id);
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
                $query="SELECT * FROM ".$this->tbl->table." WHERE ".$_target."_id=%i";
                $_tagged=\DB::queryFirstRow($query,$data['target_id']);
            }

            if ($_tagged['id']) {
                throw new \Exception('Notif: Member '.$_tagged[$_target.'_'.$_caption].' sudah ada ditugaskan di OPD '.$_tagged['opd_nama']);
            } else {
                $query="SELECT * FROM ".$this->tbl->source." WHERE id=%i";

                $_sourceData=\DB::queryFirstRow($query,$data['source_id']);

                $query="SELECT * FROM ".$this->tbl->target." WHERE id=%i";
                $_targetData=\DB::queryFirstRow($query,$data['target_id']);

                $_insert[$_source.'_id']=$data['source_id'];
                $_insert[$_source.'_parent']=$_sourceData['parent_id'];     

                $_insert[$_source.'_nama']=$_sourceData['nama'];
                $_insert[$_source.'_portal']=$_sourceData['portal'];
                $_insert[$_source.'_level']=$_sourceData['level_label'];
                $_insert[$_target.'_id']=$data['target_id'];
                $_insert['account_id']=$_targetData['account_id'];
                $_insert[$_target.'_'.$_caption]=$_targetData[$_caption];

                if ($_target2) {
                    $query="SELECT * FROM ".$this->tbl->$_target2." WHERE id=%i";
                    $_target2Data=\DB::queryFirstRow($query,$this->ses->val[$_target2.'_id']);
                }
                $columns = \DB::columnList($this->tbl->table);
                if (in_array($_target.'_level',$columns)) {
                    $_insert[$_target.'_level']=$_targetData['level_label'];
                }
                if (in_array($_target2.'_id',$columns)) {
                    $_insert[$_target2.'_id']=$this->ses->val[$_target2.'_id'];
                }
                if (in_array($_target2.'_'.$_caption,$columns)) {
                    $_insert[$_target2.'_'.$_caption]=$_target2Data[$_caption];
                }
                if (in_array($_target2.'_level',$columns)) {
                    $_insert[$_target2.'_level']=$_target2Data['level_label'];
                }
                if (in_array($_target2.'_parent',$columns)) {
                    $_insert[$_target2.'_parent']=$_target2Data['parent_id'];
                }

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
}