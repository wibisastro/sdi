<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class pembinaspasial extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $self->ses->authenticate('admin');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $dsn = (string)$self->dsn;
        $role = $self->ses->val['userRole'];
        $self->gov2nav->setDefaultNav('menu_all.xml');

        // if($role == 'webmaster'){
        //     throw new \Exception("AccessDenied:Menu ini hanya boleh diakses selain Role Webmaster");
        // }

        $doc->body("pageTitle",'Pembina Spasial');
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
        global $self, $doc, $scriptID;

        $wilayahId = $self->setRememberId(-1);
        $wilayah = $self->getWilayah($wilayahId);

        $data = $self->get_approval_history($vars['id'], $wilayah);
        return $doc->responseGet($data);
    }
    
    function approvalKabupaten (){
        global $self, $config, $doc, $scriptID;

        $data = $_POST['data'];

        $item = $data['item'];
        $notes = $data['notes'];
        $review = $data['review'];

        $kabId = trim($config->domain->attr['id']);
        $activeYear = $self->opt->getActiveYear();
        $createdBy = $self->ses->val['account_id'];
        $createdName = $self->ses->val['fullname'];

        $listAllWilayah = $self->getAllWilayah();

        $batchApproval = [];
        $batchStatus = [];
        foreach($listAllWilayah as $x){
            $parentWilayahId = $x['level_label'] == 'kabupaten' ? 0 : $x['parent_id'];

            $batchApproval[] = [
                'transaction_id' => $item['id'],
                'opd_id' => $item['opd_id'],
                'wilayah_id' => $x['id'],
                'wilayah_parent_id' => $parentWilayahId,
                'penelaah_id' => $item['penelaah_id'],
                'level_label' => $x['level_label'],
                'penelaah_nama' => $item['penelaah_nama'],
                'walidata' => $item['penelaah'],
                'status' => 'active',
                'review' => $review,
                'notes' => $notes,
                'periode_tahun' => $activeYear,
                'created_name' => $createdName,
                'created_by' => $createdBy
            ];

            $batchStatus[] = [
                'daftar_data_id' => $item['id'],
                'opd_id' => $item['opd_id'],
                'wilayah_id' => $x['id'],
                'wilayah_parent_id' => $parentWilayahId,
                'level_label' => $x['level_label'],
                'nama' => $review,
                'periode_tahun' => $activeYear,
                'created_by' => $createdBy
            ];
        }

        $self->arciveAllApproval($item);
        $self->saveApprovalBatch($batchApproval);

        if($item['penelaah_nama'] != 'Pembina Data'){
            $telaah = $self->getTelaah($item['id'], $item['opd_id'], $kabId, 'kabupaten');

            $approved = array_filter($telaah, function($x) {
                return $x['review'] === 'approved';
            });
            $rejected = array_filter($telaah, function($x) {
                return $x['review'] == 'rejected';
            });

            if (count($approved) > 1) {
                $status = 'approved';
            } else if (count($rejected) > 0) {
                $status = 'rejected';
            } else {
                $status = 'pending';
            }

            $existsStatus = $self->getStatus($item['id'], $kabId, 'kabupaten');
            if($existsStatus){
                $self->updateStatus($item['id'], $status);
            }else{
                $batchStatus = array_map(function ($x) use ($status) {
                    $x['nama'] = $status;
                    return $x;
                }, $batchStatus);
                
                $self->saveStatusBatch($batchStatus);
            }
        }

        $response = [
            'class' => 'success',
            'callback' => 'infoSnackbar',
            'notification' => "{$item['nama']} berhasil di ({$review})"
        ];

        return $response;
    }

    function approvalKecamatan (){
        global $self, $config, $doc, $scriptID;

        $data = $_POST['data'];

        $item = $data['item'];
        $notes = $data['notes'];
        $review = $data['review'];

        $kabId = trim($config->domain->attr['id']);
        $activeYear = $self->opt->getActiveYear();
        $createdBy = $self->ses->val['account_id'];
        $createdName = $self->ses->val['fullname'];

        $kecamatan = [
            'id' => $item['wilayah_id'],
            'parent_id' => $kabId,
            'level_label' => 'kecamatan'
        ];
        $listKelurahan = $self->getWilayahByParent($item['wilayah_id'], 'kelurahan');

        $listAllWilayah = array_merge([$kecamatan], $listKelurahan);

        $batchApproval = [];
        $batchStatus = [];
        foreach($listAllWilayah as $x){
            $batchApproval[] = [
                'transaction_id' => $item['id'],
                'opd_id' => $item['opd_id'],
                'wilayah_id' => $x['id'],
                'wilayah_parent_id' => $x['parent_id'],
                'penelaah_id' => $item['penelaah_id'],
                'level_label' => $x['level_label'],
                'penelaah_nama' => $item['penelaah_nama'],
                'walidata' => $item['penelaah'],
                'status' => 'active',
                'review' => $review,
                'notes' => $notes,
                'periode_tahun' => $activeYear,
                'created_name' => $createdName,
                'created_by' => $createdBy
            ];

            $batchStatus[] = [
                'daftar_data_id' => $item['id'],
                'opd_id' => $item['opd_id'],
                'wilayah_id' => $x['id'],
                'wilayah_parent_id' => $x['parent_id'],
                'level_label' => $x['level_label'],
                'nama' => $review,
                'periode_tahun' => $activeYear,
                'created_by' => $createdBy
            ];
        }

        if($item['penelaah_nama'] != 'Pembina Data'){
            $self->deleteStatusAll($item['id'], $item['wilayah_id']);
        }

        $self->arciveAllApproval($item, $item['wilayah_id']);

        $self->saveApprovalBatch($batchApproval);

        if($item['penelaah_nama'] != 'Pembina Data'){
            $telaah = $self->getTelaah($item['id'], $item['opd_id'], $item['wilayah_id'], 'kecamatan');

            $approved = array_filter($telaah, function($x) {
                return $x['review'] === 'approved';
            });
            $rejected = array_filter($telaah, function($x) {
                return $x['review'] == 'rejected';
            });

            if (count($approved) > 1) {
                $status = 'approved';
            } else if (count($rejected) > 0) {
                $status = 'rejected';
            } else {
                $status = 'pending';
            }

            $batchStatus = array_map(function ($x) use ($status) {
                $x['nama'] = $status;
                return $x;
            }, $batchStatus);

            $saveStatus = $self->saveStatusBatch($batchStatus);
        }

        $totalTelaah = $self->getTelaah($item['id'], $item['opd_id'], $kabId, 'kecamatan', null, $item['penelaah_id'], 1);
        $totalWilayah = $self->getTotalWilayahParent($kabId, 'kecamatan');

        if(count($totalTelaah) == $totalWilayah['total']){
            $this->saveApproval($item, $notes, $review, $kabId, 0, 'kabupaten');
        }

        $response = [
            'class' => 'success',
            'callback' => 'infoSnackbar',
            'notification' => "{$item['nama']} berhasil di ({$review})"
        ];

        return $response;
    }

    function approvalKelurahan (){
        global $self, $config, $doc, $scriptID;

        $data = $_POST['data'];

        $item = $data['item'];
        $notes = $data['notes'];
        $review = $data['review'];

        $response = $this->saveApproval($item, $notes, $review, $item['wilayah_id'], $item['wilayah_parent_id'], $item['wilayah_level']);

        $totalTelaah = $self->getTelaah($item['id'], $item['opd_id'], $item['wilayah_parent_id'], $item['wilayah_level'], null, $item['penelaah_id'], 1);
        $totalWilayah = $self->getTotalWilayahParent($item['wilayah_parent_id'], $item['wilayah_level']);

        if(count($totalTelaah) == $totalWilayah['total']){
            $wilayahParent = $self->getWilayah($item['wilayah_parent_id']);

            $this->saveApproval($item, $notes, $review, $wilayahParent['id'], $wilayahParent['parent_id'], $wilayahParent['level_label']);
        }

        return $response;
    }

    function saveApproval ($item, $notes, $review, $wilayahId, $wilayahParentId, $wilayahLevel)
    {
        global $self, $config, $doc;

        $activeYear = $self->opt->getActiveYear();

        // if ($item['nilai'] == "kosong") {
        //     $response = [
        //         'class' => 'danger',
        //         'callback' => 'infoSnackbar',
        //         'notification' => "Gagal approval ({$item['nama']}) karena data masih Kosong."
        //     ];

        //     return $response;
        // }

        $_data = [
            'transaction_id' => $item['id'],
            'opd_id' => $item['opd_id'],
            'wilayah_id' => $wilayahId,
            'wilayah_parent_id' => $wilayahParentId,
            'penelaah_id' => $item['penelaah_id'],
            'level_label' => $wilayahLevel,
            'penelaah_nama' => $item['penelaah_nama'],
            'walidata' => $item['penelaah'],
            'status' => 'active',
            'review' => $review,
            'notes' => $notes,
            'periode_tahun' => $activeYear,
            'created_name' => $self->ses->val['fullname'],
            'created_by' => $self->ses->val['account_id']
        ];

        $approvalId = $self->save_approval($_data);
        if ($approvalId) {
            $self->archive_old_approval($approvalId, $_data);

            if($item['penelaah_nama'] != 'Pembina Data'){
                $this->resaveStatus($item, $review, $wilayahId, $wilayahParentId, $wilayahLevel);
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => "{$item['nama']} berhasil di ({$review})"
            ];
        } else {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => "Gagal menyimpan approval ({$item['nama']}), silahkan coba lagi"
            ];
        }
        return $response;
    }

    function resaveStatus($item, $review, $wilayahId, $wilayahParentId, $wilayahLevel){
        global $self;

        $activeYear = $self->opt->getActiveYear();
    
        $telaah = $self->getTelaah($item['id'], $item['opd_id'], $wilayahId, $wilayahLevel);

        $totalApproved = array_filter($telaah, function($x) {
            return $x['review'] === 'approved';
        });

        $totalRejected = array_filter($telaah, function($x) {
            return $x['review'] == 'rejected';
        });

        if (count($totalApproved) > 1) {
            $status = 'approved';
        } else if (count($totalRejected) > 0) {
            $status = 'rejected';
        } else {
            $status = 'pending';
        }

        $param = [
            'daftar_data_id' => $item['id'],
            'opd_id' => $item['opd_id'],
            'wilayah_id' => $wilayahId,
            'wilayah_parent_id' => $wilayahParentId,
            'level_label' => $wilayahLevel,
            'nama' => $status,
            'periode_tahun' => $activeYear,
            'created_by' => $self->ses->val['account_id']
        ];
        $self->resaveStatus($param);
    }

    function getApproval(){
        global $self;

        $data = $_POST['data'];
        $item = $data['item'];

        $response = $self->getApproval($item['id'], $item['wilayah_id'], $item['wilayah_level']);
        return $response;
    }
}