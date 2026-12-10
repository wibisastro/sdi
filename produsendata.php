<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class produsendata extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
        $this->pathUrlProd = '/var/www/sdi/doksdi';
        $this->prod = $_SERVER['SERVER_NAME'] == 'sdi.kukarkab.go.id';
        
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc,$scriptID;
        
        $dsn = (string)$self->dsn;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        
        $self->ses->authenticate('member');

        $this->accessPage();
        
        $activeYear = $self->opt->getActiveYear();
        $title = sprintf('Input Data Realisasi Tahun %s', $activeYear);

        $doc->body("pageTitle", $title);
        $self->loadTable();
        $self->content();
    }

    function accessPage(){
        global $self;

        $role = $self->ses->val['userRole'];
        $taggingOpd = $self->ses->val['data_tagging_opd'];

        if($role == 'member'){
            if(!$taggingOpd){
                throw new \Exception("AccessDenied:Akses Halaman ditolak.");
            }
        }
    }

    function count ($vars) {
        global $self;
        $response=$self->getCounts();
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $self->ses->val['produsendata_scroll'] = $vars['scroll'];
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function save () 
    {
        global $self, $doc;

        $vars = $_POST['data'];

        $data = $vars['data'];
        $wilayahId = $vars['id'];

        $wilayah = $self->getWilayah($wilayahId);
        $level = $wilayah['level_label'] ?? '';
        // level kecamatan: hanya operator kecamatan di kecamatan penugasannya, untuk data tingkat kecamatan (#11183)
        $kecId = ModelIndex::wilayahKunci();
        $simpanKec = ($level == 'kecamatan' && $kecId && (int) $wilayah['id'] === $kecId);
        if($level == 'kelurahan' || $simpanKec){
            $this->validate($data);

            $response = [];
            if(!$doc->error){
                $response = $self->save($data, $wilayahId);
            }           
        }else{
            $response['class'] = 'danger';
            $response['callback'] = 'infoSnackbar';
            $response['notification'] = $level == 'kecamatan'
                ? "Nilai kecamatan hanya diisi operator kecamatan untuk data tingkat kecamatan; data lain diisi per desa/kelurahan"
                : "Invalid Wilayah Kelurahan, silahkan lakukan refresh halaman";
        }

        return $doc->responseGet($response);
    }

    function validate($list)
    {
        global $self;

        try{
            foreach ($list AS $index => $row) {
                $nilai = trim($row[2]);

                $fields = [];
                $rules = [];
                $messages = [];
                if($nilai){
                    $fields = [
                        'nilai' => $nilai
                    ];

                    $rules = [
                        'nilai' => 'numeric'
                    ];

                    $messages = [
                        'nilai.numeric' => sprintf('Angka baris ke=%s Numerik', $index + 1)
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
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }

    function getDaftarData ()
    {
        global $self, $doc;

        $data = $self->getDaftarData();

        $list = [];
        foreach($data as $key => $value){
            $list[$key] = $value['nama'];
        }

        return $doc->responseGet($list);
    }

    // Semula getData(); di-rename karena bentrok (case-insensitive) dengan
    // Gov2lib\api::getdata() yang ditambah upgrade framework v5.1.x (#10631/#10632).
    // Pemanggil frontend (webgrid-produsen-data.vue) diperbarui ke /webgridData/.
    function webgridData ($vars)
    {
        global $self, $doc;

        $wilayahId = $vars['id'];

        $param = [
            'scroll' => $self->ses->val['produsendata_scroll'],
            'id' => $vars['id'],
            'jenis' => 'webgrid'
        ];

        $data = $self->browse($param);

        $list = [];
        foreach($data as $key => $value){
            $list[$key] = [
                $value['id'],
                $value['nama'],
                $value['nilai'],
                $value['formula'],
                $value['type'],
                $value['cara_hitung']
            ];
        }

        return $doc->responseGet($list);
    }

    function uploadHandler ($vars)
    {
        global $self, $doc, $scriptID;

        $id = $_POST['id'];
        $wilayahId = $_POST['wilayah_id'];
        $wilayah = $self->getWilayah($wilayahId);

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        foreach(array_keys($_FILES) as $key) {
            $name = strtolower($_FILES[$key]['name']);
            $string = preg_replace('/[_\s]+/', '-', $name);
            $replaceName = preg_replace('/^(\d+-)+/', '', $string);

            $newName = null;
            if($wilayah['level_label'] == 'kelurahan'){
                $newName = sprintf("%s_%s_%s", $wilayah['parent_id'], $wilayah['id'], $replaceName);
            }else if($wilayah['level_label'] == 'kecamatan'){
                $newName = sprintf("%s_%s_%s", $wilayah['id'], 0, $replaceName);
            }else{
                $newName = sprintf("%s_%s_%s", 0, 0, $replaceName);
            }

            $_FILES[$key]['name'] = $newName;
        }

        $tmpDir = sys_get_temp_dir();
        foreach(array_keys($_FILES) as $key) {
            $toDir = $tmpDir . DIRECTORY_SEPARATOR . basename($_FILES[$key]['tmp_name']);
            move_uploaded_file($_FILES[$key]['tmp_name'], $toDir);
            $_FILES[$key]['path'] = $toDir;
        }

        $upload_dir = $url . DIRECTORY_SEPARATOR . $id;

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir);
        }

        foreach($_FILES as $file) {
            $filename = $upload_dir . DIRECTORY_SEPARATOR . $file['name'];

            if (file_exists($file['path'])) {
                $moved = rename($file['path'], $filename);
            }
        }

        return $_FILES;
    }

    function downloadFile ()
    {
        global $self, $pageID;

        $dsn    = (string)$self->dsn;

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $id = $_POST['data']['id'];
        $filename = $_POST['data']['filename'];

        $root_dir = $url . DIRECTORY_SEPARATOR . $id;

        if (is_dir($root_dir)) {
            $path = $root_dir . DIRECTORY_SEPARATOR . $filename;

            if (is_file($path)) {
                $this->download_process($path);
            } else {
                header("HTTP/1.1 404 File not Found");
                throw new \Exception("FileNotFoundException: File {$path} not found.");
            }
        } else {
            header('HTTP/1.1 404 Directory not Found');
            throw new \Exception("DirectoryNotFoundException: OC Storage directory not found.");
        }
    }

    private function download_process ($filename)
    {
        $file = basename($filename);
        $mime_type = mime_content_type($filename);

        header("Content-Type: {$mime_type}");
        header("Content-Disposition: attachment; filename={$file}");

        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');

        header("Content-Transfer-Encoding: binary");

        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified

        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0

        header("Content-Description: File Transfer");

        readfile($filename);

        exit;
    }

    function getFiles () {
        global $pageID, $uri, $self;

        $params = $_POST['data'];
        $id = $params['id'];

        $wilayahId = $params['wilayah_id'];
        $wilayah = $self->getWilayah($wilayahId);

        $data = $self->getListFile($id, $wilayah);

        $response['data'] = $data;
        return $response;
    }

    function getFilesTematik($id, $wilayah){
        global $self;

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $path = $url . DIRECTORY_SEPARATOR . $id;
        $daftarData = $self->getDaftarDataById($id);

        $response =[];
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
            $getFileSearch = $self->searchFile($newFile, $like);

            $listTwo = [];
            $listThree = [];
            foreach($getFileSearch as $x){
                $c = explode("_", $x);
                if(count($c) == 4){
                    $listThree[] = $x;
                }else{
                    $listTwo[] = $x;
                }
            }

            $listData = [];
            foreach($listTwo as $file) {
                $arr = explode("_", $file);
                $listData[] = [
                    'label' => end($arr),
                    'filename' => $file
                ];
            }

            $data[] = [
                'id' => $id,
                'label' => sprintf("(%s) %s", $daftarData['id'], $daftarData['nama']),
                'detail' => $listData
            ];

            preg_match_all('/#(\w+)/', $daftarData['formula'], $matches);
            $arrFormulaId = $matches[1];
            array_shift($arrFormulaId);

            $dataTematik = [];
            foreach($arrFormulaId as $i){
                $getDataTematik = $self->getDaftarDataById($i);
                $searchFile = preg_grep("/^{$i}_/", $listThree);

                $listFile = [];
                foreach($searchFile as $file) {
                    $arr = explode("_", $file);
                    $listFile[] = [
                        'label' => end($arr),
                        'filename' => $file
                    ];
                }

                $dataTematik[] = [
                    'id' => $daftarData['id'],
                    'key' => $getDataTematik['id'],
                    'label' => sprintf("(%s) %s", $getDataTematik['id'], $getDataTematik['nama']),
                    'detail' => $listFile
                ];
            }

            $response = array_merge($data, $dataTematik);
        }

        return $response;
    }

    function getListMap () {
        global $pageID, $uri, $self;

        $params = $_POST['data'];
        $id = $params['id'];
        $wilayahId = $params['wilayah_id'];
        $wilayah = $self->getWilayah($wilayahId);

        $daftarData = $self->getDaftarDataById($id);

        $result = [];
        try {
            if($daftarData['jenis'] == 'Spasial' && $daftarData['jenis_spasial'] == 'tematik'){
                $data = $this->getFilesTematik($id, $wilayah);
            }else{
                $listParent = $self->getListFile($id, $wilayah);

                $data = [];
                if($listParent){
                    $data[] = [
                        'id' => $id,
                        'key' => $id,
                        'label' => sprintf("(%s) %s", $daftarData['id'], $daftarData['nama']),
                        'detail' => $listParent
                    ];
                }
            }

            $listMapKombinasi = [];
            if($daftarData['jenis'] == 'Spasial' && $daftarData['jenis_spasial'] == 'kombinasi'){
                preg_match_all('/#(\w+)/', $daftarData['formula'], $matches);

                $ids = $matches[1];
                if($ids){
                    foreach($ids as $i => $x){
                        $dataFormula = $self->getDaftarDataById($x);
                        $getListFile = $self->getListFile($dataFormula['id'], $wilayah);

                        $listMapKombinasi[] = [
                            'id' => $dataFormula['id'],
                            'key' => $dataFormula['id'],
                            'label' => sprintf("(#%s) %s", $dataFormula['id'], $dataFormula['nama']),
                            'detail' => $getListFile
                        ];
                    }
                }
            }

            $result = array_merge($data, $listMapKombinasi);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }

        $response['data'] = $result;
        return $response;
    }

    function uploaded_del ()
    {
        global $self, $doc;

        $dsn    = (string)$self->dsn;
        $id = $_POST['data']['id'];
        $filename = $_POST['data']['filename'];

        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $root_dir = $url . DIRECTORY_SEPARATOR . $id;

        $file = $root_dir . DIRECTORY_SEPARATOR . $filename;

        $response = $doc->response('success', 'infoSnackbar');

        if (file_exists($file)) {
            unlink($file);
            $response['notification'] = "Berhasil menghapus file {$filename}";
        }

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

    function xls(){
        global $self, $doc;

        $activeYear = $self->opt->getActiveYear();

        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");
    
        $filename = "Dataset_{$date}.xlsx";

        header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
        header('Content-disposition: attachment; filename="'.\Gov2lib\XLSXWriter::sanitize_filename($filename).'"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');

        header('Content-Transfer-Encoding: binary');

        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0

        $xlsx = new \App\sdi\lib\XLSXWriter();

        $list = $self->getDaftarDataAll();
        $listKabupaten = $self->getDatasetKabupaten();
        $listKecamatan = $self->getDatasetKecamatan();

        foreach($list as $value){
            $id = $value['id'];

            $referensi = $self->getReferensiByIds($value['referensi_id']);

            $datasetKab = $listKabupaten[$id] ?? [];
            
            $xlsx->writeSheetRow($id, ['ID', $id]);
            $xlsx->writeSheetRow($id, ['NO INDIKATOR', $value['kodeindikator']]);
            $xlsx->writeSheetRow($id, ['NAMA', $value['nama']]);
            $xlsx->writeSheetRow($id, ['REFERENSI', $referensi]);
            $xlsx->writeSheetRow($id, ['DEFINISI', $value['definisi']]);
            $xlsx->writeSheetRow($id, ['SATUAN', $value['satuan']]);
            $xlsx->writeSheetRow($id, ['TAHUN', $activeYear]);
            $xlsx->writeSheetRow($id, []);
            $xlsx->writeSheetRow($id, ['KECAMATAN', 'KELURAHAN', 'NILAI']);
            $xlsx->writeSheetRow($id, []);
            $xlsx->writeSheetRow($id, ['TOTAL', null, $datasetKab[0]['nilai'] ?? null]);

            $kecamatan = $listKecamatan[$id] ?? [];
            foreach($kecamatan as $xKec){
                $xlsx->writeSheetRow($id, [$xKec['nama'], null, $xKec['nilai']]);
    
                $kelurahan = $self->getDatasetKelurahan($xKec['wilayah_id'], $id);
                foreach($kelurahan as $xKel){
                    $xlsx->writeSheetRow($id, [null, $xKel['nama'], $xKel['nilai']]);
                }
            }
        }

        $xlsx->writeToStdOut();
        exit;
    }



    // function xlsAll ($vars)
    // {
    //     global $self, $doc;
    //     date_default_timezone_set('Asia/Jakarta');
    //     $date = date("Y-m-d H:i:s");

    //     $wilayahId = $self->setRememberId(-1);
    //     $wilayah = $self->getWilayah($wilayahId);
    //     $scroll = $self->ses->val['produsendata_scroll'];

    //     $param = [
    //         'id' => $wilayahId,
    //         'scroll' => $scroll,
    //         'type' => 'all',
    //         'jenis' => 'download'
    //     ];

    //     $data = $self->browse($param);

    //     if (is_array($doc->error)) {
    //         var_dump($doc->response('danger'));exit;
    //     }

    //     if (count($data) > 0) {
    //         $labels = array_keys($data[0]);
    //     } else {
    //         $labels = [];
    //     }

    //     $row_index = 0;

    //     if($wilayah['level_label'] != 'kabupaten'){
    //         $filename = "Produsen_Data_{$wilayah['level_label']}_{$wilayah['nama']}_Semua_{$date}.xlsx";
    //     }else{
    //         $filename = "Produsen_Data_Kabupaten_Semua_{$date}.xlsx";
    //     }

    //     header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    //     header('Content-disposition: attachment; filename="'.\Gov2lib\XLSXWriter::sanitize_filename($filename).'"');
    //     header('Cache-Control: max-age=0');
    //     // If you're serving to IE 9, then the following may be needed
    //     header('Cache-Control: max-age=1');

    //     header('Content-Transfer-Encoding: binary');

    //     // If you're serving to IE over SSL, then the following may be needed
    //     header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
    //     header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
    //     header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
    //     header('Pragma: public'); // HTTP/1.0

    //     $xlsx = new \Gov2lib\XLSXWriter();

    //     // section doc title        
    //     $xlsx->writeSheetRow('Sheet 1', $labels);
    //     $row_index++;
        
    //     foreach($data as $row) {
    //         $cols = array_values($row);
    //         $cols[1] = "{$cols[1]}";
    //         $xlsx->writeSheetRow('Sheet 1', $cols);
    //         $row_index++;
    //     }

    //     $xlsx->writeToStdOut();
    //     exit;
    // }

    // function xlsPerPage ($vars)
    // {
    //     global $self, $doc;
    //     date_default_timezone_set('Asia/Jakarta');
    //     $date = date("Y-m-d H:i:s");

    //     $wilayahId = $self->setRememberId(-1);
    //     $wilayah = $self->getWilayah($wilayahId);
    //     $scroll = $self->ses->val['produsendata_scroll'];

    //     $param = [
    //         'id' => $wilayahId,
    //         'scroll' => $scroll,
    //         'jenis' => 'download'
    //     ];

    //     $data = $self->browse($param);

    //     if (is_array($doc->error)) {
    //         var_dump($doc->response('danger'));exit;
    //     }

    //     if (count($data) > 0) {
    //         $labels = array_keys($data[0]);
    //     } else {
    //         $labels = [];
    //     }

    //     $row_index = 0;

    //     if($wilayah['level_label'] != 'kabupaten'){
    //         $filename = "Produsen_Data_{$wilayah['level_label']}_{$wilayah['nama']}_Page_{$scroll}_{$date}.xlsx";
    //     }else{
    //         $filename = "Produsen_Data_Kabupaten_Page_{$scroll}_{$date}.xlsx";
    //     }

    //     header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    //     header('Content-disposition: attachment; filename="'.\Gov2lib\XLSXWriter::sanitize_filename($filename).'"');
    //     header('Cache-Control: max-age=0');
    //     // If you're serving to IE 9, then the following may be needed
    //     header('Cache-Control: max-age=1');

    //     header('Content-Transfer-Encoding: binary');

    //     // If you're serving to IE over SSL, then the following may be needed
    //     header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
    //     header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
    //     header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
    //     header('Pragma: public'); // HTTP/1.0

    //     $xlsx = new \Gov2lib\XLSXWriter();

    //     // section doc title        
    //     $xlsx->writeSheetRow('Sheet 1', $labels);
    //     $row_index++;
        
    //     foreach($data as $row) {
    //         $cols = array_values($row);
    //         $cols[1] = "{$cols[1]}";
    //         $xlsx->writeSheetRow('Sheet 1', $cols);
    //         $row_index++;
    //     }

    //     $xlsx->writeToStdOut();
    //     exit;
    // }

    // function csvAll ($vars) 
    // {
    //     global $self;
        
    //     date_default_timezone_set('Asia/Jakarta');
    //     $date = date("Y-m-d H:i:s");

    //     $wilayahId = $self->setRememberId(-1);
    //     $wilayah = $self->getWilayah($wilayahId);
    //     $scroll = $self->ses->val['produsendata_scroll'];

    //     $param = [
    //         'id' => $wilayahId,
    //         'scroll' => $scroll,
    //         'type' => 'all',
    //         'jenis' => 'download'
    //     ];

    //     $data = $self->browse($param);

    //     if($wilayah['level_label'] != 'kabupaten'){
    //         $filename = "Produsen_Data_{$wilayah['level_label']}_{$wilayah['nama']}_Semua_{$date}.csv";
    //     }else{
    //         $filename = "Produsen_Data_Kabupaten_Semua_{$date}.csv";
    //     }
        
    //     header("Content-Type: text/csv");
    //     header('Content-disposition: attachment; filename="'.\Gov2lib\XLSXWriter::sanitize_filename($filename).'"');
    //     header('Cache-Control: max-age=0');
    //     // If you're serving to IE 9, then the following may be needed
    //     header('Cache-Control: max-age=1');

    //     header('Content-Transfer-Encoding: binary');

    //     // If you're serving to IE over SSL, then the following may be needed
    //     header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
    //     header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
    //     header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
    //     header('Pragma: public'); // HTTP/1.0

    //     ob_start();

    //     $df = fopen("php://output", 'w');

    //     fputcsv($df, array_keys($data[0]));

    //     foreach ($data as $row) {
    //         $cols = array_values($row);
    //         fputcsv($df, $cols);
    //     }

    //     fclose($df);
    //     echo ob_get_clean();
    //     die();
    // }

    // function csvPerPage ($vars) 
    // {
    //     global $self;
        
    //     date_default_timezone_set('Asia/Jakarta');
    //     $date = date("Y-m-d H:i:s");

    //     $wilayahId = $self->setRememberId(-1);
    //     $wilayah = $self->getWilayah($wilayahId);
    //     $scroll = $self->ses->val['produsendata_scroll'];

    //     $param = [
    //         'id' => $wilayahId,
    //         'scroll' => $scroll,
    //         'jenis' => 'download'
    //     ];

    //     $data = $self->browse($param);

    //     if($wilayah['level_label'] != 'kabupaten'){
    //         $filename = "Produsen_Data_{$wilayah['level_label']}_{$wilayah['nama']}_Page_{$scroll}_{$date}.csv";
    //     }else{
    //         $filename = "Produsen_Data_Kabupaten_Page_{$scroll}_{$date}.csv";
    //     }
        
    //     header("Content-Type: text/csv");
    //     header('Content-disposition: attachment; filename="'.\Gov2lib\XLSXWriter::sanitize_filename($filename).'"');
    //     header('Cache-Control: max-age=0');
    //     // If you're serving to IE 9, then the following may be needed
    //     header('Cache-Control: max-age=1');

    //     header('Content-Transfer-Encoding: binary');

    //     // If you're serving to IE over SSL, then the following may be needed
    //     header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
    //     header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
    //     header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
    //     header('Pragma: public'); // HTTP/1.0

    //     ob_start();

    //     $df = fopen("php://output", 'w');

    //     fputcsv($df, array_keys($data[0]));

    //     foreach ($data as $row) {
    //         $cols = array_values($row);
    //         fputcsv($df, $cols);
    //     }

    //     fclose($df);
    //     echo ob_get_clean();
    //     die();
    // }

    function getKecamatan ()
    {
        global $self, $doc;

        $data = $self->getKecamatan();

        return $doc->responseGet($data);
    }

    function getKelurahan ()
    {
        global $self, $doc;

        $data = $self->getKelurahan();

        return $doc->responseGet($data);
    }

    // function hitungRekapKelurahan($vars){
    //     global $self, $doc;

    //     $wilayahId = $vars['id'];

    //     $result = $self->hitungRekapKelurahan($wilayahId);
    //     return $result;
    // }

    function hitungRekapKecamatan($vars){
        global $self, $doc;

        $wilayahId = $vars['id'];

        $result = $self->hitungRekapKecamatan($wilayahId);
        return $result;
    }

    function hitungRekapKabupaten(){
        global $self, $doc;

        $result = $self->hitungRekapKabupaten();
        return $result;
    }

    function getDaftarDataAll () {
        global $self;

        $response=$self->getDaftarDataAll();
        return $response;
    }

    function hitungRekapDataKabupaten($vars){
        global $self, $doc;

        $result = $self->hitungRekapDataKabupaten($vars['id']);
        return $result;
    }

    function hitungRekapDataKecamatan($vars){
        global $self, $doc;

        $result = $self->hitungRekapDataKecamatan($vars['id']);
        return $result;
    }

    function getDaftarDataFormula () {
        global $self;

        $response=$self->getDaftarDataFormula();
        return $response;
    }

    function hitungUlangFormula(){
        global $self, $doc;

        $list = $_POST['data']['list'];
        $wilayahId = $_POST['data']['wilayah_id'];

        $result = $self->hitungUlangFormula($list, $wilayahId);
        return $result;
    }

    function getHistory(){
        global $self, $doc;

        $data = $_POST['data'];

        $result = $self->getHistory($data['id'], $data['wilayah_id'], $data['wilayah_level']);
        return $result;
    }

    function bulk($vars){
        global $self, $doc;
        
        $opdId = $vars['scroll'];
        $tahun = $vars['id'];

        $response = $self->bulk($opdId, $tahun);

        return $doc->responseGet($response);
    }
}