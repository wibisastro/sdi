<?php namespace App\sdi;

class wilayah extends \Gov2lib\api {

    function __construct () {
        global $self,$loader;
        $self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function index () {
        global $self,$doc;

        $self->ses->authenticate('admin');

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Wilayah');
        $self->content();

        $self->sidebar('mapNav.html');
    }

    function getMenuSidebar(){
        global $self, $doc;

        $daftarData = $self->getDaftarDataByName('Wilayah');

        $root_dir = $this->pathUrl . DIRECTORY_SEPARATOR . 6484;

        // ambil semua file yang sudah di upload, untuk dicocokan disetiap wilayah berdasarkan nama
        $path_files = $root_dir. DIRECTORY_SEPARATOR .'*';
        $files = array_filter(glob($path_files), 'is_file');

        $listFile = [];
        foreach($files as $i => $file) {
            $name = explode(".", basename($file));
            $listFile[$i] = [
                'nama' => $name[0],
                'format' => $name[1]
            ];
        }

        $listKecamatan = $self->getWilayahByParentId(64248);

        $detail = [];
        foreach($listKecamatan as $vKec){
            // list menu kelurahan
            $listKelurahan = $self->getWilayahByParentId($vKec['id']);
            $newListKelurahan = [];
            foreach($listKelurahan as $vKel){
                $namaKel = strtolower(str_replace(' ', '_', $vKel['nama']));
                $searchFileKel = array_search($namaKel, array_column($listFile, 'nama'));

                $fileKel = $listFile[$searchFileKel];
                $filename = sprintf('%s.%s', $fileKel['nama'], $fileKel['format']);

                $newListKelurahan[] = [
                    'id' => $vKel['id'],
                    'nama' => strtolower(str_replace(' ', '_', $vKel['nama'])),
                    'label' => $vKel['nama'],
                    'filename' => $searchFileKel ? $filename : null,
                    'level_label' => $vKel['level_label']
                ];
            }

            // list menu kecamatan
            $namaKec = strtolower(str_replace(' ', '_', $vKec['nama']));
            $searchFileKec = array_search($namaKec, array_column($listFile, 'nama'));

            $fileKec = $listFile[$searchFileKec];
            $filename = sprintf('%s.%s', $fileKec['nama'], $fileKec['format']);

            $detail[] = [
                'id' => $vKec['id'],
                'nama' => $namaKec,
                'label' => $vKec['nama'],
                'filename' => $searchFileKec ? $filename : null,
                'level_label' => $vKec['level_label'],
                'detail' => $newListKelurahan
            ];
        }

        return $detail;
    }
/*
### masih ada bug di header sehingga terjadi FETCH_ERROR di ajax
### sehingga baca langsung dari owc saja
    function getMap(){
        global $self;

        $filename = $_GET['filename'];

//        $daftarData = $self->getDaftarDataByName('Wilayah');
//        $id = $daftarData['id'];
        $id = "6484";

        $root_dir = $this->pathUrl . DIRECTORY_SEPARATOR . $id;

        $path = $root_dir . DIRECTORY_SEPARATOR . $filename;

        $file = basename($path);
        
        header('Access-Control-Allow-Methods: GET');
        header("Cache-Control: no-cache, must-revalidate");
        header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
        header('Content-Type: application/vnd.google-earth.kml+xml');
        header("Content-Disposition: attachment; filename={$file}");

//        $kmlContent = file_get_contents($path);
//        echo $kmlContent;
        readfile($path);
        exit;
    }
    */
}