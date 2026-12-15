<?php

namespace App\sdi\model;

use App\sdi\lib\PenjagaData;

class dataset extends \Gov2lib\crudHandler
{
    use \Gov2lib\Traits\FilterPanel;
    use \App\sdi\lib\FilterReferensiOptions;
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
        $this->tbl->table=$this->tbl->daftar_data;
        $this->tbl->instansi=$this->tbl->instansi;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
        $this->tbl->ref_urusan=$this->tbl->ref_urusan;
        $this->tbl->tagging_datamember=$this->tbl->tagging_datamember;
        $this->tbl->tagging_opdmember = $this->tbl->tagging_opdmember;
        $this->tbl->tagging_wilayahmember = $this->tbl->tagging_wilayahmember;
        $this->tbl->dataset = $this->tbl->dataset;
        $this->tbl->wilayah = $this->tbl->wilayah;
        $this->tbl->options=$this->tbl->options;
        $this->tbl->dataset_snapshot=$this->tbl->dataset_snapshot;
    }

    function loadTable (): void
    {
        global $self, $config;

        $rOptions = $this->getOptionsTahun();

        $column = ['id', 'nama', 'satuan'];
        foreach($rOptions as $key => $value){
            array_push($column, $value['nama']);
        }

        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;

        $GLOBALS['vueData']['isShow'] = $self->ses->val['account_id'] ? true : false;
        $GLOBALS['vueData']['columns'] = $column;
    }

    function browse ($scroll): array
    {
        global $self, $config;

        $limit = $this->scroll((int)($scroll ?? 1));

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;
        $wilayahId = trim($config->domain->attr['id']);

        $getColumnTahun = $this->getOptionsTahun();

        $_response = [];

        $where = "";
        if($dsnId){
            $where = "parent.opd_id = {$dsnId} AND";
        }

        if($self->ses->val['is_tagging_opd'] && $dsn == 'bps'){
            $where = "";
        }
        $where .= $this->predikatLihatWhere();

        $search = $this->searchField();

        $q = "SELECT parent.id, parent.nama, parent.jenis, kl.nama as opd, satuan.nama as satuan
                FROM {$this->tbl->table} parent
                JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                LEFT JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                WHERE {$where} %l LIMIT $limit";
        
        try {
            $result = \DB::query($q, $search);
            $ids = array_column($result, 'id');

            $dataset = $this->fetchDataset($ids, 'kabupaten', $wilayahId);

            $_response = [];
            foreach ($result AS $key=>$val) {
                $id = $val['id'];
                $_response[$key]=$val;

                $arrTahun = [];
                foreach($getColumnTahun as $i => $x){
                    $tahun = $x['nama'];

                    $searchDataset = array_filter($dataset[$id] ?? [], function($x) use ($tahun) {
                        return $x['periode_tahun'] == $tahun;
                    });

                    $nilai = null;
                    if($searchDataset){
                        $foundDataset = reset($searchDataset);
                        $nilai = $foundDataset['nilai'];
                    }

                    $arrTahun[$tahun] = $nilai;
                }

                $_response[$key] = $val + $arrTahun;
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $_response;
    }

    /**
     * Nilai dataset ter-group per daftar_data_id (#11718) — sama seperti model/perdataset.php:
     * setiap id yang diminta selalu punya kunci (isi [] bila tidak ada baris di level itu),
     * dan $ids kosong tidak dikirim ke SQL sebagai "IN ()".
     */
    function fetchDataset($ids, $wilayahLevel, $wilayahId=null, $wilayahParentId=null) {
        $ids = array_values(array_map('intval', is_array($ids) ? $ids : [$ids]));

        $groupedResult = [];
        foreach ($ids as $id) {
            $groupedResult[$id] = [];
        }

        if (!$ids) {
            return $groupedResult;
        }

        $daftarDataId = implode(',', $ids);
        $wilayahLevel = in_array($wilayahLevel, ['kabupaten', 'kecamatan', 'kelurahan'], true) ? $wilayahLevel : 'kabupaten';
        $wilayahId = (int) $wilayahId;
        $wilayahParentId = (int) $wilayahParentId;

        $where = "";
        if($wilayahLevel == 'kelurahan'){
            if($wilayahParentId){
                $where = "AND kec_id={$wilayahParentId}";
            }
        }else if($wilayahLevel == 'kabupaten'){
            if($wilayahId){
                $where = "AND kab_id={$wilayahId}";
            }
        }

        $query = "SELECT * FROM {$this->tbl->dataset} WHERE daftar_data_id IN ({$daftarDataId}) AND level_label = '{$wilayahLevel}' {$where}";

        try {
            $result = \DB::query($query);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
            return $groupedResult;
        }

        foreach ($result as $row) {
            $groupedResult[$row['daftar_data_id']][] = $row;
        }
        return $groupedResult;
    }

    public function getOptionsTahun(){
        global $doc, $self, $config;

        $response = [];
        try {
            $query = "SELECT child.nama
                    FROM {$this->tbl->options} parent
                    JOIN {$this->tbl->options} child ON child.parent_id = parent.id
                    WHERE parent.nama LIKE '%Tahun%' ORDER BY nama ASC";
            $response = \DB::query($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getCounts ()
    {
        global $self;

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;

        $result = [];

        $where = "";
        if($dsnId){
            $where = "parent.opd_id={$dsnId} AND";
        }

        if($self->ses->val['is_tagging_opd'] && $dsn == 'bps'){
            $where = "";
        }
        $where .= $this->predikatLihatWhere();

        $search = $this->searchField();

        $q = "SELECT COUNT(*) as totalRecord
                FROM {$this->tbl->table} parent
                LEFT JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                WHERE {$where} %l";

        try {
            $result = \DB::queryFirstRow($q, $search);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    /** Prefiks WHERE hak lihat (berakhiran AND): nilai Tertutup hanya untuk yang berhak (lib/PenjagaData). */
    private function predikatLihatWhere(): string
    {
        $lihat = PenjagaData::predikatLihat('parent', 'kd');
        return $lihat !== '' ? ' ' . substr($lihat, 5) . ' AND' : '';
    }

    /** Filter panel M9 (json/dataset_filter.json); nilai lewat placeholder, field digabung AND. */
    function searchField(){
        return $this->filterWhere('');
    }

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.jenis, urusan.nama as urusan,
                        kd.sifat, member.fullname as member,
                        pertumbuhan.nama as pertumbuhan,
                        parent.created_at as tanggal_buat
                        FROM {$this->tbl->table} parent
                        JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->member} member ON member.account_id = parent.created_by
                        LEFT JOIN {$this->tbl->table} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
                        LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = parent.urusan_id
                        WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    // public function getDatasetSnapshotByWilayah($id, $wilayahId, $wilayahLevel){
    //     global $self;

    //     $_response = null;
    //     try {
    //         $_query ="SELECT * FROM {$this->tbl->dataset_snapshot} WHERE daftar_data_id=%i and wilayah_id=%i and level_label=%s";
    //         $_response = \DB::queryFirstRow($_query, $id, $wilayahId, $wilayahLevel);
    //     } catch (\MeekroDBException $DBException) {
    //         $this->exceptionHandler($DBException->getMessage());
    //     }
    //     return $_response;
    // }

    function getListKecamatan(){
        global $doc, $self, $config;

        $response = [];
        try {
            $_query ="SELECT id, nama, level_label FROM {$this->tbl->wilayah} WHERE parent_id = %i AND level_label='kecamatan'";
            $response = \DB::query($_query, trim($config->domain->attr['id']));
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getListKelurahan($wilayahId){
        global $doc, $self, $config;

        $response = [];
        try {
            $_query ="SELECT id, nama, level_label FROM {$this->tbl->wilayah} WHERE parent_id = %i AND level_label='kelurahan'";
            $response = \DB::query($_query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getReferensiById($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_referensi} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getDaftarData($id){
        global $doc, $self;

        try {
            $_query ="SELECT parent.id, parent.nama, satuan.nama as satuan
                    FROM {$this->tbl->daftar_data} parent
                    LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getListDownload($id){
        global $self;

        $kecamatan = $this->getKecamatan($id);

        $list = [];
        foreach($kecamatan as $value){
            $list[] = [
                'kecamatan' => $value['nama'],
                'kelurahan' => null,
                'nilai' => $value['nilai'],
            ];

            $kelurahan = $this->getKelurahan($value['id'], $id);
            foreach($kelurahan as $x){
                $list[] = [
                    'kecamatan' => null,
                    'kelurahan' => $x['nama'],
                    'nilai' => $x['nilai'],
                ];
            }
        }

        return $list;
    }

    function getKecamatan($daftarDataId){
        global $doc, $self, $config;

        $activeYear = (int) $self->opt->getActiveYear();
        $daftarDataId = (int) $daftarDataId;

        $response = [];
        try {
            $_query ="SELECT wilayah.id, wilayah.nama, wilayah.level_label, dataset.nilai
                        FROM {$this->tbl->wilayah}
                        LEFT JOIN {$this->tbl->dataset} ON
                            dataset.kec_id = wilayah.id AND
                            dataset.level_label = 'kecamatan' AND
                            dataset.daftar_data_id = {$daftarDataId} AND
                            dataset.periode_tahun = {$activeYear}
                        WHERE wilayah.parent_id = %i AND wilayah.level_label='kecamatan'";
            $response = \DB::query($_query, trim($config->domain->attr['id']));
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getKelurahan($id, $daftarDataId){
        global $doc, $self;

        $activeYear = (int) $self->opt->getActiveYear();
        $daftarDataId = (int) $daftarDataId;

        $response = [];
        try {
            $_query ="SELECT wilayah.id, wilayah.nama, wilayah.level_label, dataset.nilai
                        FROM {$this->tbl->wilayah}
                        LEFT JOIN {$this->tbl->dataset} ON
                            dataset.kel_id = wilayah.id AND
                            dataset.level_label = 'kelurahan' AND
                            dataset.daftar_data_id = {$daftarDataId} AND
                            dataset.periode_tahun = {$activeYear}
                        WHERE wilayah.parent_id = %i AND wilayah.level_label='kelurahan'";
            $response = \DB::query($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    public function getDataset($id, $wilayahId, $wilayahLevel){
        global $self;

        $wilayahId = (int) $wilayahId;
        $_response = null;
        try {
            if($wilayahLevel == 'kelurahan'){
                $where = "AND kel_id={$wilayahId}";
            }else if($wilayahLevel == 'kecamatan'){
                $where = "AND kec_id={$wilayahId}";
            }else{
                $where = "AND kab_id={$wilayahId}";
            }

            $_query ="SELECT * FROM {$this->tbl->dataset} WHERE daftar_data_id=%i and level_label=%s {$where}";
            $_response = \DB::query($_query, $id, $wilayahLevel);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }
}