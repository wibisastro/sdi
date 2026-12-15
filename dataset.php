<?php namespace App\sdi;

use App\sdi\lib\PenjagaData;

class dataset extends \Gov2lib\api {
    use \Gov2lib\Traits\FilterPanel; // pola M9: filterFields/filterApply/filterReset (json/dataset_filter.json)
    use \App\sdi\lib\FilterReferensiOptions;

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Dataset');
        $self->content();
        $self->loadTable();

    }

    function count ($vars) {
        global $self;
        $response=$self->getCounts();
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $data = $self->browse($vars['scroll']);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function getDetail ($vars): array
    {
        global $self, $doc;

        if (!PenjagaData::bolehLihat($vars['id'] ?? 0)) {
            return PenjagaData::tolak();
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

    function detail ($vars): array
    {
        global $self, $doc;

        $id = (int) ($vars['id'] ?? 0);
        if (!PenjagaData::bolehLihat($id)) {
            return PenjagaData::tolak();
        }

        $getColumnTahun = $self->getOptionsTahun();

        $columnTahun = [];
        foreach($getColumnTahun as $key => $value){
            array_push($columnTahun, $value['nama']);
        }

        $listKecamatan = $self->getListKecamatan();
        $dataset = $self->fetchDataset([$id], 'kecamatan');
    
        $list = [];
        foreach($listKecamatan as $value){
            $wilayahId = $value['id'];
            $wilayahLevel = $value['level_label'];
            
            $arrNilai = [];
            foreach($getColumnTahun as $i => $x){
                $tahun = $x['nama'];

                $searchDataset = array_filter($dataset[$id] ?? [], function($x) use ($wilayahId, $wilayahLevel, $tahun) {
                    return $x['kec_id'] == $wilayahId && $x['level_label'] == $wilayahLevel && $x['periode_tahun'] == $tahun;
                });

                $nilai = null;
                if($searchDataset){
                    $foundDataset = reset($searchDataset);
                    $nilai = $foundDataset['nilai'];
                }

                $arrNilai[] = $nilai;
            }

            $list[] = array_merge([$value['nama']], $arrNilai);
        }

        $data = [
            'id' => $id,
            'data' => $list,
            'column' => $columnTahun,
            'list_kecamatan' => $listKecamatan
        ];

        return $doc->responseGet($data);
    }

    function getDetailKelurahan ($vars)
    {
        global $self, $doc;

        $data = $vars['data'];
        $id = (int) ($data['id'] ?? 0);
        $wilayahId = (int) ($data['wilayah_id'] ?? 0);
        if (!PenjagaData::bolehLihat($id)) {
            return PenjagaData::tolak();
        }

        $getColumnTahun = $self->getOptionsTahun();

        $listKelurahan = $self->getListKelurahan($wilayahId);
        $dataset = $self->fetchDataset([$id], 'kelurahan', null, $wilayahId);

        $list = [];
        foreach($listKelurahan as $value){
            $wilayahId = $value['id'];
            $wilayahLevel = $value['level_label'];
            
            $arrNilai = [];
            foreach($getColumnTahun as $i => $x){
                $tahun = $x['nama'];

                $searchDataset = array_filter($dataset[$id] ?? [], function($x) use ($wilayahId, $wilayahLevel, $tahun) {
                    return $x['kel_id'] == $wilayahId && $x['level_label'] == $wilayahLevel && $x['periode_tahun'] == $tahun;
                });

                $nilai = null;
                if($searchDataset){
                    $foundDataset = reset($searchDataset);
                    $nilai = $foundDataset['nilai'];
                }

                $arrNilai[] = $nilai;
            }

            $list[] = array_merge([$value['nama']], $arrNilai);
        }

        return $doc->responseGet($list);
    }

    function downloadFileXls($vars){
        global $self, $doc;

        $id = (int) ($vars['id'] ?? 0);
        if (!PenjagaData::bolehLihat($id)) {
            return PenjagaData::tolak();
        }
        $activeYear = $self->opt->getActiveYear();

        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");

        $daftarData = $self->getDaftarData($id);
        $list = $self->getListDownload($id);

        if (is_array($doc->error)) {
            var_dump($doc->response('danger'));exit;
        }

        if (count($list) > 0) {
            $labels = array_keys($list[0]);
        } else {
            $labels = [];
        }

        $row_index = 0;

        $filename = "Dataset {$daftarData['nama']}.xlsx";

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
        $colId = ['ID', $daftarData['id']];
        $colNama = ['NAMA', $daftarData['nama']];
        $colSatuan = ['SATUAN', $daftarData['satuan']];
        $colTahun = ['TAHUN', $activeYear];

        $xlsx->writeSheetRow('Sheet 1', $colId);
        $xlsx->writeSheetRow('Sheet 1', $colNama);
        $xlsx->writeSheetRow('Sheet 1', $colSatuan);
        $xlsx->writeSheetRow('Sheet 1', $colTahun);
        $xlsx->writeSheetRow('Sheet 1', []);
        $xlsx->writeSheetRow('Sheet 1', ['KECAMATAN', 'KELURAHAN', 'NILAI']);
        $row_index++;

        foreach($list as $row) {
            $cols = array_values($row);
            $cols[1] = "{$cols[1]}";
            $xlsx->writeSheetRow('Sheet 1', $cols);
            $row_index++;
        }

        $xlsx->writeToStdOut();
        exit;
    }

    function downloadFileCsv ($vars) 
    {
        global $self;

        $id = (int) ($vars['id'] ?? 0);
        if (!PenjagaData::bolehLihat($id)) {
            return PenjagaData::tolak();
        }
        $activeYear = $self->opt->getActiveYear();

        $daftarData = $self->getDaftarData($id);
        $list = $self->getListDownload($id);

        $filename = "Dataset {$daftarData['nama']}.csv";
        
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

        $colId = ['ID', $daftarData['id']];
        $colNama = ['NAMA', $daftarData['nama']];
        $colSatuan = ['SATUAN', $daftarData['satuan']];
        $colTahun = ['TAHUN', $activeYear];

        fputcsv($df, $colId);
        fputcsv($df, $colNama);
        fputcsv($df, $colSatuan);
        fputcsv($df, $colSatuan);
        fputcsv($df, []);
        fputcsv($df, ['KECAMATAN', 'KELURAHAN', 'NILAI']);

        foreach ($list as $row) {
            $cols = array_values($row);
            fputcsv($df, $cols);
        }

        fclose($df);
        
        echo ob_get_clean();
        die();
    }
}