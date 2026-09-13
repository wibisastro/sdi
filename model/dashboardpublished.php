<?php

namespace App\sdi\model;

class dashboardpublished extends \Gov2lib\crudHandler
{
    function __construct ()
    {
        global $config, $doc;
        $this->templateDir=__DIR__."/../view";
        $path=explode("\\",__CLASS__);
        $this->className=$path[sizeof($path)-1];
        $this->controller=__DIR__."/../".$this->className.".php";
        try {
            $cookies = $doc->envRead($_COOKIE['Gov2Session']);
            $this->dsn = $cookies['opd'];
            $this->dsn_id = $cookies['opd_id'];
        } catch (\Exception $e) {
            $this->dsn = $cookies['opd'];
            $this->dsn_id = $cookies['opd_id'];
        }
        parent::__construct(trim($config->domain->attr['dsn']));
        $this->tbl->table = $this->tbl->view_status;
        $this->tbl->daftar_data = $this->tbl->daftar_data;
        $this->tbl->kementerian = $this->tbl->kementerian;
        $this->tbl->status = $this->tbl->status_daftar_data;
        $this->tbl->options=$this->tbl->options;
    }

    function loadTable (): void
    {
        global $self, $config;

        $kabId = trim($config->domain->attr['id']);
        $GLOBALS['vueData']['is_iframe'] = $kabId;
        $GLOBALS['vueData']['optTahun'] = $self->opt->getActiveYear();
    }

    public function getOptionsTahun(){
        global $doc, $self, $config;

        $response = [];
        try {
            $query = "SELECT child.nama
                    FROM {$this->tbl->options} parent
                    JOIN {$this->tbl->options} child ON child.parent_id = parent.id
                    WHERE parent.nama LIKE '%Tahun%' ORDER BY nama ASC";
            $response = \DB::query($query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $response;
    }

    function dataPerTahun ()
    {
        global $uri, $self;

        $result = [];
        $tahun = $self->opt->getActiveYear();
        $dsnId = (int) $this->dsn_id;

        try {
            $where = "";
            if($dsnId){
                $where = "WHERE kl.id = {$dsnId}";
            }

            $query = "SELECT kl.nama as opd, '{$tahun}' as tahun,
                        (SELECT COUNT(*) as jumlah
                            FROM {$this->tbl->view_status} 
                            WHERE opd_id = kl.id AND status='approved' AND periode_tahun={$tahun}) as jumlah
                        FROM {$this->tbl->kementerian} kl
                        {$where}";

            $result = \DB::query($query);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $result;
    }

    function dataSemuaTahun ()
    {
        global $uri, $self;

        $dsnId = (int) $this->dsn_id;

        $response = [
            'label' => [],
            'data' => [],
        ];
        try {
            $where = "";
            if($dsnId){
                $where = "WHERE id = {$dsnId}";
            }

            $label = $this->getOptionsTahun();
            $kl = \DB::query("SELECT id, nama FROM {$this->tbl->kementerian} {$where}");

            $data = [];
            foreach($kl as $key => $value){
                $arrNilai = [];
                foreach($label as $i => $x){
                    $qTotal = "SELECT COUNT(*) as total FROM {$this->tbl->view_status} WHERE opd_id=%i AND periode_tahun=%i AND status=%s";
                    $result = \DB::queryFirstRow($qTotal, $value['id'], $x['nama'], 'approved');

                    $total = (int) $result['total'];
                    array_push($arrNilai, $total);
                }

                $data[$key] = [
                    'name' => $value['nama'],
                    'data' => $arrNilai
                ];
            }

            $listLabel = [];
            foreach($label as $i => $x){
                $listLabel[$i] = $x['nama'];
            }

            $response = [
                'label' => $listLabel,
                'data' => $data,
            ];

        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }
        return $response;
    }
}