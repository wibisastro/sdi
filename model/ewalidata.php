<?php

namespace App\sdi\model;

use DB;
use App\sdi\lib\DSSDClient;
use App\sdi\lib\DSSDClientException;
use App\sdi\lib\PushDSSDPayload;

class ewalidata extends \Gov2lib\crudHandler
{
    private string $kodepemda;
    private string $apikey;
    private DSSDClient $client;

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
        $this->kodepemda = $this->getKodePemda();
        $apiKey = $this->getApiKey();

        $this->client = new DSSDClient($apiKey);

        $this->tbl->table=$this->tbl->daftar_data;
        $this->tbl->dataset=$this->tbl->dataset;
        $this->tbl->instansi=$this->tbl->instansi;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->history_ewalidata=$this->tbl->history_ewalidata;
        $this->tbl->member=$this->tbl->member;
        $this->tbl->options=$this->tbl->options;
    }

    function loadTable (): void
    {
        global $self;
        
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
    }

    public function getApiKey()
    {
        global $self;

        $response = [];
        try {
            $query = "SELECT * FROM {$this->tbl->options} WHERE nama='API Key'";
            $response = \DB::queryFirstRow($query)['value'];
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }

        return $response;
    }

    public function getKodePemda()
    {
        global $self;

        $response = [];
        try {
            $query = "SELECT * FROM {$this->tbl->options} WHERE nama='Kode Pemda'";
            $response = \DB::queryFirstRow($query)['value'];
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }

        return $response;
    }

    function browse ($scroll): array
    {
        global $self, $config;

        $limit = $this->scroll((int)($scroll ?? 1));
        $dsnId = (int) $this->dsn_id;
        $activeYear = $self->opt->get(['nama' => 'Tahun E-Walidata'])['value'];
        $approval = $self->opt->get(['nama' => 'Tampilkan yang approve saja'])['value'];
        $kabId = trim($config->domain->attr['id']);

        $result = [];
        try {
            $conditions = [];

            if ($approval == 1) {
                $conditions[] = "status.nama = 'approved'";
            }

            if ($dsnId) {
                $conditions[] = "parent.opd_id = {$dsnId}";
            }

            $whereClause = '';
            if (!empty($conditions)) {
                $whereClause = 'WHERE ' . implode(' AND ', $conditions);
            }

            $q = "SELECT parent.id, parent.kodeindikator, parent.nama, opd.nama as opd, dataset.nilai as data, satuan.nama as satuan,
                    COALESCE(status.nama, 'pending') as status,
                    (SELECT pushed_at FROM {$this->tbl->history_ewalidata}
                        WHERE daftar_data_id=parent.id AND periode_tahun={$activeYear} 
                        ORDER BY pushed_at DESC LIMIT 1) as pushed_at,
                    (SELECT member.fullname FROM {$this->tbl->history_ewalidata}
                        JOIN {$this->tbl->member} ON member.account_id = pushed_by
                        WHERE daftar_data_id=parent.id AND periode_tahun={$activeYear} 
                        ORDER BY pushed_at DESC LIMIT 1) as pushed_by
                    FROM {$this->tbl->table} parent
                    JOIN {$this->tbl->instansi} opd ON opd.id = parent.opd_id
                    LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = parent.satuan_id
                    LEFT JOIN {$this->tbl->dataset} dataset ON 
                        dataset.daftar_data_id = parent.id AND 
                        dataset.level_label = 'kabupaten' AND
                        dataset.nilai IS NOT NULL AND
                        dataset.kab_id = {$kabId} AND
                        dataset.periode_tahun = {$activeYear}
                    -- #11193: status gabungan kabupaten dari tabel telaah (Pendukung + Daerah), dulu status_daftar_data
                    -- #11220: keputusan kecamatan/desa ikut: satu rejected → kabupaten rejected; approved hanya bila
                    -- kabupaten approved kedua jenjang dan tidak ada keputusan bawah yang belum approved
                    LEFT JOIN (SELECT t.daftar_data_id,
                                      CASE WHEN SUM(t.review = 'rejected') > 0 THEN 'rejected'
                                           WHEN SUM(t.level_label = 'kabupaten' AND t.review = 'approved') >= 2
                                            AND SUM(t.level_label <> 'kabupaten' AND t.review <> 'approved') = 0 THEN 'approved'
                                           ELSE 'pending' END AS nama
                                 FROM {$this->tbl->telaah} t
                                WHERE t.periode_tahun = {$activeYear} AND t.jenjang IN ('pendukung', 'daerah')
                                  AND ((t.level_label = 'kabupaten' AND t.wilayah_id = {$kabId})
                                    OR t.level_label IN ('kecamatan', 'kelurahan'))
                                GROUP BY t.daftar_data_id) status ON status.daftar_data_id = parent.id
                    {$whereClause} LIMIT %l";
            $result = \DB::query($q, $limit);
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    function getCount($id): mixed {
        global $uri,$config,$self;

        $dsnId = (int) $this->dsn_id;
        try {
            $where = "";
            if($dsnId){
                $where = "WHERE opd_id={$dsnId}";
            }

            $_query ="SELECT COUNT(*) as totalRecord FROM {$this->tbl->table} {$where}";
            $_response = DB::queryFirstRow($_query);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    function getDatasetById($id) {
        global $uri,$config,$self;

        $activeYear = $self->opt->get(['nama' => 'Tahun E-Walidata'])['value'];
        $kabId = trim($config->domain->attr['id']);

        try {
            $_query ="SELECT * FROM {$this->tbl->dataset} WHERE daftar_data_id=%i AND level_label='kabupaten' AND periode_tahun=%i AND kab_id=%i";
            $_response = DB::queryFirstRow($_query, $id, $activeYear, $kabId);
        } catch (\MeekroDBException $e) {
			$this->exceptionHandler($e->getMessage().":".$uri);
		}
	    return $_response;
    }

    public function push($id){
        global $self;

        try {
            $accountId = $self->ses->val['account_id'];
            $activeYear = $self->opt->get(['nama' => 'Tahun E-Walidata'])['value'];
            $optNama = $self->opt->get(['nama' => 'Nama Produsen Data']);
            $optEmail = $self->opt->get(['nama' => 'Email Produsen Data']);
            $dataset = $this->getDatasetById($id);

            $getData = \DB::queryFirstRow("SELECT * FROM {$this->tbl->table} WHERE id=%i", $id);
            $payloadData = [
                [
                    'kodeindikator' => $getData['kodeindikator'],
                    'kodepemda' => $this->kodepemda,
                    'tahun' => $activeYear,
                    'data' => $dataset['nilai'],
                    'produsen_data' => $optNama['value'],
                    'produsen_data_email' => $optEmail['value'],
                ]
            ];

            $payload = new PushDSSDPayload($payloadData);
            $response = $this->client->push($payload);

            $param = [
                'daftar_data_id' => $id,
                'periode_tahun' => $activeYear,
                'pushed_at' => new \DateTime(),
                'pushed_by' => $accountId
            ];
            \DB::insert($this->tbl->history_ewalidata, $param);

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Push Data Selesai !'
            ];
        } catch (DSSDClientException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        } catch (\MeekroDBException $DBException) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $DBException->getMessage()
            ];
        }

        return $response;
    }

    public function disable($id, $notes){
        global $self;

        $accountId = $self->ses->val['account_id'];
        $activeYear = $self->opt->get(['nama' => 'Tahun E-Walidata'])['value'];

        try {
            $getDssd = \DB::queryFirstRow("SELECT * FROM {$this->tbl->table} WHERE id=%i", $id);
            $payloadData = [
                [
                    'kodeindikator' => $getDssd['kodeindikator'],
                    'catatan' => $notes
                ]
            ];

            $payload = new PushDSSDPayload($payloadData);
            $response = $this->client->disable($payload);

            $param = [
                'daftar_data_id' => $id,
                'periode_tahun' => $activeYear,
                'pushed_at' => new \DateTime(),
                'pushed_by' => $accountId
            ];
            \DB::insert($this->tbl->history_ewalidata, $param);

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Disable Data Selesai !'
            ];
        } catch (DSSDClientException $e) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        } catch (\MeekroDBException $DBException) {
            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $DBException->getMessage()
            ];
        }

        return $response;
    }
}