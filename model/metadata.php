<?php

namespace App\sdi\model;

use DB;
use App\sdi\lib\HistoryMetadataTrait;

class metadata extends \Gov2lib\crudHandler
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
        $GLOBALS['vueData']['is_list_delete'] = $role == 'webmaster' ? true : false;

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

    function browse ($scroll): array
    {
        global $self;

        $limit = $this->scroll((int)($scroll ?? 1));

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

        $q = "SELECT parent.id, parent.referensi_id, parent.kodeindikator, parent.nama, parent.jenis, parent.jenis_spasial,
                parent.cara_hitung, parent.formula, parent.type,
                parent.deskripsi, parent.kata_kunci, parent.lisensi,
                parent.urusan as urusan_lama, urusan.nama as urusan,
                kl.nama as opd, satuan.nama as satuan
                FROM {$this->tbl->table} parent
                LEFT JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                LEFT JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = parent.urusan_id
                WHERE {$where} %l LIMIT $limit";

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
            $where = "sifat_data_id = 5 AND";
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

        $search = new \WhereClause('and');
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

        if($_SESSION['search_urusan']){
            $urusanId = $_SESSION['search_urusan'];
            $search->add("parent.urusan_id = {$urusanId}");
        }

        return $search;
    }

    function getOpd(){
        global $doc, $self;

        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = "AND id = {$dsnId}";
        }

        $_response = null;
        try {
            $_query ="SELECT * FROM {$this->tbl->kementerian} WHERE level_label='eselon2' {$where}";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getSatuan(){
        global $doc, $self;

        $_response = null;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_satuan}";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getReferensi(){
        global $doc, $self;

        $_response = null;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_referensi}";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getUrusan() {
        global $uri,$config,$self;

        $_response = [];
        try {
            $_query ="SELECT id, nama FROM {$this->tbl->ref_urusan} WHERE level_label = 'urusan'";
            $_response = DB::query($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getOpdByName($nama){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->kementerian} WHERE nama=%s";
            $_response = \DB::queryFirstRow($_query, $nama);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getSatuanByName($nama){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_satuan} WHERE nama=%s";
            $_response = \DB::queryFirstRow($_query, $nama);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getReferensiByName($nama){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_referensi} WHERE nama=%s";
            $_response = \DB::queryFirstRow($_query, $nama);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getKlasifikasiByName($nama){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->sifat_data} WHERE sifat=%s";
            $_response = \DB::queryFirstRow($_query, $nama);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function save ($list, $type)
    {
        global $self;

        $response = [];

        $account_id = $self->ses->val['account_id'];
        $activeYear = $self->opt->getActiveYear();
        try {
            foreach ($list AS $key => $row) {
                $opd = $this->getOpdByName($row[6]);

                if($type == 'create'){
                    $nama = $nama = trim($row[2]);

                    $satuan = $this->getSatuanByName($row[3]);
                    $referensi = $this->getReferensiByName($row[5]);
                    $urusan = $this->getOpdByName($row[1]);

                    $data = [
                        'satuan_id' => $satuan['id'],
                        'referensi_id' => $referensi['id'],
                        'opd_id' => $opd['id'],
                        'urusan_id' => $urusan['id'],
                        'jenis' => trim($row[0]),
                        'nama' => $nama,
                        'cara_hitung' => trim($row[4]),
                        // kolom H-J webgrid: metadata DCAT (kosong -> NULL)
                        'deskripsi' => trim((string) ($row[7] ?? '')) ?: null,
                        'kata_kunci' => trim((string) ($row[8] ?? '')) ?: null,
                        'lisensi' => trim((string) ($row[9] ?? '')) ?: null,

                        'sifat_data_id' => $this->getKlasifikasiByName('Terbuka')['id'],
                        'type' => 'angka',
                        'prioritas' => 'tidak',
                        'periode' => 'tahunan',
                        'periode_tahun' => $activeYear,
                        'created_by' => $account_id,
                        'created_at' => new \DateTime(),
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                WHERE opd_id=%i and nama=%s", $opd['id'], $nama);
                }else{
                    $id = $row[0];
                    $nama = $nama = trim($row[1]);
                    $data = [
                        'opd_id' => $opd['id'],
                        'nama' => $nama,
                        'formula' => trim($row[3]),
                        'type' => trim($row[4]),
                        'cara_hitung' => trim($row[5]),
                        // kolom H-J webgrid: metadata DCAT (kosong -> NULL)
                        'deskripsi' => trim((string) ($row[7] ?? '')) ?: null,
                        'kata_kunci' => trim((string) ($row[8] ?? '')) ?: null,
                        'lisensi' => trim((string) ($row[9] ?? '')) ?: null,
                        'modify_by' => $account_id,
                        'modify_at' => new \DateTime(),
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table} WHERE id=%i", $id);
                }

                if($nama){
                    if ($exists) {
                        $sebelum = $this->snapshotDaftarData((int) $exists['id']);
                        \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
                        $this->catatHistoryMetadata((int) $exists['id'], 'webgrid', $sebelum, $this->snapshotDaftarData((int) $exists['id']));
                    } else {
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

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.kodeindikator as kode_indikator, parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.deskripsi, parent.kata_kunci, parent.lisensi, parent.kontak_nama, parent.kontak_email, parent.tanggal_terbit,
                        parent.jenis, parent.jenis_spasial, urusan.nama as urusan, satuan.rekap,
                        kd.sifat, pertumbuhan.nama as pertumbuhan, sd.definisi,
                        member_create.fullname as user_buat,
                        member_edit.fullname as user_ubah,
                        parent.created_at as tanggal_buat,
                        parent.modify_at as tanggal_ubah
                        FROM {$this->tbl->table} parent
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

    function getDaftarData(){
        global $doc, $self;

        $dsnId = (int) $this->dsn_id;

        // $where = "";
        // if($dsnId){
        //     $where = "AND opd_id = {$dsnId}";
        // }

        try {
            $_query ="SELECT parent.id, parent.nama, kl.portal
                        FROM {$this->tbl->table} parent
                        JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                        WHERE parent.type != 'pertumbuhan'";
            $_response = \DB::query($_query);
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

    function getDaftarDataById($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->table} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getDataSpasial($field=null){
        global $doc, $self;

        $dsnId = (int) $this->dsn_id;

        $where = "AND parent.jenis_spasial='polygon'";
        if($field){ 
            $where = "AND parent.jenis_spasial='{$field}'";
        }

        if($dsnId){
            $where .= " AND parent.opd_id = {$dsnId}";
        }

        $_response = [];
        try {
            $_query ="SELECT parent.id, parent.nama, kl.portal
                        FROM {$this->tbl->table} parent
                        JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                        WHERE parent.jenis = 'Spasial' {$where}";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getDataStatistik(){
        global $doc, $self;

        $dsnId = (int) $this->dsn_id;

        $where = "";
        if($dsnId){
            $where = " AND parent.opd_id = {$dsnId}";
        }

        $_response = [];
        try {
            $_query ="SELECT parent.id, parent.nama, kl.portal
                        FROM {$this->tbl->table} parent
                        JOIN {$this->tbl->dataset} dataset ON dataset.daftar_data_id = parent.id
                            AND dataset.level_label = 'kelurahan' AND dataset.nilai IS NOT NULL
                        JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                        WHERE parent.jenis != 'Spasial' {$where} GROUP BY parent.id";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getDataByIds($ids){
        global $doc, $self;

        $_response = [];
        try {
            $_query ="SELECT id, nama FROM {$this->tbl->table} WHERE id IN ($ids)";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function saveFormula($data, $param){
        global $self;

        $response = [];

        try {
            \DB::update($this->tbl->table, $param, 'id=%i', $data['id']);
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

    function getNilaiKelurahan($daftarDataId, $kecId){
        global $doc, $self;

        $_response = null;
        try {
            $_query ="SELECT t1.daftar_data_id, t1.kec_id, t1.kel_id, t2.nama as wilayah, t2.level_label, t1.nilai
                        FROM {$this->tbl->dataset} t1
                        JOIN {$this->tbl->wilayah} t2 ON t2.id = t1.kel_id
                        WHERE t1.level_label='kelurahan' AND t1.daftar_data_id=%i AND t1.kec_id=%i AND t1.nilai IS NOT NULL";
            $_response = \DB::query($_query, $daftarDataId, $kecId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getNilaiKecamatan($daftarDataId){
        global $doc, $self;

        $_response = null;
        try {
            $_query ="SELECT t1.daftar_data_id, t1.kec_id, t2.nama as wilayah, t2.level_label, t1.nilai
                        FROM {$this->tbl->dataset} t1
                        JOIN {$this->tbl->wilayah} t2 ON t2.id = t1.kec_id
                        WHERE t1.level_label='kecamatan' AND t1.daftar_data_id=%i AND t1.nilai IS NOT NULL ORDER BY t1.nilai DESC";
            $_response = \DB::query($_query, $daftarDataId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getKecamatan(){
        global $doc, $self, $config;

        $kabId = trim($config->domain->attr['id']);

        $_response = [];
        try {
            $_query ="SELECT * FROM {$this->tbl->wilayah} WHERE level_label='kecamatan' AND parent_id={$kabId}";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function bulk() {
        global $uri,$self;

        $response = [];
        try {
            $_query ="SELECT parent.id,parent.referensi_id, parent.nama, kl.nama as opd,
                        parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.deskripsi, parent.kata_kunci, parent.lisensi, parent.kontak_nama, parent.kontak_email, parent.tanggal_terbit,
                        parent.jenis, parent.jenis_spasial, urusan.nama as urusan, satuan.rekap, satuan.nama as satuan,
                        kd.sifat, pertumbuhan.nama as pertumbuhan, sd.definisi,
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
                        LEFT JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id";
            $list = DB::query($_query);

            foreach($list as $x){
                $data = $x;
                $data['referensi'] = $x['referensi_id'] ? $this->getReferensiByIds($x['referensi_id']) : null;
                unset($data['referensi_id']);

                $response[] = $data;
            }
        } catch (\MeekroDBException $e) {
            print_r($e->getMessage());exit;
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $response;
    }

    function getReferensiByIds($refId){
        global $doc, $self;

        $result = [];
        try {
            $_query ="SELECT * FROM {$this->tbl->ref_referensi} WHERE id IN ({$refId})";
            $_response = \DB::query($_query);

            $list = [];
            foreach($_response as $key => $value){
                $list[$key] = $value['nama'];
            }

            if(!empty($list)){
                $result = implode(",",$list);
            }
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }

        return $result;
    }

    function getUrusanKategori(){
        global $doc, $self;

        $_response = [];
        try {
            $_query ="SELECT * FROM {$this->tbl->ref_urusan} WHERE level_label='kategori'";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }
}