<?php namespace App\sdi;

use App\sdi\lib\Array2XML;

class spatial extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        // $self->ses->authenticate('webmaster');

        $dsn = (string)$self->dsn;
        // $opdTagging = $self->ses->val['opd_tagging'];

        // if($dsn == 'sdi.kukarkab.go.id'){
        //     throw new \Exception("Access Denied: Halaman ini hanya dakses jika sudah memilih OPD");
        // }

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $doc->body("pageTitle",'Spatial');
        $self->content();

        $self->sidebar('mapNav.html');
    }

    function getMenuSidebarWilayah(){
        global $self, $doc;

        $dsn    = (string)$self->dsn;
        $listData = $self->getDaftarData();

        $list = [];
        foreach($listData as $value){
            $nama = strtolower($value['nama']);

            $parent_dir = $this->pathUrl . DIRECTORY_SEPARATOR . $dsn;
            $root_dir = $parent_dir . DIRECTORY_SEPARATOR . $value['id'];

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

            $parent = [
                'id' => $value['id'],
                'nama' => $nama,
                'label' => $value['nama'],
                'jenis' => $value['jenis']
            ];

            if($nama == 'wilayah'){
                $listKecamatan = $self->getWilayahByParentId(64248);

                $detail = [];
                foreach($listKecamatan as $vKec){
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
                $list[] = array_merge($parent, ['detail' => $detail]);

            }else if($nama == 'stunting'){
                $metaData = $self->getMetaDataById($value['id']);
                $arr = json_decode($metaData['interoperabilitas'], true);

                $parent['color'] = $arr['color'];

                $detail = [];
                $allLabel = [];
                foreach($arr['layer'] as $i => $x){
                    $field = array_keys($x)[0];
                    $val = array_values($x)[0];

                    $detail[] = [
                        'id' => uniqid(),
                        'nama' => $i,
                        'label' => strtoupper($i),
                        'detail' => [
                            'field' => $field,
                            'value' => $val
                        ]
                    ];

                    $allLabel[] = $i;
                }

                $parent['allLabel'] = $allLabel;
                $list[] = array_merge($parent, ['detail' => $detail]);

            }else{
                $detail = [];
                foreach($files as $i => $file) {
                    $name = explode(".", basename($file));
                    $detail[] = [
                        'id' => uniqid(),
                        'nama' => $name[0],
                        'label' => str_replace('_', ' ', strtoupper($name[0])),
                        'filename' => basename($file)
                    ];
                }
                $list[] = array_merge($parent, ['detail' => $detail]);
            }
        }

        return $list;
    }

    function generateColorOpacityGradation($baseColor, $values) {
        // Validate the base color format
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $baseColor)) {
            throw new \Exception('Invalid hex color format for $baseColor.');
        }

        $result = [];

        // Iterate through each value in the array
        foreach ($values as $value) {
            // Validate each value
            if (!is_numeric($value)) {
                throw new \Exception('All values in the array must be numeric.');
            }

            // Calculate opacity percentage between 10% and 90%
            $opacityPercentage = (($value - min($values)) / (max($values) - min($values))) * 80 + 10;

            // Convert opacity percentage to hex
            $opacityHex = dechex(round(($opacityPercentage / 100) * 255));

            // Construct the color with opacity
            $colorWithOpacity = $opacityHex . substr($baseColor, 1);

            // Add the result to the array
            $result[] = $colorWithOpacity;
        }

        return $result;
    }

    function getListStunting(){
        global $self, $doc;

        $wilayahId = $_POST['data']['wilayah_id'];
        $detail = $_POST['data']['detail'];
        $baseColor = $_POST['data']['color'];

        $data = $self->getStunting($wilayahId, $detail);
            
        $totals = [];
        foreach($data as $i => $x){
            $totals[$i] = $x['total'];
        }

        $arrOpacity = $this->generateColorOpacityGradation($baseColor, $totals);

        $list = [];
        foreach($data as $key => $value){
            $name = strtolower(str_replace(' ', '_', $value['nama']));
            $total = $value['total'];

            $list[] = [
                'nama' => $name,
                'color' => $arrOpacity[$key],
                'total' => $total
            ];
        }

        return $doc->responseGet($list);
    }
}