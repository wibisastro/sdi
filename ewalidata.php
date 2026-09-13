<?php namespace App\sdi;

class ewalidata extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;

        $self->ses->authenticate('admin');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $activeYear = $self->opt->get(['nama' => 'Tahun E-Walidata'])['value'];
        $title = sprintf('E-Walidata Tahun %s', $activeYear);

        $doc->body("pageTitle", $title);
        $self->loadTable();
        $self->content();
    }

    function count ($vars) {
        global $self;

        $response=$self->getCount((int)($vars['id'] ?? 0));
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $data = $self->browse($vars['scroll']);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function validate()
    {
        global $self;

        try{
            $optNama = $self->opt->get(['nama' => 'Nama Produsen Data']);
            $optEmail = $self->opt->get(['nama' => 'Email Produsen Data']);
            $apiKey = $self->opt->get(['nama' => 'API Key']);

            if(empty($optNama['value'])){
                throw new \Exception('E-Walidata > Nama Produsen Data di Pengaturan wajib diisi');
            }

            if(empty($optEmail['value'])){
                throw new \Exception('E-Walidata > Email Produsen Data di Pengaturan wajib diisi');
            }

            if(empty($apiKey['value'])){
                throw new \Exception('E-Walidata > API Key di Pengaturan wajib diisi');
            }
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }

    public function push($vars){
        global $self, $doc;

        $this->validate();

        $id = $vars['id'];

        $response = [];
        if(!$doc->error){
            $response = $self->push($id);
        }

        return $doc->responseGet($response);
    }

    public function disable($vars){
        global $self, $doc;

        $this->validate();

        $data = $vars['data'];
        $id = $data['id'];
        $notes = $data['notes'];
        
        $response = [];
        if(!$doc->error){
            $response = $self->disable($id, $notes);
        }

        return $doc->responseGet($response);
    }
}