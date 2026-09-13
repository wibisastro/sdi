<?php namespace App\sdi\model;

class copy extends \Gov2lib\crudHandler {

    function __construct () {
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
        $this->tbl->history_dataset = $this->tbl->history_dataset;
	}

    function count(){
        global $doc, $self;

        try {
            $_query ="SELECT COUNT(id) as total FROM {$this->tbl->dataset} ";
            $_response = \DB::queryFirstRow($_query);
        } catch (\MeekroDBException $DBException) {
            $this->exceptionHandler($DBException->getMessage());
        }
        return $_response;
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
            
            $query = "SELECT * FROM {$this->tbl->dataset} LIMIT {$limit} OFFSET {$offset}";
            $result = \DB::query($query);

            foreach($result as $row){
                if($row['level_label'] == 'kabupaten'){
                    $wilayahId = $row['kab_id'];
                }else if($row['level_label'] == 'kecamatan'){
                    $wilayahId = $row['kec_id'];
                }else{
                    $wilayahId = $row['kel_id'];
                }

                $data = [
                    'daftar_data_id' => $row['daftar_data_id'],
                    'wilayah_id' => $wilayahId,
                    'level_label' => $row['level_label'],
                    'nilai' => $row['nilai'],
                    'created_at' => $row['created_at'],
                    'created_by' => $row['created_by'],
                    'periode_tahun' => $row['periode_tahun']
                ];

                $exists = \DB::queryFirstRow("SELECT id FROM {$this->tbl->history_dataset}
                                        WHERE daftar_data_id=%i
                                            AND wilayah_id=%i 
                                            AND level_label=%s 
                                            AND periode_tahun=%i",
                                        $row['daftar_data_id'], $wilayahId, $row['level_label'], $row['periode_tahun']);

                if(empty($exists)){
                    \DB::insert($this->tbl->history_dataset, $data);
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
?>
