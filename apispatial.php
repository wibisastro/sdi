<?php namespace App\sdi;

use App\sdi\lib\Array2XML;
use App\sdi\lib\BerkasAman;
use App\sdi\lib\PenjagaData;

/**
 * Penyaji KML untuk peta. Sengaja tanpa login: Google Maps KmlLayer mengambil URL ini dari server
 * Google (tanpa cookie). Karena itu setiap jalur berkas dibangun lewat lib/BerkasAman (tetap di dalam
 * akar penyimpanan) dan lapisan per daftar data hanya untuk data yang boleh dilihat publik.
 */
class apispatial extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $this->pathUrl = '/var/www/owncloud/data/wibi/files/gov2/doksdi';
    }

    function getMap(){
        global $self;
    
        $filename = (string) ($_GET['filename'] ?? '');

        $dsn    = (string)$self->dsn;

        $daftarData = $self->getDaftarDataByName('wilayah');
        $id = BerkasAman::segmenId((string) ($daftarData['id'] ?? ''));

        $path = $id === null ? null : BerkasAman::resolusi($this->pathUrl, $dsn, $id, $filename);
        $jenis = ['kml' => 'application/vnd.google-earth.kml+xml; charset=utf-8', 'kmz' => 'application/vnd.google-earth.kmz'];
        $ext = $path === null ? '' : strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($path === null || !is_file($path) || !isset($jenis[$ext])) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $jenis[$ext]);
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
        // return $path;
        // $file = basename($path);
        
        // header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
        // header("Expires: 0"); // Date in the past
        // header('Content-Type: application/vnd.google-earth.kml+xml; charset=utf-8');
        // header("Content-Disposition: attachment; filename={$file}");

        // readfile($path);
        // exit;

        // if (is_file($path)) {
        //     $arrXml = json_decode(json_encode(simplexml_load_file($path)), TRUE);

        //     $newXml = [];
        //     foreach($arrXml as $key => $value){
        //         $document = $value['Document']['Placemark'];
        //         foreach($document as $i => $x){
        //             $name = $x['ExtendedData']['SchemaData']['SimpleData'][2];
        //             $value['Document']['Placemark'][$i]['name'] = $name;
        //         }
        //         $newXml['Document'] = $value;
        //     }

        //     header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
        //     header("Expires: Sat, 26 Jul 1997 05:00:00 GMT"); // Date in the past
        //     header('Content-Type: application/vnd.google-earth.kml');
        //     header("Content-Disposition: attachment; filename={$file}");

        //     echo (Array2XML::createXML('kml',$newXml)->saveXML());
        //     exit;
        // }
    }


    function getLayerStunting(){
        global $self, $doc;

        $nama = (string) ($_GET['nama'] ?? '');
        // warna KML aabbggrr (heksadesimal); selain itu diabaikan
        $color = preg_match('/^[0-9a-fA-F]{6,8}$/', (string) ($_GET['color'] ?? '')) ? $_GET['color'] : 'ff0000ff';

        $dsn    = (string)$self->dsn;

        $filename = sprintf('%s.kml', $nama);

        $daftarData = $self->getDaftarDataByName('wilayah');
        $idWilayah = BerkasAman::segmenId((string) ($daftarData['id'] ?? ''));

        $path = $idWilayah === null ? null : BerkasAman::resolusi($this->pathUrl, $dsn, $idWilayah, $filename);
        $file = basename((string) $path);

        if ($path !== null && is_file($path)) {
            $arrXml = json_decode(json_encode(simplexml_load_file($path)), TRUE);

            $newXml = [];
            foreach($arrXml as $key => $value){
                $document = $value['Document']['Placemark'];
                foreach($document as $i => $x){
                    $style = [
                        'LineStyle' => [
                            'color' => $color
                        ],
                        'PolyStyle' => [
                            'color' => $color
                        ]
                    ];

                    $value['Document']['Placemark'][$i]['Style'] = $style;
                    $value['Document']['Placemark'][$i]['name'] = strtoupper(str_replace('_', ' ', $nama));
                }
                $newXml['Document'] = $value;
            }

            header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
            header("Expires: 0"); // Date in the past
            header('Content-Type: application/vnd.google-earth.kml+xml; charset=utf-8');
            header("Content-Disposition: attachment; filename={$file}");

            echo (Array2XML::createXML('kml',$newXml)->saveXML());
            exit;
        }
    }

    function getLayerPuskesmas(){
        global $self, $doc;

        $dsn    = (string)$self->dsn;

        $id = BerkasAman::segmenId((string) ($_GET['id'] ?? ''));
        $filename = (string) ($_GET['filename'] ?? '');
        $name = explode('.', $filename);
        if ($id === null || !PenjagaData::bolehLihat($id)) {
            http_response_code(404);
            exit;
        }

        $metaData = $self->getMetaDataById($id);
        $arr = json_decode($metaData['interoperabilitas'], true);

        $color = $arr['color'];
        $radius = $arr['radius'];

        $path = BerkasAman::resolusi($this->pathUrl, $dsn, $id, $filename);
        $file = basename((string) $path);

        if ($path !== null && is_file($path)) {
            $arrXml = json_decode(json_encode(simplexml_load_file($path)), TRUE);
            $coordinates = (string) trim($arrXml['Document']['Document']['Placemark']['Point']['coordinates']);

            $arr = explode(',', $coordinates);

            $latitude = $arr[1];
            $longitude = $arr[0];

            for ($i = 0; $i <= 360; $i += 10) {
                $angle = deg2rad($i);
                $latitude = $latitude + ($radius / 6371.0) * cos($angle);
                $longitude = $longitude + ($radius / 6371.0) * sin($angle);

                $_circle .= $longitude . ',' . $latitude . ',0.0 ';
            }

            $newXml = [
                'Document' => [
                    'Style' => [
                        'PolyStyle' => [
                            'color' => $color
                        ]
                    ],
                    'Placemark' => [
                        'Polygon' => [
                            'outerBoundaryIs' => [
                                'LinearRing' => [
                                    'coordinates' => $_circle
                                ]
                            ]
                        ],
                        'name' => strtoupper(str_replace('_', ' ', $name[0]))
                    ]
                ]
            ];

            header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
            header("Expires: 0"); // Date in the past
            header('Content-Type: application/vnd.google-earth.kml+xml; charset=utf-8');
            header("Content-Disposition: attachment; filename={$file}");

            echo (Array2XML::createXML('kml',$newXml)->saveXML());
            exit;
        }
    }
}