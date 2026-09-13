<?php namespace App\sdi;

class dashboardverval extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Dashboard');
        $self->content();
        $self->loadTable();
    }

    function jumlahDaftarDataStatusChart () {
        global $self, $doc;

        $data = $self->jumlahDaftarDataStatusChart();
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
        if($type == 'status'){
            $result = $self->getByDataStatus($data);
        }else if($type == 'kec_data_opd'){
            if($data['value'] == 1){
                $result = $self->getKecByDataSudah();
            }else{
                $result = $self->getKecByDataBelum();
            }
        }else if($type == 'kec_status'){
            $result = $self->getKecByDataStatus($data);
        }else if($type == 'status_walidata'){
            $result = $self->getDataStatusByWalidata($data);
        }

        return $result;
    }
}