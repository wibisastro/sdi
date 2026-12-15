<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class sekretariat extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=300;
        ModelIndex::autoFillTagging();
        // gerbang dasar semua cmd
        $self->ses->authenticate('admin');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $self->ses->authenticate('admin');

        $doc->body("pageTitle",'Petugas');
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

        $data = $self->getRecords($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function detail ($vars): array
    {
        global $self, $doc;

        $response = $self->getDetail($vars['id']);
        $daftarData = $self->getTaggingData($vars['id']);

        $listData = [];
        foreach($daftarData as $key => $value){
            $listData[] = [
                'nama' => $value['nama']
            ];
        }

        $response['data'] = $listData;

        return $doc->responseGet($response);
    }

    function bulk(){
        global $self, $doc;

        $response = $self->bulk();

        return $doc->responseGet($response);
    }
}