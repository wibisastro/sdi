<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class walidata extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $self->ses->authenticate('member');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');

        // Webmaster (superuser penguji, xml/superuser.xml) boleh melihat halaman ini; tombol telaah
        // tetap tertutup karena getPermissionCrud() memberi approval=false untuk role selain admin (#10801).

        $doc->body("pageTitle",'Wali Data');
        $self->loadTable();
        $self->content();
    }

    function count ($vars) {
        global $self;
        $response=$self->getCounts($vars['id']);
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;
        $data = $self->browse($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function detail ($vars): array
    {
        global $self, $doc;

        $data = $self->getDetail($vars['id']);

        $referensiId = explode(",", (string) ($data['referensi_id'] ?? ''));

        $list = [];
        foreach($referensiId as $key => $value){
            $referensi = $self->getReferensiById($value);
            $list[] = [
                'nama' => $referensi['nama']
            ];
        }

        $response = $data;
        $response['referensi'] = $data['referensi_id'] ? $list : null;

        unset($response['referensi_id']);

        if($response['type'] != 'pertumbuhan'){
            unset($response['pertumbuhan']);
        }

        return $doc->responseGet($response);
    }

    function history ($vars)
    {
        global $self, $doc;

        $wilayahId = $self->setRememberId(-1);
        $wilayah = $self->getWilayah($wilayahId);

        $data = $self->riwayatTelaah((int) $vars['id'], (int) $self->opt->getActiveYear(), $wilayah);
        return $doc->responseGet($data);
    }

    // #11193: tiga cmd approval* dari vue/approval.vue kini satu jalur (lib/TelaahTrait::simpanTelaah) — level dari
    // wilayah di server, penelaah dari sesi. Satu keputusan = satu baris telaah (dulu 363 baris telaah + 363 status).
    function approvalKabupaten ()
    {
        global $self;
        return $self->simpanTelaah((array) ($_POST['data'] ?? []), 'Statistik');
    }

    function approvalKecamatan ()
    {
        return $this->approvalKabupaten();
    }

    function approvalKelurahan ()
    {
        return $this->approvalKabupaten();
    }

    function getApproval ()
    {
        global $self;
        return $self->isiModalTelaah((array) ($_POST['data'] ?? []), 'Statistik');
    }
}