<?php namespace App\sdi;

class dashboard extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $self->ses->authenticate('admin');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Dashboard');
        $self->content();
        $self->loadTable();
    }

    function dataPerTahun ($vars)
    {
        global $self, $doc;

        $data = $self->dataPerTahun();
        return $doc->responseGet($data);
    }

    function dataSemuaTahun ($vars)
    {
        global $self, $doc;

        $data = $self->dataSemuaTahun();
        return $doc->responseGet($data);
    }

    function jumlahDaftarDataChart () {
        global $self, $doc;

        $data = $self->jumlahDaftarDataChart();
        return $doc->responseGet($data);
    }

    function jumlahDaftarDataOpdChart () {
        global $self, $doc;

        $data = $self->jumlahDaftarDataOpdChart();
        return $doc->responseGet($data);
    }

    function jumlahDaftarDataStatusChart () {
        global $self, $doc;

        $data = $self->jumlahDaftarDataStatusChart();
        return $doc->responseGet($data);
    }

    function jumlahDaftarDataKecChart () {
        global $self, $doc;

        $data = $self->jumlahDaftarDataKecChart();
        return $doc->responseGet($data);
    }

    function jumlahDaftarDataStatusKecChart () {
        global $self, $doc;

        $data = $self->jumlahDaftarDataStatusKecChart();
        return $doc->responseGet($data);
    }

    function table(){
        global $self;

        $result = [
            [
                'title' => 'Daftar Nama Data yang SUDAH diisi oleh OPD',
                'type' => 'data_opd',
                'value' => 1
            ],
            [
                'title' => 'Daftar Nama Data yang BELUM diisi oleh OPD',
                'type' => 'data_opd',
                'value' => 0
            ],[
                'title' => 'Daftar Nama OPD yang SUDAH mengisi Data',
                'type' => 'opd',
                'value' => 1
            ],
            [
                'title' => 'Daftar Nama OPD yang BELUM mengisi Data',
                'type' => 'opd',
                'value' => 0
            ],
            [
                'title' => 'Daftar Nama Data yang PENDING',
                'type' => 'status',
                'value' => 'pending'
            ],
            [
                'title' => 'Daftar Nama Data yang APPROVED',
                'type' => 'status',
                'value' => 'approved'
            ],
            [
                'title' => 'Daftar Nama Data yang REJECTED',
                'type' => 'status',
                'value' => 'rejected'
            ],
            // [
            //     'title' => 'Daftar Nama Data yang ADVISED',
            //     'type' => 'status',
            //     'value' => 'advise'
            // ],
            [
                'title' => 'Daftar Nama Data yang belum ditelaah Walidata Pendukung (PENDING)',
                'type' => 'status_walidata',
                'label' => 'Walidata Pendukung',
                'value' => 'pending'
            ],
            [
                'title' => 'Daftar Nama Data yang disetujui Walidata Pendukung (APPROVED)',
                'type' => 'status_walidata',
                'label' => 'Walidata Pendukung',
                'value' => 'approved'
            ],
            [
                'title' => 'Daftar Nama Data yang ditolak Walidata Pendukung (REJECTED)',
                'type' => 'status_walidata',
                'label' => 'Walidata Pendukung',
                'value' => 'rejected'
            ],
            [
                'title' => 'Daftar Nama Data yang belum ditelaah Walidata (PENDING)',
                'type' => 'status_walidata',
                'label' => 'Walidata',
                'value' => 'pending'
            ],
            [
                'title' => 'Daftar Nama Data yang disetujui Walidata (APPROVED)',
                'type' => 'status_walidata',
                'label' => 'Walidata',
                'value' => 'approved'
            ],
            [
                'title' => 'Daftar Nama Data yang ditolak Walidata (REJECTED)',
                'type' => 'status_walidata',
                'label' => 'Walidata',
                'value' => 'rejected'
            ],
            [
                'title' => 'Daftar Nama Data yang sudah diberi advis oleh Pembina Data (ADVISED)',
                'type' => 'status_walidata',
                'label' => 'Pembina Data',
                'value' => 'advise'
            ]
        ];

        return $result;
    }

    function table2(){
        global $self;

        $result = [
            [
                'title' => 'Daftar Nama Data yang SUDAH diisi oleh KECAMATAN',
                'type' => 'kec_data_opd',
                'value' => 1
            ],
            [
                'title' => 'Daftar Nama Data yang BELUM diisi oleh KECAMATAN',
                'type' => 'kec_data_opd',
                'value' => 0
            ],
            [
                'title' => 'Daftar Nama KECAMATAN yang SUDAH mengisi Data',
                'type' => 'kec',
                'value' => 1
            ],
            [
                'title' => 'Daftar Nama KECAMATAN yang BELUM mengisi Data',
                'type' => 'kec',
                'value' => 0
            ],
            [
                'title' => 'Daftar Nama Data yang PENDING',
                'type' => 'kec_status',
                'value' => 'pending'
            ],
            [
                'title' => 'Daftar Nama Data yang APPROVED',
                'type' => 'kec_status',
                'value' => 'approved'
            ],
            [
                'title' => 'Daftar Nama Data yang REJECTED',
                'type' => 'kec_status',
                'value' => 'rejected'
            ],
            [
                'title' => 'Daftar Nama Data yang ADVISED',
                'type' => 'kec_status',
                'value' => 'advise'
            ]
        ];

        return $result;
    }

    function getDataDetail(){
        global $self;

        $data = $_POST['data'];
        $type = $data['type'];

        $result = [];
        if($type == 'data_opd'){
            if($data['value'] == 1){
                $result = $self->getByDataSudah();
            }else{
                $result = $self->getByDataBelum();
            }
        }else if($type == 'opd'){
            if($data['value'] == 1){
                $result = $self->getByOpdSudah();
            }else{
                $result = $self->getByOpdBelum();
            }
        }else if($type == 'status'){
            $result = $self->getByDataStatus($data);
        }else if($type == 'kec_data_opd'){
            if($data['value'] == 1){
                $result = $self->getKecByDataSudah();
            }else{
                $result = $self->getKecByDataBelum();
            }
        }else if($type == 'kec'){
            if($data['value'] == 1){
                $result = $self->getByKecSudah();
            }else{
                $result = $self->getByKecBelum();
            }
        }else if($type == 'kec_status'){
            $result = $self->getKecByDataStatus($data);
        }else if($type == 'status_walidata'){
            $result = $self->getDataStatusByWalidata($data);
        }

        return $result;
    }

    function getDaftarData () {
        global $self;

        $response=$self->getDaftarData();
        return $response;
    }

    function getDatasetKecamatan($vars){
        global $self;

        $id = $vars['id'];

        if($id){
            $response['total'] = $self->getTotalDatasetKecamatan($id);
        }

        $response['list'] = $self->getDatasetKecamatan($id);

        return $response;
    }

    function getDatasetKelurahan(){
        global $self;

        $data = $_POST['data'];
        $id = $data['id'];
        $kecId = $data['kec_id'];

        $response=$self->getDatasetKelurahan($id, $kecId);
        return $response;
    }
}