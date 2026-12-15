<?php namespace App\sdi;

use App\sdi\lib\Aritmetika;
use App\sdi\lib\Gerbang;
use App\sdi\model\index as ModelIndex;
use App\sdi\lib\Array2XML;
use App\sdi\lib\HistoryMetadataEndpoints;
use Gov2lib\Traits\FilterPanel;

class metadata extends \Gov2lib\api {
    use HistoryMetadataEndpoints; // cmd getHistory / pulihkanHistory (vue/history-metadata.vue)
    use FilterPanel; // pola M9: cmd filterFields / filterApply / filterReset (json/metadata_filter.json)
    use \App\sdi\lib\FilterReferensiOptions; // opsi dropdown filter: filterReferensi / filterUrusan

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=300;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/metadata.json");
        
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
        $this->pathUrlProd = '/var/www/sdi/doksdi';
        $this->prod = $_SERVER['SERVER_NAME'] == 'sdi.kukarkab.go.id';
        ModelIndex::autoFillTagging();
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        // if($self->ses->val['account_id']){
            $self->ses->authenticate('admin');
        // }
        

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'MetaData');
        $self->loadTable();
        $self->content();
    }

    function fields ($vars)
    {
        global $self;
        return $self->fields;
    }

    function count ($vars) {
        global $self;
        $response=$self->getCount((int)($vars['id'] ?? 0));
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $self->ses->val['daftar_data_scroll'] = $vars['scroll'];
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars['scroll']);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function add () {
        global $self, $scriptID, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }
        if (($tolakRumus = self::periksaRumus($_POST['formula'] ?? '')) !== null) { return $tolakRumus; }

        $parent_id = $self->setRememberId(-1);
        $account_id = $self->ses->val['account_id'];
        $referensiId = implode(",", $_POST['referensi_id']);
        $dataFormulaId = implode(",", $_POST['data_formula_id']);

        $data = array(
            'opd_id' => $_POST['opd_id'],
            // #11183: instansi kecamatan selalu tingkat kecamatan (data khas kecamatan)
            'tingkat_produsen' => $self->tingkatProdusenSah($_POST['opd_id'] ?? 0, $_POST['tingkat_produsen'] ?? ''),
            'sifat_data_id' => $_POST['sifat_data_id'] ?? 0,
            'satuan_id' => $_POST['satuan_id'] ?? 0,
            'referensi_id' => $referensiId,
            'pertumbuhan_id' => !empty($_POST['pertumbuhan_id']) ? $_POST['pertumbuhan_id'] : null,
            'urusan_id' => $_POST['urusan_id'] ?? 0,
            'data_formula_id' => $dataFormulaId,
            'kodeindikator' => $_POST['kodeindikator'],
            'nama' => $_POST['nama'],
            'jenis' => $_POST['jenis'],
            'jenis_spasial' => $_POST['jenis_spasial'] ?? 'polygon',
            'type' => $_POST['type'],
            'formula' => $_POST['formula'],
            'cara_hitung' => $_POST['cara_hitung'],
            'prioritas' => $_POST['prioritas'],
            'periode' => $_POST['periode'],
            'periode_tahun' => $self->opt->getActiveYear(),
            'jadwal_rilis' => $_POST['jadwal_rilis'],
            // metadata DCAT (menu Penyebarluasan > DCAT; rencana/sdi-dcat.md) — kolom sql/dcat_metadata.sql
            'deskripsi' => $_POST['deskripsi'] ?? null,
            'kata_kunci' => $_POST['kata_kunci'] ?? null,
            'lisensi' => ($_POST['lisensi'] ?? '') !== '' ? $_POST['lisensi'] : null,
            'kontak_nama' => $_POST['kontak_nama'] ?? null,
            'kontak_email' => $_POST['kontak_email'] ?? null,
            'tanggal_terbit' => !empty($_POST['tanggal_terbit']) ? $_POST['tanggal_terbit'] : null,
            'created_by' => $account_id,
            'created_at' => new \DateTime(),
        );
        // print_r($data);exit;

        $response=$self->postAdd($data);
        // postAdd sukses -> class is-primary + id baru (crudHandler); catat versi awal ke history_metadata
        if (($response['class'] ?? '') === 'is-primary' && !empty($response['id'])) {
            $self->catatHistoryMetadata((int) $response['id'], 'tambah', null, $self->snapshotDaftarData((int) $response['id']));
        }
        return $response;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);

        $arrDataFormulaId = explode(",", (string) ($response['data_formula_id'] ?? ''));
        $response['data_formula_id'] = $arrDataFormulaId;

        return $response;
    }

    function update () {
        global $self, $scriptID, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }
        if (($tolakRumus = self::periksaRumus($_POST['formula'] ?? '')) !== null) { return $tolakRumus; }

        $account_id = $self->ses->val['account_id'];
        $referensiId = implode(",", $_POST['referensi_id']);
        $dataFormulaId = implode(",", $_POST['data_formula_id']);

        $data = array(
            'id' => $_POST['id'],
            'opd_id' => $_POST['opd_id'],
            // #11183: instansi kecamatan selalu tingkat kecamatan (data khas kecamatan)
            'tingkat_produsen' => $self->tingkatProdusenSah($_POST['opd_id'] ?? 0, $_POST['tingkat_produsen'] ?? ''),
            'sifat_data_id' => $_POST['sifat_data_id'],
            'satuan_id' => $_POST['satuan_id'],
            'referensi_id' => $referensiId,
            'pertumbuhan_id' => $_POST['pertumbuhan_id'] ?? null,
            'urusan_id' => $_POST['urusan_id'],
            'data_formula_id' => $dataFormulaId,
            'kodeindikator' => $_POST['kodeindikator'],
            'nama' => $_POST['nama'],
            'jenis' => $_POST['jenis'],
            'jenis_spasial' => $_POST['jenis_spasial'] ?? 'polygon',
            'type' => $_POST['type'],
            'formula' => $_POST['formula'],
            'cara_hitung' => $_POST['cara_hitung'],
            'prioritas' => $_POST['prioritas'],
            'periode' => $_POST['periode'],
            'periode_tahun' => $self->opt->getActiveYear(),
            'jadwal_rilis' => $_POST['jadwal_rilis'],
            // metadata DCAT (menu Penyebarluasan > DCAT; rencana/sdi-dcat.md) — kolom sql/dcat_metadata.sql
            'deskripsi' => $_POST['deskripsi'] ?? null,
            'kata_kunci' => $_POST['kata_kunci'] ?? null,
            'lisensi' => ($_POST['lisensi'] ?? '') !== '' ? $_POST['lisensi'] : null,
            'kontak_nama' => $_POST['kontak_nama'] ?? null,
            'kontak_email' => $_POST['kontak_email'] ?? null,
            'tanggal_terbit' => !empty($_POST['tanggal_terbit']) ? $_POST['tanggal_terbit'] : null,
            'modify_by' => $account_id,
            'modify_at' => new \DateTime(),
        );

        $sebelum = $self->snapshotDaftarData((int) $_POST['id']);
        $response=$self->postUpdate($data);
        // postUpdate sukses -> class is-info (crudHandler); catat perubahan (termasuk nomenklatur) ke history_metadata
        if (($response['class'] ?? '') === 'is-info') {
            $self->catatHistoryMetadata((int) $_POST['id'], 'ubah', $sebelum, $self->snapshotDaftarData((int) $_POST['id']));
        }
        return $response;
    }

    /** Daftar id bilangan bulat positif dari masukan formulir (larik atau "1,2,3"). */
    private static function daftarIdSah(mixed $ids): array
    {
        $ids = is_array($ids) ? $ids : explode(',', (string) $ids);
        return array_values(array_filter(array_map('intval', $ids), fn($x) => $x > 0));
    }

    /**
     * Rumus daftar data hanya boleh berisi angka, rujukan #id, operator + - * / % ** dan
     * fungsi min/max/round/abs/floor/ceil (dihitung lib/Aritmetika). Null bila sah/kosong.
     */
    private static function periksaRumus(mixed $rumus): ?array
    {
        $rumus = trim((string) $rumus);
        if ($rumus === '' || Aritmetika::sah($rumus)) {
            return null;
        }
        if (!headers_sent()) {
            header('HTTP/1.1 422 Incomplete fields');
        }
        return [
            'formula' => 'Rumus tidak dikenali',
            'class' => 'is-warning',
            'notification' => 'Rumus hanya boleh berisi angka, #id data, operator + - * / % ** dan fungsi min/max/round/abs/floor/ceil',
        ];
    }

    function del () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $id = $_POST['id'];
        
        $response = $self->saveHistory($id);

        return $response;
    }

    function getDaftarData () {
        global $self;

        $response=$self->getDaftarData();
        return $response;
    }

    function detail ($vars): array
    {
        global $self, $doc;

        $data = $self->getDetail($vars['id']);

        $referensiId = explode(",", (string) ($data['referensi_id'] ?? ''));

        $list = [];
        foreach($referensiId as $key => $value){
            $referensi = $self->getReferensiById($value);
            $list[] = [
                'nama' => $referensi['nama']
            ];
        }

        $response = $data;
        $response['referensi'] = $data['referensi_id'] ? $list : null;

        unset($response['referensi_id']);

        if($response['type'] != 'pertumbuhan'){
            unset($response['pertumbuhan']);
        }

        if($response['jenis'] != 'Spasial'){
            unset($response['jenis_spasial']);
        }

        return $doc->responseGet($response);
    }

    function getListCreateWebgrid ()
    {
        global $self, $doc;

        $opd = $self->getOpd();
        $listOpd = [];
        foreach($opd as $key => $value){
            $listOpd[$key] = $value['nama'];
        }

        $satuan = $self->getSatuan();
        $listSatuan = [];
        foreach($satuan as $key => $value){
            $listSatuan[$key] = $value['nama'];
        }

        $referensi = $self->getReferensi();
        $listReferensi = [];
        foreach($referensi as $key => $value){
            $listReferensi[$key] = $value['nama'];
        }

        $urusan = $self->getUrusan();
        $listUrusan = [];
        foreach($urusan as $key => $value){
            $listUrusan[$key] = $value['nama'];
        }

        $response = [
            'opd' => $listOpd,
            'satuan' => $listSatuan,
            'referensi' => $listReferensi,
            'urusan' => $listUrusan
        ];

        return $doc->responseGet($response);
    }

    function getListEditWebgrid ()
    {
        global $self, $doc;

        $scroll = $self->ses->val['daftar_data_scroll'];
        $browse = $self->browse($scroll);

        $listData = [];
        foreach($browse as $key => $value){
            $formula = $value['formula'] ? $value['formula'] : null;

            $listData[$key] = [
                $value['id'],
                $value['nama'],
                null,
                $formula,
                $value['type'],
                $value['cara_hitung'],
                $value['opd'],
                // kolom H-J webgrid: metadata DCAT
                $value['deskripsi'],
                $value['kata_kunci'],
                $value['lisensi']
            ];
        }

        $opd = $self->getOpd();
        $listOpd = [];
        foreach($opd as $key => $value){
            $listOpd[$key] = $value['nama'];
        }

        $response = [
            'list' => $listData,
            'opd' => $listOpd,
        ];

        return $doc->responseGet($response);
    }

    function save () 
    {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $vars = $_POST['data'];

        $data = $vars['data'];
        $type = $vars['type'];

        // $this->validate($data, $type);

        $response = [];
        if(!$doc->error){
            $response = $self->save($data, $type);
        }

        return $doc->responseGet($response);
    }

    function validate($list, $type)
    {
        global $self;

        $opd = $this->getListCreateWebgrid()['opd'];
        $strListOpd = implode(',', $opd);

        if($type == 'create'){
            $satuan = $this->getListCreateWebgrid()['satuan'];
            $strListSatuan = implode(',', $satuan);

            $referensi = $this->getListCreateWebgrid()['referensi'];
            $strListReferensi = implode(',', $referensi);

            $urusan = $this->getListCreateWebgrid()['urusan'];
            $strListUrusan = implode(',', $urusan);
        }

        try{
            foreach ($list AS $index => $row) {
                if($type == 'create'){
                    $nama = trim($row[2]);
                }else{
                    $nama = trim($row[1]);
                }

                if($nama){
                    $opd = trim($row[6]);

                    if($type == 'create'){
                        $jenis = trim($row[0]);
                        $urusan = trim($row[1]);
                        $nama = $nama;
                        $satuan = trim($row[3]);
                        $referensi = trim($row[5]);

                        $fields = [
                            'jenis' => $jenis,
                            'urusan' => $urusan,
                            'nama' => $nama,
                            'satuan' => $satuan,
                            'referensi' => $referensi,
                            'opd' => $opd,
                        ];

                        $rules = [
                            'jenis' => 'required|in:Statistik,Spasial,Keuangan',
                            'urusan' => 'in:'.$strListUrusan,
                            'nama' => 'required',
                            'opd' => 'required|in:'.$strListOpd,
                            'satuan' => 'in:'.$strListSatuan,
                            'referensi' => 'in:'.$strListReferensi,
                        ];

                        $messages = [
                            'jenis.required' => sprintf('Jenis Data baris ke=%s wajib diisi', $index + 1),
                            'jenis.in' => sprintf('Jenis Data baris ke=%s tidak valid', $index + 1),

                            'urusan.in' => sprintf('Urusan baris ke=%s tidak valid', $index + 1),

                            'nama.required' => sprintf('Nama baris ke=%s wajib diisi', $index + 1),

                            'opd.required' => sprintf('Produsen Data baris ke=%s wajib diisi', $index + 1),
                            'opd.in' => sprintf('Produsen Data baris ke=%s tidak valid', $index + 1),

                            'satuan.in' => sprintf('Satuan baris ke=%s tidak valid', $index + 1),
                            'referensi.in' => sprintf('Referensi baris ke=%s tidak valid', $index + 1),
                        ];
                    }else{
                        $fields = [
                            'nama' => $nama,
                            'type' => $row[4],
                            'opd' => $opd,
                        ];

                        $rules = [
                            'nama' => 'required',
                            'type' => 'required|in:angka,formula,pertumbuhan',
                            'opd' => 'in:'.$strListOpd,
                        ];

                        $messages = [
                            'nama.required' => sprintf('Nama baris ke=%s wajib diisi', $index + 1),

                            'type.required' => sprintf('Tipe baris ke=%s wajib diisi', $index + 1),
                            'type.in' => sprintf('Tipe baris ke=%s tidak valid', $index + 1),

                            'opd.in' => sprintf('OPD baris ke=%s tidak valid', $index + 1),
                        ];
                    }

                    foreach($fields as $key => $value){
                        $arrRules = explode('|', $rules[$key]);
                        foreach($arrRules as $i => $x){
                            $keyMessage = sprintf('%s.%s', $key, $x);
                            if(
                                (!$value && $x == 'required') || 
                                (!is_numeric($value) && $x == 'numeric') || 
                                (strlen($value) != 16 && $x == 'digit')
                            ){
                                throw new \Exception(sprintf('ERROR:%s', $messages[$keyMessage]));
                            }

                            // validate in
                            $strIn = preg_quote('in', '~');
                            $keyRuleIn = array_keys(preg_grep('~' . $strIn . '~', $arrRules))[0];

                            if($keyRuleIn){
                                $getRuleIn = $arrRules[$keyRuleIn];

                                $arrRuleIn = explode(':', $getRuleIn);
                                $valueRuleIn = explode(',', $arrRuleIn[1]);

                                if(!in_array($value, $valueRuleIn)){
                                    $keyMessage = sprintf('%s.%s', $key, $arrRuleIn[0]);
                                    throw new \Exception(sprintf('ERROR:%s', $messages[$keyMessage]));
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }

    function getDataSpasialPoint () {
        global $self;

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $data = $self->getDataSpasial('point');

        $list = [];
        foreach($data as $x){
            $path = $url . DIRECTORY_SEPARATOR . $x['id'];
            $path_files = $path. DIRECTORY_SEPARATOR .'*';
            $files = array_filter(glob($path_files), 'is_file');

            if($files){
                $list[] = $x;
            }
        }

        return $list;
    }

    function getDataSpasial () {
        global $self;

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $data = $self->getDataSpasial();

        $list = [];
        foreach($data as $x){
            $path = $url . DIRECTORY_SEPARATOR . $x['id'];
            $path_files = $path. DIRECTORY_SEPARATOR .'*';
            $files = array_filter(glob($path_files), 'is_file');

            if($files){
                $list[] = $x;
            }
        }

        return $list;
    }

    function getDataStatistik () {
        global $self;

        $response=$self->getDataStatistik();
        return $response;
    }

    function saveSpasialKombinasi(){
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $ids = self::daftarIdSah($_POST['data']['id'] ?? []);
        $data = (array) ($_POST['data']['row'] ?? []);
        $data['id'] = (int) ($data['id'] ?? 0);
        if (!$ids || $data['id'] <= 0) {
            return ['class' => 'error', 'callback' => 'infoSnackbar', 'notification' => 'Data spasial tidak dikenali'];
        }

        $formula = [];
        foreach($ids as $x){
            $formula[] = '#'.$x;
        }

        $param = [
            'data_formula_id' => implode(",", $ids),
            'formula' => implode("+", $formula)
        ];
        
        $response = [];
        if(!$doc->error){
            $response = $self->saveFormula($data, $param);
        }

        return $doc->responseGet($response);
    }

    function saveSpasialLingkaran(){
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $id = (int) ($_POST['data']['id'] ?? 0);
        $statistikId = self::daftarIdSah($_POST['data']['statistikId'] ?? []);
        $data = (array) ($_POST['data']['row'] ?? []);
        $data['id'] = (int) ($data['id'] ?? 0);
        $radius = (float) ($_POST['data']['radius'] ?? 0);
        if ($id <= 0 || !$statistikId || $data['id'] <= 0) {
            return ['class' => 'error', 'callback' => 'infoSnackbar', 'notification' => 'Data spasial tidak dikenali'];
        }

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $formula = [];
        foreach($statistikId as $x){
            $formula[] = '#'.$x;
        }

        $param = [
            'data_formula_id' => sprintf('%s,%s', $id, implode(",", $statistikId)),
            'formula' => sprintf("#%s+%s+(%s)", $id, $radius, implode("+", $formula))
        ];
        $self->saveFormula($data, $param);

        $dataStatistik = $self->getDataByIds(implode(",", $statistikId));
        $arrNamaData = [];
        foreach($dataStatistik as $x){
            $arrNamaData[] = $x['nama'];
        }

        $namaStatistik = implode(",", $arrNamaData);

        $spasial = $self->getDaftarDataById($id);
        $path = $url . DIRECTORY_SEPARATOR . $spasial['id'];
        $pathSave = $url . DIRECTORY_SEPARATOR . $data['id'];

        if (!is_dir($pathSave)) {
            mkdir($pathSave);
        }

        $response = [];
        $isSave = false;
        $newXml = null;
        if (is_dir($path)) {
            $path_files = $path. DIRECTORY_SEPARATOR .'*';
            $files = array_filter(glob($path_files), 'is_file');

            if($files){
                foreach($files as $key => $value){
                    $arrXml = json_decode(json_encode(simplexml_load_file($value)), TRUE);

                    if($arrXml['Document']['Folder']['Placemark']){
                        $placemark = $arrXml['Document']['Folder']['Placemark'];

                        $newXml = [];
                        foreach($placemark as $key2 => $x){
                            $coordinates = $x['Point']['coordinates'];

                            $arr = explode(',', $coordinates);

                            $longitude = $arr[0];
                            $latitude = $arr[1];

                            $circle = $this->generateCircleCoordinates($latitude, $longitude, $radius);

                            $newXml[] = [
                                'description' => $namaStatistik,
                                'Polygon' => [
                                    'outerBoundaryIs' => [
                                        'LinearRing' => [
                                            'coordinates' => $circle
                                        ]
                                    ]
                                ]
                            ];
                        }

                        $isSave = true;
                    }else if($arrXml['Document']['Document']['Placemark']['Point']['coordinates']){
                        $coordinates = $arrXml['Document']['Document']['Placemark']['Point']['coordinates'];
                        $arr = explode(',', $coordinates);

                        $longitude = $arr[0];
                        $latitude = $arr[1];

                        $circle = $this->generateCircleCoordinates($latitude, $longitude, $radius);

                        $newXml = [
                            'description' => $namaStatistik,
                            'Polygon' => [
                                'outerBoundaryIs' => [
                                    'LinearRing' => [
                                        'coordinates' => $circle
                                    ]
                                ]
                            ]
                        ];

                        $isSave = true;
                    }
                    

                    $generateXml = [
                        'Document' => [
                            'Style' => [
                                'PolyStyle' => [
                                    'color' => '7f0000ff'
                                ]
                            ],
                            'Placemark' => $newXml
                        ]
                    ];

                    $dataKml = Array2XML::createXML('kml', $generateXml)->saveXML();

                    $pathFile = $pathSave . DIRECTORY_SEPARATOR . basename($value);
                    if(file_exists($pathFile)){
                        unlink($pathFile);
                    }

                    if (file_put_contents($pathFile, $dataKml) !== false && $isSave) {

                    } else {
                        $msg = [
                            'class'         => 'danger',
                            'callback'      => 'infoSnackbar',
                            'notification'  => sprintf('File %s gagal disimpan.', basename($value))
                        ];

                        array_push($response, $msg);
                    }   
                }

                $msg = [
                    'class'         => 'success',
                    'callback'      => 'infoSnackbar',
                    'notification'  => 'Generate Spasial Berhasil'
                ];

                array_push($response, $msg);
            }else{
                $msg = [
                    'class'         => 'warning',
                    'callback'      => 'infoSnackbar',
                    'notification'  => sprintf('Data Spasial %s tidak memiliki file.', $spasial['nama'])
                ];

                array_push($response, $msg);
            }
        }else{
            $msg = [
                'class'         => 'warning',
                'callback'      => 'infoSnackbar',
                'notification'  => sprintf('Data Spasial %s tidak memiliki file.', $spasial['nama'])
            ];

            array_push($response, $msg);
        }

        return $response;
    }

    function generateCircleCoordinates($centerX, $centerY, $radius) {
        $circlePoints = [];
        for ($i = 0; $i < 32; $i++) {
            $angle = pi() * 2 * ($i / 32);
            $circleLat = $centerX + ($radius / 111.32) * cos($angle); // Approximation
            $circleLon = $centerY + ($radius / (111.32 * cos(deg2rad($centerX)))) * sin($angle); // Approximation
            $circlePoints[] = $circleLon . ',' . $circleLat . ',0';
        }

        $circlePoints[] = $circlePoints[0];
        return implode(' ', $circlePoints);
    }

    function generateColorOpacityGradation($baseColor, $values) {
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $baseColor)) {
            throw new \Exception('Invalid hex color format for $baseColor.');
        }

        $result = [];
        foreach ($values as $value) {
            if (!is_numeric($value)) {
                throw new \Exception('All values in the array must be numeric.');
            }

            $opacityPercentage = (($value - min($values)) / (max($values) - min($values))) * 80 + 10;
            $opacityHex = dechex(round(($opacityPercentage / 100) * 255));
            $colorWithOpacity = $opacityHex . substr($baseColor, 1);

            $result[] = $colorWithOpacity;
        }

        return $result;
    }

    function searchFile(array $arr, string $patron): array
    {
        return array_filter($arr, function ($value) use ($patron) {
            return 1 === preg_match(sprintf('/^%s$/i', preg_replace('/(^%)|(%$)/', '.*', $patron)), $value);
        });
    }

    function saveSpasialTematikKelurahan(){
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $id = (int) ($_POST['data']['id'] ?? 0);
        $statistikId = self::daftarIdSah($_POST['data']['statistikId'] ?? []);
        $data = (array) ($_POST['data']['row'] ?? []);
        $data['id'] = (int) ($data['id'] ?? 0);
        if ($id <= 0 || !$statistikId || $data['id'] <= 0) {
            return ['class' => 'error', 'callback' => 'infoSnackbar', 'notification' => 'Data spasial tidak dikenali'];
        }

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $formula = [];
        foreach($statistikId as $x){
            $formula[] = '#'.$x;
        }

        $param = [
            'data_formula_id' => sprintf('%s,%s', $id, implode(",", $statistikId)),
            'formula' => sprintf("#%s+(%s)", $id, implode("+", $formula))
        ];
        
        $self->saveFormula($data, $param);

        $path = $url . DIRECTORY_SEPARATOR . $id;
        $pathSave = $url . DIRECTORY_SEPARATOR . $data['id'];

        if (!is_dir($pathSave)) {
            mkdir($pathSave);
        }

        $getFiles = $path. DIRECTORY_SEPARATOR .'*';
        $filesSpasial = array_filter(glob($getFiles), 'is_file');

        $newFile = [];
        foreach($filesSpasial as $key => $value){
            $arrFile = explode("/", $value);
            $file = end($arrFile);

            $newFile[$key] = $file;
        }

        $response = [];
        if($newFile){

            $getKecamatan = $self->getKecamatan();
            foreach($statistikId as $xStat){

                foreach($getKecamatan as $xKec){
                    $dataKel = $self->getNilaiKelurahan($xStat, $xKec['id']);

                    if(count($dataKel) > 0){
                        $nilaiKel = [];
                        foreach($dataKel as $i => $x){
                            if($x['nilai']){
                                $nilaiKel[$i] = $x['nilai'];
                            }
                        }

                        $arrOpacity = [];
                        if($nilaiKel){
                            $arrOpacity = $this->generateColorOpacityGradation('#ff0000', $nilaiKel);
                        }

                        foreach($dataKel as $key => $value){
                            $patternSearch = sprintf("%s_%s", $value['kec_id'], $value['kel_id']);
                            $like = "%".$patternSearch."%";
                            $getFileSearch = $this->searchFile($newFile, $like);

                            $filename = implode("", $getFileSearch);

                            if(count($arrOpacity) > 1){
                                $color = $arrOpacity[$key];
                            }else{
                                $color = 'e6ff0000';
                            }
            
                            $pathFile = $path . DIRECTORY_SEPARATOR . $filename;
                            if(is_file($pathFile)){
                                $arrXml = json_decode(json_encode(simplexml_load_file($pathFile)), TRUE);

                                $folder = $arrXml['Document']['Folder']['Placemark']['MultiGeometry']['Polygon'];
                                if($folder){
                                    $polygon = $folder;
                                }else{
                                    $polygon = $arrXml['Document']['Document']['Placemark']['Polygon'];
                                }
                                
                                $style = [
                                    'LineStyle' => [
                                        'color' => $color
                                    ],
                                    'PolyStyle' => [
                                        'color' => $color
                                    ]
                                ];
                                
                                $nama = ucwords(strtolower($value['wilayah']));
                                $level = ucwords($value['level_label']);
                                $total = $value['nilai'];
                                $description = sprintf("Nama: %s. Level: %s. Total: %s", $nama, $level, $total);

                                $newKml = [
                                    'Document' => [
                                        'Document' => [
                                            'Placemark' => [
                                                'description' => $description,
                                                'Style' => $style,
                                                'Polygon' => $polygon
                                            ]
                                        ]
                                    ]
                                ];
            
                                $dataKml = Array2XML::createXML('kml', $newKml)->saveXML();
                                $filenameSave = sprintf("%s_%s", $xStat, $filename);

                                $pathSaveFile = $pathSave . DIRECTORY_SEPARATOR . $filenameSave;
                                if(file_exists($pathSaveFile)){
                                    unlink($pathSaveFile);
                                }

                                if (file_put_contents($pathSaveFile, $dataKml)) {
                                    
                                } else {
                                    $msg = [
                                        'class'         => 'danger',
                                        'callback'      => 'infoSnackbar',
                                        'notification'  => sprintf('Generate Kelurahan %s gagal disimpan.', $filenameSave)
                                    ];
            
                                    array_push($response, $msg);
                                }
                            }
                        }
                    }
                }
            }

            $msg = [
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Generate Spasial Kelurahan Berhasil'
            ];

            array_push($response, $msg);
        }else{
            $msg = [
                'class'         => 'danger',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Spasial tidak memiliki File'
            ];

            array_push($response, $msg);
        }

        return $response;
    }

    function saveSpasialTematikKecamatan(){
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $id = (int) ($_POST['data']['id'] ?? 0);
        $statistikId = self::daftarIdSah($_POST['data']['statistikId'] ?? []);
        $data = (array) ($_POST['data']['row'] ?? []);
        $data['id'] = (int) ($data['id'] ?? 0);
        if ($id <= 0 || !$statistikId || $data['id'] <= 0) {
            return ['class' => 'error', 'callback' => 'infoSnackbar', 'notification' => 'Data spasial tidak dikenali'];
        }

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $path = $url . DIRECTORY_SEPARATOR . $id;
        $pathSave = $url . DIRECTORY_SEPARATOR . $data['id'];

        if (!is_dir($pathSave)) {
            mkdir($pathSave);
        }

        if (!is_dir($path)) {
            mkdir($path);
        }

        $getFiles = $path. DIRECTORY_SEPARATOR .'*';
        $filesSpasial = array_filter(glob($getFiles), 'is_file');
        // print_r($path);exit;
        $newFile = [];
        foreach($filesSpasial as $key => $value){
            $arrFile = explode("/", $value);
            $file = end($arrFile);

            $newFile[$key] = $file;
        }

        $response = [];
        if($newFile){

            foreach($statistikId as $xStat){

                $dataKec = $self->getNilaiKecamatan($xStat);
                if(count($dataKec) > 0){
                    $nilaiKec = [];
                    foreach($dataKec as $i => $x){
                        if($x['nilai']){
                            $nilaiKec[$i] = $x['nilai'];
                        }
                    }

                    $arrOpacity = [];
                    if($nilaiKec){
                        $arrOpacity = $this->generateColorOpacityGradation('#ff0000', $nilaiKec);
                    }
                    
                    $dataKmlKabupaten = [];
                    foreach($dataKec as $key => $value){
                        $patternSearch = sprintf("%s_%s", $value['kec_id'], 0);
                        $like = "%".$patternSearch."%";
                        $getFileSearch = $this->searchFile($newFile, $like);

                        $filename = implode("", $getFileSearch);

                        if(count($arrOpacity) > 1){
                            $color = $arrOpacity[$key];
                        }else{
                            $color = 'e6ff0000';
                        }
 
                        $pathFile = $path . DIRECTORY_SEPARATOR . $filename;
                        $isSave = false;
                        if(is_file($pathFile)){
                            $xml = simplexml_load_file($pathFile);
                            $xml->registerXPathNamespace('kml', 'http://www.opengis.net/kml/2.2');

                            $nodes = $xml->xpath('//kml:coordinates');

                            $style = [
                                'LineStyle' => [
                                    'color' => $color
                                ],
                                'PolyStyle' => [
                                    'color' => $color
                                ]
                            ];

                            $nama = ucwords(strtolower($value['wilayah']));
                            $level = ucwords($value['level_label']);
                            $total = $value['nilai'];
                            $description = sprintf("Nama: %s. Level: %s. Total: %s", $nama, $level, $total);

                            $placemarks = [];

                            foreach ($nodes as $node) {

                                $coordsText = trim((string) $node);
                                $rows = preg_split('/\s+/', $coordsText);

                                $coordinatesString = implode(' ', $rows);

                                $polygon = [
                                    'outerBoundaryIs' => [
                                        'LinearRing' => [
                                            'coordinates' => $coordinatesString
                                        ]
                                    ]
                                ];

                                $placemark = [
                                    'description' => $description,
                                    'Style' => $style,
                                    'Polygon' => $polygon
                                ];

                                $placemarks[] = $placemark;
                                $dataKmlKabupaten[] = $placemark;
                            }
                            // print_r($placemarks);exit;

                            if (!empty($placemarks)) {

                                $newKml = [
                                    'Document' => [
                                        'Document' => [
                                            'Placemark' => $placemarks
                                        ]
                                    ]
                                ];
                                // print_r($newKml);exit;
                                $dataKml = Array2XML::createXML('kml', $newKml)->saveXML();
                                $isSave = true;
                            }
                            
                            // $arrXml = json_decode(json_encode(simplexml_load_file($pathFile)), TRUE);
                            
                            // $polygon = $arrXml['Document']['Document']['Placemark']['Polygon'] ?? null;
                            // $arrPlacemark = $arrXml['Document']['Document']['Placemark'] ?? null;
                            // $folder = $arrXml['Document']['Folder']['Placemark']['MultiGeometry']['Polygon'] ?? null;

                            // $style = [
                            //     'LineStyle' => [
                            //         'color' => $color
                            //     ],
                            //     'PolyStyle' => [
                            //         'color' => $color
                            //     ]
                            // ];

                            // $nama = ucwords(strtolower($value['wilayah']));
                            // $level = ucwords($value['level_label']);
                            // $total = $value['nilai'];
                            // $description = sprintf("Nama: %s. Level: %s. Total: %s", $nama, $level, $total);

                            // if($polygon){
                            //     $placemark = [
                            //         'description' => $description,
                            //         'Style' => $style,
                            //         'Polygon' => $polygon
                            //     ];

                            //     $newKml = [
                            //         'Document' => [
                            //             'Document' => [
                            //                 'Placemark' => $placemark
                            //             ]
                            //         ]
                            //     ];
                                
                            //     array_push($dataKmlKabupaten, $placemark);

                            //     $dataKml = Array2XML::createXML('kml', $newKml)->saveXML();
                            //     $isSave = true;
                            // }else if($arrPlacemark){
                            //     $arr = [];
                            //     foreach($arrPlacemark as $i => $x){
                            //         $polygon = $x['Polygon'];
                            //         $placemark = [
                            //             'description' => $description,
                            //             'Style' => $style,
                            //             'Polygon' => $polygon
                            //         ];
                
                            //         $arr[] = $placemark;

                            //         array_push($dataKmlKabupaten, $placemark);
                            //     }

                            //     $kml = [
                            //         'Document' => [
                            //             'Document' => [
                            //                 'Placemark' => $arr
                            //             ]
                            //         ]
                            //     ];

                            //     if($placemark){
                            //         $dataKml = Array2XML::createXML('kml', $kml)->saveXML();
                            //         $isSave = true;
                            //     }
                            // }else if($folder){
                            //     $placemark = [
                            //         'description' => $description,
                            //         'Style' => $style,
                            //         'Polygon' => $folder
                            //     ];

                            //     $newKml = [
                            //         'Document' => [
                            //             'Document' => [
                            //                 'Placemark' => $placemark
                            //             ]
                            //         ]
                            //     ];

                            //     array_push($dataKmlKabupaten, $placemark);

                            //     $dataKml = Array2XML::createXML('kml', $newKml)->saveXML();
                            //     $isSave = true;
                            // }

                            if($isSave){
                                $filenameSave = sprintf("%s_%s", $xStat, $filename);
                                $pathSaveFile = $pathSave . DIRECTORY_SEPARATOR . $filenameSave;
                                if(file_exists($pathSaveFile)){
                                    unlink($pathSaveFile);
                                }
                                
                                file_put_contents($pathSaveFile, $dataKml);
                            }else{
                                $msg = [
                                    'class'         => 'danger',
                                    'callback'      => 'infoSnackbar',
                                    'notification'  => sprintf('Generate Kecamatan %s gagal disimpan.', $filenameSave)
                                ];
        
                                array_push($response, $msg);
                            }
                        }
                    }

                    if($dataKmlKabupaten){
                        $kmlKabupaten = [
                            'Document' => [
                                'Document' => [
                                    'Placemark' => $dataKmlKabupaten
                                ]
                            ]
                        ];

                        $dataKml = Array2XML::createXML('kml', $kmlKabupaten)->saveXML();

                        $filename = "0_0_kabupaten.kml";
                        $filenameSave = sprintf("%s_%s", $xStat, $filename);
                        $pathSaveFile = $pathSave . DIRECTORY_SEPARATOR . $filenameSave;

                        if(file_exists($pathSaveFile)){
                            unlink($pathSaveFile);
                        }

                        file_put_contents($pathSaveFile, $dataKml);
                    }
                }
            }

            $msg = [
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Generate Spasial Kecamatan Berhasil'
            ];

            array_push($response, $msg);
        }else{
            $msg = [
                'class'         => 'danger',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Spasial tidak memiliki File'
            ];

            array_push($response, $msg);
        }

        return $response;
    }

    function bulk(){
        global $self, $doc;

        $response = $self->bulk();

        return $doc->responseGet($response);
    }

    function getUrusanKategori () {
        global $self;

        $response=$self->getUrusanKategori();
        return $response;
    }
}