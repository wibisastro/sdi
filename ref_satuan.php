<?php namespace App\sdi;

use App\sdi\lib\Gerbang;
use App\sdi\model\index as ModelIndex;

class ref_satuan extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=300;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/ref_satuan.json");
        ModelIndex::autoFillTagging();
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->ses->authenticate('admin');

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Referensi Satuan');
        $self->loadTable();
        $self->content();
    }

    function fields () {
        global $self;
        return $self->fields;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);
        return $response;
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
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        unset($_POST['id']);

        // if($_POST['rekap'] == 'akumulasi'){
        //     $position = 1;
        // }else if($_POST['rekap'] == 'rata-rata'){
        //     $position = 2;
        // }else{
        //     $position = 3;
        // }

        // $_POST['position'] = $position;
        
        $response=$self->postAdd($_POST);
        return $response;
    }

    function update () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        // if($_POST['rekap'] == 'akumulasi'){
        //     $position = 1;
        // }else if($_POST['rekap'] == 'rata-rata'){
        //     $position = 2;
        // }else{
        //     $position = 3;
        // }

        // $_POST['position'] = $position;

        $response=$self->postUpdate($_POST);
        return $response;
    }

    function del () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }
        $response=$self->postDel($_POST);
        return $response;
    }

    function bulk(){
        global $self, $doc;

        $response = $self->bulk();

        return $doc->responseGet($response);
    }
}