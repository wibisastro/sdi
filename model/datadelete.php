<?php

namespace App\sdi\model;

use DB;

class datadelete extends \Gov2lib\crudHandler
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
        $this->tbl->table=$this->tbl->history_daftar_data;
        $this->tbl->kementerian=$this->tbl->kementerian;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
        $this->tbl->ref_urusan=$this->tbl->ref_urusan;
        $this->tbl->standar_data=$this->tbl->standar_data;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
    }

    function loadTable (): void
    {
        global $self;
        
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
    }

    function browse ($vars): array
    {
        global $self;

        $limit = $this->scroll((int)($vars['scroll'] ?? 1));

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;

        $result = [];
        $where = "";

        if($dsnId){
            $where = "parent.opd_id= {$dsnId} AND ";
        }

        $isLimit = "";
        if($vars['type'] != 'all'){
            $isLimit = "LIMIT {$limit}";
        }

        $search = $this->searchField();

        $q = "SELECT parent.id, parent.daftar_data_id as data_id, parent.referensi_id, parent.nama,
                kl.nama as opd, satuan.nama as satuan, parent.deleted_at, member.fullname as deleted_by
                FROM {$this->tbl->table} parent
                JOIN {$this->tbl->kementerian} kl ON kl.id = parent.opd_id
                JOIN {$this->tbl->member} member ON member.account_id = parent.deleted_by
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                WHERE {$where} %l {$isLimit}";
        try {
            $result = \DB::query($q, $search);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function getCount($id): mixed
    {
        global $self;

        $dsnId = (int) $this->dsn_id;
        $dsn = (string) $this->dsn;

        $result = [];

        $where = "";
        if($dsnId){
            $where = "parent.opd_id={$dsnId} AND";
        }

        $search = $this->searchField();

        $q = "SELECT COUNT(*) as totalRecord
                FROM {$this->tbl->table} parent WHERE {$where} %l";

        try {
            $result = \DB::queryFirstRow($q, $search);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function searchField(){
        global $self;

        $search = new \WhereClause('or');
        if($_SESSION['search_referensi']){
            foreach($_SESSION['search_referensi'] as $x){
                $id = $x;
                $search->add("FIND_IN_SET('{$id}', parent.referensi_id)");
            }
        }

        if($_SESSION['search_type']){
            foreach($_SESSION['search_type'] as $x){
                $type = $x;
                $search->add("parent.type = '{$type}'");
            }
        }

        if($_SESSION['search_keyword']){
            $nama = trim($_SESSION['search_keyword']);
            $search->add("parent.nama LIKE '%{$nama}%'");
        }

        if($_SESSION['search_jenis']){
            $nama = trim($_SESSION['search_jenis']);
            $search->add("parent.jenis LIKE '%{$nama}%'");
        }

        return $search;
    }

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT satuan.nama as satuan, parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.jenis, parent.jenis_spasial, urusan.nama as urusan, satuan.rekap,
                        kd.sifat, pertumbuhan.nama as pertumbuhan, sd.definisi,
                        member_create.fullname as user_buat,
                        member_edit.fullname as user_ubah,
                        parent.created_at as tanggal_buat,
                        parent.modify_at as tanggal_ubah
                        FROM {$this->tbl->table} parent
                        LEFT JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->table} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
                        LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = parent.urusan_id
                        LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                        LEFT JOIN {$this->tbl->member} member_create ON member_create.account_id = parent.created_by
                        LEFT JOIN {$this->tbl->member} member_edit ON member_edit.account_id = parent.modify_by
                        LEFT JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                        WHERE parent.id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getReferensiById($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->ref_referensi} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function getHistoryDataById($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->table} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function rollbackData($id){
        global $doc, $self;

        $response = array(
            'class'         => 'success',
            'callback'      => 'infoSnackbar',
            'notification'  => 'Data Berhasil dipulihkan'
        );
        try {
            $data = $this->getHistoryDataById($id);
            $data['id'] = $data['daftar_data_id'];
            unset($data['deleted_at']);
            unset($data['deleted_by']);
            unset($data['daftar_data_id']);

            \DB::insert($this->tbl->daftar_data, $data);

            $response = $this->del($id);
        }catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Save Data: %s", $e->getMessage())
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Save Data: %s", $e->getMessage())
            ];
        }

        return $response;
    }

    function del($id){
        global $doc, $self;

        try {
            \DB::delete($this->tbl->table, "id=%i", $id);

            $response = array(
                'class'         => 'success',
                'callback'      => 'infoSnackbar',
                'notification'  => 'Data Berhasil dipulihkan'
            );
        }catch (\MeekroDBException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Delete: %s", $e->getMessage())
            ];
        }catch (\Exception $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf("Error Delete: %s", $e->getMessage())
            ];
        }
        return $response;
    }
}