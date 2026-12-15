<?php namespace App\sdi\model;

use DB;

class index extends \Gov2lib\crudHandler {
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
        $this->tbl->status_daftar_data=$this->tbl->status_daftar_data;
        $this->tbl->view_data=$this->tbl->view_data;
        $this->tbl->view_dataset_status=$this->tbl->view_dataset_status;
	}

    function loadTable (): void
    {
        global $self, $config;
        $role = $self->ses->val['userRole'];
        $rOptions = $this->getOptionsTahun();
        $kabId = trim($config->domain->attr['id']);

        $column = ['id', 'nama', 'satuan'];
        foreach($rOptions as $key => $value){
            array_push($column, $value['nama']);
        }

        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;

        $GLOBALS['vueData']['isShow'] = $self->ses->val['account_id'] ? true : false;
        $GLOBALS['vueData']['columns'] = $column;
        $GLOBALS['vueData']['optTahun'] = $self->opt->getActiveYear();
        $GLOBALS['vueData']['is_iframe'] = $kabId;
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

    function dependencies () {
        global $self;
        // Dipanggil konstruktor halaman core lintas-app (Gov2lib\role/options/
        // privilege/login) lewat take('sdi','index','dependencies'). Daftarkan
        // sidebar standar yang sama dengan semua halaman SDI supaya /sdi/role/{role}
        // (panel Pengaturan > Role) dan /sdi/options/* tidak jatuh ke menu-custom
        // (markup/font BS3 berbeda, breadcrumb 404). setAutoNav() framework
        // (7e12686) menghormati sidebar yang sudah terdaftar.
        if (isset($self->gov2nav)) {
            $self->gov2nav->setDefaultNav('menu_all.xml');
        }
    }

    function memberRead($account_id) {
        global $self;
        $_result = [];
        try {
            $_role=$self->ses->checkSuperuser();
            $_query="SELECT * FROM member WHERE account_id=%s";
            $_result=\DB::queryFirstRow($_query, $account_id);
            if (!is_array($_result)) {
                $_id=$self->ses->insertMember();
                $_query="SELECT * FROM member WHERE id=%i";
                $_result=\DB::queryFirstRow($_query,$_id);
            }
            if ($_role) {$_result['role']=$_role;}
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $_result;
    }

    function get_instansi ($filters = [], $clause = 'and', $fields = ['*'])
    {
        global $uri;
        $where = new \WhereClause($clause);
        $result = null;

        foreach($filters as $key => $val) {
            $where->add("{$key}=%s", $val);
        }

        $select = join(',', $fields);

        $q = "SELECT {$select} FROM {$this->tbl->instansi} WHERE %l";

        try {
            $result = \DB::queryFirstRow($q, $where);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $result;
    }

    function get_member_default ($filters = [], $clause = 'and', $fields = ['*'])
    {
        global $uri, $config;
        $member = null;
        $where = new \WhereClause($clause);

        foreach($filters as $key => $val) {
            $where->add("{$key}=%s", $val);
        }

        $select = join(',', $fields);

        $q = "SELECT {$select} FROM member WHERE %l";

        try {
            $conn = new \Gov2lib\DBConnector('master');
            $member = $conn->db->queryFirstRow($q, $where);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $member;
    }

    function update_member (&$data)
    {
        global $uri, $config;
        $affected = 0;
        // use default Portal DB
        $connector = new \Gov2lib\DBConnector('master');

        try {
            $connector->db->update($this->tbl->member, $data, 'id=%i', $data['id']);
            $affected += $connector->db->affectedRows();
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $affected;
    }

    function getPortalList() {
        $fields = "id, parent_id, nama, kode, level_label, portal";
        $q = "SELECT {$fields}
                FROM {$this->tbl->instansi} WHERE level_label='eselon1'";
        $result = [];

        try {
            $result = \DB::query($q);

            $q_child = "SELECT {$fields}
                FROM {$this->tbl->instansi} WHERE parent_id=%i";
            foreach ($result as $i => $row) {
                $result[$i]['children'] = \DB::query($q_child, $row['id']);
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function __getPortalList($id=62) {
        $fields = "id, parent_id, nama, kode, level_label, portal";
        $q = "SELECT {$fields}
                FROM {$this->tbl->instansi} WHERE parent_id=%i";
        $result = [];

        try {
            $result = \DB::query($q, (int)$id);

            foreach ($result as $i => $row) {
                $result[$i]['children'] = \DB::query($q, $row['id']);
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function list_unitkerja_service($filters = [], $clause = 'and', $fields = ['*']){
        global $doc, $self;

        $result = [];
        try {
            $select = join(',', $fields);

            $_query ="SELECT {$select} FROM {$this->tbl->instansi} WHERE parent_id != 0";
            $result = \DB::query($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $result;
    }

    // function list_unitkerja_service ($filters = [], $clause = 'and', $fields = ['*'])
    // {
    //     global $uri;
    //     $result = [];
    //     // $where = new \WhereClause($clause);
    //     $conn = new \Gov2lib\DBConnector('master');

    //     // foreach($filters as $key => $val) {
    //     //     $where->add("{$key}=%s", $val);
    //     // }

    //     $select = join(',', $fields);

    //     $q = "SELECT {$select} FROM {$this->tbl->instansi} WHERE parent_id != 0";

    //     try {
    //         $result = $conn->db->query($q);
    //     } catch (\MeekroDBException $e) {
    //         $this->exceptionHandler($e->getMessage());
    //     }
    //     return $result;
    // }

    function getTaggingOpd(){
        global $doc, $self;

        $accountId = $self->ses->val['account_id'];

        try {
            $_query ="SELECT * FROM {$this->tbl->tagging_opdmember} WHERE account_id=%i";
            $_response = \DB::queryFirstRow($_query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTaggingWilayah(){
        global $doc, $self;

        $accountId = $self->ses->val['account_id'];

        try {
            $_query ="SELECT * FROM {$this->tbl->tagging_wilayahmember} WHERE account_id=%i";
            $_response = \DB::queryFirstRow($_query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getTaggingData(){
        global $doc, $self;

        $accountId = $self->ses->val['account_id'];

        try {
            $_query ="SELECT * FROM {$this->tbl->tagging_datamember} WHERE account_id=%i";
            $_response = \DB::queryFirstRow($_query, $accountId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    public static function getPermissionCrud()
    {
        global $self;

        $role = $self->ses->val['userRole'];
        $dsn = (string) $self->dsn;

        $readonly = true;
        $approval = false;
        $isProdusenData = false;
        $approvalSpasial = false;

        if($role == 'guest'){
            $readonly = true;
            $approval = false;
            $isProdusenData = true;
        }else if($role == 'member'){
            if($self->ses->val['is_tagging_opd']){
                $readonly = false;
                $approval = false;
                $isProdusenData = true;
            }else{
                $readonly = true;
                $approval = false;
                $isProdusenData = true;
            }
        }else if($role == 'admin'){
            if($self->ses->val['is_tagging_opd'] && ($dsn == 'putr' || $dsn == 'diskominfo')){
                $approvalSpasial = true;
            }else{
                $approvalSpasial = false;
            }

            $readonly = true;
            $approval = true;
            $isProdusenData = true;
        }

        $permission = [
            'readonly' => $readonly,
            'approval' => $approval,
            'isProdusenData' => $isProdusenData,
            'approvalSpasial' => $approvalSpasial
        ];

        return $permission;
    }

    /**
     * Sinkronkan userRole sesi dengan sumber SDI: superuser.xml (checkSuperuser) → tabel member (DSN master).
     * Framework hanya membaca member.role saat cookie belum punya `id` dan checkSuperuser() di
     * handleAuthorization() tidak di-sesSave, sehingga role basi bertahan di cookie dan halaman
     * authenticate('public') tidak pernah menaikkannya (#10801). Dipanggil di konstruktor index.php,
     * autoFillTagging() (konstruktor 20+ controller) dan getKonteks(). Mengembalikan role efektif ('' bila tanpa akun).
     */
    public static function syncRole(): string
    {
        global $self, $doc;
        static $done = null;
        if ($done !== null) { return $done; }

        $accountId = $self->ses->val['account_id'] ?? null;
        if (!$accountId) { return $done = ''; }

        $role = '';
        try {
            $su = $self->ses->checkSuperuser();
            if ($su) {
                $role = (string) $su;
            } else {
                $member = $self->ses->memberRead($accountId);
                $role = (string) ($member['role'] ?? '');
                if (!empty($member['id']) && empty($self->ses->val['id'])) {
                    $self->ses->val['id'] = $member['id'];
                }
            }
        } catch (\Throwable $e) {
            error_log('sdi syncRole: ' . $e->getMessage());
            return $done = (string) ($self->ses->val['userRole'] ?? '');
        }

        if ($role !== '' && $role !== (string) ($self->ses->val['userRole'] ?? '')) {
            $self->ses->val['userRole'] = $role;
            $self->ses->sesSave($self->ses->val);
            if (isset($doc)) { $doc->body['_SESSION'] = (array) $self->ses->val; }
        }
        return $done = ($role !== '' ? $role : (string) ($self->ses->val['userRole'] ?? ''));
    }

    /**
     * Kecamatan yang dikunci untuk sesi (#11183): instansi penugasan ber-wilayah_id = instansi kecamatan,
     * operatornya hanya memproduksi nilai di kecamatan itu (dan desa di dalamnya). null = bukan operator kecamatan.
     */
    public static function wilayahKunci(): ?int
    {
        global $self;
        $t = $self->ses->val['data_tagging_opd'] ?? null;
        $w = is_array($t) ? (int) ($t['wilayah_id'] ?? 0) : 0;
        return $w > 0 ? $w : null;
    }

    /**
     * Saringan SQL daftar data untuk operator kecamatan (#11183, rencana/sdi-produsen-kecamatan.md §3.3): data
     * tingkat_produsen='kecamatan' yang bersama (pengampu bukan instansi kecamatan) atau khas kecamatan sesi
     * (opd_id = instansi sesi). null = sesi bukan operator kecamatan (pemanggil memakai saringan opd_id biasa).
     * $a = alias tabel daftar_data, $tblInstansi = nama tabel instansi ($this->tbl->instansi).
     * Dipakai produsendata (entri) dan halaman telaah (Walidata Pendukung kecamatan).
     */
    public static function kondisiOperatorKecamatan(string $a, string $tblInstansi): ?string
    {
        global $self;
        if (!self::wilayahKunci()) { return null; }
        $instansiId = (int) ($self->ses->val['data_tagging_opd']['id'] ?? 0);
        return " AND {$a}.tingkat_produsen = 'kecamatan'"
             . " AND ({$a}.opd_id = {$instansiId}"
             . " OR {$a}.opd_id NOT IN (SELECT id FROM {$tblInstansi} WHERE wilayah_id IS NOT NULL))";
    }

    /** true bila baris wilayah (id, parent_id, level_label) = kecamatan $kecId atau desa/kelurahan di dalamnya. */
    public static function dalamKecamatan(?array $wilayah, int $kecId): bool
    {
        if (!$wilayah || $kecId <= 0) { return false; }
        $lvl = (string) ($wilayah['level_label'] ?? '');
        if ($lvl === 'kecamatan') { return (int) ($wilayah['id'] ?? 0) === $kecId; }
        if ($lvl === 'kelurahan') { return (int) ($wilayah['parent_id'] ?? 0) === $kecId; }
        return false;
    }

    /**
     * Pastikan wilayah sesi berada di dalam kecamatan kunci; bila tidak (kabupaten, kecamatan lain), pindahkan
     * ke kecamatan kunci. Menulis kunci yang sama dengan panel Wilayah framework (gov2wilayah/sidepanel
     * changeWilayah). Mengembalikan true bila sesi diubah (pemanggil yang menyimpan).
     */
    private static function kunciWilayahSesi(index $fn, int $kecId): bool
    {
        global $self;
        $v = $self->ses->val;
        $cur = [
            'id'          => (int) ($v['wilayah_id'] ?? 0),
            'parent_id'   => (int) ($v['wilayah_parent_id'] ?? 0),
            'level_label' => (string) ($v['wilayah_level'] ?? ''),
        ];
        if ($cur['id'] && $cur['level_label'] === '') {
            $cur = $fn->getWilayah($cur['id']) ?: $cur;   // sesi lama tanpa wilayah_level
        }
        if (self::dalamKecamatan($cur, $kecId)) { return false; }

        $kec = $fn->getWilayah($kecId);
        if (!$kec || empty($kec['id'])) { return false; }
        $self->ses->val['wilayah_id'] = (int) $kec['id'];
        $self->ses->val['wilayah_nama'] = $kec['nama'];
        $self->ses->val['wilayah_level'] = $kec['level_label'];
        $self->ses->val['wilayah_parent_id'] = (int) $kec['parent_id'];
        return true;
    }

    /**
     * Isi kunci sesi penugasan OPD (opd_id, unit_*, data_tagging_opd, …) dari tagging_opdmember.
     * Tetap dipanggil di konstruktor controller karena pemanggil API langsung (gov3sdi, /table, /count) bergantung padanya.
     * #11194: dulu sesSave() dipanggil sampai 3× per request (tiap kali decode+encode JWT + header Set-Cookie);
     * kini paling banyak sekali per request. Simpan tetap terjadi pada kondisi yang sama seperti dulu (bukan hanya bila
     * berubah) karena itulah yang menggeser masa berlaku cookie 24 jam — framework tidak menyegarkannya sendiri.
     */
    public static function autoFillTagging(){
        global $self;
        static $done = false;
        if ($done) { return; }
        $done = true;

        self::syncRole();
        $fn = new index();

        $opdMember = $fn->getTaggingOpd();
        if($opdMember){
            $self->ses->val['change_portal'] = 0;
        }

        $simpan = (bool) $opdMember;
        if(($self->ses->val['change_portal'] ?? null) != 1){
            $simpan = true;
            if ($opdMember) {
                $instansiTugas = $fn->get_instansi(['id' => $opdMember['opd_id']]);
                if ($instansiTugas['portal'] != 'bps') {
                    $self->ses->val['opd_id'] = $instansiTugas['id'];
                    $self->ses->val['portal_nama'] = $instansiTugas['nama'];
                    $self->ses->val['opd'] = $instansiTugas['portal'];
                    $self->ses->val['is_tagging_opd'] = true;
                    // kunci framework (topbar #topbarUnitKerja / panel Instansi membaca unit_nama, unit_id)
                    $self->ses->val['unit_id'] = $instansiTugas['id'];
                    $self->ses->val['unit_nama'] = $instansiTugas['nama'];
                    $self->ses->val['unit_parent_id'] = 0;
                }

                $self->ses->val['data_tagging_opd'] = $instansiTugas;
                // operator kecamatan (#11183): wilayah konteks dikunci ke kecamatan instansinya
                $kecId = (int) ($instansiTugas['wilayah_id'] ?? 0);
                if ($kecId > 0) { self::kunciWilayahSesi($fn, $kecId); }
            }else{
                foreach (['unit_id', 'unit_nama', 'unit_parent_id', 'opd_id', 'opd', 'portal_nama', 'is_tagging_opd', 'data_tagging_opd'] as $k) {
                    $self->ses->val[$k] = null;
                }
            }
        }

        if ($simpan) {
            $self->ses->sesSave($self->ses->val);
        }
    }

    /**
     * Konteks halaman untuk komponen sdi-konteks.vue (breadcrumb wilayah) / field-opd.vue.
     * Wilayah  : _SESSION['wilayah_id'] (di-set panel Wilayah framework, apps/gov2wilayah/sidepanel.php);
     *            bila kosong → kabupaten portal (config domain id = id wilayah; fallback kode_kab / kabupaten pertama di view).
     * Instansi : _SESSION['opd_id'] (+unit_nama) — di-set panel Instansi framework (gov2option changePortal)
     *            atau autoFillTagging() untuk member ber-tagging OPD.
     * Bentuk baris wilayah = baris tabel wilayah (id, parent_id, level, level_label, nama) → dipakai ulang
     * sebagai payload event `lastLevel` legacy (switchTable di loadTable model).
     */
    function getKonteks(): array
    {
        global $self, $config;

        $wilayah = null;
        $parent  = null;
        $sumber  = 'default';
        $wilayahId = (int) ($self->ses->val['wilayah_id'] ?? 0);
        if ($wilayahId) {
            $wilayah = $this->getWilayah($wilayahId);
            if ($wilayah) { $sumber = 'panel'; }
        }
        $kunci = null;
        $kecId = self::wilayahKunci();
        if ($kecId) {
            $kunci = $this->getWilayah($kecId) ?: null;
            if ($kunci && !self::dalamKecamatan($wilayah, $kecId)) { $wilayah = $kunci; $sumber = 'kunci'; }
        }
        if (!$wilayah) {
            $wilayah = $this->getKabupatenPortal();
        }
        // Jalur kabupaten → kecamatan → kel/desa (breadcrumb sdi-konteks); parent = simpul sebelum terakhir
        $path = $this->getWilayahPath($wilayah ?: null);
        if (count($path) > 1) { $parent = $path[count($path) - 2]; }

        $instansi = null;
        $opdId = (int) ($self->ses->val['opd_id'] ?? 0);
        if ($opdId) {
            $nama = trim((string) ($self->ses->val['unit_nama'] ?? ''));
            if ($nama === '') { $nama = trim((string) ($self->ses->val['portal_nama'] ?? '')); }
            $portal = (string) ($self->ses->val['opd'] ?? '');
            if ($nama === '' || $portal === '') {
                $row = $this->get_instansi(['id' => $opdId]);
                if ($row) {
                    $nama = $nama !== '' ? $nama : (string) $row['nama'];
                    $portal = $portal !== '' ? $portal : (string) $row['portal'];
                }
            }
            $instansi = [
                'id'       => $opdId,
                'nama'     => $nama,
                'portal'   => $portal,
                'tagging'  => !empty($self->ses->val['is_tagging_opd']),
            ];
        }

        // Role disinkronkan + disimpan ke cookie (bukan hanya di memori): panel Wilayah/Instansi
        // framework membaca userRole dari cookie di endpoint-nya sendiri (gov2option/gov2wilayah).
        $role = self::syncRole();
        if ($role === '') { $role = (string) ($self->ses->val['userRole'] ?? ''); }

        // kabupaten portal — dipakai pemilih wilayah inline sdi-konteks (role terkunci) sebagai akar drill
        $kab = ($wilayah && ($wilayah['level_label'] ?? '') === 'kabupaten') ? $wilayah : $this->getKabupatenPortal();

        return [
            'wilayah'         => $wilayah ?: null,
            'wilayah_parent'  => $parent,
            'wilayah_path'    => $path,
            'wilayah_kab'     => $kab ?: null,
            'wilayah_sumber'  => $sumber,
            // operator kecamatan: wilayah di atas kunci tidak boleh dipilih (sdi-konteks menonaktifkan crumb-nya)
            'wilayah_kunci'   => $kunci,
            'instansi'        => $instansi,
            // sama dengan gerbang `locked` panel framework (gov2option getUnitKerjaConfig / gov2wilayah getWilayahConfig)
            'locked'          => ($role === '' || $role === 'member'),
            'role'            => $role,
        ];
    }

    /**
     * Jalur wilayah dari kabupaten ke $wilayah, mis. [kab, kec, kel]. Berhenti di kabupaten (provinsi/nasional
     * tidak ikut); wilayah yang sendiri berada di atas kabupaten → jalur satu simpul. Maks. 6 langkah naik.
     */
    function getWilayahPath(?array $wilayah): array
    {
        if (!$wilayah || empty($wilayah['id'])) { return []; }
        $path = [$wilayah];
        $cur  = $wilayah;
        for ($i = 0; $i < 6 && ($cur['level_label'] ?? '') !== 'kabupaten' && !empty($cur['parent_id']); $i++) {
            $cur = $this->getWilayah((int) $cur['parent_id']);
            if (!$cur || empty($cur['id'])) { break; }
            array_unshift($path, $cur);
        }
        return $path;
    }

    /** Kabupaten portal: config domain id (id wilayah), toleran bila diisi kode BPS (mis. 3529), lalu kabupaten pertama di view. */
    function getKabupatenPortal(): ?array
    {
        global $config;
        $attrId = trim((string) ($config->domain->attr['id'] ?? ''));
        $fields = "id, parent_id, level, level_label, nama";
        try {
            if ($attrId !== '') {
                $row = \DB::queryFirstRow("SELECT {$fields} FROM {$this->tbl->wilayah} WHERE level_label='kabupaten' AND (id=%i OR kode_kab=%s) LIMIT 1", (int) $attrId, $attrId);
                if ($row) { return $row; }
            }
            $row = \DB::queryFirstRow("SELECT {$fields} FROM {$this->tbl->wilayah} WHERE level_label='kabupaten' ORDER BY id LIMIT 1");
            return $row ?: null;
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return null;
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

    function updateMember($param){
        global $self;

        $accountId = $self->ses->val['account_id'];

        $response = [];
        try {
            \DB::update($this->tbl->member, $param, 'account_id=%i', $accountId);
            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Member berhasil di update.'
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

    function getWilayahParentChild($wilayahId)
    {
        global $doc;

        $_response = null;

        try {
            $query = "SELECT kel.id as kel_id, kec.id as kec_id, kel.nama as kelurahan, kec.nama as kecamatan
                        FROM {$this->tbl->wilayah} kel
                        JOIN {$this->tbl->wilayah} kec ON kec.id = kel.parent_id AND kec.level_label = 'kecamatan'
                        WHERE kel.id=%i AND kel.level_label = 'kelurahan'";
            $_response = \DB::queryFirstRow($query, $wilayahId);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getReferensiByIds($ids){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_referensi} WHERE id IN ({$ids})";
            $data = \DB::query($_query);

            $_response = implode(',', array_column($data, 'nama'));
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function bulk($opdId) {
        global $uri,$self;
            
        $response = [];
        try {
            $listTahun = $this->getOptionsTahun();
            
            $query = "SELECT * FROM {$this->tbl->table} WHERE opd_id=%i";
            $result = \DB::query($query, $opdId);
            $ids = array_column($result, 'id');

            $dataset = $this->fetchDatasetByStatus($ids);

            foreach ($result AS $key=>$val) {
                $id = $val['id'];

                $response[$key]=$val;

                $arrTahun = [];
                foreach($listTahun as $i => $x){
                    $tahun = $x['nama'];

                    $searchDataset = array_filter($dataset, function($x) use ($id, $tahun) {
                        return $x['id'] == $id && $x['periode_tahun'] == $tahun;
                    });

                    $nilai = null;
                    if($searchDataset){
                        $foundDataset = reset($searchDataset);
                        $nilai = $foundDataset['nilai'];
                    }

                    $arrTahun[$tahun] = $nilai;
                }

                $response[$key] = $val + $arrTahun;
            }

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

    function fetchDatasetByStatus($ids) {

        $response = [];
        try{
            $ids = implode(',', array_map('intval', $ids));
            
            $query = "SELECT * FROM {$this->tbl->view_dataset_status} WHERE id IN ({$ids})";
        
            $response = \DB::query($query);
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
}