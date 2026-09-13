<?php namespace App\sdi\model;

use DB;

class chatgpt extends \Gov2lib\crudHandler {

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
        $this->tbl->table = $this->tbl->chatgpt;
        $this->tbl->member = $this->tbl->member;
	}

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 10;
        $GLOBALS['vueData']['interval'] = array(10, 25, 50, 100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default
    }

    function getRecords(array $vars, string $parentName = ''): mixed {

        $scrolls = (int) ($vars['scroll'] ?? 1);
        global $uri,$config,$self;

        $scrolled=$this->scroll($scrolls);
        try {
            $_query ="SELECT t1.*, t2.fullname as created_by FROM {$this->tbl->table} t1 
                    JOIN {$this->tbl->member} t2 ON t2.account_id = t1.created_by
                    ORDER BY t1.id DESC LIMIT $scrolled";
            $_response = DB::query($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    public function saveChat($prompt, $text){
        global $self;

        $response = [];
        try {
            \DB::startTransaction();
            
            $data = [
                'prompt' => $prompt,
                'response' => $text,
                'created_at' => new \DateTime(),
                'created_by' => $self->ses->val['account_id']
            ];

            \DB::insert($this->tbl->table, $data);

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Prompt Selesai !'
            ];
    
            \DB::commit();
        } catch (\MeekroDBException $e) {
            \DB::rollback();

            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }
        
        return $response;
    }

    function loadChat($id)
    {
        global $self;

        $result = [];
        try {
            $_query = "SELECT * FROM {$this->tbl->table} WHERE id = %i";
            $result = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }
}
?>
