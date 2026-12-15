<?php namespace App\sdi;

use App\sdi\lib\Gerbang;
use App\sdi\model\index as ModelIndex;

class tertutup extends \Gov2lib\api {
    use \Gov2lib\Traits\FilterPanel; // pola M9: filterFields/filterApply/filterReset (json/tertutup_filter.json)
    use \App\sdi\lib\FilterReferensiOptions;

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=300;

        $self->ses->authenticate('member');

        if ($self->ses->val['userRole'] != 'webmaster') {
            ModelIndex::autoFillTagging();
        }

        // syarat halaman berlaku untuk SEMUA cmd (table, detail, xls*, csv*), bukan hanya index()
        global $doc;
        if (empty($doc->error) && (empty($self->ses->val['data_tagging_opd']) || ($self->ses->val['userRole'] ?? '') !== 'member')) {
            $doc->error('AccessDenied', 'Halaman ini bisa akses oleh Member OPD.');
        }
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $role = $self->ses->val['userRole'];
        
        if(empty($self->ses->val['data_tagging_opd']) || $role !== 'member'){
            throw new \Exception("AccessDenied:Halaman ini bisa akses oleh Member OPD.");
        }

        $doc->body("pageTitle",'Dataset Tertutup');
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

        $self->ses->val['tertutup_scroll'] = $vars['scroll'];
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

        if (!\App\sdi\lib\PenjagaData::bolehLihat($vars['id'] ?? 0)) {
            return \App\sdi\lib\PenjagaData::tolak();
        }
        $data = $self->getDetail((int) $vars['id']);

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
        $scroll = $self->ses->val['tertutup_scroll'] ?? 1;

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
        $scroll = $self->ses->val['tertutup_scroll'] ?? 1;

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
        $scroll = $self->ses->val['tertutup_scroll'];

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
        $scroll = $self->ses->val['tertutup_scroll'];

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

    function snapshotKelurahan(){
        global $self, $doc;

        // pemeliharaan massal dataset_snapshot: webmaster
        if (!Gerbang::lolos('webmaster')) {
            return $doc->responseAuth();
        }
        $result = $self->snapshotDataset('kelurahan');
        return $result;
    }

    function snapshotKecamatan(){
        global $self, $doc;

        // pemeliharaan massal dataset_snapshot: webmaster
        if (!Gerbang::lolos('webmaster')) {
            return $doc->responseAuth();
        }
        $result = $self->snapshotDataset('kecamatan');
        return $result;
    }

    function snapshotKabupaten(){
        global $self, $doc;

        // pemeliharaan massal dataset_snapshot: webmaster
        if (!Gerbang::lolos('webmaster')) {
            return $doc->responseAuth();
        }
        $result = $self->snapshotDataset('kabupaten');
        return $result;
    }
}