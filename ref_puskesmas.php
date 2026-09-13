<?php namespace App\sdi;

class ref_puskesmas extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/ref_puskesmas.json");
        $self->ses->authenticate('admin');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Referensi Puskesmas');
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
        $data = $self->getRecords($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function add () {
        global $self;

        unset($_POST['id']);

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
}