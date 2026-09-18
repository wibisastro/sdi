<?php

namespace App\sdi\model;

use DB;
use App\sdi\lib\HistoryMetadataTrait;

class daftardata extends \Gov2lib\crudHandler
{
    use HistoryMetadataTrait;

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
        $this->tbl->kementerian=$this->tbl->kementerian;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
        $this->tbl->ref_urusan=$this->tbl->ref_urusan;
        $this->tbl->tagging_datamember=$this->tbl->tagging_datamember;
        $this->tbl->dataset=$this->tbl->dataset;
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->standar_data=$this->tbl->standar_data;
        $this->tbl->history_daftar_data=$this->tbl->history_daftar_data;
        $this->tbl->history_metadata=$this->tbl->history_metadata;
    }

    function loadTable (): void
    {
        global $self;
        $role = $self->ses->val['userRole'];
        $taggingOpd = $self->ses->val['data_tagging_opd'];

        $readonly = true;
        if(!empty($taggingOpd) && $taggingOpd['portal'] == 'bps'){
            $readonly = false;
        }

        if(empty($taggingOpd)){
            $readonly = false;
        }
        
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $GLOBALS['vueData']['is_dataset'] = true;
        $GLOBALS['vueData']['is_webgrid'] = false;
        $GLOBALS['vueData']['type'] = '';
        $GLOBALS['vueData']['is_readonly'] = $readonly;
        $GLOBALS['vueData']['is_public'] = $self->ses->val['account_id'] ? true : false;

        $GLOBALS['vueMethods'] .= '
            setWebgridCreate: function(){
                this.type = `create`;
                this.is_webgrid = true;
                this.is_dataset = false;
            },
            setWebgridEdit: function(){
                this.type = `edit`;
                this.is_webgrid = true;
                this.is_dataset = false;
            },
            setDataset: function(){
                this.type = ``;
                this.is_webgrid = false;
                this.is_dataset = true;
                eventBus.$emit("refreshData", 0);
            },';
    }

    function browse ($vars): array
    {
        global $self;

        $limit = $this->scroll((int)($vars['scroll'] ?? 1));

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;

        $result = [];
        $where = "";

        if($self->ses->val['account_id']){
            if($dsnId){
                $where = "parent.opd_id= {$dsnId} AND ";
            }
    
            if($self->ses->val['is_tagging_opd'] && $dsn == 'bps'){
                $where = "";
            }
        }
        

        $search = $this->searchField();

        if($_SESSION['is_search'] == 1){
            $vars['type'] = 'all';
        }

        $isLimit = "";
        if($vars['type'] != 'all'){
            $isLimit = "LIMIT {$limit}";
        }

        $q = "SELECT parent.id, parent.nama, kl.nama as opd, parent.urusan, satuan.nama as satuan
                FROM {$this->tbl->table} parent
                LEFT JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                WHERE {$where} %l {$isLimit}";

        try {
            $result = \DB::query($q, $search);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function getCount($id): mixed
    {
        global $self;

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;

        $result = [];

        $where = "";
        if($self->ses->val['account_id']){
            if($dsnId){
                $where = "parent.opd_id={$dsnId} AND";
            }

            if($self->ses->val['is_tagging_opd'] && $dsn == 'bps'){
                $where = "";
            }
        }else{
            $where = "";
        }

        $search = $this->searchField();

        $q = "SELECT COUNT(*) as totalRecord
                FROM {$this->tbl->table} parent WHERE {$where} %l";

        try {
            $result = \DB::queryFirstRow($q, $search);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function searchField(){
        global $self;

        $search = new \WhereClause('or');
        if($_SESSION['search_referensi']){
            foreach($_SESSION['search_referensi'] as $x){
                $id = $x;
                $search->add("FIND_IN_SET('{$id}', parent.referensi_id)");
            }
        }

        if($_SESSION['search_type']){
            foreach($_SESSION['search_type'] as $x){
                $type = $x;
                $search->add("parent.type = '{$type}'");
            }
        }

        if($_SESSION['search_keyword']){
            $nama = trim($_SESSION['search_keyword']);
            $search->add("parent.nama LIKE '%{$nama}%'");
        }

        if($_SESSION['search_jenis']){
            $nama = trim($_SESSION['search_jenis']);
            $search->add("parent.jenis LIKE '%{$nama}%'");
        }

        return $search;
    }

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.kodeindikator as kode_indikator, kl.nama as opd, parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.deskripsi, parent.kata_kunci, parent.lisensi, parent.kontak_nama, parent.kontak_email, parent.tanggal_terbit,
                        parent.jenis, parent.jenis_spasial, urusan.nama as urusan, satuan.rekap, satuan.nama as satuan,
                        pertumbuhan.nama as pertumbuhan, kd.sifat, sd.definisi,
                        member_create.fullname as user_buat,
                        member_edit.fullname as user_ubah,
                        parent.created_at as tanggal_buat,
                        parent.modify_at as tanggal_ubah
                        FROM {$this->tbl->table} parent
                        LEFT JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                        LEFT JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->table} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
                        LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = parent.urusan_id
                        LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                        LEFT JOIN {$this->tbl->member} member_create ON member_create.account_id = parent.created_by
                        LEFT JOIN {$this->tbl->member} member_edit ON member_edit.account_id = parent.modify_by
                        LEFT JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                        WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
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

    /** Satu baris daftar_data by id (dipakai saveHistory; sebelumnya method ini hilang → 500 saat hapus, temuan gov3sdi 2026-09-17). */
    function getDaftarDataById($id){
        $_response = [];
        try {
            $_query ="SELECT * FROM {$this->tbl->table} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function saveHistory($id){
        global $doc, $self;

        $accountId = $self->ses->val['account_id'];

        $response = $doc->response("is-primary","confirmClose",(INT)$id);
        try {
            $data = $this->getDaftarDataById($id);
            $data['daftar_data_id'] = $id;
            $data['deleted_at'] = new \DateTime();
            $data['deleted_by'] = $accountId;

            unset($data['id']);

            \DB::insert($this->tbl->history_daftar_data, $data);

            $response = $this->del($id);
        }catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Log History: %s", $e->getMessage())
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Log History: %s", $e->getMessage())
            ];
        }

        return $response;
    }

    function del($id){
        global $doc, $self;

        $response = $doc->response("is-primary","confirmClose",(INT)$id);
        try {
            \DB::delete($this->tbl->table, "id=%i", $id);
        }catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Delete: %s", $e->getMessage())
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Delete: %s", $e->getMessage())
            ];
        }
        return $response;
    }

    function deleteChild($id){
        global $doc, $self;

        try {
            \DB::delete($this->tbl->tagging_datamember, "data_id=%i", $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $res = array('error' => $doc->response('danger', 'infoSnackbar'));
        }
        return $res;
    }

    function save ($list, $type)
    {
        global $self;

        $response = [];

        $account_id = $self->ses->val['account_id'];
        $activeYear = $self->opt->getActiveYear();
        try {
            foreach ($list AS $key => $row) {
                if($type == 'create'){
                    $nama = trim($row[0]);

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                WHERE nama=%s", $nama);
                }else{
                    $id = $row[0];
                    $nama = trim($row[1]);

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table} WHERE id=%i", $id);
                }

                if($nama){
                    if ($exists) {
                        $data = [
                            'nama' => $nama,
                            'modify_by' => $account_id,
                            'modify_at' => new \DateTime(),
                            'periode_tahun' => $activeYear
                        ];
                        $sebelum = $this->snapshotDaftarData((int) $exists['id']);
                        \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
                        $this->catatHistoryMetadata((int) $exists['id'], 'webgrid', $sebelum, $this->snapshotDaftarData((int) $exists['id']));
                    } else {
                        $data = [
                            'nama' => $nama,
                            'created_by' => $account_id,
                            'created_at' => new \DateTime(),
                            'periode_tahun' => $activeYear
                        ];
                        \DB::insert($this->tbl->table, $data);
                        $baruId = (int) \DB::insertId();
                        $this->catatHistoryMetadata($baruId, 'tambah', null, $this->snapshotDaftarData($baruId));
                    }
                }
            }

            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Berhasil disimpan'
            );
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
            $response = array(
                'class'         => 'error',
                'callback'      => 'infoSnackbar',
                'notification'  => $e->getMessage()
            );
        }

        return $response;
    }

    function saveManual ($list, $type)
    {
        global $self;

        $response = [];

        $account_id = $self->ses->val['account_id'];
        $activeYear = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;
        try {
            foreach ($list AS $key => $row) {
                $kode = trim($row[0]);
                $nama = trim($row[1]);
                $satuan = trim($row[2]);
                $definisi = trim($row[3]);
                $referensi = trim($row[4]);
                $asal = trim($row[5]);

                $dataSatuan = [
                    'nama' => $satuan,
                    'rekap' => 'akumulasi'
                ];

                if($satuan){
                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_satuan} WHERE nama=%s", $satuan);
                    if ($exists) {
                        $satuanId = $exists['id'];
                    } else {
                        \DB::insert($this->tbl->ref_satuan, $dataSatuan);
                        $satuanId = \DB::insertId();
                    }
                }

                $dataRef = [
                    'nama' => $referensi
                ];

                if($referensi){
                    $existsRef = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_referensi} WHERE nama=%s", $referensi);
                    if ($existsRef) {
                        $refId = $existsRef['id'];
                    } else {
                        \DB::insert($this->tbl->ref_referensi, $dataRef);
                        $refId = \DB::insertId();
                    }
                }
                

                $data = [
                    // 'opd_id' => $dsnId,
                    'satuan_id' => $satuanId,
                    'referensi_id' => $refId,
                    'nama' => $nama,
                    'created_by' => $account_id ?? 0,
                    'periode_tahun' => $activeYear,
                    'asal' => $asal
                ];

                \DB::insert($this->tbl->table, $data);
                $dataId = \DB::insertId();

                $dataStandar = [
                    'daftar_data_id' => $dataId,
                    'kode' => $kode,
                    'definisi' => $definisi
                ];

                if($kode || $definisi){
                    \DB::insert($this->tbl->standar_data, $dataStandar);
                }
                
            }

            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Berhasil disimpan'
            );
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
            $response = array(
                'class'         => 'error',
                'callback'      => 'infoSnackbar',
                'notification'  => $e->getMessage()
            );
        }

        return $response;
    }
}