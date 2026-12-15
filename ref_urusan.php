<?php namespace App\sdi;

use App\sdi\lib\Gerbang;
use App\sdi\model\index as ModelIndex;

class ref_urusan extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");

        $self->scrollInterval=300;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/ref_urusan_kategori.json");
        $self->field_urusan = $self->gov2formfield->getFields(__DIR__ . "/json/ref_urusan.json");

        ModelIndex::autoFillTagging();
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->ses->authenticate('admin');

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $doc->body("pageTitle",'Referensi Urusan');
        $self->loadTable();
        $self->content();
    }

    function breadcrumb ($vars) {
        global $self;

        $root = array(
            "caption" => "Utama",
            "id" => 0,
            "level" => 0,
            "level_label" => "utama");

        $id = intval($self->setRememberId((int)($vars['id'] ?? 0)));
        if ($id == 0) {
            return [$root];
        } else {
            $data = $self->getRecord($id);

            return [
                $root,
                array(
                    "caption" => $data['nama'],
                    "id" => $data['id'],
                    "level" => 1,
                    "level_label" => "Kategori"
                ),
            ];
        }
    }

    // function breadcrumb () {
    //     global $self;
    //     $response=$self->getBreadcrumb("ROOT");
    //     return $response;
    // }

    function fields ($vars)
    {
        global $self;
        switch ($vars['id']) {
            case 'urusan':
                $fields = $self->field_urusan;
                return $fields;
            default:
                return $self->fields;
        }
    }

    function count ($vars) {
        global $self;
        $response=$self->getCount((int)($vars['id'] ?? 0));
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $data = $self->browse($vars, $scriptID);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }

        return $doc->responseGet($data);
    }

    function add () {
        global $self, $scriptID, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $_id = $self->setRememberId(-1);
        $accountId = $self->ses->val['account_id'];

        $data = array(
            'parent_id' => 0,
            'level' => 1,
            'level_label' => 'kategori',
            'kode' => $_POST['kode'],
            'nama' => $_POST['nama'],
            'created_by' => $accountId
        );

        if(intval($_id) > 0){

            $getParent   = $self->getRecord($_id);
            if($getParent['level'] == 1){

                $self->fields = $self->field_urusan;
                $data = array(
                    'parent_id' => $getParent['id'],
                    'level' => 2,
                    'level_label' => 'urusan',
                    'opd_id' => $_POST['opd_id'] ?? null,
                    'kode' => $_POST['kode'],
                    'nama' => $_POST['nama'],
                    'created_by' => $accountId
                );
            }
        }

        $response=$self->postAdd($data);
        return $response;
    }

    function edit ($vars) {
        global $self;
        $response = $self->doRead($vars['id']);
        return $response;
    }

    function update () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $accountId = $self->ses->val['account_id'];

        $data = array(
            'id' => $_POST['id'],
            'parent_id' => $_POST['parent_id'],
            'level' => 1,
            'level_label' => 'kategori',
            'kode' => $_POST['kode'],
            'nama' => $_POST['nama'],
            'modify_by' => $accountId
        );

        if($_POST['level'] == 2){

            $self->fields = $self->field_urusan;
            $data = array(
                'id' => $_POST['id'],
                'parent_id' => $_POST['parent_id'],
                'level' => 2,
                'level_label' => 'urusan',
                'opd_id' => $_POST['opd_id'],
                'kode' => $_POST['kode'],
                'nama' => $_POST['nama'],
                'modify_by' => $accountId
            );
        }

        $response=$self->postUpdate($data);
        return $response;
    }

    function del () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }
        $response=$self->postDel($_POST);
        return $response;
    }

    function getUrusanAll(){
        global $self, $doc;

        $response = $self->getUrusanAll();

        return $response;
    }
}