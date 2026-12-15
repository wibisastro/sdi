<?php

namespace App\sdi\model;

use DB;
use App\sdi\model\index;
use App\sdi\lib\Aritmetika;
use App\sdi\lib\PenjagaData;

class produsendata extends \Gov2lib\crudHandler
{
    use \App\sdi\lib\TelaahTrait;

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
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
        $this->pathUrlProd = '/var/www/sdi/doksdi';
        $this->prod = $_SERVER['SERVER_NAME'] == 'sdi.kukarkab.go.id';

        $this->tbl->table=$this->tbl->dataset;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
        $this->tbl->wilayah=$this->tbl->wilayah;
        $this->tbl->instansi=$this->tbl->instansi;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->tagging_opdmember=$this->tbl->tagging_opdmember;
        $this->tbl->tagging_wilayahmember=$this->tbl->tagging_wilayahmember;
        $this->tbl->tagging_datamember=$this->tbl->tagging_datamember;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->ref_urusan=$this->tbl->ref_urusan;
        $this->tbl->standar_data=$this->tbl->standar_data;
        $this->tbl->options=$this->tbl->options;
        $this->tbl->history_dataset=$this->tbl->history_dataset;
        $this->tbl->view_dataset=$this->tbl->view_dataset;
    }

    function loadTable (): void
    {
        global $self;

        $role = $self->ses->val['userRole'];
        $dsnId = (int) $this->dsn_id;
        $taggingOpd = $self->ses->val['data_tagging_opd'];
        $apiKey = $self->opt->get(['nama' => 'API Key Map'])['value'];

        $readonly = true;
        if(!empty($taggingOpd) && $taggingOpd['portal'] == 'bps'){
            $readonly = false;
        }

        if(empty($taggingOpd)){
            $readonly = false;
        }

        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 10;
        $GLOBALS['vueData']['interval'] = array(50, 100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $GLOBALS['vueData']['is_rekapkab'] = true;
        $GLOBALS['vueData']['is_rekapkec'] = false;
        $GLOBALS['vueData']['is_rekapkel'] = false;
        $GLOBALS['vueData']['is_webgrid'] = false;
        // operator kecamatan (#11183) mengisi data tingkat kecamatan langsung di tabel Rekap Kecamatan
        $GLOBALS['vueData']['is_entri_kec'] = (bool) index::wilayahKunci();
        $GLOBALS['vueData']['webgrid_dari'] = 'kel';
        $GLOBALS['vueData']['wilayah_data'] = null;
        $GLOBALS['vueData']['id'] = null;
        $GLOBALS['vueData']['activeYear'] = $self->opt->getActiveYear();
        $GLOBALS['vueData']['is_hitung_rekap'] = $readonly;
        $GLOBALS['vueData']['is_download'] = $dsnId ? true : false;
        $GLOBALS['vueData']['api_key_map'] = $apiKey;

        $permission = index::getPermissionCrud();
        $GLOBALS['vueData']['isProdusenData'] = $permission['isProdusenData'];

        $GLOBALS['vueCreated'] .= 'eventBus.$on("lastLevel", this.switchTable);';
        $GLOBALS['vueMethods'] .= 'switchTable: function(data){
            var parent;
            if(data.data) {
                parent = data.parent;
                data = data.data;
            }

            this.wilayah_data = data;
            this.id = data["id"];

            if(data.hasOwnProperty("level_label") && data.level_label == "kecamatan") {
                this.is_rekapkab = false;
                this.is_rekapkec = true;
                this.is_rekapkel = false;
                this.is_webgrid = false;
                eventBus.$emit("refreshDataprodusendata_kec",data["id"]);
            }else if(data.hasOwnProperty("level_label") && data.level_label == "kelurahan") {
                this.is_rekapkab = false;
                this.is_rekapkec = false;
                this.is_rekapkel = true;
                this.is_webgrid = false;
                eventBus.$emit("refreshDataprodusendata_kel",data["id"]);
            } else {
                this.is_rekapkab = true;
                this.is_rekapkec = false;
                this.is_rekapkel = false;
                this.is_webgrid = false;
                eventBus.$emit("refreshDataprodusendata_kab",data["id"]);
            }
        },
        setWebgrid: function(){
            this.webgrid_dari = this.is_rekapkec ? "kec" : "kel";
            this.is_webgrid = true;
            this.is_rekapkab = false;
            this.is_rekapkec = false;
            this.is_rekapkel = false;
        },
        setRekapKec: function(){
            this.is_webgrid = false;
            if (this.webgrid_dari === "kec") {
                this.is_rekapkec = true;
                eventBus.$emit("refreshDataprodusendata_kec", this.id);
            } else {
                this.is_rekapkel = true;
                eventBus.$emit("refreshDataprodusendata_kel", this.id);
            }
        },
        ';
        $instances = ['produsendata_kab', 'produsendata_kec', 'produsendata_kel'];

        foreach($instances as $instance){
            $GLOBALS['vueData']['searchQuery'.$instance]='';
            $GLOBALS['vueCreated'].='eventBus.$on("searchQuery'.$instance.'", this.setQuery'.$instance.');';
            $GLOBALS['vueMethods'].='setQuery'.$instance.': function(data) {this.searchQuery'.$instance.'=data;},';

            $GLOBALS['vueData']['scrolls'.$instance]=1;
            $GLOBALS['vueCreated'].='eventBus.$on("setScrolls'.$instance.'", this.setScrolls'.$instance.');';
            $GLOBALS['vueMethods'].='setScrolls'.$instance.': function(data) {this.scrolls'.$instance.'=data;},';

            $GLOBALS['vueData']['itemPerPage'.$instance]=50;
            $GLOBALS['vueCreated'].='eventBus.$on("setItemPerPage'.$instance.'", this.setItemPerPage'.$instance.');';
            $GLOBALS['vueMethods'].='setItemPerPage'.$instance.': function(data) {this.itemPerPage'.$instance.'=data},';

        }
    }

    function browse($vars) {
        global $uri,$config,$self, $scriptID;

        $activeYear = $this->opt->getActiveYear();
        $limit = $this->scroll((int)($vars['scroll'] ?? 1));
        $dsnId = (int) $this->dsn_id;
        $wilayahId = $this->setRememberId((int)($vars['id'] ?? 0));
        $wilayah = $this->getWilayah($wilayahId);

        $self->ses->val['produsendata_wilayah_id'] = $wilayahId;
        $self->ses->sesSave($self->ses->val);

        $_response = [];
        try {
            // saringan produsen nilai (#11183): instansi, operator kecamatan, penugasan data/wilayah
            $where = $this->kondisiProdusen($wilayah, 't1');

            if($wilayah['level_label'] == 'kecamatan'){
                $whereDataset = "AND dataset.level_label = 'kecamatan' AND dataset.kec_id = %i";
            }else if($wilayah['level_label'] == 'kelurahan'){
                $whereDataset = "AND dataset.level_label = 'kelurahan' AND dataset.kel_id = %i";
            }else{
                $whereDataset = "AND dataset.level_label = 'kabupaten' AND dataset.kab_id = %i";
            }

            $isLimit = "";
            if($vars['type'] != 'all'){
                $isLimit = "LIMIT {$limit}";
            }

            if($vars['jenis'] == 'webgrid'){
                $where .= " AND t1.jenis != 'Spasial'";
                // webgrid hanya memuat baris yang sah disimpan di level ini (lihat idsBolehSimpan)
                $where .= (($wilayah['level_label'] ?? '') === 'kecamatan')
                    ? " AND t1.tingkat_produsen = 'kecamatan'"
                    : " AND t1.tingkat_produsen <> 'kecamatan'";
            }

            $select = "";
            if($vars['jenis'] != 'download'){
                $select = ", t1.formula, t1.type, t1.cara_hitung";
            }

            $_query_dataset="SELECT t1.id, t1.referensi_id, t1.nama, t1.jenis, t2.nama as opd, satuan.nama as satuan, satuan.rekap,
                            dataset.nilai {$select}
                            FROM {$this->tbl->daftar_data} t1
                            LEFT JOIN {$this->tbl->instansi} t2 ON t2.id = t1.opd_id
                            LEFT JOIN {$this->tbl->table} dataset
                                ON dataset.daftar_data_id = t1.id
                                AND dataset.periode_tahun = '{$activeYear}'
                                {$whereDataset}
                            LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id
                            WHERE t1.id IS NOT NULL {$where} {$isLimit}";
            $_dataset = \DB::query($_query_dataset, $wilayah['id']);

            $listReferensi = $this->geReferensi();

            $_response = [];
            foreach ($_dataset AS $key=>$val) {
                $_response[$key] = $val;
                
                if($vars['jenis'] != 'webgrid'){
                    if($val['nilai'] == '' || $val['nilai'] == null){
                        if($val['jenis'] == 'Spasial'){
                            $_response[$key]['nilai'] = 'Spasial';
                        }else{
                            $_response[$key]['nilai'] = 'Kosong';
                        }
                    }
                }

                if($vars['jenis'] != 'download'){
                    $_response[$key]['wilayah_id'] = $wilayahId;
                    $_response[$key]['wilayah_nama'] = $wilayah['nama'];
                    $_response[$key]['wilayah_parent_id'] = $wilayah['parent_id'];
                    $_response[$key]['wilayah_level'] = $wilayah['level_label'];
                }
                
                $referensi = null;
                if(!empty($val['referensi_id'])){
                    $referensi = $this->fetchReferensi($val['referensi_id'], $listReferensi);
                }

                $_response[$key]['referensi'] = $referensi;

                unset($_response[$key]['referensi_id']);
            }

        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function fetchReferensi($refIds, $list){
        global $doc, $self;

        $refIds = explode(",", $refIds);

        $filterReferensi = array_filter($list, function ($x) use ($refIds) {
            return in_array($x['id'], $refIds);
        });

        $nama = array_column($filterReferensi, "nama");
        $result = implode(",", $nama);

        return $result;
    }

    function geReferensi() {
        $query = "SELECT * FROM {$this->tbl->ref_referensi}";
        $result = \DB::query($query);

        return $result;
    }

    function getKecKel($kecId)
    {
        global $doc, $config;

        $_response = [];
        $query = "SELECT id, nama, level_label FROM {$this->tbl->wilayah} WHERE id=%i or parent_id=%i";

        try {
            $result = \DB::query($query, $kecId, $kecId);

            foreach($result as $x){
                array_push($_response, $x['id']);
            }
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getReferensiByIds($refId){
        global $doc, $self;

        $ids = array_filter(array_map('intval', explode(',', (string) $refId)));
        if (empty($ids)) {
            return '';
        }

        $result = '';
        try {
            $idList = implode(',', $ids);
            $_query ="SELECT * FROM {$this->tbl->ref_referensi} WHERE id IN ({$idList})";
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

    /**
     * Saringan baris daftar data menurut produsen nilai (#11183, rencana/sdi-produsen-kecamatan.md §3.3), dipakai
     * browse/getCounts/save supaya tabel, hitungan, dan hak simpan selalu sama. $wilayah = baris wilayah konteks.
     *  - Operator kecamatan (instansi penugasan ber-wilayah_id K): hanya data tingkat_produsen='kecamatan' yang
     *    bersama (pengampu bukan instansi kecamatan) atau khas K (opd_id = instansi K), dan hanya di K/desanya.
     *  - Instansi OPD (penugasan / pilihan topbar): opd_id = instansi — perilaku lama, termasuk data tingkat
     *    kecamatan yang diampunya (melihat nilai 27 kecamatan).
     *  - Penugasan data (tagging_datamember) membatasi ke id yang ditugaskan; penugasan wilayah lama (desa/UPTD)
     *    menambah data selain tingkat kabupaten di wilayah penugasan (pengganti bendera referensi 'kec').
     *  - Tanpa instansi (Walidata Daerah, webmaster): semua.
     */
    function kondisiProdusen(?array $wilayah, string $a = 't1'): string
    {
        global $self;

        // akun tanpa penugasan apa pun (Pengguna Data) tidak memproduksi: cakupan kosong = tidak ada baris,
        // bukan semua baris. Tanpa instansi yang sah = hanya webmaster / Walidata Daerah (PenjagaData::semua).
        $akses = PenjagaData::akses();
        if (!PenjagaData::semua($akses) && !$akses['instansi'] && !$akses['data'] && !$akses['wilayah']) {
            return ' AND 0';
        }

        $kecId = index::wilayahKunci();
        if ($kecId) {
            if (!index::dalamKecamatan($wilayah, $kecId)) { return ' AND 0'; }
            return (string) index::kondisiOperatorKecamatan($a, $this->tbl->instansi);
        }

        $dsnId = (int) $this->dsn_id;
        $where = '';
        if (!empty($self->ses->val['is_tagging_opd']) || $dsnId) {
            $where .= " AND {$a}.opd_id = {$dsnId}";
        }

        $ids = [];
        foreach ((array) $this->getTaggingDataMember() as $row) {
            if (!empty($row['data_id'])) { $ids[] = (int) $row['data_id']; }
        }
        $inIds = $ids ? "{$a}.id IN (" . implode(',', $ids) . ")" : '';

        $tw = $this->getTaggingWilayah();
        if ($tw) {
            $level = (string) ($wilayah['level_label'] ?? '');
            $twId = (int) $tw['wilayah_id'];
            $dalam = $level === 'kabupaten'
                || ($tw['wilayah_level'] === 'kecamatan' && index::dalamKecamatan($wilayah, $twId))
                || ($tw['wilayah_level'] === 'kelurahan' && (int) ($wilayah['id'] ?? 0) === $twId);
            $kec = $dalam ? "{$a}.tingkat_produsen <> 'kabupaten'" : '0';
            $where .= $inIds ? " AND ({$inIds} OR {$kec})" : " AND {$kec}";
        } elseif ($inIds) {
            $where .= " AND {$inIds}";
        }

        return $where;
    }

    /**
     * Id daftar data dari $ids yang boleh disimpan di $wilayah: lolos kondisiProdusen dan tingkat produsennya
     * cocok dengan level simpan — level kecamatan hanya data tingkat kecamatan (diisi langsung), level desa hanya
     * data yang direkap dari desa (tingkat kabupaten).
     *
     * @return array<int,bool>
     */
    function idsBolehSimpan(array $ids, array $wilayah): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) { return []; }
        $tingkat = ($wilayah['level_label'] ?? '') === 'kecamatan' ? "= 'kecamatan'" : "<> 'kecamatan'";
        $q = "SELECT t1.id FROM {$this->tbl->daftar_data} t1
              WHERE t1.id IN %li AND t1.tingkat_produsen {$tingkat}" . $this->kondisiProdusen($wilayah, 't1');
        $boleh = [];
        foreach (\DB::queryFirstColumn($q, $ids) as $id) { $boleh[(int) $id] = true; }
        return $boleh;
    }

    function getCounts ()
    {
        global $self;

        $wilayahId = (int) ($self->ses->val['produsendata_wilayah_id'] ?? 0);
        $wilayah = $wilayahId ? $this->getWilayah($wilayahId) : null;

        $result = [];
        try {
            $_query = "SELECT COUNT(t1.id) as totalRecord
                        FROM {$this->tbl->daftar_data} t1
                        WHERE t1.id IS NOT NULL" . $this->kondisiProdusen($wilayah, 't1');
            $result = \DB::queryFirstRow($_query);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    /**
     * Simpan nilai webgrid di satu wilayah. Level kelurahan = data yang direkap dari desa (perilaku lama);
     * level kecamatan = data tingkat_produsen 'kecamatan' yang diisi langsung oleh operator kecamatan (#11183).
     * Baris yang tidak boleh disimpan (lihat idsBolehSimpan) atau sudah approved dilewati.
     */
    function save ($list, $wilayahId)
    {
        global $config, $self;

        $response = [];

        $kabId = trim($config->domain->attr['id']);
        $activeYear = (int) $this->opt->getActiveYear();
        $account_id = $self->ses->val['account_id'];
        $wilayahId = (int) $wilayahId;
        $wilayahRow = $this->getWilayah($wilayahId);
        $level = (($wilayahRow['level_label'] ?? '') === 'kecamatan') ? 'kecamatan' : 'kelurahan';
        if ($level === 'kecamatan') {
            $wilayah = ['kec_id' => (int) $wilayahId, 'kel_id' => 0];
        } else {
            $wilayah = $this->getWilayahParentChild($wilayahId)['data'];
        }

        $boleh = $this->idsBolehSimpan(array_column($list, 0), (array) $wilayahRow);
        foreach (array_keys($boleh) as $bid) {
            if (!PenjagaData::bolehTulis($bid, (array) $wilayahRow)) { unset($boleh[$bid]); }
        }
        $dilewati = 0;

        $tulis = function ($id, $nilai) use ($kabId, $activeYear, $account_id, $wilayah, $level) {
            $data = [
                'kab_id' => $kabId,
                'kec_id' => $wilayah['kec_id'],
                'kel_id' => $wilayah['kel_id'],
                'daftar_data_id' => $id,
                'nilai' => $nilai,
                'periode_tahun' => $activeYear, // injected by Rijal @2024-01-18,
                'level_label' => $level
            ];

            if ($level === 'kecamatan') {
                $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table} WHERE daftar_data_id=%i AND kec_id=%i AND level_label='kecamatan' AND periode_tahun='{$activeYear}'", $id, $wilayah['kec_id']);
            } else {
                $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table} WHERE daftar_data_id=%i AND kec_id=%i AND kel_id=%i AND periode_tahun='{$activeYear}'", $id, $wilayah['kec_id'], $wilayah['kel_id']);
            }
            if ($exists) {
                $data['modify_at'] = new \DateTime();
                $data['modify_by'] = $account_id;

                \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
            } else {
                $data['created_at'] = new \DateTime();
                $data['created_by'] = $account_id;

                \DB::insert($this->tbl->table, $data);
            }
        };

        // urutan penting: angka disimpan dulu karena formula & pertumbuhan membaca nilai yang baru tersimpan.
        // Jenis baris dibaca dari daftar_data (bukan kolom kiriman webgrid).
        foreach ($list as $i => $row) {
            $list[$i][4] = (string) (PenjagaData::daftarData((int) ($row[0] ?? 0))['type'] ?? '');
        }
        $urut = [];
        foreach (['angka', 'formula', 'pertumbuhan'] as $type) {
            foreach ($list as $row) { if (($row[4] ?? '') === $type) { $urut[] = $row; } }
        }

        try {
            foreach ($urut as $row) {
                $id = (int) $row[0];
                if (empty($boleh[$id])) { $dilewati++; continue; }

                $getDataStatus = $this->getDaftarDataByStatus($id, $wilayahId, $level);
                if ($getDataStatus['status'] == 'approved') { continue; }

                if ($row[4] === 'formula') {
                    $nilai = $this->hitungFormula($getDataStatus, $wilayahId, $level);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;
                } else if ($row[4] === 'pertumbuhan') {
                    $daftarData = $this->getDaftarDataById($id);
                    $pertumbuhanId = $daftarData['pertumbuhan_id'] ?? null;
                    $angka = $pertumbuhanId ? $this->hitungPertumbuhan($pertumbuhanId, $wilayahId, $level) : 0;
                } else {
                    $nilai = trim($row[2]);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;
                }

                $this->generateHistoryDataset($id, $wilayahId, $level, $angka);
                $tulis($id, $angka);
            }

            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Berhasil disimpan' . ($dilewati ? " ({$dilewati} baris di luar hak simpan dilewati)" : '')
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

    // function saveDataFormula($wilayah){
    //     global $self;

    //     $response = [];
    //     try {
    //         $kelId = $wilayah['kel_id'];

    //         $param = [
    //             'scroll' => $self->ses->val['produsendata_scroll'],
    //             'id' => $kelId,
    //             'jenis' => 'webgrid'
    //         ];

    //         $data = $this->browse($param);

    //         foreach($data as $key => $value){
    //             $getDataStatus = $this->getDaftarDataByStatus($value['id'], $kelId, 'kelurahan');
    //             if($getDataStatus['status'] != 'approved'){
    //                 $nilai = $value['nilai'];

    //                 if($value['type'] == 'formula'){
    //                     $nilai = $this->hitungFormula($value, $kelId, 'kelurahan');

    //                     $this->generateHistoryDataset($value['id'], $kelId, 'kelurahan', $nilai);
    //                     $this->updateNilaiDatasetKelurahan($value['id'], $kelId, $nilai);
    //                     $this->generateSnapshot($value['id'], $nilai, $kelId, $value['wilayah_level']);
    //                 }

                    
    //             }
    //         }

    //         $response = array(
    //             'class'         => 'success',
    //             'callback'      => 'infoSnackbar',
    //             'notification'  => 'Formula Berhasil'
    //         );
    //     } catch (\MeekroDBException $e) {
    //         $this->exceptionHandler($e->getMessage());
    //         $response = array(
    //             'class'         => 'error',
    //             'callback'      => 'infoSnackbar',
    //             'notification'  => $e->getMessage()
    //         );
    //     }

    //     return $response;
    // }

    public function getOptionsTahun(){
        global $doc, $self, $config;

        $response = [];
        try {
            $query = "SELECT child.nama
                    FROM {$this->tbl->options} parent
                    JOIN {$this->tbl->options} child ON child.parent_id = parent.id
                    WHERE parent.nama LIKE '%Tahun%'";
            $response = \DB::query($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getWilayahParentChild($wilayahId)
    {
        global $doc;

        $_response = null;
        $query = "SELECT kel.id as kel_id, kec.id as kec_id, kel.nama as keluraha, kec.nama as kecamatan
                    FROM {$this->tbl->wilayah} kel
                    JOIN {$this->tbl->wilayah} kec ON kec.id = kel.parent_id AND kec.level_label = 'kecamatan'
                    WHERE kel.id=%i AND kel.level_label = 'kelurahan'";

        try {
            $_response['data'] = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getDaftarData(){
        global $doc, $self;
        
        $_response = [];
        try {
            $_query ="SELECT * FROM {$this->tbl->daftar_data} WHERE opd_id=%i";
            $_response = \DB::query($_query, $this->dsn_id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTaggingOpd(){
        global $doc, $self;

        $accountId = $self->ses->val['account_id'];

        try {
            $_query ="SELECT * FROM {$this->tbl->tagging_opdmember} WHERE account_id=%i AND opd_id=%i";
            $_response = \DB::queryFirstRow($_query, $accountId, $this->dsn_id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTaggingWilayah() {
        global $self;

        $accountId = $self->ses->val['account_id'];

        $response = null;
        $query = "SELECT * FROM {$this->tbl->tagging_wilayahmember} WHERE account_id=%i";
        try {
            $response = \DB::queryFirstRow($query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getTaggingDataMember () {
        global $uri, $self;

        $accountId = $self->ses->val['account_id'];

        try {
            $_query ="SELECT * FROM {$this->tbl->tagging_datamember} WHERE account_id=%i";
            $_response = \DB::query($_query, $accountId);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }

    public function getDetail($id){
        global $doc, $self;

        $wilayahId = $self->ses->val['produsendata_wilayah_id'];
        $wilayah = $this->getWilayah($wilayahId);

        $whereDataset = "";
        if($wilayah['level_label'] == 'kecamatan'){
            $whereDataset = "AND dataset.level_label = 'kecamatan' AND dataset.kec_id = %i";
        }else if($wilayah['level_label'] == 'kelurahan'){
            $whereDataset = "AND dataset.level_label = 'kelurahan' AND dataset.kel_id = %i";
        }else{
            $whereDataset = "AND dataset.level_label = 'kabupaten' AND dataset.kab_id = %i";
        }

        $response = [];
        try {
            $_query ="SELECT parent.id, parent.kodeindikator as kode_indikator, parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.jenis, parent.jenis_spasial, urusan.nama as urusan, satuan.rekap,
                        kd.sifat, pertumbuhan.nama as pertumbuhan, sd.definisi,
                        member_create.fullname as user_buat,
                        member_edit.fullname as user_ubah,
                        dataset.created_at as tanggal_buat,
                        dataset.modify_at as tanggal_ubah
                        FROM {$this->tbl->daftar_data} parent
                        JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->daftar_data} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
                        LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = parent.urusan_id
                        LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                        LEFT JOIN {$this->tbl->table} dataset
                                ON dataset.daftar_data_id = parent.id
                                {$whereDataset}
                        LEFT JOIN {$this->tbl->member} member_create ON member_create.account_id = dataset.created_by
                        LEFT JOIN {$this->tbl->member} member_edit ON member_edit.account_id = dataset.modify_by
                        LEFT JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                        WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $wilayah['id'], $id);

        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getWilayah($wilayahId)
    {
        global $doc;

        $_response = null;
        $query = "SELECT id, parent_id, level_label, nama FROM {$this->tbl->wilayah} WHERE id=%i";

        try {
            $_response = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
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

    function getDaftarDataById($id){
        global $doc, $self;

        $_response = [];
        try {
            $_query ="SELECT parent.*, satuan.rekap
                        FROM {$this->tbl->daftar_data} parent
                        LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                        WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getListFile($id, $wilayah){
        global $self;

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $data = [];
        try {
            $path = $url . DIRECTORY_SEPARATOR . $id;

            if (is_dir($path)) {
                $path_files = $path. DIRECTORY_SEPARATOR .'*';
                $files = array_filter(glob($path_files), 'is_file');

                $newFile = [];
                foreach($files as $key => $value){
                    $arrFile = explode("/", $value);
                    $file = end($arrFile);

                    $newFile[$key] = $file;
                }

                $patternSearch = '';
                if($wilayah['level_label'] == 'kelurahan'){
                    $patternSearch = sprintf("%s_%s", $wilayah['parent_id'], $wilayah['id']);
                }else if($wilayah['level_label'] == 'kecamatan'){
                    $patternSearch = sprintf("%s_", $wilayah['id']);
                }

                $like = "%".$patternSearch."%";
                $getFileSearch = $this->searchFile($newFile, $like);

                $data = [];
                foreach($getFileSearch as $i => $file) {
                    $arr = explode("_", $file);

                    $data[] = [
                        'label' => end($arr),
                        'filename' => $file
                    ];
                }
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }

        return $data;
    }

    function searchFile(array $arr, string $patron): array
    {
        return array_filter($arr, function ($value) use ($patron) {
            return 1 === preg_match(sprintf('/^%s$/i', preg_replace('/(^%)|(%$)/', '.*', $patron)), $value);
        });
    }

    // function hitungRekapKelurahan($wilayahId){
    //     global $self;

    //     $dsnId = (int) $this->dsn_id;

    //     $where = "";
    //     if($dsnId){
    //         $where = "AND parent.opd_id = {$dsnId}";
    //     }

    //     $response = [];
    //     try {
    //         $qData ="SELECT id, formula
    //                 FROM {$this->tbl->daftar_data} parent
    //                 WHERE jenis != 'Spasial' AND type = 'formula' {$where}";
    //         $getData = \DB::query($qData);

    //         foreach($getData as $key => $value){
    //             $nilai = $this->hitungFormula($value, $wilayahId, 'kelurahan');

    //             $this->updateNilaiDatasetKelurahan($value['id'], $wilayahId, $nilai);
    //         }

    //         $response = array(
    //             'class'         => 'success',
    //             'callback'      => 'infoSnackbar',
    //             'notification'  => 'Formula Berhasil'
    //         );
    //     } catch (\MeekroDBException $e) {
    //         $this->exceptionHandler($e->getMessage());
    //         $response = array(
    //             'class'         => 'error',
    //             'callback'      => 'infoSnackbar',
    //             'notification'  => $e->getMessage()
    //         );
    //     }

    //     return $response;
    // }

    // function hitungNilaiSpasial($data){
    //     global $self;

    //     $wilayah = $this->getWilayah($data['kec_id']);
    //     $getListFile = $this->getListFile($data['daftar_data_id'], $wilayah);
    //     $totalFile = count($getListFile);

    //     $result = $getListFile ? $totalFile : null;

    //     return $result;
    // }

    // function countNilai ($data, $wilayah) {
    //     global $uri, $self;

    //     $id = $data['id'];
    //     $rekap = $data['rekap'];
    //     $wilayahId = $wilayah['id'];
    //     $activeYear = $this->opt->getActiveYear();

    //     $where = "";
    //     $select = "SUM(nilai) as nilai";
    //     if($wilayah['level_label'] == 'kelurahan'){
    //         $select = "nilai";
    //         $where = "AND kel_id = {$wilayahId}";
    //     }else if($wilayah['level_label'] == 'kecamatan'){
    //         $where = "AND kec_id = {$wilayahId}";
    //     }

    //     $_response = 0;
    //     try {
    //         $_query ="SELECT {$select} FROM {$this->tbl->table}
    //                     WHERE daftar_data_id=%i {$where} AND nilai IS NOT NULL AND periode_tahun={$activeYear}";
    //         $_response = \DB::queryFirstRow($_query, $id)['nilai'];

    //         if($wilayah['level_label'] != 'kelurahan' && $rekap == 'rata-rata'){
    //             $where = "";
    //             if($wilayah['level_label'] == 'kecamatan'){
    //                 $where = "AND kec_id = {$wilayahId}";
    //             }

    //             $qTotal ="SELECT COUNT(id) as total FROM {$this->tbl->table}
    //                         WHERE daftar_data_id=%i {$where} AND nilai IS NOT NULL AND periode_tahun={$activeYear}";
    //             $resultTotal = \DB::queryFirstRow($qTotal, $id);

    //             $nilai = $_response ?? 0;
    //             $total = $resultTotal['total'] ?? 0;

    //             $hasil = null;
    //             if($nilai != 0 && $total != 0){
    //                 $hasil = $nilai / $total;
    //             }

    //             $_response = $hasil;
    //         }
    //     } catch (\MeekroDBException $e) {
    //         $this->exceptionHandler($e->getMessage().":".$uri);
    //     }
    //     return $_response;
    // }

    // function countNilaiSpasial($data, $wilayah){
    //     global $self;

    //     $getListFile = $this->getListFile($data['id'], $wilayah);
    //     $totalFile = count($getListFile);

    //     $result = $getListFile ? $totalFile : null;

    //     return $result;
    // }

    function getKecamatan()
    {
        global $doc, $config;

        $kabId = $config->domain->attr['id'];

        $_response = null;
        $query = "SELECT id, nama FROM {$this->tbl->wilayah} WHERE parent_id=%i and level_label='kecamatan' ORDER BY nama";

        try {
            $_response = \DB::query($query, $kabId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getKelurahan()
    {
        global $doc, $config;

        $kabId = $config->domain->attr['id'];

        $_response = null;
        $query = "SELECT kel.id, kec.id as kec_id, kel.nama as nama_kel, kec.nama as nama_kec
                    FROM {$this->tbl->wilayah} kel
                    JOIN {$this->tbl->wilayah} kec ON kec.id = kel.parent_id
                    WHERE kec.parent_id=%i and kec.level_label='kecamatan' ORDER BY kec.nama";

        try {
            $_response = \DB::query($query, $kabId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getDaftarDataAll(){
        global $doc, $self;

        $dsnId = (int) $this->dsn_id;

        $response = [];
        try {
            $where = "";
            if($dsnId){
                $where = " AND parent.opd_id = {$dsnId}";
            }

            $_query ="SELECT parent.id, parent.referensi_id, parent.kodeindikator, parent.nama, parent.type, kl.portal, satuan.rekap, satuan.nama as satuan,
                        sd.definisi
                        FROM {$this->tbl->daftar_data} parent
                        JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
                        LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                        LEFT JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                        WHERE parent.jenis != 'Spasial' {$where}";
            $response = \DB::query($_query);

        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    /**
     * Nilai rumus daftar data di satu wilayah. Referensi #id diganti nilai tersimpan (atau hasil rumus
     * bersarang, maks. 10 tingkat) lewat peta variabel lib/Aritmetika — rumus tidak dieksekusi sebagai
     * kode. 0 bila ada referensi tanpa nilai angka >= 0, rumus tidak sah, atau hasil bukan bilangan hingga.
     */
    function hitungFormula($data, $wilayahId, $levelWilayah, $depth = 0) {
        if ($depth > 10) {
            return 0;
        }

        $formula = (string) ($data['formula'] ?? '');
        $ids = Aritmetika::referensi($formula);
        if (!$ids) {
            return 0;
        }

        $nilai = [];
        foreach ($ids as $x) {
            $cekData = $this->getDaftarDataById($x);
            if (($cekData['type'] ?? '') == 'formula' && !empty($cekData['formula'])) {
                $v = $this->hitungFormula($cekData, $wilayahId, $levelWilayah, $depth + 1);
            } else {
                $v = $this->getNilai($x, $wilayahId, $levelWilayah)['nilai'] ?? '';
            }
            if (!is_numeric($v) || $v < 0) {
                return 0;
            }
            $nilai[$x] = (float) $v;
        }

        return Aritmetika::coba($formula, $nilai) ?? 0;
    }

    function getNilai ($id, $wilayahId, $levelWilayah) {
        global $uri, $self;

        $activeYear = (int) $this->opt->getActiveYear();
        $wilayahId = (int) $wilayahId;

        $where = "";
        if($levelWilayah == 'kabupaten'){
            $where = "AND kab_id={$wilayahId} AND level_label='kabupaten'";
        }else if($levelWilayah == 'kecamatan'){
            $where = "AND kec_id={$wilayahId} AND level_label='kecamatan'";
        }else{
            $where = "AND kel_id={$wilayahId} AND level_label='kelurahan'";
        }

        try {
            $_query ="SELECT * FROM {$this->tbl->table} WHERE daftar_data_id=%i AND periode_tahun='{$activeYear}' {$where}";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $_response;
    }

    function updateNilaiDatasetKelurahan ($id, $wilayahId, $nilai) {
        global $uri, $self;

        $activeYear = $this->opt->getActiveYear();
        $account_id = $self->ses->val['account_id'];
        $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

        $_response = [];
        try {
            $data = [
                'nilai' => $angka,
                'modify_by' => $account_id,
                'modify_at' => new \DateTime(),
            ];

            $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table} WHERE daftar_data_id=%i AND level_label='kelurahan' AND kel_id=%i AND periode_tahun='{$activeYear}'", $id, $wilayahId);
            if ($exists) {
                \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
            }
        } catch (\MeekroDBException $e) {
            $message = sprintf("%s - ID %s: %s", $e->getMessage(), $id, $uri);
            $this->exceptionHandler($message);
        }
        return $_response;
    }

    function generateHistoryDataset ($id, $wilayahId, $wilayahLevel, $nilai) {
        global $uri, $self, $config;

        $activeYear = (int) $this->opt->getActiveYear();
        $account_id = $self->ses->val['account_id'];
        $id = (int) $id;
        $wilayahId = (int) $wilayahId;
        $wilayahLevel = in_array($wilayahLevel, ['kabupaten', 'kecamatan', 'kelurahan'], true) ? $wilayahLevel : 'kelurahan';

        $_response = [];
        try {
            if($wilayahLevel == 'kelurahan'){
                $where = "AND kel_id={$wilayahId}";
            }else if($wilayahLevel == 'kecamatan'){
                $where = "AND kec_id={$wilayahId}";
            }else{
                $where = "AND kab_id={$wilayahId}";
            }

            $exists = \DB::queryFirstRow("SELECT * FROM {$this->tbl->table}
                                        WHERE daftar_data_id={$id}
                                            AND level_label='{$wilayahLevel}'
                                            AND periode_tahun='{$activeYear}' {$where}");

            if ($exists['nilai'] != $nilai) {
                $newNilai = is_numeric($exists['nilai']) ? round($exists['nilai'], 2) : $exists['nilai'];
                $param = [
                    'daftar_data_id' => $id,
                    'wilayah_id' => $wilayahId,
                    'level_label' => $wilayahLevel,
                    'nilai' => $newNilai,
                    'created_by' => $account_id,
                    'created_at' => new \DateTime(),
                    'periode_tahun' => $activeYear,
                ];

                \DB::insert($this->tbl->history_dataset, $param);
            }
        } catch (\MeekroDBException $e) {
            $message = sprintf("%s - ID %s: %s", $e->getMessage(), $id, $uri);
            $this->exceptionHandler($message);
        }
        return $_response;
    }

    // public function generateSnapshot($id, $nilai, $wilayahId, $wilayahLevel){
    //     global $doc, $self, $config;

    //     $activeYear = $this->opt->getActiveYear();
    //     $listTahun = $this->getOptionsTahun();

    //     $param = [
    //         'daftar_data_id' => $id,
    //         'wilayah_id' => $wilayahId,
    //         'level_label' => $wilayahLevel,
    //         'created_by' => $self->ses->val['account_id']
    //     ];

    //     $qExists = "SELECT * FROM {$this->tbl->dataset_snapshot}
    //                 WHERE daftar_data_id=%i AND level_label=%s AND wilayah_id=%i";
    //     $exists = \DB::queryFirstRow($qExists, $id, $wilayahLevel, $wilayahId);
    //     if ($exists['id']) {
    //         $listTahun = json_decode($exists['tahun'], true);

    //         $arrTahun = [];
    //         foreach($listTahun as $i => $x){
    //             $angka = $x;
    //             if($i == $activeYear){
    //                 $angka = $nilai;
    //             }

    //             $arrTahun[$i] = $angka;
    //         }
            
    //         $param['tahun'] = json_encode($arrTahun);
    //         \DB::update($this->tbl->dataset_snapshot, $param, 'id=%i', $exists['id']);
    //     } else {
    //         $arrTahun = [];
    //         foreach($listTahun as $x){
    //             $tahun = $x['nama'];

    //             $angka = null;
    //             if($tahun == $activeYear){
    //                 $angka = $nilai;
    //             }

    //             $arrTahun[$tahun] = $angka;
    //         }

    //         $param['tahun'] = json_encode($arrTahun);
    //         \DB::insert($this->tbl->dataset_snapshot, $param);
    //     }
    // }

    function hitungRekapKabupaten(){
        global $self, $config;

        $kabId = (int) trim($config->domain->attr['id']);
        $kabRow = $this->getWilayah($kabId) ?: ['id' => $kabId, 'parent_id' => 0, 'level_label' => 'kabupaten'];
        $activeYear = $this->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;
        $account_id = $self->ses->val['account_id'];

        $where = "";
        if($dsnId){
            $where = "AND parent.opd_id = {$dsnId}";
        }

        $response = [];
        try {
            $qData ="SELECT parent.id, parent.pertumbuhan_id, parent.jenis, parent.formula, parent.type, satuan.rekap
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    WHERE parent.jenis != 'Spasial' 
                        AND parent.type != 'formula'
                        AND satuan.rekap != 'formula'
                        {$where}";
            $getData = \DB::query($qData);

            foreach($getData as $key => $value){
                if (!PenjagaData::bolehTulis($value['id'], $kabRow)) { continue; }
                $getDataStatus = $this->getDaftarDataByStatus($value['id'], $kabId, 'kabupaten');
                if($getDataStatus['status'] != 'approved'){
                    if($value['rekap'] == 'rata-rata'){
                        $nilai = $this->hitungRataRataKabupaten($value);
                    }else if($value['type'] == 'pertumbuhan'){
                        $nilai = 0;
                        if($value['pertumbuhan_id']){
                            $nilai = $this->hitungPertumbuhan($value['pertumbuhan_id'], $kabId, 'kabupaten');
                        }
                    }else{
                        $nilai = $this->hitungAkumulasiKabupaten($value);
                    }

                    $this->generateHistoryDataset($value['id'], $kabId, 'kabupaten', $nilai);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

                    $data = [
                        'daftar_data_id' => $value['id'],
                        'kab_id' => $kabId,
                        'level_label' => 'kabupaten',
                        'nilai' => $angka,
                        'periode_tahun' => $activeYear
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                    WHERE daftar_data_id=%i 
                                                        AND kab_id=%i
                                                        AND level_label=%s 
                                                        AND periode_tahun='{$activeYear}'",
                                                $value['id'], $kabId, 'kabupaten');

                    if ($exists['id']) {
                        $data['modify_at'] = new \DateTime();
                        $data['modify_by'] = $account_id;

                        \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
                    } else {
                        $data['created_at'] = new \DateTime();
                        $data['created_by'] = $account_id;

                        \DB::insert($this->tbl->table, $data);
                    }

                    // $this->generateSnapshot($value['id'], $angka, $kabId, 'kabupaten');
                }
            }

            $qDataFormula ="SELECT parent.id, parent.jenis, parent.formula, parent.type, satuan.rekap
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    WHERE parent.jenis != 'Spasial' 
                        AND parent.type = 'formula'
                        AND satuan.rekap = 'formula'
                        {$where}";
            $getDataFormula = \DB::query($qDataFormula);

            foreach($getDataFormula as $key => $value){
                if (!PenjagaData::bolehTulis($value['id'], $kabRow)) { continue; }
                $getDataStatus = $this->getDaftarDataByStatus($value['id'], $kabId, 'kabupaten');
                if($getDataStatus['status'] != 'approved'){
                    $nilai = $this->hitungFormula($value, $kabId, 'kabupaten');

                    $this->generateHistoryDataset($value['id'], $kabId, 'kabupaten', $nilai);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

                    $data = [
                        'daftar_data_id' => $value['id'],
                        'kab_id' => $kabId,
                        'level_label' => 'kabupaten',
                        'nilai' => $angka,
                        'periode_tahun' => $activeYear
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                    WHERE daftar_data_id=%i 
                                                        AND kab_id=%i
                                                        AND level_label=%s 
                                                        AND periode_tahun='{$activeYear}'",
                                                $value['id'], $kabId, 'kabupaten');

                    if ($exists['id']) {
                        $data['modify_at'] = new \DateTime();
                        $data['modify_by'] = $account_id;

                        \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
                    } else {
                        $data['created_at'] = new \DateTime();
                        $data['created_by'] = $account_id;
                        
                        \DB::insert($this->tbl->table, $data);
                    }

                    // $this->generateSnapshot($value['id'], $angka, $kabId, 'kabupaten');
                }
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Hitung Rekap Kabupaten Selesai !'
            ];
        } catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

        return $response;
    }

    function hitungRekapKecamatan($wilayahId){
        global $self;

        $wilayahId = (int) $wilayahId;
        $kecRow = $this->getWilayah($wilayahId);
        if (($kecRow['level_label'] ?? '') !== 'kecamatan') {
            return ['class' => 'danger', 'callback' => 'infoSnackbar', 'notification' => 'Wilayah rekap harus kecamatan'];
        }

        $activeYear = $this->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;
        $account_id = $self->ses->val['account_id'];

        $where = "";
        if($dsnId){
            $where = "AND parent.opd_id = {$dsnId}";
        }

        $response = [];
        try {
            $qData ="SELECT parent.id, parent.pertumbuhan_id, parent.jenis, parent.formula, parent.type, satuan.rekap
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    WHERE parent.jenis != 'Spasial' 
                        AND parent.type != 'formula'
                        AND satuan.rekap != 'formula'
                        AND parent.tingkat_produsen <> 'kecamatan'
                        {$where}";

            $getData = \DB::query($qData);

            foreach($getData as $key => $value){
                if (!PenjagaData::bolehTulis($value['id'], $kecRow)) { continue; }
                $getDataStatus = $this->getDaftarDataByStatus($value['id'], $wilayahId, 'kecamatan');
                if($getDataStatus['status'] != 'approved'){
                    if($value['rekap'] == 'rata-rata'){
                        $nilai = $this->hitungRataRataKecamatan($value, $wilayahId);
                    }else if($value['type'] == 'pertumbuhan'){
                        $nilai = 0;
                        if($value['pertumbuhan_id']){
                            $nilai = $this->hitungPertumbuhan($value['pertumbuhan_id'], $wilayahId, 'kecamatan');
                        }
                    }else{
                        $nilai = $this->hitungAkumulasiKecamatan($value, $wilayahId);
                    }

                    $this->generateHistoryDataset($value['id'], $wilayahId, 'kecamatan', $nilai);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

                    $data = [
                        'daftar_data_id' => $value['id'],
                        'kec_id' => $wilayahId,
                        'level_label' => 'kecamatan',
                        'nilai' => $angka,
                        'periode_tahun' => $activeYear
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                    WHERE daftar_data_id=%i 
                                                        AND kec_id=%i
                                                        AND level_label=%s 
                                                        AND periode_tahun='{$activeYear}'",
                                                $value['id'], $wilayahId, 'kecamatan');

                    if ($exists['id']) {
                        $data['modify_at'] = new \DateTime();
                        $data['modify_by'] = $account_id;

                        \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
                    } else {
                        $data['created_at'] = new \DateTime();
                        $data['created_by'] = $account_id;

                        \DB::insert($this->tbl->table, $data);
                    }

                    // $this->generateSnapshot($value['id'], $angka, $wilayahId, 'kecamatan');
                }
            }

            $qDataFormula ="SELECT parent.id, parent.jenis, parent.formula, parent.type, satuan.rekap
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    WHERE parent.jenis != 'Spasial' 
                        AND parent.type = 'formula'
                        AND satuan.rekap = 'formula'
                        AND parent.tingkat_produsen <> 'kecamatan'
                        {$where}";
                        
            $getDataFormula = \DB::query($qDataFormula);

            foreach($getDataFormula as $key => $value){
                if (!PenjagaData::bolehTulis($value['id'], $kecRow)) { continue; }
                $getDataStatus = $this->getDaftarDataByStatus($value['id'], $wilayahId, 'kecamatan');
                if($getDataStatus['status'] != 'approved'){
                    $nilai = $this->hitungFormula($value, $wilayahId, 'kecamatan');

                    $this->generateHistoryDataset($value['id'], $wilayahId, 'kecamatan', $nilai);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

                    $data = [
                        'daftar_data_id' => $value['id'],
                        'kec_id' => $wilayahId,
                        'level_label' => 'kecamatan',
                        'nilai' => $angka,
                        'periode_tahun' => $activeYear
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                    WHERE daftar_data_id=%i 
                                                        AND kec_id=%i
                                                        AND level_label=%s 
                                                        AND periode_tahun='{$activeYear}'",
                                                $value['id'], $wilayahId, 'kecamatan');

                    if ($exists['id']) {
                        $data['modify_at'] = new \DateTime();
                        $data['modify_by'] = $account_id;

                        \DB::update($this->tbl->table, $data, 'id=%i', $exists['id']);
                    } else {
                        $data['created_at'] = new \DateTime();
                        $data['created_by'] = $account_id;

                        \DB::insert($this->tbl->table, $data);
                    }

                    // $this->generateSnapshot($value['id'], $angka, $wilayahId, 'kecamatan');
                }
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Hitung Rekap Kecamatan Selesai !'
            ];
        } catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

        return $response;
    }

    function hitungAkumulasiKecamatan ($data, $wilayahId) {
        global $self;
        
        $id = $data['id'];
        $activeYear = $this->opt->getActiveYear();

        $where = "daftar_data_id=%i AND kec_id=%i AND nilai IS NOT NULL AND nilai != '' AND level_label='kelurahan' AND periode_tahun=%i";

        $query ="SELECT id FROM {$this->tbl->table} WHERE {$where}";
        $exists = \DB::queryFirstRow($query, $id, $wilayahId, $activeYear);

        $result = null;
        if(!empty($exists)){
            $qNilai ="SELECT SUM(nilai) as total FROM {$this->tbl->table} WHERE {$where}";
            $result = \DB::queryFirstRow($qNilai, $id, $wilayahId, $activeYear)['total'];
        }

        return $result;
    }

    function hitungTotalRataRataKecamatan ($data, $wilayahId) {
        global $self;
        
        $id = $data['id'];
        $activeYear = $this->opt->getActiveYear();

        $where = "daftar_data_id=%i AND kec_id=%i AND nilai IS NOT NULL AND nilai != '' AND level_label='kelurahan' AND periode_tahun=%i";
        
        $query ="SELECT id FROM {$this->tbl->table} WHERE {$where}";
        $exists = \DB::queryFirstRow($query, $id, $wilayahId, $activeYear);

        $result = null;
        if(!empty($exists)){
            $qNilai ="SELECT COUNT(id) as total FROM {$this->tbl->table} WHERE {$where}";
            $result = \DB::queryFirstRow($qNilai, $id, $wilayahId, $activeYear)['total'];
        }

        return $result;
    }

    function hitungRataRataKecamatan ($data, $wilayahId) {
        global $self;
        
        $nilai = $this->hitungAkumulasiKecamatan($data, $wilayahId);
        $total = $this->hitungTotalRataRataKecamatan($data, $wilayahId);

        $hasil = null;
        if($nilai != null && $total != null){
            $hasil = ($total != 0) ? $nilai / $total : null;
        }

        return $hasil;
    }

    function hitungAkumulasiKabupaten ($data) {
        global $self;
        
        $id = $data['id'];
        $activeYear = $this->opt->getActiveYear();

        $where = "daftar_data_id=%i AND nilai IS NOT NULL AND nilai != '' AND level_label='kecamatan' AND periode_tahun=%i";

        $query ="SELECT id FROM {$this->tbl->table} WHERE {$where}";
        $exists = \DB::queryFirstRow($query, $id, $activeYear);
        
        $result = null;
        if(!empty($exists)){
            $qNilai ="SELECT SUM(nilai) as total FROM {$this->tbl->table} WHERE {$where}";
            $result = \DB::queryFirstRow($qNilai, $id, $activeYear)['total'];
        }

        return $result;
    }

    function hitungTotalRataRataKabupaten ($data) {
        global $self;
        
        $id = $data['id'];
        $activeYear = $this->opt->getActiveYear();

        $where = "daftar_data_id=%i AND nilai IS NOT NULL AND nilai != '' AND level_label='kecamatan' AND periode_tahun=%i";
        
        $query ="SELECT id FROM {$this->tbl->table} WHERE {$where}";
        $exists = \DB::queryFirstRow($query, $id, $activeYear);
        
        $result = null;
        if(!empty($exists)){
            $qNilai ="SELECT COUNT(id) as total FROM {$this->tbl->table} WHERE {$where}";
            $result = \DB::queryFirstRow($qNilai, $id, $activeYear)['total'];
        }

        return $result;
    }

    function hitungRataRataKabupaten ($data) {
        global $self;
        
        $nilai = $this->hitungAkumulasiKabupaten($data);
        $total = $this->hitungTotalRataRataKabupaten($data);

        $hasil = null;
        if($nilai != null && $total != null){
            $hasil = ($total != 0) ? $nilai / $total : null;
        }

        return $hasil;
    }

    function hitungRekapDataKabupaten($id){
        global $doc, $self, $config;

        $id = (int) $id;
        $kabId = (int) trim($config->domain->attr['id']);
        $activeYear = $this->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;
        $account_id = $self->ses->val['account_id'];

        $kabRow = $this->getWilayah($kabId) ?: ['id' => $kabId, 'parent_id' => 0, 'level_label' => 'kabupaten'];
        if (!PenjagaData::bolehTulis($id, $kabRow)) {
            return PenjagaData::tolak('Akun ini tidak berwenang merekap data tersebut');
        }

        $response = [];
        try {
            $data = $this->getDaftarDataById($id);

            // data tingkat kecamatan diisi langsung oleh kecamatan: nilai kecamatan bukan hasil rekap desa,
            // jadi hanya nilai kabupaten yang direkap (dari nilai kecamatan) — nilai kecamatan tidak ditimpa
            $kec = (($data['tingkat_produsen'] ?? 'kabupaten') === 'kecamatan') ? [] : $this->getKecamatan();

            foreach($kec as $x){
                $kecId = $x['id'];

                $getDataStatus = $this->getDaftarDataByStatus($id, $kecId, 'kecamatan');
                if($getDataStatus['status'] != 'approved'){
                    if($data['type'] == 'formula' && $data['rekap'] == 'formula'){
                        $nilai = $this->hitungFormula($data, $kecId, 'kecamatan');
                    }else if($data['type'] == 'pertumbuhan'){
                        $nilai = 0;
                        if($data['pertumbuhan_id']){
                            $nilai = $this->hitungPertumbuhan($data['pertumbuhan_id'], $kecId, 'kecamatan');
                        }
                    }else{
                        if($data['rekap'] == 'rata-rata'){
                            $nilai = $this->hitungRataRataKecamatan($data, $kecId);
                        }else{
                            $nilai = $this->hitungAkumulasiKecamatan($data, $kecId);
                        }
                    }

                    $this->generateHistoryDataset($id, $kecId, 'kecamatan', $nilai);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

                    $fields = [
                        'daftar_data_id' => $data['id'],
                        'kec_id' => $kecId,
                        'level_label' => 'kecamatan',
                        'nilai' => $angka,
                        'periode_tahun' => $activeYear
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                    WHERE daftar_data_id=%i 
                                                        AND kec_id=%i
                                                        AND level_label=%s 
                                                        AND periode_tahun='{$activeYear}'",
                                                $data['id'], $kecId, 'kecamatan');

                    if ($exists['id']) {
                        $fields['modify_at'] = new \DateTime();
                        $fields['modify_by'] = $account_id;

                        \DB::update($this->tbl->table, $fields, 'id=%i', $exists['id']);
                    } else {
                        $fields['created_at'] = new \DateTime();
                        $fields['created_by'] = $account_id;

                        \DB::insert($this->tbl->table, $fields);
                    }

                    // $this->generateSnapshot($data['id'], $angka, $kecId, 'kecamatan');
                }
            }
            
            $getDataStatus = $this->getDaftarDataByStatus($id, $kabId, 'kabupaten');
            if($getDataStatus['status'] != 'approved'){
                if($data['type'] == 'formula' && $data['rekap'] == 'formula'){
                    $nilai = $this->hitungFormula($data, $kabId, 'kabupaten');
                }else if($data['type'] == 'pertumbuhan'){
                    $nilai = 0;
                    if($data['pertumbuhan_id']){
                        $nilai = $this->hitungPertumbuhan($data['pertumbuhan_id'], $kabId, 'kabupaten');
                    }
                }else{
                    if($data['rekap'] == 'rata-rata'){
                        $nilai = $this->hitungRataRataKabupaten($data);
                    }else{
                        $nilai = $this->hitungAkumulasiKabupaten($data);
                    }
                }

                $this->generateHistoryDataset($id, $kabId, 'kabupaten', $nilai);
                $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

                $fields = [
                    'daftar_data_id' => $data['id'],
                    'kab_id' => $kabId,
                    'level_label' => 'kabupaten',
                    'nilai' => $angka,
                    'periode_tahun' => $activeYear
                ];

                $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                WHERE daftar_data_id=%i 
                                                    AND kab_id=%i
                                                    AND level_label=%s 
                                                    AND periode_tahun='{$activeYear}'",
                                            $data['id'], $kabId, 'kabupaten');

                if ($exists['id']) {
                    $fields['modify_at'] = new \DateTime();
                    $fields['modify_by'] = $account_id;

                    \DB::update($this->tbl->table, $fields, 'id=%i', $exists['id']);
                } else {
                    $fields['created_at'] = new \DateTime();
                    $fields['created_by'] = $account_id;

                    \DB::insert($this->tbl->table, $fields);
                }

                // $this->generateSnapshot($data['id'], $angka, $kabId, 'kabupaten');
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Hitung Rekap Selesai !'
            ];
        } catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

        return $response;
    }

    function hitungRekapDataKecamatan($id){
        global $doc, $self, $config;

        $id = (int) $id;
        $wilayahId = (int) ($self->ses->val['produsendata_wilayah_id'] ?? 0);
        $activeYear = $this->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;
        $account_id = $self->ses->val['account_id'];
        $wilayah = $this->getWilayah($wilayahId);
        if (!$wilayah || !PenjagaData::bolehTulis($id, $wilayah)) {
            return PenjagaData::tolak('Akun ini tidak berwenang merekap data tersebut di wilayah ini');
        }

        $response = [];
        try {
            if($wilayah['level_label'] == 'kecamatan'){
                $data = $this->getDaftarDataById($id);
                $kecId = $wilayah['id'];
                if (($data['tingkat_produsen'] ?? 'kabupaten') === 'kecamatan') {
                    return [
                        'class' => 'warning',
                        'callback' => 'infoSnackbar',
                        'notification' => 'Data tingkat kecamatan diisi langsung oleh kecamatan, tidak direkap dari desa.'
                    ];
                }

                $getDataStatus = $this->getDaftarDataByStatus($id, $kecId, 'kecamatan');
                if($getDataStatus['status'] != 'approved'){
                    if($data['type'] == 'formula' && $data['rekap'] == 'formula'){
                        $nilai = $this->hitungFormula($data, $kecId, 'kecamatan');
                    }else{
                        if($data['rekap'] == 'rata-rata'){
                            $nilai = $this->hitungRataRataKecamatan($data, $kecId);
                        }else{
                            $nilai = $this->hitungAkumulasiKecamatan($data, $kecId);
                        }
                    }

                    $this->generateHistoryDataset($id, $kecId, 'kecamatan', $nilai);
                    $angka = is_numeric($nilai) ? round($nilai, 2) : $nilai;

                    $fields = [
                        'daftar_data_id' => $data['id'],
                        'kec_id' => $kecId,
                        'level_label' => 'kecamatan',
                        'nilai' => $angka,
                        'periode_tahun' => $activeYear
                    ];

                    $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->table}
                                                    WHERE daftar_data_id=%i 
                                                        AND kec_id=%i
                                                        AND level_label=%s 
                                                        AND periode_tahun='{$activeYear}'",
                                                $data['id'], $kecId, 'kecamatan');

                    if ($exists['id']) {
                        $fields['modify_at'] = new \DateTime();
                        $fields['modify_by'] = $account_id;

                        \DB::update($this->tbl->table, $fields, 'id=%i', $exists['id']);
                    } else {
                        $fields['created_at'] = new \DateTime();
                        $fields['created_by'] = $account_id;

                        \DB::insert($this->tbl->table, $fields);
                    }

                    // $this->generateSnapshot($value['id'], $angka, $kecId, 'kecamatan');
                }
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Hitung Rekap Selesai !'
            ];
        } catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

        return $response;
    }

    function getDaftarDataFormula(){
        global $doc, $self;

        $dsnId = (int) $this->dsn_id;

        $response = [];
        try {
            $where = "";
            if($dsnId){
                $where = " AND parent.opd_id = {$dsnId}";
            }

            $_query ="SELECT parent.id, parent.nama, parent.type, kl.portal, parent.formula
                        FROM {$this->tbl->daftar_data} parent
                        JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
                        WHERE parent.jenis != 'Spasial' AND (parent.type = 'formula' OR parent.type = 'pertumbuhan') {$where}";
            $response = \DB::query($_query);

        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    /**
     * Hitung ulang nilai rumus/pertumbuhan di satu desa/kelurahan. Dari kiriman klien hanya id yang
     * dipakai; jenis, rumus, dan id pertumbuhan dibaca dari daftar data tersimpan. Baris yang tidak
     * boleh ditulis sesi ini atau yang sudah approved di wilayah itu dilewati.
     */
    function hitungUlangFormula($list, $wilayahId){
        global $self, $config;

        $wilayahId = (int) $wilayahId;
        $wilayah = $this->getWilayah($wilayahId);
        if (empty($wilayah['id']) || ($wilayah['level_label'] ?? '') !== 'kelurahan') {
            return ['class' => 'danger', 'callback' => 'infoSnackbar', 'notification' => 'Wilayah hitung ulang harus desa/kelurahan'];
        }

        $response = [];
        $dilewati = 0;
        try {
            foreach((array) $list as $x){
                $id = (int) ($x['model']['id'] ?? 0);
                $data = $id ? $this->getDaftarDataById($id) : null;
                if (!$data || !PenjagaData::bolehTulis($id, $wilayah)) {
                    $dilewati++;
                    continue;
                }

                $getDataStatus = $this->getDaftarDataByStatus($id, $wilayahId, 'kelurahan');
                if (($getDataStatus['status'] ?? null) == 'approved') {
                    continue;
                }

                if ($data['type'] == 'formula' && $data['formula']) {
                    $nilai = $this->hitungFormula($data, $wilayahId, 'kelurahan');
                } else if ($data['type'] == 'pertumbuhan') {
                    $nilai = !empty($data['pertumbuhan_id']) ? $this->hitungPertumbuhan($data['pertumbuhan_id'], $wilayahId, 'kelurahan') : 0;
                } else {
                    continue;
                }

                $this->generateHistoryDataset($id, $wilayahId, 'kelurahan', $nilai);
                $this->updateNilaiDatasetKelurahan($id, $wilayahId, $nilai);
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Hitung Formula Selesai !' . ($dilewati ? " ({$dilewati} data di luar hak tulis dilewati)" : '')
            ];
        } catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

        return $response;
    }

    /**
     * Baris daftar data + status telaah yang BERLAKU di satu wilayah tahun aktif (kunci `status`:
     * approved|rejected|pending|null). Dipakai save()/rekap untuk menolak menimpa nilai yang sudah approved.
     * #11193: dari tabel telaah dengan pewarisan (lib/TelaahTrait); dulu LEFT JOIN status_daftar_data per wilayah.
     */
    function getDaftarDataByStatus($id, $wilayahId, $wilayahLevel){
        static $wilayahMemo = [];

        $_response = [];
        try {
            $_response = \DB::queryFirstRow(
                "SELECT parent.id, parent.nama, parent.type, parent.formula, parent.jenis
                   FROM {$this->tbl->daftar_data} parent WHERE parent.id=%i", $id);
            if ($_response) {
                $wilayahMemo[$wilayahId] ??= ($this->barisWilayah((int) $wilayahId)
                    ?: ['id' => (int) $wilayahId, 'parent_id' => 0, 'level_label' => $wilayahLevel]);
                $wilayah = $wilayahMemo[$wilayahId];
                $wilayah['level_label'] = $wilayahLevel ?: $wilayah['level_label'];

                $ef = $this->telaahEfektif([(int) $id], (int) $this->opt->getActiveYear(), $wilayah);
                $_response['status'] = $this->statusGabungan($ef[(int) $id] ?? [], (string) $_response['jenis']);
                unset($_response['jenis']);
            }
        } catch (\MeekroDBException $e) {
            $_response = $e->getMessage();
        }
        return $_response;
    }

    function getHistory($id, $wilayahId, $wilayahLevel){
        global $doc, $self;
        
        $activeYear = $this->opt->getActiveYear();

        $_response = [];
        try {
            $_query ="SELECT data.nama, member.fullname, history.nilai, history.created_at
                        FROM {$this->tbl->history_dataset} history
                        JOIN {$this->tbl->daftar_data} data ON data.id = history.daftar_data_id
                        JOIN {$this->tbl->member} member ON member.account_id = history.created_by
                        WHERE history.daftar_data_id=%i AND history.wilayah_id=%i AND history.level_label=%s AND history.periode_tahun=%i
                        ORDER BY history.created_at DESC";
            $_response = \DB::query($_query, $id, $wilayahId, $wilayahLevel, $activeYear);
        } catch (\MeekroDBException $e) {
            $_response = $e->getMessage();
        }
        return $_response;
    }

    function getDatasetKabupaten(){
        global $doc, $self, $config;

        $activeYear = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;
        $kabId = trim($config->domain->attr['id']);

        $response = [];
        try {
            $_query ="SELECT dd.id, dataset.nilai
                        FROM {$this->tbl->daftar_data} dd
                        LEFT JOIN {$this->tbl->dataset} ON
                            dataset.daftar_data_id = dd.id AND
                            dataset.level_label = 'kabupaten' AND
                            dataset.kab_id = {$kabId} AND
                            dataset.periode_tahun = {$activeYear}
                        WHERE dd.opd_id = {$dsnId}";
            $list = \DB::query($_query);
            foreach ($list as $row) {
                $response[$row['id']][] = $row;
            }
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getDatasetKecamatan(){
        global $doc, $self, $config;

        $activeYear = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        $response = [];
        try {
            $_query ="SELECT wilayah.id as wilayah_id, dd.id as daftar_data_id, wilayah.nama, wilayah.level_label, dataset.nilai
                        FROM {$this->tbl->wilayah}
                        LEFT JOIN {$this->tbl->dataset} ON
                            dataset.kec_id = wilayah.id AND
                            dataset.level_label = 'kecamatan' AND
                            dataset.periode_tahun = {$activeYear}
                        LEFT JOIN {$this->tbl->daftar_data} dd ON dd.id = dataset.daftar_data_id AND dd.opd_id = {$dsnId}
                        WHERE wilayah.parent_id = %i AND wilayah.level_label='kecamatan'";
            $list = \DB::query($_query, trim($config->domain->attr['id']));
            foreach ($list as $row) {
                $response[$row['daftar_data_id']][] = $row;
            }
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function getDatasetKelurahan($id, $daftarDataId){
        global $doc, $self;

        $activeYear = (int) $self->opt->getActiveYear();
        $daftarDataId = (int) $daftarDataId;

        $response = [];
        try {
            $_query ="SELECT wilayah.id, wilayah.nama, dataset.nilai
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

    function bulk($opdId, $tahun) {
        global $uri;

        $response = [];
        try {
            $_query="SELECT * FROM {$this->tbl->view_dataset} WHERE opd_id = %i AND periode_tahun = %i";
            $response = \DB::query($_query, $opdId, $tahun);
        }catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }

	    
        return $response;
    }

    function hitungPertumbuhan($id, $wilayahId, $wilayahLevel){
        global $doc, $self;

        $activeYear = $self->opt->getActiveYear();

        $datasetYearBefore = $this->getDataset($id, $wilayahId, $wilayahLevel, $activeYear - 1);
        $datasetYearNow = $this->getDataset($id, $wilayahId, $wilayahLevel, $activeYear);

        $before = $datasetYearBefore['nilai'] ?? 0;
        $now = $datasetYearNow['nilai'] ?? 0;

        if($before > 0) {
            $angka = (($now - $before) / $before) * 100;
            $nilai = round($angka, 2);
        }elseif($before == 0 && $now > 0){
            $nilai = 100;
        }else{
            $nilai = 0;
        }

        return $nilai;
    }

    function getDataset($id, $wilayahId, $wilayahLevel, $year){
        global $doc, $self;

        $response = [];
        try {

            $whereDataset = "";
            if($wilayahLevel == 'kelurahan'){
                $whereDataset = "dataset.kel_id = wilayah.id";
            }else if($wilayahLevel == 'kecamatan'){
                $whereDataset = "dataset.kec_id = wilayah.id";
            }else{
                $whereDataset = "dataset.kab_id = wilayah.id";
            }

            $_query ="SELECT wilayah.id, wilayah.nama, dataset.nilai
                        FROM {$this->tbl->wilayah}
                        LEFT JOIN {$this->tbl->dataset} ON
                            {$whereDataset} AND
                            dataset.level_label = %s AND
                            dataset.daftar_data_id = %i AND
                            dataset.periode_tahun = %s
                        WHERE wilayah.id = %i AND wilayah.level_label = %s";
            $response = \DB::queryFirstRow($_query, $wilayahLevel, $id, $year, $wilayahId, $wilayahLevel);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }
}