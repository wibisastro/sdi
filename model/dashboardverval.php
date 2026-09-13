<?php

namespace App\sdi\model;

class dashboardverval extends \Gov2lib\crudHandler
{
    function __construct ()
    {
        global $config, $doc;
        $this->templateDir=__DIR__."/../view";
        $path=explode("\\",__CLASS__);
        $this->className=$path[sizeof($path)-1];
        $this->controller=__DIR__."/../".$this->className.".php";
        try {
            $cookies = $doc->envRead($_COOKIE['Gov2Session']);
            $this->dsn = $cookies['opd'];
            $this->dsn_id = $cookies['opd_id'];
        } catch (\Exception $e) {
            $this->dsn = $cookies['opd'];
            $this->dsn_id = $cookies['opd_id'];
        }
        parent::__construct(trim($config->domain->attr['dsn']));
        $this->tbl->dataset = $this->tbl->dataset;
        $this->tbl->daftar_data = $this->tbl->daftar_data;
        $this->tbl->kementerian = $this->tbl->kementerian;
        $this->tbl->chart_dashboard = $this->tbl->chart_dashboard;
        $this->tbl->wilayah = $this->tbl->wilayah;
        $this->tbl->status = $this->tbl->status_daftar_data;
        $this->tbl->ref_referensi = $this->tbl->ref_referensi;
        $this->tbl->ref_satuan = $this->tbl->ref_satuan;
        $this->tbl->telaah_daftar_data = $this->tbl->telaah_daftar_data;
    }

    function loadTable (): void
    {
        global $self;

        $dsnId = (int) $this->dsn_id;
        $GLOBALS['vueData']['dsnId'] = $dsnId;
        $GLOBALS['vueData']['optTahun'] = $self->opt->getActiveYear();

        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
    }

    function jumlahDaftarDataStatusChart ()
    {
        global $uri, $self;

        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        $q_approved = "SELECT count(parent.id) as total
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama = 'approved' AND status.nama != 'advise' AND parent.jenis != 'Spasial' {$where}";
        $result_approved = \DB::queryFirstRow($q_approved);

        $q_rejected = "SELECT count(parent.id) as total
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama = 'rejected' AND status.nama != 'advise' AND parent.jenis != 'Spasial' {$where}";
        $result_rejected = \DB::queryFirstRow($q_rejected);

        $q_pending = "SELECT count(parent.id) as total
                    FROM {$this->tbl->daftar_data} parent
                    WHERE parent.jenis != 'Spasial' {$where}";
        $result_pending = \DB::queryFirstRow($q_pending);

        $result = [
            'approved' => (int) $result_approved['total'],
            'pending' => (int) $result_pending['total'] - ($result_approved['total'] + $result_rejected['total']),
            'rejected' => (int) $result_rejected['total']
        ];

        return $result;
    }

    function refKec(){

        return \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_referensi} WHERE nama LIKE '%kec%'")['id'];
    }

    function jumlahDaftarDataStatusKecChart ()
    {
        global $uri, $self;

        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        $refKecId = $this->refKec();

        $q_kec = "SELECT parent.id FROM {$this->tbl->daftar_data} parent
                WHERE parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}";
        $r_kec = \DB::query($q_kec);
        $totalKec = count($r_kec);

        $q_approved = "SELECT parent.id
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama = 'approved' AND parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}";
        $result_approved = \DB::query($q_approved);
        $totalApproved = count($result_approved);

        $q_rejected = "SELECT parent.id
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama = 'pending' AND parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}";
        $result_rejected = \DB::query($q_rejected);
        $totalRejected = count($result_rejected);

        $result = [
            'pending' => (int) $totalKec - ($totalApproved + $totalRejected),
            'approved' => (int) $totalApproved,
            'rejected' => (int) $totalRejected
        ];

        return $result;
    }

    function getByDataStatus($data){
        global $self;

        $status = $data['value'];
        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        if($status == 'pending'){
            $q_status = "SELECT parent.id
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama IN ('approved','rejected','advise') AND parent.jenis != 'Spasial' {$where}";
            $status = \DB::query($q_status);

            $arrId = [];
            foreach($status as $key => $value){
                $arrId[$key] = $value['id'];
            }
            $strId = implode("','",$arrId);

            $q = "SELECT parent.id, parent.nama, opd.nama as opd 
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    WHERE parent.id NOT IN ('{$strId}') AND parent.jenis != 'Spasial' {$where}";
        }else{
            $q = "SELECT parent.id, parent.nama, opd.nama as opd
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama = '{$status}' AND parent.jenis != 'Spasial' {$where}";
        }

        $result = \DB::query($q);

        return $result;
    }

    function getKecByDataSudah(){
        global $self;

        $refKecId = $this->refKec();

        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        $q = "SELECT parent.id, parent.nama, opd.nama as opd
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    JOIN {$this->tbl->dataset} dataset ON
                        dataset.daftar_data_id = parent.id AND
                        dataset.level_label = 'kelurahan'
                    WHERE dataset.periode_tahun = {$tahun} AND parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}
                    GROUP BY parent.id, parent.nama";
        $result = \DB::query($q);

        return $result;
    }

    function getKecByDataBelum(){
        global $self;

        $list = $this->getKecByDataSudah();
        $refKecId = $this->refKec();
        $dsnId = (int) $this->dsn_id;

        $arrId = [];
        foreach($list as $key => $value){
            $arrId[$key] = $value['id'];
        }
        $strId = implode("','",$arrId);

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        $q = "SELECT parent.id, parent.nama, opd.nama as opd
                FROM {$this->tbl->daftar_data} parent
                JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                WHERE parent.id NOT IN ('{$strId}') AND parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}";
        $result = \DB::query($q);

        return $result;
    }

    function getKecByDataStatus($data){
        global $self;

        $status = $data['value'];

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        $refKecId = $this->refKec();

        if($status == 'pending'){
            $q_status = "SELECT parent.id
                    FROM {$this->tbl->daftar_data} parent
                    LEFT JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama IN ('approved','rejected','advise') AND parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}";
            $status = \DB::query($q_status);

            $arrId = [];
            foreach($status as $key => $value){
                $arrId[$key] = $value['id'];
            }
            $strId = implode("','",$arrId);

            $q = "SELECT parent.id, parent.nama, opd.nama as opd
                    FROM {$this->tbl->daftar_data}
                    JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    WHERE id NOT IN ('{$strId}') AND referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial'";
        }else{
            $q = "SELECT parent.id, parent.nama, opd.nama as opd
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    JOIN {$this->tbl->status} status ON
                        status.daftar_data_id = parent.id AND
                        status.level_label = 'kabupaten'
                    WHERE status.nama = '{$status}' AND parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}";
        }

        $result = \DB::query($q);

        return $result;
    }

    function getDataStatusByWalidata($data){
        global $self;

        $dsnId = (int) $this->dsn_id;
        $status = $data['value'];
        $label = $data['label'];

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        if($status == 'pending'){
            $q_status = "SELECT parent.id
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->telaah_daftar_data} telaah ON
                        telaah.transaction_id = parent.id AND
                        telaah.level_label = 'kabupaten'
                    WHERE telaah.review IN ('approved','rejected','advise')
                        AND telaah.status = 'active'
                        AND telaah.walidata = '{$label}'
                        AND parent.jenis != 'Spasial' {$where}";
            $status = \DB::query($q_status);

            $arrId = [];
            foreach($status as $key => $value){
                $arrId[$key] = $value['id'];
            }
            $strId = implode("','",$arrId);

            $q = "SELECT parent.id, parent.nama, opd.nama as opd
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    WHERE parent.id NOT IN ('{$strId}') AND parent.jenis != 'Spasial' {$where}";
        }else{
            $q = "SELECT parent.id, parent.nama, opd.nama as opd
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->kementerian} opd ON opd.id = parent.opd_id
                    JOIN {$this->tbl->telaah_daftar_data} telaah ON
                        telaah.transaction_id = parent.id AND
                        telaah.level_label = 'kabupaten'
                    WHERE telaah.review = '{$status}'
                        AND telaah.walidata = '{$label}'
                        AND telaah.status = 'active'
                        AND parent.jenis != 'Spasial' {$where}";
        }

        $result = \DB::query($q);

        return $result;
    }
}