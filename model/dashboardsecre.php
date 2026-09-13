<?php

namespace App\sdi\model;

class dashboardsecre extends \Gov2lib\crudHandler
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
        $this->tbl->dataset = $this->tbl->dataset;
        $this->tbl->daftar_data = $this->tbl->daftar_data;
        $this->tbl->kementerian = $this->tbl->kementerian;
        $this->tbl->chart_dashboard = $this->tbl->chart_dashboard;
        $this->tbl->wilayah = $this->tbl->wilayah;
        $this->tbl->status = $this->tbl->status_daftar_data;
        $this->tbl->ref_referensi = $this->tbl->ref_referensi;
        $this->tbl->ref_satuan = $this->tbl->ref_satuan;
        $this->tbl->telaah_daftar_data = $this->tbl->telaah_daftar_data;
    }

    function loadTable (): void
    {
        global $self, $config;

        $kabId = trim($config->domain->attr['id']);
        $GLOBALS['vueData']['is_iframe'] = $kabId;
    }

    // function dataPerTahun ()
    // {
    //     global $uri, $self;

    //     $result = [];
    //     $tahun = $self->opt->getActiveYear();
    //     $dsnId = (int) $this->dsn_id;

    //     try {
    //         $where = "";
    //         if($dsnId){
    //             $where = " AND view.opd_id = {$dsnId}";
    //         }

    //         $query = "SELECT kl.nama as opd, view.periode_tahun as tahun, COUNT(*) as jumlah
    //             FROM {$this->tbl->chart_dashboard} view
    //             JOIN {$this->tbl->kementerian} kl ON kl.id = view.opd_id
    //             WHERE view.periode_tahun = {$tahun} {$where}
    //             GROUP BY view.opd_id, view.periode_tahun";

    //         $result = \DB::query($query);
    //     } catch (\MeekroDBException $e) {
    //         $this->exceptionHandler($e->getMessage().':'.$uri);
    //     }
    //     return $result;
    // }

    // function dataSemuaTahun ()
    // {
    //     global $uri, $self;

    //     $dsnId = (int) $this->dsn_id;

    //     $response = [
    //         'label' => [],
    //         'data' => [],
    //     ];
    //     try {
    //         $where = "";
    //         if($dsnId){
    //             $where = "WHERE id = {$dsnId}";
    //         }

    //         $label = \DB::query("SELECT periode_tahun as tahun FROM {$this->tbl->daftar_data} WHERE jenis != 'Spasial'
    //                             GROUP BY periode_tahun ORDER BY periode_tahun ASC");
    //         $kl = \DB::query("SELECT id, nama FROM {$this->tbl->kementerian} {$where}");

    //         $data = [];
    //         foreach($kl as $key => $value){
    //             $total = [];
    //             foreach($label as $i => $x){
    //                 $qTotal = "SELECT COUNT(*) as total FROM {$this->tbl->chart_dashboard} WHERE opd_id=%i AND periode_tahun=%i";
    //                 $result = \DB::queryFirstRow($qTotal, $value['id'], $x['tahun']);

    //                 if($result){
    //                     $nilai = (int) $result['total'];
    //                     array_push($total, $nilai);
    //                 }else{
    //                     array_push($total, 0);
    //                 }
    //             }
    //             $data[$key] = [
    //                 'name' => $value['nama'],
    //                 'data' => $total
    //             ];
    //         }

    //         $listLabel = [];
    //         foreach($label as $i => $x){
    //             $listLabel[$i] = $x['tahun'];
    //         }

    //         $response = [
    //             'label' => $listLabel,
    //             'data' => $data,
    //         ];

    //     } catch (\MeekroDBException $e) {
    //         $this->exceptionHandler($e->getMessage().':'.$uri);
    //     }
    //     return $response;
    // }
}