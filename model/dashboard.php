<?php

namespace App\sdi\model;

class dashboard extends \Gov2lib\crudHandler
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

    function dataPerTahun ()
    {
        global $uri, $self;

        $result = [];
        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        try {
            $where = "";
            if($dsnId){
                $where = " AND view.opd_id = {$dsnId}";
            }

            $query = "SELECT kl.nama as opd, view.periode_tahun as tahun, COUNT(*) as jumlah
                FROM {$this->tbl->chart_dashboard} view
                JOIN {$this->tbl->kementerian} kl ON kl.id = view.opd_id
                WHERE view.periode_tahun = {$tahun} {$where}
                GROUP BY view.opd_id, view.periode_tahun";

            $result = \DB::query($query);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $result;
    }

    function dataSemuaTahun ()
    {
        global $uri, $self;

        $dsnId = (int) $this->dsn_id;

        $response = [
            'label' => [],
            'data' => [],
        ];
        try {
            $where = "";
            if($dsnId){
                $where = "WHERE id = {$dsnId}";
            }

            $label = \DB::query("SELECT periode_tahun as tahun FROM {$this->tbl->daftar_data} WHERE jenis != 'Spasial'
                                GROUP BY periode_tahun ORDER BY periode_tahun ASC");
            $kl = \DB::query("SELECT id, nama FROM {$this->tbl->kementerian} {$where}");

            $data = [];
            foreach($kl as $key => $value){
                $total = [];
                foreach($label as $i => $x){
                    $qTotal = "SELECT COUNT(*) as total FROM {$this->tbl->chart_dashboard} WHERE opd_id=%i AND periode_tahun=%i";
                    $result = \DB::queryFirstRow($qTotal, $value['id'], $x['tahun']);

                    if($result){
                        $nilai = (int) $result['total'];
                        array_push($total, $nilai);
                    }else{
                        array_push($total, 0);
                    }
                }
                $data[$key] = [
                    'name' => $value['nama'],
                    'data' => $total
                ];
            }

            $listLabel = [];
            foreach($label as $i => $x){
                $listLabel[$i] = $x['tahun'];
            }

            $response = [
                'label' => $listLabel,
                'data' => $data,
            ];

        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $response;
    }

    function jumlahDaftarDataChart () 
    {
        global $uri, $self;

        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        $q_total = "SELECT count(parent.id) as total
                    FROM {$this->tbl->daftar_data} parent
                    WHERE parent.id IS NOT NUll AND parent.jenis != 'Spasial' {$where}";
        $result_total = \DB::queryFirstRow($q_total);

        $q_ada = "SELECT count(*) as total
                    FROM {$this->tbl->chart_dashboard} parent
                    WHERE parent.periode_tahun = {$tahun} {$where}";
        $result_ada = \DB::queryFirstRow($q_ada);

        $totalTerisi = $result_ada['total'];

        $result = [
            'terisi' => (int) $totalTerisi,
            'belum' => (int) $result_total['total'] - (int) $totalTerisi
        ];

        return $result;
    }

    function jumlahDaftarDataOpdChart ()
    {
        global $uri, $self;

        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $q_total = "SELECT parent.opd_id
                FROM {$this->tbl->daftar_data} parent
                JOIN {$this->tbl->dataset} dataset ON dataset.daftar_data_id = parent.id
                WHERE dataset.periode_tahun = {$tahun} AND parent.jenis != 'Spasial'
                GROUP BY parent.opd_id";

        $result_total = \DB::query($q_total);

        $arrTotal = [];
        foreach($result_total as $key => $value){
            $arrTotal[$key] = $value['opd_id'];
        }
        $total = count($arrTotal);

        $q_opd = "SELECT count(id) as total FROM {$this->tbl->kementerian}";
        $result_opd = \DB::queryFirstRow($q_opd);

        $result = [
            'terisi' => (int) $total,
            'belum' => (int) $result_opd['total'] - (int) $total
        ];

        return $result;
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

    function jumlahDaftarDataKecChart () 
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

        $q_ada = "SELECT parent.id
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->dataset} dataset ON
                        dataset.daftar_data_id = parent.id AND
                        dataset.level_label = 'kelurahan'
                    WHERE dataset.periode_tahun = {$tahun} AND parent.referensi_id LIKE '%{$refKecId}%' AND parent.jenis != 'Spasial' {$where}
                    GROUP BY parent.id";
        $result_ada = \DB::query($q_ada);
        $totalTerisi = count($result_ada);

        $result = [
            'terisi' => (int) $totalTerisi,
            'belum' => (int) $totalKec - (int) $totalTerisi
        ];

        return $result;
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

    function getByDataSudah(){
        global $self;

        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = " AND view.opd_id = {$dsnId}";
        }

        $q = "SELECT data.id, data.nama, opd.nama as opd
                    FROM {$this->tbl->chart_dashboard} view
                    JOIN {$this->tbl->daftar_data} data ON data.id = view.id
                    JOIN {$this->tbl->kementerian} opd ON opd.id = data.opd_id
                    WHERE view.periode_tahun = {$tahun} AND data.jenis != 'Spasial' {$where}";
        $result = \DB::query($q);

        return $result;
    }

    function getByDataBelum(){
        global $self;

        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $data = $this->getByDataSudah();

        $arrId = [];
        foreach($data as $key => $value){
            $arrId[$key] = $value['id'];
        }
        $strId = implode("','",$arrId);

        $where = "";
        if($dsnId){
            $where = " AND data.opd_id = {$dsnId}";
        }
        
        $q = "SELECT data.id, data.nama, opd.nama as opd
                    FROM {$this->tbl->daftar_data} data
                    JOIN {$this->tbl->kementerian} opd ON opd.id = data.opd_id
                    WHERE data.id NOT IN ('{$strId}') AND data.jenis != 'Spasial' {$where}";
        $result = \DB::query($q);

        return $result;
    }

    function getByOpdSudah(){
        global $self;

        $q = "SELECT kl.id, '-' as nama, kl.nama as opd
                    FROM {$this->tbl->daftar_data} data
                    JOIN {$this->tbl->kementerian} kl ON kl.id = data.opd_id
                    JOIN {$this->tbl->dataset} dataset ON dataset.daftar_data_id = data.id
                    GROUP BY kl.id, kl.nama";
        $result = \DB::query($q);

        return $result;
    }

    function getByOpdBelum(){
        global $self;

        $kl = $this->getByOpdSudah();

        $arrId = [];
        foreach($kl as $key => $value){
            $arrId[$key] = $value['id'];
        }
        $strId = implode("','",$arrId);

        $q = "SELECT id, '-' as nama, nama as opd FROM {$this->tbl->kementerian} WHERE id NOT IN ('{$strId}') AND level_label = 'eselon2'";
        $result = \DB::query($q);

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

    function refKec(){

        return \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_referensi} WHERE nama LIKE '%kec%'")['id'];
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

    function getByKecSudah(){
        global $self, $config;
        
        $kabId = trim($config->domain->attr['id']);
        $kecAda = $this->getKecByDataSudah();

        $wilayahId = [];
        foreach($kecAda as $key => $value){
            $id = $value['id'];
            $kecId = \DB::queryFirstRow("SELECT kec_id FROM {$this->tbl->dataset} WHERE daftar_data_id = {$id} AND level_label='kecamatan'")['kec_id'];

            $wilayahId[$key] = $kecId;
        }

        $strId = implode("','", $wilayahId);
        $result = \DB::query("SELECT id, nama FROM {$this->tbl->wilayah} WHERE parent_id = {$kabId} AND id IN ('{$strId}')");

        return $result;
    }

    function getByKecBelum(){
        global $self, $config;

        $kabId = trim($config->domain->attr['id']);
        $wilayah = $this->getByKecSudah();

        $arrId = [];
        foreach($wilayah as $key => $value){
            $arrId[$key] = $value['id'];
        }
        $strId = implode("','",$arrId);

        $q = "SELECT nama FROM {$this->tbl->wilayah} WHERE parent_id = {$kabId} AND id NOT IN ('{$strId}')";
        $result = \DB::query($q);

        return $result;
    }

    function getDaftarData(){
        global $doc, $self;

        $dsnId = (int) $this->dsn_id;
        $tahun = $self->opt->getActiveYear();

        $where = "";
        if($dsnId){
            $where = "AND parent.opd_id = {$dsnId}";
        }

        $_response = [];
        try {
            $_query ="SELECT parent.id, parent.nama, kl.portal as opd, satuan.nama as satuan, satuan.rekap
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->dataset} dataset ON
                        dataset.daftar_data_id = parent.id AND
                        dataset.level_label = 'kelurahan' AND
                        dataset.periode_tahun = {$tahun}
                    JOIN {$this->tbl->kementerian} kl ON
                        kl.id = parent.opd_id
                    LEFT JOIN {$this->tbl->ref_satuan} satuan ON
                        satuan.id = parent.satuan_id
                    WHERE dataset.nilai IS NOT NULL {$where}
                    GROUP BY parent.id, parent.nama";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTotalDatasetKecamatan($daftarDataId){
        global $doc, $self;

        $tahun = $self->opt->getActiveYear();

        $response = null;
        try {
            $_query ="SELECT nilai FROM {$this->tbl->dataset}
                        WHERE level_label = 'kabupaten' AND daftar_data_id = %i AND periode_tahun = %i";
            $response = \DB::queryFirstRow($_query, $daftarDataId, $tahun);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getDatasetKecamatan($daftarDataId){
        global $doc, $self, $config;

        $kabId = trim($config->domain->attr['id']);
        $tahun = $self->opt->getActiveYear();

        $response = [];
        try {
            $_query ="SELECT wilayah.id, wilayah.nama, wilayah.level_label, dataset.nilai
                        FROM {$this->tbl->wilayah}
                        LEFT JOIN {$this->tbl->dataset} ON
                            dataset.kec_id = wilayah.id AND
                            dataset.level_label = 'kecamatan' AND
                            dataset.daftar_data_id = %i AND
                            dataset.periode_tahun = {$tahun}
                        WHERE wilayah.parent_id = %i AND wilayah.level_label='kecamatan'";
            $response = \DB::query($_query, $daftarDataId, $kabId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getDatasetKelurahan($daftarDataId, $kecId){
        global $doc, $self;

        $tahun = $self->opt->getActiveYear();

        $response = [];
        try {
            $_query ="SELECT wilayah.id, wilayah.nama, wilayah.level_label, dataset.nilai
                        FROM {$this->tbl->wilayah}
                        LEFT JOIN {$this->tbl->dataset} ON
                            dataset.kel_id = wilayah.id AND
                            dataset.level_label = 'kelurahan' AND
                            dataset.daftar_data_id = %i AND
                            dataset.periode_tahun = {$tahun}
                        WHERE wilayah.parent_id = %i AND wilayah.level_label='kelurahan'";
            $response = \DB::query($_query, $daftarDataId, $kecId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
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