<?php namespace App\sdi;

class p3kekeluarga extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/p3kekeluarga.json");
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $dsn = (string)$self->dsn;
        $opdTagging = $self->getTaggingOpd();

        // if($dsn != $opdTagging['opd_portal'] && $self->ses->val['userRole'] !== 'webmaster'){
        //     throw new \Exception("Access Denied: Tidak Ada Penugasan. Mohon minta penugasan ke Admin untuk mengakses OPD ini");
        // }

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'P3KE BNBA Keluarga');
        $self->loadTable();
        $self->content();
    }

    function fields () {
        global $self;
        return $self->fields;
    }

    function count ($vars) {
        global $self;
        $response=$self->getCount((int)($vars['id'] ?? 0));
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $self->ses->val["{$this->className}_wilayah_id"] = $vars['id'];
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function add () {
        global $self;

        unset($_POST['id']);

        $wilayahId = $self->ses->val["{$this->className}_wilayah_id"];
        $wilayah = $self->getWilayahParentChild($wilayahId)['data'];

        $_POST['wilayah_id'] = $wilayah['kel_id'];
        $_POST['kec_id'] = $wilayah['kec_id'];
        $_POST['kel_id'] = $wilayah['kel_id'];
        $_POST['provinsi'] = $wilayah['prov'];
        $_POST['kabupaten'] = $wilayah['kab'];
        $_POST['kecamatan'] = $wilayah['kec'];
        $_POST['kelurahan'] = $wilayah['kel'];

        $response=$self->postAdd($_POST);
        return $response;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);
        return $response;
    }

    function update () {
        global $self;

        $response=$self->postUpdate($_POST);
        return $response;
    }

    function del () {
        global $self;
        $response=$self->postDel($_POST);
        return $response;
    }

    function detail ($vars): array
    {
        global $self, $doc;

        $data = $self->getRecord($vars['id']);
        return $doc->responseGet($data);
    }

    function save ()
    {
        global $self, $doc;

        $wilayahId = $self->ses->val["{$this->className}_wilayah_id"];
        $data = $_POST['data'];

        $response = $self->save($data, $wilayahId);
        return $doc->responseGet($response);
    }

    function getWilayahWebgrid ()
    {
        global $self, $doc;

        $wilayahId = $self->ses->val["{$this->className}_wilayah_id"];

        $wilayah = $self->getWilayahWebgrid($wilayahId)['data'];

        $arrWilayah = [];
        foreach($wilayah as $key =>$value){
            $arrWilayah[$key] = [$value];
        }

        return $doc->responseGet($arrWilayah);
    }
}