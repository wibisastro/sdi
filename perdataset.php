<?php namespace App\sdi;

use App\sdi\lib\PenjagaData;

class perdataset extends \Gov2lib\api {
    use \Gov2lib\Traits\FilterPanel; // pola M9: filterFields/filterApply/filterReset (json/perdataset_filter.json)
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

        $this->accessPage();

        $doc->body("pageTitle", 'Per Data Set');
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

        $self->ses->val['perdataset_scroll'] = $vars['scroll'];
        $self->ses->sesSave($self->ses->val);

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
        $columnTahunWebgrid = ['id','kecamatan'];
        foreach($getColumnTahun as $key => $value){
            array_push($columnTahun, $value['nama']);
            array_push($columnTahunWebgrid, $value['nama']);
        }

        $listKecamatan = $self->getListKecamatan();
        $dataset = $self->fetchDataset([$id], 'kecamatan');

        $list = [];
        $listWebgrid = [];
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
            $listWebgrid[] = array_merge([$value['id']], [$value['nama']], $arrNilai);
        }

        $cookies = $doc->envRead($_COOKIE['Gov2Session']);

        $data = [
            'id' => $id,
            'data' => $list,
            'column' => $columnTahun,
            'list_kecamatan' => $listKecamatan,
            'column_webgrid' => $columnTahunWebgrid,
            'data_webgrid' => $listWebgrid,
            'profile' => $cookies['nama_profile']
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

        $columnTahun = [];
        $columnTahunWebgrid = ['id','desa/kelurahan'];
        foreach($getColumnTahun as $key => $value){
            array_push($columnTahun, $value['nama']);
            array_push($columnTahunWebgrid, $value['nama']);
        }

        $listKelurahan = $self->getListKelurahan($wilayahId);
        $dataset = $self->fetchDataset([$id], 'kelurahan', null, $wilayahId);

        $list = [];
        $listWebgrid = [];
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
            $listWebgrid[] = array_merge([$value['id']], [$value['nama']], $arrNilai);
        }

        $result = [
            'list' => $list,
            'list_webgrid' => $listWebgrid,
            'column_webgrid' => $columnTahunWebgrid
        ];

        return $doc->responseGet($result);
    }

    /**
     * Isi webgrid tingkat kabupaten untuk mode Input Data (#11718).
     * Sumber baris = browse(): sama dengan baris yang sedang tampil di tabel (OPD konteks +
     * panel filter + urutan scroll deterministik). Dulu memakai getData() yang hanya memfilter
     * opd_id, tanpa panel filter dan tanpa urutan, sehingga webgrid bisa berisi baris yang berbeda
     * dari tabel dan gagal pada scroll tertentu.
     */
    function getDataWebgrid(){
        global $self, $doc;

        $scroll = (int) ($self->ses->val['perdataset_scroll'] ?? 1);

        $columnTahun = [];
        foreach($self->getOptionsTahun() as $value){
            array_push($columnTahun, $value['nama']);
        }

        $list = [];
        foreach($self->browse($scroll) as $value){
            $arrNilai = [];
            foreach($columnTahun as $tahun){
                $arrNilai[] = $value[$tahun] ?? null;
            }

            $list[] = array_merge([$value['id']], [$value['nama']], $arrNilai);
        }

        $result = [
            'list' => $list,
            'column' => array_merge(['id'],['nama'], $columnTahun)
        ];

        return $doc->responseGet($result);
    }

    function saveWebgrid($vars){
        global $self, $doc;

        $data = (array) ($vars['data']['data'] ?? []);
        $id = (int) ($vars['data']['id'] ?? 0);
        $dilewati = 0;

        try {
            $getColumnTahun = $self->getOptionsTahun();
            $listWilayah = $self->getAllWilayah();

            $list = [];
            foreach ($data as $key => $value) {
                $wilayahId = (int) ($value[0] ?? 0);
                array_splice($value, 0, 2);

                $searchWilayah = array_filter($listWilayah, function($x) use ($wilayahId) {
                    return (int) $x['id'] === $wilayahId;
                });
                $wilayah = reset($searchWilayah);
                // hanya wilayah kabupaten portal, dan hanya bila sesi boleh menulis data ini di wilayah itu
                if (!$wilayah || !PenjagaData::bolehTulis($id, $wilayah)) {
                    $dilewati++;
                    continue;
                }

                $dataset = $self->getDatasetByWilayah($id, $wilayahId, $wilayah['level_label']);
                $listStatus = $self->getStatusByWilayah($id, $wilayahId, $wilayah['level_label']);

                foreach($getColumnTahun as $i => $x){
                    $tahun = $x['nama'];
                    $nilai = $value[$i] ?? null;

                    $searchStatus = array_filter($listStatus ?? [], function($x) use ($tahun) {
                        return $x['periode_tahun'] == $tahun;
                    });
                    $foundStatus = reset($searchStatus);
                    $status = $foundStatus['nama'] ?? null;

                    if($status != 'approved'){
                        $searchDataset = array_filter($dataset ?? [], function($x) use ($tahun) {
                            return $x['periode_tahun'] == $tahun;
                        });
                        $foundDataset = reset($searchDataset);
                        $nilaiOld = $foundDataset['nilai'] ?? null;
                        
                        if($nilaiOld !== $nilai){
                            $self->generateHistoryDataset($id, $wilayahId, $wilayah['level_label'], $nilaiOld, $tahun);
                        }
    
                        if(!empty($foundDataset)){
                            if($nilaiOld !== $nilai){
                                $self->resaveDataset($id, $wilayahId, $wilayah['parent_id'], $wilayah['level_label'], $nilai, $tahun, 'update', $foundDataset['id']);
                            }
                        }else{
                            if($nilaiOld !== $nilai){
                                $self->resaveDataset($id, $wilayahId, $wilayah['parent_id'], $wilayah['level_label'], $nilai, $tahun, 'insert');
                            }
                        }
                    }
                }
            }

            $response = [
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Berhasil disimpan' . ($dilewati ? " ({$dilewati} baris di luar hak simpan dilewati)" : '')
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

        return $doc->responseGet($response);
    }

    function saveWebgridKabupaten($vars){
        global $self, $config, $doc;

        $data = (array) ($vars['data']['data'] ?? []);
        $wilayahId = (int) trim($config->domain->attr['id']);
        $kabRow = $self->getWilayahById($wilayahId) ?: ['id' => $wilayahId, 'parent_id' => 0, 'level_label' => 'kabupaten'];
        $dilewati = 0;

        try {
            $getColumnTahun = $self->getOptionsTahun();

            $list = [];
            foreach ($data as $key => $value) {
                $id = (int) ($value[0] ?? 0);
                array_splice($value, 0, 2);
                if (!PenjagaData::bolehTulis($id, $kabRow)) {
                    $dilewati++;
                    continue;
                }
                
                $dataset = $self->getDatasetByWilayah($id, $wilayahId, 'kabupaten');
                $listStatus = $self->getStatusByWilayah($id, $wilayahId, 'kabupaten');

                foreach($getColumnTahun as $i => $x){
                    $tahun = $x['nama'];
                    $nilai = $value[$i] ?? null;

                    $searchStatus = array_filter($listStatus ?? [], function($x) use ($tahun) {
                        return $x['periode_tahun'] == $tahun;
                    });
                    $foundStatus = reset($searchStatus);
                    $status = $foundStatus['nama'] ?? null;

                    if($status != 'approved'){
                        $searchDataset = array_filter($dataset ?? [], function($x) use ($tahun) {
                            return $x['periode_tahun'] == $tahun;
                        });
                        $foundDataset = reset($searchDataset);
                        $nilaiOld = $foundDataset['nilai'] ?? null;

                        if($nilaiOld !== $nilai){
                            $self->generateHistoryDataset($id, $wilayahId, 'kabupaten', $nilaiOld, $tahun);
                        }

                        if(!empty($foundDataset)){
                            if($nilaiOld !== $nilai){
                                $self->resaveDataset($id, $wilayahId, 0, 'kabupaten', $nilai, $tahun, 'update', $foundDataset['id']);
                            }
                        }else{
                            if($nilaiOld !== $nilai){
                                $self->resaveDataset($id, $wilayahId, 0, 'kabupaten', $nilai, $tahun, 'insert');
                            }
                        }
                    }
                }
            }

            $response = [
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Berhasil disimpan' . ($dilewati ? " ({$dilewati} baris di luar hak simpan dilewati)" : '')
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

        return $doc->responseGet($response);
    }

    function getKecamatan ()
    {
        global $self, $doc;

        $data = $self->getKecamatan();

        return $doc->responseGet($data);
    }

    function hitungRekapKecamatan($vars){
        global $self;

        $id = (int) ($vars['data']['id'] ?? 0);
        $wilayahId = (int) ($vars['data']['wilayah_id'] ?? 0);
        $wilayah = $self->getWilayahById($wilayahId);
        if (($wilayah['level_label'] ?? '') !== 'kecamatan' || !PenjagaData::bolehTulis($id, $wilayah)) {
            return PenjagaData::tolak('Akun ini tidak berwenang merekap data tersebut di wilayah ini');
        }

        $result = $self->hitungRekapKecamatan($id, $wilayahId);

        return $result;
    }

    function hitungRekapKabupaten($vars){
        global $self;

        global $config;
        $id = (int) ($vars['id'] ?? 0);
        $kabId = (int) trim($config->domain->attr['id']);
        if (!PenjagaData::bolehTulis($id, $self->getWilayahById($kabId) ?: ['id' => $kabId, 'parent_id' => 0, 'level_label' => 'kabupaten'])) {
            return PenjagaData::tolak('Akun ini tidak berwenang merekap data tersebut');
        }

        $result = $self->hitungRekapKabupaten($id);

        return $result;
    }

    function downloadFileXls($vars){
        global $self, $doc, $config;

        $id = (int) ($vars['id'] ?? 0);
        if (!PenjagaData::bolehLihat($id)) {
            return PenjagaData::tolak();
        }
        $activeYear = $self->opt->getActiveYear();
        $kabId = (int) $config->domain->attr['id'];

        date_default_timezone_set('Asia/Jakarta');
        $date = date("Y-m-d H:i:s");

        $daftarData = $self->getDaftarData($id);
        $list = $self->getListDownload($id);
        $datasetKab = $self->fetchDataset([$id], 'kabupaten', $kabId);

        $getColumnTahun = $self->getOptionsTahun();

        $arrNilaiKab = [];
        $columnTahun = [];
        foreach($getColumnTahun as $key => $value){
            $tahun = $value['nama'];

            $searchDataset = array_filter($datasetKab[$id] ?? [], function($x) use ($tahun) {
                return $x['periode_tahun'] == $tahun;
            });

            $nilai = null;
            if($searchDataset){
                $foundDataset = reset($searchDataset);
                $nilai = $foundDataset['nilai'];
            }

            $arrNilaiKab[] = $nilai;

            array_push($columnTahun, $tahun);
        }

        if (is_array($doc->error)) {
            var_dump($doc->response('danger'));exit;
        }

        $row_index = 0;

        $filename = "Dataset {$daftarData['nama']}_{$date}.xlsx";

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

        $xlsx->writeSheetRow('Sheet 1', $colId);
        $xlsx->writeSheetRow('Sheet 1', $colNama);
        $xlsx->writeSheetRow('Sheet 1', $colSatuan);
        $xlsx->writeSheetRow('Sheet 1', []);
        $xlsx->writeSheetRow('Sheet 1', array_merge(['KECAMATAN', 'KELURAHAN'], $columnTahun));
        $xlsx->writeSheetRow('Sheet 1', array_merge(['TOTAL', null], $arrNilaiKab));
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
}