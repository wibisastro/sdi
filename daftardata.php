<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;
use App\sdi\lib\Array2XML;
use App\sdi\lib\HistoryMetadataEndpoints;

class daftardata extends \Gov2lib\api {
    use HistoryMetadataEndpoints; // cmd getHistory / pulihkanHistory (vue/history-metadata.vue)

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=300;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/daftardata.json");
        
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
        $this->pathUrlProd = '/var/www/sdi/doksdi';
        $this->prod = $_SERVER['SERVER_NAME'] == 'sdi.kukarkab.go.id';
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        // if($self->ses->val['account_id']){
            $self->ses->authenticate('admin');
        // }
        
        $this->resetSearch();

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Daftar Data');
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

    function resetSearch() {
        global $self,$doc;

        // clear live search in page load
        unset($_SESSION['search_keyword']);
        unset($_SESSION["search_referensi"]);
        unset($_SESSION["search_type"]);
        unset($_SESSION["search_jenis"]);
        unset($_SESSION["is_search"]);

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
        $_SESSION["is_search"] = 1;

        return $doc->response('success', 'infoSnackbar');
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $self->ses->val['daftar_data_scroll'] = $vars['scroll'];
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function add () {
        global $self, $scriptID;

        $account_id = $self->ses->val['account_id'];

        $data = array(
            'nama' => $_POST['nama'],
            'created_by' => $account_id,
            'created_at' => new \DateTime(),
            'periode_tahun' => $self->opt->getActiveYear()
        );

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

        return $response;
    }

    function update () {
        global $self, $scriptID;

        $account_id = $self->ses->val['account_id'];

        $data = array(
            'id' => $_POST['id'],
            'nama' => $_POST['nama'],
            'modify_by' => $account_id,
            'modify_at' => new \DateTime(),
            'periode_tahun' => $self->opt->getActiveYear()
        );

        $sebelum = $self->snapshotDaftarData((int) $_POST['id']);
        $response=$self->postUpdate($data);
        // postUpdate sukses -> class is-info (crudHandler); catat perubahan nama ke history_metadata
        if (($response['class'] ?? '') === 'is-info') {
            $self->catatHistoryMetadata((int) $_POST['id'], 'ubah', $sebelum, $self->snapshotDaftarData((int) $_POST['id']));
        }
        return $response;
    }

    function del () {
        global $self, $doc;

        $id = $_POST['id'];
        
        $response = $self->saveHistory($id);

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

    function save () 
    {
        global $self, $doc;

        $vars = $_POST['data'];

        $data = $vars['data'];
        $type = $vars['type'];

        $response = [];
        if(!$doc->error){
            $response = $self->save($data, $type);
        }

        return $doc->responseGet($response);
    }

    function getListEditWebgrid ()
    {
        global $self, $doc;

        // model browse($vars) mengharap array ['scroll', 'type']; skalar -> TypeError PHP 8 di $vars['type'] (#10801)
        $scroll = (int) ($self->ses->val['daftar_data_scroll'] ?? 1);
        $browse = $self->browse(['scroll' => $scroll ?: 1]);

        $listData = [];
        foreach($browse as $key => $value){
            $listData[$key] = [
                $value['id'],
                $value['nama']
            ];
        }

        $response = [
            'list' => $listData
        ];

        return $doc->responseGet($response);
    }

    function xlsAll ($vars)
    {
        global $self, $doc;
        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");

        $scroll = $self->ses->val['daftar_data_scroll'];

        $param = [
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
        $filename = "Daftar_Data_Semua_{$date}.xlsx";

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

        $scroll = $self->ses->val['daftar_data_scroll'];

        $param = [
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
        $filename = "Daftar_Data_Page_{$scroll}_{$date}.xlsx";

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
        $scroll = $self->ses->val['daftar_data_scroll'];

        $param = [
            'scroll' => $scroll,
            'type' => 'all'
        ];

        $data = $self->browse($param);

        $filename = "Daftar_Data_Semua_{$date}.csv";
        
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
        $scroll = $self->ses->val['daftar_data_scroll'];

        $param = [
            'scroll' => $scroll
        ];

        $data = $self->browse($param);

        $filename = "Daftar_Data_Page_{$scroll}_{$date}.csv";
        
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
}