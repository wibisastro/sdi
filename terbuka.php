<?php namespace App\sdi;

use App\sdi\lib\Gerbang;
use App\sdi\lib\PenjagaData;
use App\sdi\model\index as ModelIndex;

class terbuka extends \Gov2lib\api {
    use \Gov2lib\Traits\FilterPanel; // pola M9: filterFields/filterApply/filterReset (json/terbuka_filter.json)
    use \App\sdi\lib\FilterReferensiOptions;

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=300;

        // if($self->ses->val['account_id']){
            $self->ses->authenticate('public');
        // }

        if ($self->ses->val['userRole'] != 'webmaster') {
            ModelIndex::autoFillTagging();
        }
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $doc->body("pageTitle",'Dataset Terbuka');
        $self->loadTable();
        $self->content();

    }

    function count ($vars) {
        global $self;

        $response=$self->getCounts();
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $self->ses->val['terbuka_scroll'] = $vars['scroll'];
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function detail ($vars): array
    {
        global $self, $doc;

        $id = (int) ($vars['id'] ?? 0);
        if (!PenjagaData::bolehLihat($id)) {
            return PenjagaData::tolak();
        }
        $data = $self->getDetail($id);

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

        // #11171: buka detail = dilihat; tampilkan ringkasan bila tabel statistik_akses sudah ada
        if (is_array($data) && ($data['sifat'] ?? '') === 'Terbuka') {
            $self->catatAkses($id, 'lihat');
            $st = $self->ringkasAkses($id);
            if ($st !== null) {
                $response['statistik_akses'] = "dilihat {$st['dilihat']} kali · diunduh {$st['diunduh']} kali" . ($st['sejak'] ? " (sejak {$st['sejak']})" : '');
            }
        }

        return $doc->responseGet($response);
    }

    function xlsAll ($vars)
    {
        global $self, $doc;
        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");

        $wilayahId = $self->setRememberId(-1);
        $wilayah = $self->getWilayahById($wilayahId);
        $scroll = $self->ses->val['terbuka_scroll'] ?? 1;

        $param = [
            'id' => $wilayahId,
            'scroll' => $scroll,
            'type' => 'all'
        ];

        $data = $self->browse($param);

        if (is_array($doc->error)) {
            var_dump($doc->response('danger'));exit;
        }

        if (count($data) > 0) {
            $labels = array_keys($data[0]);
        } else {
            $labels = [];
        }

        $row_index = 0;

        if($wilayah['level_label'] != 'kabupaten'){
            $filename = "Dataset_{$wilayah['level_label']}_{$wilayah['nama']}_Semua_{$date}.xlsx";
        }else{
            $filename = "Dataset_Kabupaten_Semua_{$date}.xlsx";
        }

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

        // section doc title        
        $xlsx->writeSheetRow('Sheet 1', $labels);
        $row_index++;
        
        foreach($data as $row) {
            $cols = array_values($row);
            $cols[1] = "{$cols[1]}";
            $xlsx->writeSheetRow('Sheet 1', $cols);
            $row_index++;
        }

        $xlsx->writeToStdOut();
        exit;
    }

    function xlsPerPage ($vars)
    {
        global $self, $doc;
        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");

        $wilayahId = $self->setRememberId(-1);
        $wilayah = $self->getWilayahById($wilayahId);
        $scroll = $self->ses->val['terbuka_scroll'] ?? 1;

        $param = [
            'id' => $wilayahId,
            'scroll' => $scroll
        ];

        $data = $self->browse($param);

        if (is_array($doc->error)) {
            var_dump($doc->response('danger'));exit;
        }

        if (count($data) > 0) {
            $labels = array_keys($data[0]);
        } else {
            $labels = [];
        }

        $row_index = 0;

        if($wilayah['level_label'] != 'kabupaten'){
            $filename = "Dataset_{$wilayah['level_label']}_{$wilayah['nama']}_Page_{$scroll}_{$date}.xlsx";
        }else{
            $filename = "Dataset_Kabupaten_Page_{$scroll}_{$date}.xlsx";
        }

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

        // section doc title        
        $xlsx->writeSheetRow('Sheet 1', $labels);
        $row_index++;
        
        foreach($data as $row) {
            $cols = array_values($row);
            $cols[1] = "{$cols[1]}";
            $xlsx->writeSheetRow('Sheet 1', $cols);
            $row_index++;
        }

        $xlsx->writeToStdOut();
        exit;
    }

    function csvAll ($vars) 
    {
        global $self;
        
        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");

        $wilayahId = $self->setRememberId(-1);
        $wilayah = $self->getWilayahById($wilayahId);
        $scroll = $self->ses->val['terbuka_scroll'];

        $param = [
            'id' => $wilayahId,
            'scroll' => $scroll,
            'type' => 'all'
        ];

        $data = $self->browse($param);

        if($wilayah['level_label'] != 'kabupaten'){
            $filename = "Dataset_{$wilayah['level_label']}_{$wilayah['nama']}_Semua_{$date}.csv";
        }else{
            $filename = "Dataset_Kabupaten_Semua_{$date}.csv";
        }
        
        header("Content-Type: text/csv");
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

        ob_start();

        $df = fopen("php://output", 'w');

        fputcsv($df, array_keys($data[0]));

        foreach ($data as $row) {
            $cols = array_values($row);
            fputcsv($df, $cols);
        }

        fclose($df);
        echo ob_get_clean();
        die();
    }

    function csvPerPage ($vars) 
    {
        global $self;

        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");
        
        $wilayahId = $self->setRememberId(-1);
        $wilayah = $self->getWilayahById($wilayahId);
        $scroll = $self->ses->val['terbuka_scroll'];

        $param = [
            'id' => $wilayahId,
            'scroll' => $scroll
        ];

        $data = $self->browse($param);

        if($wilayah['level_label'] != 'kabupaten'){
            $filename = "Dataset_{$wilayah['level_label']}_{$wilayah['nama']}_Page_{$scroll}_{$date}.csv";
        }else{
            $filename = "Dataset_Kabupaten_Page_{$scroll}_{$date}.csv";
        }
        
        header("Content-Type: text/csv");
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

        ob_start();

        $df = fopen("php://output", 'w');

        fputcsv($df, array_keys($data[0]));

        foreach ($data as $row) {
            $cols = array_values($row);
            fputcsv($df, $cols);
        }

        fclose($df);
        echo ob_get_clean();
        die();
    }

    // Semula getData(); di-rename karena bentrok (case-insensitive) dengan
    // Gov2lib\api::getdata() bawaan framework v5.1.x. Memanggil model getData()
    // (aman: model extends crudHandler, tanpa parent getdata). Tanpa pemanggil
    // frontend aktif (komponen <snapshot get-url="terbuka"> dikomentari di view).
    function dataAll(){
        global $self, $doc;

        if (!Gerbang::lolos('admin')) {
            return $doc->responseAuth();
        }
        $result = $self->getData();
        return $result;
    }

    function snapshotData(){
        global $self, $doc;

        // menulis dataset_snapshot: admin ke atas, dan hanya untuk data yang boleh ditulis
        if (!Gerbang::lolos('admin')) {
            return $doc->responseAuth();
        }
        $item = $_POST['data']['item'] ?? null;
        $id = is_array($item) ? (int) ($item['id'] ?? 0) : 0;
        if ($id <= 0 || !PenjagaData::bolehTulis($id)) {
            return PenjagaData::tolak();
        }
        $item['id'] = $id;

        $result = $self->snapshotData($item);
        return $result;
    }
}