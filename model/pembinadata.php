<?php

namespace App\sdi\model;

use DB;
use App\sdi\model\index;

class pembinadata extends \Gov2lib\crudHandler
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
        $this->tbl->daftar_data=$this->tbl->daftar_data;
        $this->tbl->standar_data=$this->tbl->standar_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->instansi=$this->tbl->instansi;
        $this->tbl->status=$this->tbl->status_pembina_data;
        $this->tbl->telaah=$this->tbl->telaah_pembina_data;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
    }

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100); // ≤ scrollInterval (100), lihat pembinadata.php
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $permission = index::getPermissionCrud();
        $GLOBALS['vueData']['readonly'] = $permission['readonly'];
    }

    function browse($scrolls) {
        global $uri,$config,$self;

        $scrolled=$this->scroll((int)($scrolls ?? 1));
        $activeYear = $this->opt->getActiveYear();
        $dataTaggingOpd =  $self->ses->val['data_tagging_opd'];

        $where = "";
        if($dataTaggingOpd['portal'] == 'bps'){
            $where = "WHERE parent.jenis = 'Statistik'";
        }else{
            $where = "WHERE parent.jenis = 'Spasial'";
        }

        try {
            $_query ="SELECT parent.id, parent.opd_id, parent.nama, parent.jenis, kl.nama as opd, satuan.nama as satuan,
                    IF(status.nama, status.nama, 'pending') as status,
                    approval.review as approval, approval.notes as approval_note, 1 as pendukung
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                    JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
                    LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    LEFT JOIN {$this->tbl->status} status
                            ON status.daftar_data_id = parent.id
                            AND status.opd_id = parent.opd_id
                            AND status.periode_tahun = '{$activeYear}'
                    LEFT JOIN {$this->tbl->telaah} approval
                            ON approval.transaction_id = parent.id
                                AND approval.opd_id = parent.opd_id
                                AND approval.status = 'active'
                                AND approval.periode_tahun = '{$activeYear}'
                    $where
                    LIMIT $scrolled";

            $_response = DB::query($_query);

            // $_response = [];
            // foreach($result as $key => $value){
            //     $_response[$key] = $value;
            //     // $_response[$key]['detail_telaah'] = $this->getColumnTelaah($value);
            // }

        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getColumnTelaah ($id, $opdId)
    {
        global $uri, $self;

        $activeYear = $this->opt->getActiveYear();

        $result = [];
        $q = "SELECT kl.nama AS opd, telaah.penelaah_nama as walidata, telaah.review 
                FROM {$this->tbl->telaah} telaah
                LEFT JOIN {$this->tbl->instansi} kl ON kl.id = telaah.penelaah_id
                WHERE telaah.status='active'
                    AND telaah.transaction_id=%i
                    AND telaah.opd_id=%i
                    AND telaah.periode_tahun = '{$activeYear}'";

        try {
            $result = \DB::query($q, $id, $opdId);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().':'.$uri);
        }

        return $result;
    }

    /**
     * Total baris untuk paginasi — harus sama dengan himpunan browse() (JOIN standar_data + kementerian, filter jenis).
     * #11194: dulu SELECT id FROM {$this->tbl->table} (tidak pernah di-set di model ini → SQL tanpa nama tabel → galat
     * ditelan) lalu count() di PHP.
     */
    function getCounts ()
    {
        global $self;

        $result = ['totalRecord' => 0];
        try {
            $dataTaggingOpd = $self->ses->val['data_tagging_opd'];
            $jenis = (($dataTaggingOpd['portal'] ?? '') == 'bps') ? 'Statistik' : 'Spasial';

            $result['totalRecord'] = (int) \DB::queryFirstField(
                "SELECT COUNT(*) FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                    JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
                  WHERE parent.jenis = %s", $jenis);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function getOpd($id){
        global $doc, $self;

        try {
            $_query ="SELECT * FROM {$this->tbl->instansi} WHERE id=%i";
            $_response = \DB::queryFirstRow($_query, $id);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
    }

    function save_approval ($data)
    {
        $insert_id = 0;
        try {
            \DB::insert($this->tbl->telaah, $data);
            $insert_id = \DB::insertId();
        } catch (\MeekroDBException $e) {
            $insert_id['class'] = 'danger';
            $insert_id['callback'] = 'infoSnackbar';
            $insert_id['notification'] = $e->getMessage();
        }
        return $insert_id;
    }

    function archive_old_approval ($new_approval_id, $approval_item)
    {
        global $uri, $self;

        $activeYear = $this->opt->getActiveYear();

        $affected_rows = 0;
        try {
            \DB::update($this->tbl->telaah, array('status'=>'archived'),
                "id!=%i AND transaction_id=%i AND opd_id=%i AND penelaah_id=%i AND status=%s AND periode_tahun='{$activeYear}'",
                $new_approval_id,
                $approval_item['transaction_id'],
                $approval_item['opd_id'],
                $approval_item['penelaah_id'],
                'active');
            $affected_rows = \DB::affectedRows();
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage() . " : ". $uri);
        }
        return $affected_rows;
    }

    function saveStatusPembinaData ($data)
    {
        global $uri;
        
        $activeYear = $this->opt->getActiveYear();

        $affected_rows = 0;
        try {
            $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->status}
                                        WHERE daftar_data_id=%i AND opd_id=%i AND periode_tahun='{$activeYear}'",
                                        $data['daftar_data_id'], $data['opd_id']);
            if ($exists) {
                \DB::update($this->tbl->status, $data, 'id=%i', $exists['id']);
            } else {
                \DB::insert($this->tbl->status, $data);
            }

            $affected_rows += \DB::affectedRows();
        } catch (\MeekroDBException $e) {
            $affected_rows['class'] = 'danger';
            $affected_rows['callback'] = 'infoSnackbar';
            $affected_rows['notification'] = $e->getMessage();
        }
        return $affected_rows;
    }

    function get_approval_history ($id) {
        global $uri;

        $activeYear = $this->opt->getActiveYear();

        $results = array(
            'fields' => ['timestamp', 'penelaah', 'member', 'review', 'note'],
            'data' => []
        );

        $query = "SELECT telaah.created_at as timestamp, kl.nama as penelaah,
                        telaah.created_name AS member, telaah.review, telaah.notes AS note
                    FROM {$this->tbl->daftar_data} t1
                    LEFT JOIN {$this->tbl->telaah} telaah
                        ON telaah.transaction_id = t1.id
                        AND telaah.periode_tahun='{$activeYear}'
                    LEFT JOIN {$this->tbl->instansi} kl ON kl.id = telaah.penelaah_id
                    WHERE t1.id=%i
                    ORDER BY telaah.created_at DESC
        ";

        try {
            $results['data'] = \DB::query($query, $id);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage().":".$uri);
        }
        return $results;
    }

    public function getDetail($id){
        global $doc, $self;

        $response = [];
        try {
            $_query ="SELECT parent.jadwal_rilis, parent.periode, parent.referensi_id,
                        parent.type, parent.formula, parent.cara_hitung,
                        parent.jenis, parent.urusan, kd.sifat, member.fullname as member,
                        pertumbuhan.nama as pertumbuhan,
                        parent.created_at as tanggal_buat
                        FROM {$this->tbl->daftar_data} parent
                        JOIN {$this->tbl->sifat_data} kd ON kd.id = parent.sifat_data_id
                        LEFT JOIN {$this->tbl->member} member ON member.account_id = parent.created_by
                        LEFT JOIN {$this->tbl->daftar_data} pertumbuhan ON pertumbuhan.id = parent.pertumbuhan_id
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
}