<?php namespace App\sdi;

use App\sdi\lib\Gerbang;
use App\sdi\model\index as ModelIndex;

class opd extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;

        ModelIndex::autoFillTagging();
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/opd.json");
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Organisasi Perangkat Daerah');
        $self->ses->authenticate('webmaster');
        $self->loadTable();
        $self->content();
    }

    function count ($vars) {
        global $self;
        $response=$self->getCount((int)($vars['id'] ?? 0));
        return $response;
    }

    function breadcrumb () {
        global $self;
        $response=$self->getBreadcrumb("Opd");
        return $response;
    }

    function fields ($vars)
    {
        global $self;

        return $self->fields;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);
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
        if (!Gerbang::lolos('webmaster')) { return $doc->responseAuth(); }

        // $_id = $self->setRememberId(-1);

        // $data = array(
        //     'parent_id' => 0,
        //     'level' => 1,
        //     'level_label' => 'eselon1',
        //     'kode' => $_POST['kode'],
        //     'portal' => $_POST['portal'],
        //     'nama' => $_POST['nama'],
        // );

        // if(intval($_id) > 0){

            // $getParent   = $self->getRecord($_id);
            // if($getParent['level'] == 1){
                $data = array(
                    'parent_id' => 35,
                    'level' => 2,
                    'level_label' => 'eselon2',
                    'kode' => $_POST['kode'],
                    'portal' => $_POST['portal'],
                    'nama' => $_POST['nama'],
                    'tahun' => $_POST['tahun'],
                );
            // }
        // }

        $response=$self->postAdd($data);
        return $response;
    }

    function update () {
        global $self, $doc;
        if (!Gerbang::lolos('webmaster')) { return $doc->responseAuth(); }

        // $data = array(
        //     'id' => $_POST['id'],
        //     'parent_id' => $_POST['parent_id'],
        //     'level' => 1,
        //     'level_label' => 'eselon1',
        //     'kode' => $_POST['kode'],
        //     'portal' => $_POST['portal'],
        //     'nama' => $_POST['nama'],
        // );

        // if($_POST['level'] == 2){

            $data = array(
                'id' => $_POST['id'],
                'parent_id' => 35,
                'level' => 2,
                'level_label' => 'eselon2',
                'kode' => $_POST['kode'],
                'portal' => $_POST['portal'],
                'nama' => $_POST['nama'],
                'tahun' => $_POST['tahun'],
            );
        // }

        $response=$self->postUpdate($data);
        return $response;
    }

    function del () {
        global $self, $doc;
        if (!Gerbang::lolos('webmaster')) { return $doc->responseAuth(); }
        $response=$self->postDel($_POST);
        return $response;
    }

    function getOpd(){
        global $self;

        $data = $self->getOpd();
        return $data;
    }

    function bulk(){
        global $self, $doc;

        $response = $self->bulk();

        return $doc->responseGet($response);
    }
}