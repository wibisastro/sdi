<?php namespace App\sdi\model;

class member extends \Gov2lib\crudHandler {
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
        $this->tbl->table=$this->tbl->member;
    }

    function loadTable () {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage']=10;
        $GLOBALS['vueData']['interval']=array(10,50,100,200,300);
        $GLOBALS['vueData']['scrollInterval']=$this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['readOnly']=true;
        $GLOBALS['vueData']['fieldurl']=$this->className.'/fields'; //<-overwrite default
    }

    function browse () {
        global $uri, $self;

        $role = $self->ses->val['userRole'];

        if($role == 'webmaster'){
            $where = "role IN ('admin','member','guest')";
        }else if($role == 'admin'){
            $where = "role IN ('member', 'guest')";
        }else{
            $where = "role = 'guest'";
        }

        try {
            $_query ="SELECT * FROM {$this->tbl->table} WHERE {$where}";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }


}
?>