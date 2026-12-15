<?php namespace App\sdi;

use App\sdi\lib\Gerbang;
use App\sdi\model\index as ModelIndex;

class klasifikasidata extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");

        $self->scrollInterval=300;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/klasifikasidata.json");

        ModelIndex::autoFillTagging();
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->ses->authenticate('admin');

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $doc->body("pageTitle",'Klasifikasi Data');
        $self->loadTable();
        $self->content();
    }

    function breadcrumb ($vars) {
        global $self;

        $root = array(
            "caption" => "UTAMA",
            "id" => 0,
            "level" => 0,
            "level_label" => "utama");

        $id = intval($self->setRememberId((int)($vars['id'] ?? 0)));
        if ($id == 0) {
            return [$root];
        } else {
            $data = $self->getDaftarData($id);

            return [
                $root,
                array(
                    "caption" => $data['nama'],
                    "id" => $data['id'],
                    "level" => 1,
                    "level_label" => "Daftar Data"
                ),
            ];
        }
    }

    function fields ($vars)
    {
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

        $data = $self->browse($vars, $scriptID);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }

        return $doc->responseGet($data);
    }

    function add () {
        global $self, $scriptID, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $parentId = $self->setRememberId(-1);
        $accountId = $self->ses->val['account_id'];

        $data = [];
        if(intval($parentId) > 0){
            $data = array(
                'daftar_data_id' => $parentId,
                'nama_klasifikasi' => $_POST['nama_klasifikasi'],
                'keterangan' => $_POST['keterangan'],
                'created_by' => $accountId
            );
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
            'nama_klasifikasi' => $_POST['nama_klasifikasi'],
            'keterangan' => $_POST['keterangan'],
            'modify_by' => $accountId
        );

        $response=$self->postUpdate($data);
        return $response;
    }

    function del () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }
        $response=$self->postDel($_POST);
        return $response;
    }
}