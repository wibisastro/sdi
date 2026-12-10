<?php

namespace App\sdi\model;

use App\sdi\lib\DSSDClient;
use App\sdi\lib\DSSDClientException;
use App\sdi\lib\GetDSSDParameter;
use App\sdi\lib\PushDSSDPayload;
use App\sdi\lib\PushDSSDParameter;
use App\sdi\lib\Rahasia;

class ewalidata_ref_dssd extends basemodel
{
    /**
     * Kodee pemda.
     * @var string
     */
    private string $kodepemda;

    /**
     * API Key.
     * @var string
     */
    private string $apikey;

    private DSSDClient $client;

    /**
     * Data to be inserted.
     * @var array
     */
    private array $insert_data = [];

    /**
     * Data to be updated.
     * @var array
     */
    private array $update_data = [];

    /**
     * Hold the sync timestamp.
     * @var int
     */
    private int $sync_timestamp = 0;

    private $new;
    private $updated;
    private $skipped = 0;

    public function __construct()
    {
        parent::__construct();
        $this->kodepemda = "6402";
        $this->apikey = Rahasia::baca('SDI_DSSD_API_KEY', 'dssd.secret');
        if ($this->apikey === '') { error_log('sdi.ewalidata_ref_dssd: SDI_DSSD_API_KEY / xml/dssd.secret belum dikonfigurasi'); }
        $this->client = new DSSDClient($this->apikey);

        $this->tbl->table = $this->tbl->dssd_ref;
        $this->tbl->daftar_data = $this->tbl->daftar_data;
        $this->tbl->standar_data = $this->tbl->standar_data;
        $this->tbl->ref_satuan = $this->tbl->ref_satuan;
        $this->tbl->ref_urusan = $this->tbl->ref_urusan;
    }

    public function browse($vars)
    {
        $limit = $this->scroll((int)($vars['scroll'] ?? 1));

        $query = "SELECT * FROM {$this->tbl->table} 
            ORDER BY kodeindikator desc LIMIT {$limit}";

        try {
            $data = \DB::query($query);
            return $data;
        } catch (DSSDClientException $e) {
            return [
                'status' => $e->getCode(),
                'message' => $e->getMessage()
            ];
        }
    }

    public function get($vars)
    {
        $query = "SELECT * FROM {$this->tbl->table} WHERE id = %i";

        try {
            return  \DB::queryFirstRow($query, $vars['id']);
        } catch(\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
            return [
                'status' => 404,
                'message' => 'Data not found'
            ];
        }
    }

    public function setTable()
    {
        global $self;

        $role = $self->ses->val['userRole'];

        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;

        $GLOBALS['vueData']['syncIsLoading'] = false;
        $GLOBALS['vueData']['getUrl'] = 'ewalidata_ref_dssd/sync';

         //---gov2formfield
        $GLOBALS['vueData']['fieldurl'] = $this->className.'/fields'; //<-overwrite default

        $GLOBALS['vueMethods'] .= '
            sync: function(){
                this.syncIsLoading = true;
            },
        ';
    }

    /**
     * Sync ref_dssd tables with DSSD Reference
     * @param int $page
     * @param int $size
     * @param int $total
     * @return null|array
     */
    public function sync(int $page = 1, int $size = 10000, $sync_timestamp = 0)
    {
        global $doc;

        $this->sync_timestamp = $sync_timestamp > 0 ? $sync_timestamp : time();

        $errs = null;
    
        try {
            $getParameter = new GetDSSDParameter($this->kodepemda, $page, $size);
            $data = $this->client->GetDSSDReference($getParameter);

            foreach ($data as $row) {
                $this->syncRow($row);
            }

            $this->process_sync_data();

            if (count($data) > 0) {
                return $this->sync($page+1, $size, $this->sync_timestamp);
            }

            $this->updateLastSyncTimestamp();

        } catch (DSSDClientException $e) {

            $errs = [
                'status' => $e->getCode(),
                'message' => $e->getMessage()
            ];
        } catch (\MeekroDBException $DBException) {
            $errs = [
                'status' => 500,
                'message' => $DBException->getMessage()
            ];
        }

        if (!is_null($errs)) {
           $doc->exceptionHandler(join(':', [$errs['status'], $errs['message']]));
           return $errs;
        }
        
        $now = time();
        $elapsed = $now - $this->sync_timestamp;
        $elapsedStr = $this->get_elapsed_timestring($elapsed);
        return [
            'status' => 200,
            'message' => "Sync success in {$elapsedStr}",
            'data' => [
                'new' => $this->new,
                'updated' => $this->updated,
                'skipped' => $this->skipped,
                'total' => $this->new + $this->updated
            ]
        ];
    }

    /**
     * Sync the row data from DSSD Reference API.
     * @param array $row
     * @return void
     */
    public function syncRow(array $row)
    {
        $last_sync = $this->getLastSyncTimestamp();

        // if theres no record, insert all
        if (is_null($last_sync)) {

            // the api client automatically sign id field. remove it.
            unset($row['id']);
            
            // encode array to json
            $row['mendukung_subkegiatan'] = json_encode($row['mendukung_subkegiatan']);

            $this->push_insert($row);
            return;
        };

        // skip if local last sync timestamp is greater than the last update timestamp.
        if ($last_sync >= strtotime($row['lastupdate'])) {
            $this->skipped += 1;
            return;
        }

        $local_row = $this->get_by_kodeindikator($row['kodeindikator']);

        if (is_null($local_row)) {
            $this->push_insert($row);
            return;
        }
        
        if (!$this->uptodate($row, $local_row)) {
            $row['id'] = $local_row['id'];
            $this->push_update($row);
        }
    }

    /**
     * Check if the local row is uptodate.
     * @param array $row fetched from remote
     * @param array $local_row fetched from local
     * @return bool
     */
    private function uptodate(array $row, array $local_row)
    {
        $last_update = strtotime($row['lastupdate']);
        $local_last_update = strtotime($local_row['lastupdate']);

        return $local_last_update >= $last_update;
    }

    /**
     * Push row into insert data.
     * @param array $row
     * @return void
     */
    private function push_insert(array $row)
    {
        array_push($this->insert_data, $row);
    }

    /**
     * Push row into update data.
     * @param array $row
     * @return void
     */
    private function push_update(array $row)
    {
        array_push($this->update_data, $row);
    }

    /**
     * Process sync's inserts and update data.
     * @return void
     */
    private function process_sync_data()
    {
       $new = count($this->insert_data);
       $updated = count($this->update_data);

        if ($new > 0) {
            $this->insert($this->insert_data);
        }

        if($updated > 0) {
            foreach ($this->update_data as $row) {
                $this->update($row);
            }
        }

        $this->new += $new;
        $this->updated += $updated;

        $this->insert_data = [];
        $this->update_data = [];
    }

    private function updateLastSyncTimestamp()
    {
        $query = "UPDATE {$this->tbl->table} SET last_sync = %s";

        \DB::query($query, date('Y-m-d H:i:s', $this->sync_timestamp));
    }

    private function get_by_kodeindikator($kodeindikator)
    {   
        $row = null;

        $query = "SELECT * FROM {$this->tbl->table} WHERE kodeindikator = %s";
        try {
            $row = \DB::queryFirstRow($query, $kodeindikator);
        } catch (\MeekroDBException $DBException) {
            return null;
        }
        return $row;
    }

    /**
     * Insert into local row data.
     * @param mixed $row
     * @return void
     */
    private function insert($row)
    {
        // foreach ($row as $key => $value) {
        //     if (is_null($value)) {
        //        continue;
        //     }

        //     $value['mendukung_subkegiatan'] = json_encode($value['mendukung_subkegiatan']);

        //     try {
        //         \DB::insert($this->tbl->table, $value);
        //     } catch (\MeekroDBException $DBException) {
        //         var_dump($value);exit;
        //     }
        // }
        return \DB::insert($this->tbl->table, $row);
    }

    /**
     * Update local row data.
     * @param mixed $row
     * @return void
     */
    private function update($row)
    {   
        $id = $row['id'];
        unset($row['id']);
        return \DB::update($this->tbl->table, $row, "id=%i", $id);
    }

    /**
     * Get the last sync timestamp from local.
     * @return int|null
     */
    private function getLastSyncTimestamp()
    {
        $last_sync = time();

        $query = "SELECT last_sync FROM {$this->tbl->table} ORDER BY last_sync desc LIMIT 1";
        try {
            $row = \DB::queryFirstRow($query, $kodeindikator);

            if (is_null($row)) {
                return null;
            }

            return strtotime($row['last_sync']);

        } catch (\MeekroDBException $DBException) {
            return $last_sync;
        }
    }

    private function get_elapsed_timestring($timestamp) {
        $hours = floor($timestamp / 3600);
        $minutes = floor(($timestamp % 3600) / 60);
        $seconds = $timestamp % 60;
        
        $result = [];
        if ($hours > 0) {
            $result[] = $hours . ' hour' . ($hours != 1 ? 's' : '');
        }
        if ($minutes > 0) {
            $result[] = $minutes . ' minute' . ($minutes != 1 ? 's' : '');
        }
        if ($seconds > 0) {
            $result[] = $seconds . ' second' . ($seconds != 1 ? 's' : '');
        }
        
        return implode(', ', $result) ?: '0 seconds';
    }

    public function copy($start, $end){
        global $self;

        $response = [];
        $offset = intval($start);
        $limit = intval($end) - intval($start);

        $satuanId = null;
        $urusanId = null;
        try {
            \DB::startTransaction();
            
            $query = "SELECT * FROM {$this->tbl->table} LIMIT {$limit} OFFSET {$offset}";
            $result = \DB::query($query);

            foreach($result as $row){
                $kode = $row['kodeindikator'];
                $nama = $row['uraian_indikator'];
                $definisi = $row['definisi_operasional'];
                $satuan = $row['satuan'];
                $urusan = $row['bidangurusan'];

                if($satuan){
                    $paramSatuan = [
                        'nama' => $satuan,
                        'rekap' => 'akumulasi'
                    ];
    
                    $existsSatuan = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_satuan} WHERE nama=%s", $satuan);
                    if ($existsSatuan) {
                        \DB::update($this->tbl->ref_satuan, $paramSatuan, 'id=%i', $existsSatuan['id']);
                        $satuanId = $existsSatuan['id'];
                    } else {
                        \DB::insert($this->tbl->ref_satuan, $paramSatuan);
                        $satuanId = \DB::insertId();
                    }
                }

                if($urusan){
                    $paramUrusan = [
                        'parent_id' => 0,
                        'level' => 1,
                        'level_label' => 'kategori',
                        'kode' => 1,
                        'nama' => $urusan,
                    ];
    
                    $existsUrusan = \DB::queryFirstRow("SELECT id FROM {$this->tbl->ref_urusan} WHERE nama=%s AND level_label='kategori'", $urusan);
                    if ($existsUrusan) {
                        \DB::update($this->tbl->ref_urusan, $paramUrusan, 'id=%i', $existsUrusan['id']);
                        $urusanId = $existsUrusan['id'];
                    } else {
                        \DB::insert($this->tbl->ref_urusan, $paramUrusan);
                        $urusanId = \DB::insertId();
                    }
                }

                $paramData = [
                    'satuan_id' => $satuanId,
                    'urusan_id' => $urusanId,
                    'nama' => $nama,
                    'jenis' => 'Statistik',
                    'type' => 'angka',
                    'created_by' => $self->ses->val['account_id']
                ];

                $paramStandarData = [
                    'kode' => $kode,
                    'definisi' => $definisi
                ];

                $qExistsData ="SELECT parent.id, sd.id as sd_id
                        FROM {$this->tbl->daftar_data} parent
                        JOIN {$this->tbl->standar_data} sd ON sd.daftar_data_id = parent.id
                        WHERE parent.nama=%s AND sd.kode=%s";
                $existsData = \DB::queryFirstRow($qExistsData, $nama, $kode);
                if ($existsData) {
                    \DB::update($this->tbl->daftar_data, $paramData, 'id=%i', $existsData['id']);

                    $paramStandarData['daftar_data_id'] = $existsData['id'];
                    \DB::update($this->tbl->standar_data, $paramStandarData, 'id=%i', $existsData['sd_id']);
                } else {
                    \DB::insert($this->tbl->daftar_data, $paramData);
                    $dataId = \DB::insertId();

                    $paramStandarData['daftar_data_id'] = $dataId;
                    \DB::insert($this->tbl->standar_data, $paramStandarData);
                }
            }

            $response = [
                'class' => 'success',
                'callback' => 'infoSnackbar',
                'notification' => 'Copy Data Selesai !'
            ];
    
            \DB::commit();
        } catch (\MeekroDBException $e) {
            \DB::rollback();

            $response = [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => $e->getMessage()
            ];
        }
        
        return $response;
    }
}