<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class pembinadata extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100; // #11194: 300 baris × (approval + badges + column-telaah) per muat; samakan dengan walidata
        $self->ses->authenticate('admin');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $role = $self->ses->val['userRole'];
        $taggingOpd = $self->ses->val['data_tagging_opd'];

        // Webmaster (superuser penguji, xml/superuser.xml) lolos gerbang admin + BPS/Bappeda; halaman tetap
        // readonly karena getPermissionCrud() tidak memberi approval untuk webmaster (#10801).
        if($role != 'webmaster'){
            if($role != 'admin'){
                throw new \Exception("AccessDenied:Menu ini hanya boleh diakses Role Admin");
            }

            $arr = ['bps','bappeda'];
            if(!in_array($taggingOpd['portal'] ?? '', $arr)){
                throw new \Exception("AccessDenied:Menu ini hanya boleh diakses Role BPS atau BAPPEDA");
            }
        }

        $doc->body("pageTitle",'Pembina Data');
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
        $data = $self->browse($vars['scroll']);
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
        global $self, $doc, $config;

        $kab = (int) trim((string) $config->domain->attr['id']);
        $data = $self->riwayatTelaah((int) $vars['id'], (int) $self->opt->getActiveYear(),
            ['id' => $kab, 'parent_id' => 0, 'level_label' => 'kabupaten']);
        return $doc->responseGet($data);
    }

    // #11193: approval Pembina Data lewat lib/TelaahTrait (tabel telaah, jenjang pembina, tingkat kabupaten).
    // vue/approval.vue memanggil getApproval lalu approvalKabupaten (dulu cmd getApproval tidak ada → modal tak terbuka).
    function getApproval ()
    {
        global $self;
        return $self->isiModalTelaah((array) ($_POST['data'] ?? []), $self->jenisPembina(), $self->penelaahPembina());
    }

    function approvalKabupaten ()
    {
        global $self;
        return $self->simpanTelaah((array) ($_POST['data'] ?? []), $self->jenisPembina(), $self->penelaahPembina());
    }

    function approvalKecamatan ()
    {
        return $this->approvalKabupaten();
    }

    function approvalKelurahan ()
    {
        return $this->approvalKabupaten();
    }

    /** Bentuk payload lama {item, type, note} — dipertahankan untuk klien lama. */
    function approval ($vars)
    {
        global $self, $doc;

        $data = (array) ($vars['data'] ?? []);
        $hasil = $self->simpanTelaah(
            ['item' => (array) ($data['item'] ?? []), 'review' => $data['type'] ?? '', 'notes' => $data['note'] ?? null],
            $self->jenisPembina(), $self->penelaahPembina()
        );
        return $doc->responseGet($hasil);
    }

    public function getColumnTelaah($vars){
        global $self, $doc;

        $data = $vars['data'];

        $result = [];
        foreach($data as $x){
            $list = $self->getColumnTelaah($x['id'], $x['opd_id']);

            $key = 'i' . $x['id'];
            $result[$key] = $list;

        }

        return $result;
    }
}