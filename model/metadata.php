<?php

namespace App\sdi\model;

use DB;
use App\sdi\lib\Aritmetika;
use App\sdi\lib\HistoryMetadataTrait;
use Gov2lib\Traits\FilterPanel;

class metadata extends \Gov2lib\crudHandler
{
    use HistoryMetadataTrait;
    use FilterPanel;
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

        // mode halaman = tab (vue/mode-tabs.vue): daftar | tambah | ubah | terhapus. is_dataset/is_webgrid/type diturunkan dari tab
        // supaya body lama (tablepack, webgrid-meta-data-create|edit) tidak berubah.
        $GLOBALS['vueData']['tab'] = 'daftar';
        $GLOBALS['vueData']['is_dataset'] = true;
        $GLOBALS['vueData']['is_webgrid'] = false;
        $GLOBALS['vueData']['is_deleted'] = false;
        $GLOBALS['vueData']['grid_dirty'] = false; // isian webgrid belum tersimpan → mode-tabs minta konfirmasi
        $GLOBALS['vueData']['type'] = '';
        $GLOBALS['vueData']['is_readonly'] = $readonly;
        $GLOBALS['vueData']['is_public'] = $self->ses->val['account_id'] ? true : false;
        $GLOBALS['vueData']['is_list_delete'] = $role == 'webmaster' ? true : false;

        $GLOBALS['vueMethods'] .= '
            setMode: function(key){
                this.grid_dirty = false;
                this.tab = key;
                this.is_dataset = (key === "daftar");
                this.is_webgrid = (key === "tambah" || key === "ubah");
                this.is_deleted = (key === "terhapus");
                this.type = key === "tambah" ? `create` : (key === "ubah" ? `edit` : ``);
                if (key === "daftar") {
                    eventBus.$emit("refreshData", 0);
                }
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
                parent.deskripsi, parent.kata_kunci, parent.lisensi, parent.tingkat_produsen,
                parent.urusan as urusan_lama, urusan.nama as urusan,
                kl.nama as opd, satuan.nama as satuan
                FROM {$this->tbl->table} parent
                LEFT JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                LEFT JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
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

    /** Filter panel M9 (json/metadata_filter.json); nilai lewat placeholder, bukan interpolasi. */
    function searchField(){
        return $this->filterWhere('');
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
            $_query ="SELECT * FROM {$this->tbl->instansi} WHERE level_label='eselon2' {$where}";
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
            $_query ="SELECT * FROM {$this->tbl->instansi} WHERE nama=%s";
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
        if ($type != 'create') {
            // rumus diperiksa sebelum baris mana pun ditulis (lihat lib/Aritmetika)
            foreach (array_values((array) $list) as $i => $row) {
                $rumus = trim((string) ($row[3] ?? ''));
                if ($rumus !== '' && !Aritmetika::sah($rumus)) {
                    return [
                        'class'         => 'error',
                        'callback'      => 'infoSnackbar',
                        'notification'  => sprintf('Rumus baris ke-%d tidak dikenali', $i + 1),
                    ];
                }
            }
        }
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
                // #11183: instansi kecamatan → data khas kecamatan (tingkat kecamatan); OPD: kolom tidak disentuh
                if (!empty($opd['id']) && $this->tingkatProdusenSah($opd['id'], '') === 'kecamatan') {
                    $data['tingkat_produsen'] = 'kecamatan';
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

    /**
     * Tingkat produsen nilai yang sah (#11183): instansi kecamatan (wilayah_id terisi) → selalu 'kecamatan'
     * (data khas kecamatan itu); selain itu pilihan form bila dikenal, default 'kabupaten'.
     */
    public function tingkatProdusenSah($opdId, $tingkat): string
    {
        try {
            $wilayahId = \DB::queryFirstField("SELECT wilayah_id FROM {$this->tbl->instansi} WHERE id=%i", (int) $opdId);
        } catch (\MeekroDBException $e) {
            $wilayahId = null;
        }
        if ((int) $wilayahId > 0) { return 'kecamatan'; }
        return in_array($tingkat, ['kabupaten', 'kecamatan'], true) ? $tingkat : 'kabupaten';
    }

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.kodeindikator as kode_indikator, parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.deskripsi, parent.kata_kunci, parent.lisensi, parent.kontak_nama, parent.kontak_email, parent.tanggal_terbit,
                        CASE parent.tingkat_produsen WHEN 'kecamatan' THEN 'Kecamatan — tiap kecamatan mengisi nilainya' ELSE 'Kabupaten — pengampu mengisi per desa, direkap' END AS tingkat_produsen,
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
                        JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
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
                        JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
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
                        JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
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
        $ids = implode(',', array_filter(array_map('intval', is_array($ids) ? $ids : explode(',', (string) $ids)), fn($x) => $x > 0));
        if ($ids === '') {
            return $_response;
        }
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
                        LEFT JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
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