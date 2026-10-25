<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;
use App\sdi\lib\Array2XML;

class index extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        
        $self->scrollInterval=300;

        if ($self->ses->val['account_id']) {
            // role dari superuser.xml / member SDI disimpan ke cookie walau halaman public (#10801)
            $role = ModelIndex::syncRole();
            if ($role != 'webmaster') {
                ModelIndex::autoFillTagging();
            }
        }
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
        $this->pathUrlProd = '/var/www/sdi/doksdi';
        $this->prod = $_SERVER['SERVER_NAME'] == 'sdi.kukarkab.go.id';
    }

    function index($vars = []) {
        $this->landing('');
    }

    /** GET /sdi/index/tema/{slug} — landing dengan tema Pemanfaatan terpilih (iku|ipm|pe|kemiskinan|tpt|iks|ikli|iklh). */
    function tema($vars = []) {
        $this->landing(strtolower(trim((string) ($vars['id'] ?? ''))));
    }

    /**
     * Halaman depan = chart Pemanfaatan (#11158, rencana/sdi-pemanfaatan-kueri-chart.md §10): komponen
     * vue/pemanfaatan-tema.vue membaca GET /sdi/pemanfaatan/data/{tema}; MVC `pemanfaatan` tetap penyedia data
     * (registry per portal, snapshot). Portal tanpa registry → komponen diam (landing kosong seperti sebelumnya).
     */
    private function landing(string $slug) {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        
        $self->ses->authenticate('public');

        $template = $this->getTemplate();

        $doc->body("pageTitle", $template['name']);
        $self->loadTable();

        // model pemanfaatan → vueData tema/temaList/registryOk + vendor ApexCharts di luar #app
        $self->take('sdi', 'pemanfaatan');
        $tema = $self->pemanfaatan->loadTable($slug);
        $doc->body("subTitle", $tema ? ('Satu Data Indonesia — ' . $tema['judul']) : 'Satu Data Indonesia');
        $self->externalJS('pemanfaatanAssets.html');
        $self->content();
    }

    function version() {
        global $self,$doc;
        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'phpVB Skeleton');
        $doc->body("subTitle",'Versioning');
        $doc->body("appName",'Gov2.0 SSO');
        $self->content('version.html');
    }

    function phpinfo() {
        global $self,$doc;
        echo phpinfo();
        exit;
    }

    function breadcrumb ($vars) {
        global $self,$config,$doc;
        $xml = "";
        if ($vars['xml']) {$xml=$vars['xml'].".xml";}
        $self->menus=$self->menubar($vars['pageID'],$xml);
        $self->breadcrumb($self->menus,$vars['pageID'],$vars['className']);
        if (!$doc->error) {
            krsort($self->breadcrumb);
            $c=1;
            $url=json_decode(json_encode($config->webroot),true);
            $data[0]=array("caption"=>"Home","url"=>$url[0]);
            foreach($self->breadcrumb as $key => $val) {
                if ($val['caption']) {
                    $data[$c]=$val;
                    $c++;
                }
            }
            $response=$data;
        } else {
            $response=$doc->response("is-danger");
            header("HTTP/1.1 422 Read XML Fails");
        }
        return $response;
    }

    function getHeaders() {
        $_header =  simplexml_load_file(__DIR__."/xml/header.xml");
        return json_encode($_header);
    }

    function getMenus() {
        global $self, $pageID;

        $dsn = (string) $self->dsn;
        $dsnId = (string) $self->dsn_id;
        $taggingOpd = $self->getTaggingOpd();
        $role = ['member','admin','webmaster'];
        $domain = $_SERVER['SERVER_NAME'];

        if($self->ses->val['userRole'] == 'guest'){
            $response = $self->gov2nav->menubar($pageID, 'menu_guest.xml');
        }else if($domain == 'karo.kab.web.id' && $self->ses->val['account_id']){
            $response = $self->gov2nav->menubar($pageID, 'menu_karo.xml');
        }else if(in_array($self->ses->val['userRole'], $role)){
            $response = $self->gov2nav->menubar($pageID, 'menu_all.xml');
        //     $response = $self->gov2nav->menubar($pageID, 'menu_member.xml');
        // }else if($self->ses->val['userRole'] == 'admin'){
        //     if($taggingOpd){
        //         if($taggingOpd['opd_portal'] == 'bps' || $taggingOpd['opd_portal'] == 'bappeda'){
        //             $response = $self->gov2nav->menubar($pageID, 'menu_admin_bps_bappeda.xml');
        //         }else{
        //             $response = $self->gov2nav->menubar($pageID, 'menu_admin.xml');
        //         }
        //     }else{
        //         $response = $self->gov2nav->menubar($pageID, 'menu_all.xml');
        //     }
        // }else if($self->ses->val['userRole'] == 'webmaster'){
            
        }else{
            $response = $self->gov2nav->menubar($pageID, 'menu.xml');
        }

        return $response;
    }

    function getPageroles() {
        $path = __DIR__.'/xml/pageroles.xml';
        if (file_exists($path)) {
            return json_encode(simplexml_load_file($path));
        }
        return 0;
    }

    function changePortal($vars)
    {
        global $self, $doc;

        $portal_data = explode(';', $vars['id']);
        $portal_id = $portal_data[0];
        $portal = $portal_data[1];
        $portal_nama = $portal_data[2];
        $next_url = $_GET['next'];
        $action = $_GET['action'];

        $account_id = $self->ses->val['account_id'];

        $self->ses->val['change_portal'] = 1;
        $self->ses->sesSave($self->ses->val);

        if($account_id) {
            if ($action === 'reload') {
                $_member= $self->memberRead($account_id);
                if ($_member['id']) {
                    $self->ses->val['id']=$_member['id'];
                    $self->ses->val['userRole']=$_member['role'];
                    $self->ses->val['status']=$_member['status'];
                    $self->ses->sesSave($self->ses->val);
                }
            }
        }

        if (!$action) {
            // Keperluan redirect user ke unitnya masing2. Task : https://projects.cybergl.co.id/issues/4200
            if ($account_id) {
                $_member = $self->get_member_default(['account_id' => $account_id]);

                if ($_member) {
                    $payload = [
                        'id' => intval($_member['id']),
                        'lastvisited_unit' => $portal_id
                    ];

                    $self->update_member($payload);
                }
            }

            // Change portal_id
            $self->ses->val['opd_id'] = (int)$portal_id;
            $self->ses->val['opd'] = (string)$portal;
            $self->ses->val['portal_nama'] = $portal_nama;

            $request_uris = explode('/', $_SERVER[REQUEST_URI]);
            $request_uri = join('/', [$request_uris[1], $request_uris[2], $request_uris[3]]);
            $self->ses->sesSave($self->ses->val);
            if ($account_id) {
                $actual_link = "https://$_SERVER[HTTP_HOST]/$request_uri?action=reload&next={$next_url}";
                header('Location: '.$actual_link);
                exit;
            }
        }

        header('Location: '.$next_url);
        exit;
    }

    /**
     * digunakan oleh bs4-menu-portal untuk me reset portal.
     */
    function option_reset()
    {
        global $self;
        $next_url = $_GET['next'];
        $action = $_GET['action'];

        // Keperluan redirect user ke unitnya masing2. Task : https://projects.cybergl.co.id/issues/4200
        $account_id = $self->ses->val['account_id'];
        if ($account_id) {
            $_member = $self->get_member_default(['account_id' => $account_id]);

            if ($_member) {
                $payload = [
                    'id' => intval($_member['id']),
                    'lastvisited_unit' => 0
                ];

                $self->update_member($payload);
            }
        }

        unset($self->ses->val['unit_id']);
        unset($self->ses->val['unit_nama']);
        unset($self->ses->val['opd_id']);
        unset($self->ses->val['opd']);
        unset($self->ses->val['portal_nama']);
        unset($self->ses->val['change_portal']);

        $self->ses->val['unit_id'] = null;
        $self->ses->val['unit_nama'] = null;
        $self->ses->val['opd_id'] = null;
        $self->ses->val['opd'] = null;
        $self->ses->val['portal_nama'] = null;
        $self->ses->val['change_portal'] = null;

        $self->ses->sesSave($self->ses->val);

        $account_id = $self->ses->val['account_id'];
        if($account_id) {
            if ($action === 'reload') {
                $_member= $self->memberRead($account_id);
                if ($_member['id']) {
                    $self->ses->val['id']=$_member['id'];
                    $self->ses->val['userRole']=$_member['role'];
                    $self->ses->val['status']=$_member['status'];
                    $self->ses->sesSave($self->ses->val);
                }
            }
        }

        if (!$action && $account_id) {
            $request_uris = explode('/', strtok($_SERVER[REQUEST_URI], '?'));
            $request_uri = join('/', [$request_uris[1], $request_uris[2], $request_uris[3]]);
            $actual_link = "https://$_SERVER[HTTP_HOST]/$request_uri?action=reload&next={$next_url}";
            header('Location: '.$actual_link);
            exit;
        }

        header('Location: ' . $next_url);
        exit;
    }

    function portal ()
    {
        global $self, $doc;

        $fields = ['id', 'parent_id', 'nama', 'kode', 'level_label', 'portal'];
        $data = $self->list_unitkerja_service(['parent_id' => 0], 'and', $fields);

        // foreach ($data as &$item) {
        //     $item['children'] = $self->list_unitkerja_service(['parent_id' => $item['id']], 'and', $fields);
        // }

        return $doc->responseGet($data);
    }

    /**
     * Konteks Wilayah + Instansi dari sesi (pengganti widget.vue "Pilih wilayah" & field-opd select2).
     * Dipakai vue/sdi-konteks.vue dan vue/field-opd.vue. Lihat rencana/sdi-topbar-wilayah-instansi.md.
     */
    function konteks(){
        global $self, $doc;
        return $doc->responseGet($self->getKonteks());
    }

    function getListConfig(){
        global $self;

        $response['tagging_opd'] = $self->getTaggingOpd();
        $response['userRole'] = $self->ses->val['userRole'];

        return $response;
    }

    function downloadFileKml($vars){
        global $self;

        $id = $vars['id'];
        
        if($this->prod){
            $url = $this->pathUrlProd;
        }else{
            $url = $this->pathUrl;
        }

        $path = $url . DIRECTORY_SEPARATOR . $id;
        if (is_dir($path)) {
            $path_files = $path . DIRECTORY_SEPARATOR .'*';
            $files = array_filter(glob($path_files), 'is_file');

            $zipDir = $path . DIRECTORY_SEPARATOR . 'zip';
            if (!is_dir($zipDir)) {
                mkdir($zipDir);
            }

            $daftarData = $self->getDaftarData($id);
            $nama = str_replace(" ", "_", $daftarData['nama']);
            $date = date("Ymd_his");
            $filenameZip = $zipDir . DIRECTORY_SEPARATOR . "{$nama}{$date}.zip";

            $zip = new \ZipArchive();
            $zip->open($filenameZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

            foreach ($files as $x) {
                $arrFile = explode("/", $x);
                $filename = end($arrFile);

                $file = $path . DIRECTORY_SEPARATOR . $filename;
                if (file_exists($file)) {
                    $zip->addFile($file, basename($file));
                } else {
                    echo "File $file does not exist. Skipping...\n";
                }
            }

            $zip->close();

            $basename = basename($filenameZip);
            header("Content-type: application/zip");
            header("Content-Disposition: attachment; filename = {$basename}");
            header("Pragma: no-cache");
            header("Expires: 0");
            readfile($filenameZip);

            unlink($filenameZip);
            exit;
        }
    }

    function downloadFileXls($vars){
        global $self, $doc;

        $id = $vars['id'];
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

        $xlsx = new \Gov2lib\XLSXWriter();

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

        $id = $vars['id'];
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

    function getTemplate(){
        global $self;

        $domain = $_SERVER['SERVER_NAME'];
        // $domain = 'samosir.kab.web.id';
        $cekServer = strpos($domain, 'go.id') !== false;

        if($cekServer){
            $type = 'prod';
        }else{
            $type = 'dev';
        }

        $path = __DIR__.'/xml/theme.xml';
        $listArr = json_decode(json_encode(simplexml_load_file($path)), TRUE)['portal'];
        $keyArr = array_search($domain, array_column($listArr, $type));

        $result = $listArr[$keyArr];

        return $result;
    }

    function loadConfig(){
        global $self;

        $self->ses->val['nama_profile'] = null;
        $self->ses->sesSave($self->ses->val);

        ModelIndex::autoFillTagging();
        
        $role = $self->ses->val['userRole'];
        
        $path = __DIR__.'/xml/userroles.xml';
        $listArr = json_decode(json_encode(simplexml_load_file($path)), TRUE)['role'];

        $taggingOpd = $self->getTaggingOpd();
        $isTaggingOpd = $taggingOpd ? 1 : 0;

        $taggingWilayah = $self->getTaggingWilayah();
        $isTaggingWilayah = $taggingWilayah ? 1 : 0;

        $taggingData = $self->getTaggingData();
        $isTaggingData = $taggingData ? 1 : 0;

        $data = [];
        if($role == 'member'){
            $filtered = array_filter($listArr, function($x) use($isTaggingOpd, $isTaggingWilayah, $isTaggingData) {
                return $x['level'] == 'member' && $x['opd'] == $isTaggingOpd && $x['wilayah'] == $isTaggingWilayah && $x['data'] == $isTaggingData;
            });

            $data = reset($filtered);

            $self->ses->val['nama_profile'] = $data['name'];
            $self->ses->sesSave($self->ses->val);
        }else if($role == 'admin'){
            $opdId = 0;
            if($isTaggingOpd == 0){
                $opdId = 14;
            }else if(in_array($taggingOpd['opd_id'], [7, 42, 28])){
                $opdId = $taggingOpd['opd_id'];
            }

            $filtered = array_filter($listArr, function($x) use($isTaggingOpd, $opdId, $role) {
                return $x['level'] == 'admin' && $x['opd'] == $isTaggingOpd && $x['opd_id'] == $opdId;
            });

            $data = reset($filtered);

            $self->ses->val['nama_profile'] = $data['name'];
            $self->ses->sesSave($self->ses->val);
        }

        $optionsTahun = $self->getOptionsTahun();
        $activeYear = $self->opt->getActiveYear();

        $result = [
            'profile' => $data,
            'options_tahun' => $optionsTahun,
            'active_year' => $activeYear
        ];

        return $result;
    }

    public function setYear($vars){
        global $self;

        $year = $vars['id'];

        $dom = new \DOMDocument('1.0', 'UTF-8');

        $member = $dom->createElement('member');

        $tahun = $dom->createElement('tahun', $year);
        $member->appendChild($tahun);

        $dom->appendChild($member);

        $dom->formatOutput = true;
        $xmlString = $dom->saveXML();

        $param = [
            'attr' => $xmlString
        ];

        $self->updateMember($param);

        header('Location: /');
        exit;
    }

    function bulk($vars){
        global $self, $doc;
        
        $opdId = $vars['id'];

        $response = $self->bulk($opdId);

        return $doc->responseGet($response);
    }
}