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
        global $self, $doc, $scriptID;

        $data = $self->get_approval_history($vars['id']);
        return $doc->responseGet($data);
    }

    function approval ($vars)
    {
        global $self, $config, $doc;

        $data = $vars['data'];
        $item = $data['item'];

        $type = $data['type'];
        $note = $data['note'];

        $dsn_id = (int)$self->dsn_id;
        $dsn = (string)$self->dsn;
        $activeYear = $self->opt->getActiveYear();

        $response = array(
            'class' => 'success',
            'callback' => 'infoSnackbar',
            'notification' => "{$item['nama']} berhasil di {$type}"
        );

        $dataTagging = $self->ses->val['data_tagging_opd'];

        $penelaahId = $dataTagging['id'];
        $penelaahNama = $dataTagging['portal'];

        $_data = array(
            'transaction_id' => $item['id'],
            'opd_id' => $item['opd_id'],
            'penelaah_id' => $penelaahId,
            'penelaah_nama' => $penelaahNama,
            'status' => 'active',
            'review' => $type,
            'notes' => $note,
            'periode_tahun' => $activeYear,
            'created_name' => $self->ses->val['fullname'],
            'created_by' => $self->ses->val['account_id']
        );

        if ($_data['notes'] === "") {
            $response['class'] = 'warning';
            $response['notification'] = "Tidak dapat melakukan telaah terhadap ({$item['nama']}) tanpa Alasan";
            return $response;
        }

        $new_approval_id = $self->save_approval($_data);

        if ($new_approval_id) {
            $self->archive_old_approval($new_approval_id, $_data);

            $dataStatus = [
                'daftar_data_id' => $_data['transaction_id'],
                'opd_id' => $_data['opd_id'],
                'nama' => $_data['review'],
                'periode_tahun' => $activeYear,
            ];
            $self->saveStatusPembinaData($dataStatus);
        } else {
            $response['class'] = 'danger';
            $response['notification'] = "Gagal menyimpan approval ({$item['nama']}), silahkan coba lagi";
        }
        return $doc->responseGet($response);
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