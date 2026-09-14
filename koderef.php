<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class koderef extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/koderef.json");
        $self->ses->authenticate('admin');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Kode Referensi');
        $self->loadTable();
        $self->content();
    }

    function breadcrumb ($vars) {
        global $self;

        $root = array(
            "caption" => "Kode Referensi",
            "id" => 0,
            "level" => 0,
            "level_label" => "Kode Referensi"
        );

        $data = [$root];

        $id = intval($self->setRememberId((int)($vars['id'] ?? 0)));

        if($id > 0){
            $getParent = $self->getRecord($id);

            if($getParent['level'] == 1){
                $dataLevel1 = $getParent;
            }else{
                $dataLevel1 = $self->getRecord($getParent['parent_id']);
            }

            $breadcrumbLevel1 = array(
                "caption" => $dataLevel1['referensi_arsitektur'],
                "id" => $dataLevel1['id'],
                "level" => $dataLevel1['level'],
                "level_label" => $dataLevel1['level_label']
            );

            if($getParent['level'] == 1){
                array_push($data, $breadcrumbLevel1);
            }else{
                $breadcrumbLevel2 = array(
                    "caption" => $getParent['referensi_arsitektur'],
                    "id" => $id,
                    "level" => $getParent['level'],
                    "level_label" => $getParent['level_label']
                );

                array_push($data, $breadcrumbLevel1);
                array_push($data, $breadcrumbLevel2);
            }
        }

        $response = $data;
        return $response;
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

        $_id = $self->setRememberId(-1);

        $data = array(
            'parent_id' => 0,
            'level' => 1,
            'level_label' => 'arsitektur',
            'kode' => $_POST['kode'],
            'referensi_arsitektur' => $_POST['referensi_arsitektur'],
            'deskripsi_referensi' => $_POST['deskripsi_referensi']
        );

        if(intval($_id) > 0){

            $getParent   = $self->getRecord($_id);
            if($getParent['level'] == 1){
                $data = array(
                    'parent_id' => $getParent['id'],
                    'level' => 2,
                    'level_label' => 'referensi',
                    'kode' => $_POST['kode'],
                    'referensi_arsitektur' => $_POST['referensi_arsitektur'],
                    'deskripsi_referensi' => $_POST['deskripsi_referensi']
                );
            }else if($getParent['level'] == 2){
                $data = array(
                    'parent_id' => $getParent['id'],
                    'level' => 3,
                    'level_label' => 'taksonomi',
                    'kode' => $_POST['kode'],
                    'referensi_arsitektur' => $_POST['referensi_arsitektur'],
                    'deskripsi_referensi' => $_POST['deskripsi_referensi']
                );
            }
        }

        $response=$self->postAdd($data);
        return $response;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);
        return $response;
    }

    function update () {
        global $self;

        $data = array(
            'id' => $_POST['id'],
            'parent_id' => $_POST['parent_id'],
            'level' => 1,
            'level_label' => 'arsitektur',
            'kode' => $_POST['kode'],
            'referensi_arsitektur' => $_POST['referensi_arsitektur'],
            'deskripsi_referensi' => $_POST['deskripsi_referensi']
        );

        if($_POST['level'] == 2){
            $data = array(
                'id' => $_POST['id'],
                'parent_id' => $_POST['parent_id'],
                'level' => 2,
                'level_label' => 'referensi',
                'kode' => $_POST['kode'],
                'referensi_arsitektur' => $_POST['referensi_arsitektur'],
                'deskripsi_referensi' => $_POST['deskripsi_referensi']
            );
        }else if($_POST['level'] == 3){
            $data = array(
                'id' => $_POST['id'],
                'parent_id' => $_POST['parent_id'],
                'level' => 3,
                'level_label' => 'taksonomi',
                'kode' => $_POST['kode'],
                'referensi_arsitektur' => $_POST['referensi_arsitektur'],
                'deskripsi_referensi' => $_POST['deskripsi_referensi']
            );
        }

        $response=$self->postUpdate($data);
        return $response;
    }

    function del () {
        global $self;
        $response=$self->postDel($_POST);
        return $response;
    }
}