<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class terbuka extends \Gov2lib\api {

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

        $this->resetSearch();
    }

    function resetSearch() {
        global $self,$doc;

        // clear live search in page load
        unset($_SESSION['search_keyword']);
        unset($_SESSION["search_referensi"]);
        unset($_SESSION["search_type"]);
        unset($_SESSION["search_jenis"]);

        return $doc->response('success', 'infoSnackbar');
    }

    function search ()
    {
        global $self, $doc;

        $data = $_POST['data'];

        $_SESSION['search_keyword'] = $data['keyword'];
        $_SESSION["search_referensi"] = $data['search_referensi'];
        $_SESSION["search_type"] = $data['search_type'];
        $_SESSION["search_jenis"] = $data['search_jenis'];

        return $doc->response('success', 'infoSnackbar');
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

        return $doc->responseGet($response);
    }

    function xlsAll ($vars)
    {
        global $self, $doc;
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

        $xlsx = new \Gov2lib\XLSXWriter();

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
        $scroll = $self->ses->val['terbuka_scroll'];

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

        $xlsx = new \Gov2lib\XLSXWriter();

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

        $result = $self->getData();
        return $result;
    }

    function snapshotData(){
        global $self, $doc;

        $data = $_POST['data'];
        $item = $data['item'];

        $result = $self->snapshotData($item);
        return $result;
    }
}