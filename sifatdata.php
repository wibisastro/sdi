<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class sifatdata extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/sifatdata.json");
        $self->ses->authenticate('admin');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Sifat Data');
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
        global $self;

        unset($_POST['id']);

        $response=$self->postAdd($_POST);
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

        $hakAksesLabel = [
            "v" => "(v) Memiliki Hak Akses",
            "A" => "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
            "B" => "(B) Dengan Izin dan dengan batasan waktu",
            "C" => "(C) Dengan Izin berdasarkan surat permintaan resmi",
            "D" => "(D) Dengan Izin dan sesuai kewenangan",
            "E" => "(E) Dengan Izin"
        ];

        $data['kepala'] = $hakAksesLabel[$data['kepala']];
        $data['deputi'] = $hakAksesLabel[$data['deputi']];
        $data['direktur'] = $hakAksesLabel[$data['direktur']];
        $data['kasubdit'] = $hakAksesLabel[$data['kasubdit']];
        $data['kabag'] = $hakAksesLabel[$data['kabag']];
        $data['pegawai'] = $hakAksesLabel[$data['pegawai']];
        $data['pengawas_internal'] = $hakAksesLabel[$data['pengawas_internal']];
        $data['auditor_eksternal'] = $hakAksesLabel[$data['auditor_eksternal']];
        $data['penegak_hukum'] = $hakAksesLabel[$data['penegak_hukum']];

        $response = $data;
        return $doc->responseGet($response);
    }
}