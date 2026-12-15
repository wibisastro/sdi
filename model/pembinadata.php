<?php

namespace App\sdi\model;

use DB;
use App\sdi\model\index;

class pembinadata extends \Gov2lib\crudHandler
{
    use \App\sdi\lib\TelaahTrait;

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
            $kab = (int) trim((string) $config->domain->attr['id']);
            // #11193: keputusan Pembina = tabel telaah jenjang 'pembina' di tingkat kabupaten (dulu telaah_pembina_data)
            $_query ="SELECT parent.id, parent.opd_id, parent.nama, parent.jenis, kl.nama as opd, satuan.nama as satuan,
                    COALESCE(tp.review, 'pending') as status,
                    tp.review as approval, tp.catatan as approval_note, 1 as pendukung
                    FROM {$this->tbl->daftar_data} parent
                    JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                    JOIN {$this->tbl->instansi} kl ON kl.id = parent.opd_id
                    LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    LEFT JOIN {$this->tbl->telaah} tp
                            ON tp.daftar_data_id = parent.id
                            AND tp.periode_tahun = %i
                            AND tp.level_label = 'kabupaten'
                            AND tp.wilayah_id = %i
                            AND tp.jenjang = 'pembina'
                    $where
                    LIMIT $scrolled";

            $_response = DB::query($_query, (int) $activeYear, $kab);

            // badge kolom telaah (semua jenjang di kabupaten) + info tampilan modal approval
            $wilayahKab = ['id' => $kab, 'parent_id' => 0, 'level_label' => 'kabupaten'];
            $efektif = $this->telaahEfektif(array_column($_response, 'id'), (int) $activeYear, $wilayahKab);
            foreach ($_response as &$row) {
                $row['detail_telaah'] = $this->telaahBadge($efektif[(int) $row['id']] ?? [], (string) $row['jenis']);
                $row['penelaah'] = 'Pembina Data';
                $row['bebas_syarat'] = true; // Pembina menelaah standar data tanpa menunggu Walidata Pendukung
            }
            unset($row);

        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    /**
     * Penelaah menu Pembina Data: instansi sesi (BPS untuk Statistik, Bappeda untuk Spasial) sebagai jenjang pembina.
     * Instansi penugasan sesi WAJIB instansi pembina (dibaca dari tabel penugasan, lib/PenjagaData); selain itu
     * penelaah_id = 0 sehingga simpanTelaah() menolak — syarat yang sama dengan gerbang index() pembinadata.
     */
    public function penelaahPembina(): array
    {
        global $self;
        $tag = (array) ($self->ses->val['data_tagging_opd'] ?? []);
        $akses = \App\sdi\lib\PenjagaData::akses();
        $sah = \App\sdi\lib\PenjagaData::pembina($akses)
            && in_array($akses['role'], ['admin', 'webmaster'], true)
            && (int) $akses['instansi']['id'] === (int) ($tag['id'] ?? 0);
        return [
            'jenjang' => 'pembina',
            'penelaah_id' => $sah ? (int) $tag['id'] : 0,
            'label' => 'Pembina Data',
            'saring_opd' => 0,
            'kecamatan' => null,
        ];
    }

    /** Jenis data yang ditelaah sesi ini di menu Pembina Data. */
    public function jenisPembina(): string
    {
        global $self;
        return (($self->ses->val['data_tagging_opd']['portal'] ?? '') == 'bps') ? 'Statistik' : 'Spasial';
    }

    function getColumnTelaah ($id, $opdId)
    {
        global $config;
        $kab = (int) trim((string) $config->domain->attr['id']);
        $ef = $this->telaahEfektif([(int) $id], (int) $this->opt->getActiveYear(),
            ['id' => $kab, 'parent_id' => 0, 'level_label' => 'kabupaten']);
        return $this->telaahBadge($ef[(int) $id] ?? [], $this->jenisPembina());
    }

    /**
     * Total baris untuk paginasi — harus sama dengan himpunan browse() (JOIN standar_data + instansi, filter jenis).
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