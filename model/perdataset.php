<?php namespace App\sdi\model;

use DB;
use App\sdi\lib\PenjagaData;

class perdataset extends \Gov2lib\crudHandler {
    use \App\sdi\lib\TelaahTrait;

    use \Gov2lib\Traits\FilterPanel;
    use \App\sdi\lib\FilterReferensiOptions;
	function __construct () {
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
        $this->tbl->history_dataset=$this->tbl->history_dataset;
	}

    function loadTable (): void
    {
        global $self, $doc;
        $role = $self->ses->val['userRole'];
        $profile = $self->ses->val['nama_profile'];
        $rOptions = $this->getOptionsTahun();

        $taggingOpd = $self->ses->val['data_tagging_opd'];

        $readonly = true;
        if(!empty($taggingOpd) && $taggingOpd['portal'] == 'bps'){
            $readonly = false;
        }

        if(empty($taggingOpd)){
            $readonly = false;
        }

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
        $GLOBALS['vueData']['is_table'] = true;
        $GLOBALS['vueData']['is_webgrid'] = false;
        $GLOBALS['vueData']['is_input'] = true;

        $GLOBALS['vueMethods'] .= '
            setWebgrid: function(){
                this.is_webgrid = true;
                this.is_table = false;
            },
            setTable: function(){
                this.is_webgrid = false;
                this.is_table = true;
                eventBus.$emit("refreshData", 0);
            },';
    }

    /**
     * Sumber baris yang sama untuk browse() dan getCounts() (#11715).
     * Jumlah scroll dihitung dari COUNT atas baris yang sama dengan yang dijelajahi slider;
     * bila keduanya memakai FROM/WHERE berbeda, scroll terakhir bisa hilang walau datanya ada.
     */
    private function browseFrom (): string
    {
        return "FROM {$this->tbl->table} parent
                LEFT JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                LEFT JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id";
    }

    /** Prefiks WHERE per-OPD; digabung WhereClause filter panel (%l) oleh pemanggil. */
    private function browseWhere (): string
    {
        global $self;

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;

        // if($self->ses->val['is_tagging_opd'] && ($dsn == 'bps' || $dsn == 'diskominfo')){
        //     return "";
        // }

        // nilai Tertutup hanya untuk instansi pemilik / penugasan / lintas instansi (lib/PenjagaData)
        $lihat = PenjagaData::predikatLihat('parent', 'kd');
        return ($dsnId ? "parent.opd_id = {$dsnId} AND" : "") . ($lihat !== '' ? substr($lihat, 5) . ' AND' : '');
    }

    function browse ($scroll): array
    {
        global $self, $config;

        $limit = $this->scroll((int)($scroll ?? 1));

        $wilayahId = trim($config->domain->attr['id']);

        $getColumnTahun = $this->getOptionsTahun();

        $_response = [];

        $where = $this->browseWhere();

        $search = $this->searchField();

        // ORDER BY: tanpa urutan, LIMIT offset,interval tidak deterministik antar scroll
        // (baris bisa terlewat atau muncul dua kali) — scroll terakhir tak pernah tersedia (#11715).
        $q = "SELECT parent.id, parent.nama, parent.jenis, kl.nama as opd, satuan.nama as satuan
                {$this->browseFrom()}
                WHERE {$where} %l ORDER BY parent.id LIMIT $limit";

        try {
            $result = \DB::query($q, $search);
            $ids = array_column($result, 'id');

            $dataset = $this->fetchDataset($ids, 'kabupaten', $wilayahId);

            $_response = [];
            foreach ($result AS $key=>$val) {
                $id = $val['id'];
                $_response[$key]=$val;

                $val['wilayah_id'] = $wilayahId;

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
     * Nilai dataset ter-group per daftar_data_id (#11715/#11718).
     *
     * Dua hal yang dikunci di sini:
     *  - setiap id yang diminta SELALU punya kunci (isi [] bila tidak ada baris dataset di level itu);
     *    dulu kuncinya hilang sehingga $dataset[$id] = null dan array_filter() di controller
     *    melempar TypeError -> 500 "An error occurred processing your request".
     *  - $ids kosong tidak dikirim ke SQL: dulu menghasilkan "IN ()" -> MeekroDBException;
     *    di browse() tertangkap (422), di getDataWebgrid() tidak -> 500 pesan generik.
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

    /**
     * Selalu mengembalikan {totalRecord:int} (#11715).
     * Dulu mengembalikan [] saat query galat: ren-pagination membaca data['totalRecord'] yang
     * menjadi undefined -> scrolls NaN -> parseInt NaN = 0 -> v-if "scrolls > 1" false ->
     * slider Scroll hilang seluruhnya (preseden sama di #11236).
     */
    function getCounts ()
    {
        $where = $this->browseWhere();

        $search = $this->searchField();

        $q = "SELECT COUNT(*) as totalRecord
                {$this->browseFrom()} WHERE {$where} %l";

        $totalRecord = 0;

        try {
            $result = \DB::queryFirstRow($q, $search);
            $totalRecord = (int) ($result['totalRecord'] ?? 0);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }

        return ['totalRecord' => $totalRecord];
    }

    /** Filter panel M9 (json/perdataset_filter.json); nilai lewat placeholder, field digabung AND. */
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

    public function getDatasetSnapshotByWilayah($id, $wilayahId, $wilayahLevel){
        global $self;

        $_response = null;
        try {
            $_query ="SELECT * FROM {$this->tbl->dataset_snapshot} WHERE daftar_data_id=%i and wilayah_id=%i and level_label=%s";
            $_response = \DB::queryFirstRow($_query, $id, $wilayahId, $wilayahLevel);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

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

    function getWilayahById($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->wilayah} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function resaveDataset($id, $wilayahId, $wilayahParentId, $wilayahLevel, $nilai, $tahun, $type=null, $idDataset=null){
        global $self;

        $accountId = $self->ses->val['account_id'];

        $response = [];
        try{
            $angka = is_numeric($nilai) ? $nilai : null;
            $id = (int) $id;
            $wilayahId = (int) $wilayahId;
            $wilayahParentId = (int) $wilayahParentId;
            $tahun = (int) $tahun;

            $param = [
                'daftar_data_id' => $id,
                'level_label' => $wilayahLevel,
                'nilai' => $angka,
                'periode_tahun' => $tahun
            ];

            $where = "";
            if($wilayahLevel == 'kecamatan'){
                $param['kec_id'] = $wilayahId;

                $where = " AND kec_id={$wilayahId}";
            }else if($wilayahLevel == 'kelurahan'){
                $param['kec_id'] = $wilayahParentId;
                $param['kel_id'] = $wilayahId;

                $where = " AND kec_id={$wilayahParentId} AND kel_id={$wilayahId}";
            }else{
                $param['kab_id'] = $wilayahId;
                $where = " AND kab_id={$wilayahId}";
            }

            if ($type == 'update'){
                $param['modify_at'] = new \DateTime();
                $param['modify_by'] = $accountId;

                \DB::update($this->tbl->dataset, $param, 'id=%i', $idDataset);
            }

            if($type == 'insert'){
                $param['created_at'] = new \DateTime();
                $param['created_by'] = $accountId;

                \DB::insert($this->tbl->dataset, $param);
            }

            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Dataset Berhasil disimpan'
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

    // function resaveSnapshot($id, $wilayahId, $wilayahLevel, $nilai){
    //     global $self;

    //     $accountId = $self->ses->val['account_id'];

    //     $response = [];
    //     try{
    //         $nilai = json_encode($nilai);

    //         $param = [
    //             'daftar_data_id' => $id,
    //             'wilayah_id' => $wilayahId,
    //             'level_label' => $wilayahLevel,
    //             'tahun' => $nilai,
    //             'created_by' => $accountId
    //         ];

    //         $qExists = "SELECT * FROM {$this->tbl->dataset_snapshot}
    //                     WHERE daftar_data_id=%i
    //                         AND level_label=%s 
    //                         AND wilayah_id=%i";
    //         $exists = \DB::queryFirstRow($qExists, $id, $wilayahLevel, $wilayahId);
    //         if($exists){
    //             \DB::update($this->tbl->dataset_snapshot, $param, 'id=%i', $exists['id']);
    //         }else{
    //             \DB::insert($this->tbl->dataset_snapshot, $param);
    //         }

    //         $response = array(
    //             'class'         => 'success',
    //             'callback'      => 'infoSnackbar',
    //             'notification'  => 'Nilai Berhasil disimpan'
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

    function generateHistoryDataset ($id, $wilayahId, $wilayahLevel, $nilai, $tahun) {
        global $uri, $self, $config;

        $account_id = $self->ses->val['account_id'];

        $_response = [];
        try {
            $param = [
                'daftar_data_id' => $id,
                'wilayah_id' => $wilayahId,
                'level_label' => $wilayahLevel,
                'nilai' => $nilai,
                'created_by' => $account_id,
                'created_at' => new \DateTime(),
                'periode_tahun' => $tahun,
            ];

            \DB::insert($this->tbl->history_dataset, $param);
        } catch (\MeekroDBException $e) {
            $message = sprintf("%s - ID %s: %s", $e->getMessage(), $id, $uri);
            $this->exceptionHandler($message);
        }
        return $_response;
    }

    public function getDatasetByWilayah($id, $wilayahId, $wilayahLevel){
        global $self;

        $_response = null;
        $wilayahId = (int) $wilayahId;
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

    /**
     * Status telaah per tahun satu daftar data di satu wilayah — dipakai untuk mengunci nilai yang sudah approved.
     * #11193: dari tabel telaah dengan pewarisan (lib/TelaahTrait::statusPerTahun); bentuk baris lama dipertahankan
     * (periode_tahun, nama). Dulu SELECT status_daftar_data — kosong untuk desa Kota Sumenep yang terhapus bug #11191.
     */
    public function getStatusByWilayah($id, $wilayahId, $wilayahLevel){
        $_response = [];
        try {
            $wilayah = \DB::queryFirstRow("SELECT id, parent_id, level_label FROM {$this->tbl->wilayah} WHERE id=%i", $wilayahId)
                ?: ['id' => $wilayahId, 'parent_id' => 0, 'level_label' => $wilayahLevel];
            $_response = $this->statusPerTahun((int) $id, $wilayah);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getKecamatan()
    {
        global $doc, $config;

        $kabId = $config->domain->attr['id'];

        $_response = null;
        $query = "SELECT id, nama, level_label FROM {$this->tbl->wilayah} WHERE parent_id=%i and level_label='kecamatan'";

        try {
            $_response = \DB::query($query, $kabId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function getKelurahan($kecId)
    {
        global $doc, $config;

        $_response = null;
        $query = "SELECT id, nama, level_label FROM {$this->tbl->wilayah} WHERE parent_id=%i and level_label='kelurahan'";

        try {
            $_response = \DB::query($query, $kecId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
        }
        return $_response;
    }

    function hitungAkumulasiKecamatan ($id, $wilayahId, $tahun) {
        global $self;
        $tahun = (int) $tahun;

        $qNilai ="SELECT SUM(nilai) as total FROM {$this->tbl->dataset}
                    WHERE daftar_data_id=%i 
                        AND kec_id=%i
                        AND nilai IS NOT NULL 
                        AND nilai != '' 
                        AND level_label = 'kelurahan' 
                        AND periode_tahun = {$tahun}";

        $totalNilai = \DB::queryFirstRow($qNilai, $id, $wilayahId);

        $result = $totalNilai['total'] ?? null;

        return $result;
    }

    function hitungAkumulasiKabupaten ($id, $tahun) {
        global $self;
        $tahun = (int) $tahun;

        $qNilai ="SELECT SUM(nilai) as total FROM {$this->tbl->dataset}
                    WHERE daftar_data_id=%i 
                        AND nilai IS NOT NULL 
                        AND nilai != '' 
                        AND level_label = 'kecamatan' 
                        AND periode_tahun = {$tahun}";

        $totalNilai = \DB::queryFirstRow($qNilai, $id);

        $result = $totalNilai['total'] ?? null;

        return $result;
    }

    function hitungRekapKecamatan($id, $wilayahId){
        global $self;

        $wilayah = $this->getWilayahById($wilayahId);

        $response = [];
        try {
            $listTahun = $this->getOptionsTahun();
            $listStatus = $this->getStatusByWilayah($id, $wilayahId, $wilayah['level_label']);

            foreach($listTahun as $key => $value){
                $tahun = (int) $value['nama'];

                $searchStatus = array_filter($listStatus, function($x) use ($tahun) {
                    return $x['periode_tahun'] == $tahun;
                });
                $foundStatus = reset($searchStatus);
                $status = $foundStatus['nama'];

                if($status != 'approved'){
                    $nilai = $this->hitungAkumulasiKecamatan($id, $wilayahId, $tahun);
                    
                    $exists = \DB::queryFirstRow("SELECT id, nilai
                                                FROM {$this->tbl->dataset}
                                                WHERE daftar_data_id=%i 
                                                    AND kec_id=%i
                                                    AND level_label=%s 
                                                    AND periode_tahun='{$tahun}'",
                                            $id, $wilayahId, 'kecamatan');
                    $nilaiKec = $exists['nilai'] ?? null;
                    
                    $angka = $nilai > 0 ? $nilai : $nilaiKec;
                    
                    if($nilaiKec != $nilai){
                        $this->generateHistoryDataset($id, $wilayahId, 'kecamatan', $nilaiKec, $tahun);
                    }
                    
                    if(!empty($exists)){
                        if($nilaiKec != $nilai){
                            $this->resaveDataset($id, $wilayahId, null, 'kecamatan', $angka, $tahun, 'update', $exists['id']);
                        }
                    }

                    if(empty($exists)){
                        $this->resaveDataset($id, $wilayahId, null, 'kecamatan', $angka, $tahun, 'insert');
                    }
                }
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Hitung Rekap Kecamatan %s Selesai !", $wilayah['nama'])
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

    function hitungRekapKabupaten($id){
        global $self, $config;

        $wilayahId = trim($config->domain->attr['id']);

        $response = [];
        try {
            $listTahun = $this->getOptionsTahun();
            $listStatus = $this->getStatusByWilayah($id, $wilayahId, 'kabupaten');

            foreach($listTahun as $key => $value){
                $tahun = (int) $value['nama'];

                $searchStatus = array_filter($listStatus, function($x) use ($tahun) {
                    return $x['periode_tahun'] == $tahun;
                });
                $foundStatus = reset($searchStatus);
                $status = $foundStatus['nama'];

                if($status != 'approved'){
                    $nilai = $this->hitungAkumulasiKabupaten($id, $tahun);

                    $exists = \DB::queryFirstRow("SELECT id, nilai
                                                FROM {$this->tbl->dataset}
                                                WHERE daftar_data_id=%i 
                                                    AND kab_id=%i
                                                    AND level_label=%s 
                                                    AND periode_tahun='{$tahun}'",
                                            $id, $wilayahId, 'kabupaten');
                    $nilaiKab = $exists['nilai'] ?? null;

                    $angka = $nilai > 0 ? $nilai : $nilaiKab;

                    if($nilaiKec != $nilai){
                        $this->generateHistoryDataset($id, $wilayahId, 'kabupaten', $nilaiKab, $tahun);
                    }

                    if(!empty($exists)){
                        if($nilaiKab != $nilai){
                            $this->resaveDataset($id, $wilayahId, 0, 'kabupaten', $angka, $tahun, 'update', $exists['id']);
                        }
                    }
                    
                    if(empty($exists)){
                        $this->resaveDataset($id, $wilayahId, 0, 'kabupaten', $angka, $tahun, 'insert');
                    }
                }
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => "Hitung Rekap Kabupaten Selesai !"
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

    function getAllWilayah(){
        global $doc, $config;

        $kabId = trim($config->domain->attr['id']);
        $_response = [];
        try {
            $query = "SELECT id, parent_id, level_label, nama FROM {$this->tbl->wilayah} WHERE kabupaten_id=%i";
            $_response = \DB::query($query, $kabId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            $_response['error'] = $doc->response('danger', 'infoSnackbar');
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

        $kecamatan = $this->getKecamatan();
        $listTahun = $this->getOptionsTahun();
        $datasetKecamatan = $this->fetchDataset([$id], 'kecamatan');

        $list = [];
        foreach($kecamatan as $value){
            $kecId = $value['id'];
            $kecLevel = $value['level_label'];

            $arrColumnKec = [];
            foreach($listTahun as $i => $x){
                $tahun = $x['nama'];
                
                $searchDataset = array_filter($datasetKecamatan[$id] ?? [], function($x) use ($kecId, $kecLevel, $tahun) {
                    return $x['kec_id'] == $kecId && $x['level_label'] == $kecLevel && $x['periode_tahun'] == $tahun;
                });
                
                $nilai = null;
                if($searchDataset){
                    $foundDataset = reset($searchDataset);
                    $nilai = $foundDataset['nilai'];
                }

                $arrColumnKec[$tahun] = $nilai;
            }

            $listKec = [
                'kecamatan' => $value['nama'],
                'kelurahan' => null
            ];

            $list[] = $listKec + $arrColumnKec;

            $kelurahan = $this->getKelurahan($value['id']);
            $datasetKelurahan = $this->fetchDataset([$id], 'kelurahan', null, $kecId);

            foreach($kelurahan as $xKel){
                $kelId = $xKel['id'];
                $kelLevel = $xKel['level_label'];

                $arrColumnKel = [];
                foreach($listTahun as $i => $x){
                    $tahun = $x['nama'];

                    $searchDataset = array_filter($datasetKelurahan[$id] ?? [], function($x) use ($kelId, $kelLevel, $tahun) {
                        return $x['kel_id'] == $kelId && $x['level_label'] == $kelLevel && $x['periode_tahun'] == $tahun;
                    });
                    
                    $nilai = null;
                    if($searchDataset){
                        $foundDataset = reset($searchDataset);
                        $nilai = $foundDataset['nilai'];
                    }

                    $arrColumnKel[$tahun] = $nilai;
                }

                $listKel = [
                    'kecamatan' => null,
                    'kelurahan' => $xKel['nama']
                ];
    
                $list[] = $listKel + $arrColumnKel;
            }
        }

        return $list;
    }

    function getData($scroll){
        global $doc, $self, $config;

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;
        $wilayahId = trim((string) ($config->domain->attr['id'] ?? ''));
        $limit = $this->scroll((int)($scroll ?? 1));

        $_response = [];

        try {
            $where = "";
            if($dsnId){
                $where = "WHERE opd_id = {$dsnId}";
            }

            // if($self->ses->val['is_tagging_opd'] && ($dsn == 'bps' || $dsn == 'diskominfo')){
            //     $where = "";
            // }

            $_query ="SELECT id, opd_id, nama FROM {$this->tbl->daftar_data} {$where} LIMIT $limit";
            $_response = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }
}