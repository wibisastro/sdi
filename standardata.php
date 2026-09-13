<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class standardata extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=300;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/standardata.json");
        $self->ses->authenticate('admin');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Standar Data');
        $self->loadTable();
        $self->content();
    }

    function fields () {
        global $self;
        return $self->fields;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);
        return $response;
    }

    function count ($vars) {
        global $self;
        $response=$self->getCounts($vars['id']);
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $self->ses->val['standar_data_scroll'] = $vars['scroll'];
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars['scroll']);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function update () {
        global $self;

        $accountId = $self->ses->val['account_id'];

        if($_POST['standar_data_id']){
            $data = [
                'id' => $_POST['standar_data_id'],
                'daftar_data_id' => $_POST['daftar_data_id'],
                'definisi' => $_POST['definisi'],
                'klasifikasi' => $_POST['klasifikasi'],
                'ukuran' => $_POST['ukuran'],
                'dasar_rujukan' => $_POST['dasar_rujukan'],
                'modify_by' => $accountId
            ];
            $response=$self->postUpdate($data);
        }else{
            $data = [
                'daftar_data_id' => $_POST['daftar_data_id'],
                'definisi' => $_POST['definisi'],
                'klasifikasi' => $_POST['klasifikasi'],
                'ukuran' => $_POST['ukuran'],
                'dasar_rujukan' => $_POST['dasar_rujukan'],
                'created_by' => $accountId
            ];
            $response=$self->postAdd($data);
        }

        return $response;
    }

    function detail ($vars): array
    {
        global $self, $doc;
        $data = $self->getDetail($vars['id']);
        return $doc->responseGet($data);
    }

    function permission() {
        $permission = [
            'canAdd' => false,
            'canEdit' => true,
            'canDelete' => false
        ];

        return $permission;
    }

    function getDataWebgrid ($vars)
    {
        global $self, $doc;

        $scroll = $self->ses->val['standar_data_scroll'];

        $data = $self->browse($scroll);

        $list = [];
        $listKlasifikasi = [];
        foreach($data as $key => $value){
            $klasifikasi = $self->getAllKlasifikasi($value['daftar_data_id']);

            foreach($klasifikasi as $i => $x){
                $listKlasifikasi[$key][$i] = $x['nama_klasifikasi'];
            }

            $list[$key] = [
                $value['standar_data_id'],
                $value['daftar_data_id'],
                $value['konsep_data'],
                $value['satuan'],
                $value['definisi'],
                $value['klasifikasi'],
                $value['ukuran'],
                $value['dasar_rujukan']
            ];
        }

        $response = [
            'list' => $list,
            'klasifikasi' => $listKlasifikasi
        ];

        return $doc->responseGet($response);
    }

    function save () 
    {
        global $self, $doc;

        $vars = $_POST['data'];

        $data = $vars['data'];

        $this->validate($data);

        $response = [];
        if(!$doc->error){
            $response = $self->save($data);
        }

        return $doc->responseGet($response);
    }

    function validate($list)
    {
        global $self;

        try{
            foreach ($list AS $index => $row) {
                $definisi = trim($row[4]);
                $klasifikasi = trim($row[5]);
                $ukuran = trim($row[6]);
                $rujukan = trim($row[7]);

                $getAllKlasifikasi = $self->getAllKlasifikasi($row[1]);
                $listKlasifikasi = [];
                foreach($getAllKlasifikasi as $i => $x){
                    $listKlasifikasi[$i] = $x['nama_klasifikasi'];
                }

                $strListKlasifikasi = implode(',', $listKlasifikasi);

                $fields = [
                    'definisi' => $definisi,
                    'klasifikasi' => $klasifikasi,
                    // 'ukuran' => $ukuran,
                    // 'rujukan' => $rujukan
                ];

                $rules = [
                    'definisi' => 'required',
                    'klasifikasi' => 'in:'.$strListKlasifikasi,
                    // 'ukuran' => 'required',
                    // 'rujukan' => 'required'
                ];

                $messages = [
                    'definisi.required' => sprintf('Definisi baris ke=%s wajib diisi', $index + 1),
                    // 'klasifikasi.required' => sprintf('Klasifikasi baris ke=%s wajib diisi', $index + 1),
                    'klasifikasi.in' => sprintf('Klasifikasi baris ke=%s tidak valid', $index + 1),
                    // 'ukuran.required' => sprintf('Ukuran baris ke=%s wajib diisi', $index + 1),
                    // 'rujukan.required' => sprintf('Dasar Rujukan baris ke=%s wajib diisi', $index + 1)
                ];

                foreach($fields as $key => $value){
                    $arrRules = explode('|', $rules[$key]);
                    foreach($arrRules as $i => $x){
                        $keyMessage = sprintf('%s.%s', $key, $x);
                        if(
                            (!$value && $x == 'required') || 
                            (!is_numeric($value) && $x == 'numeric') || 
                            (strlen($value) != 16 && $x == 'digit')
                        ){
                            throw new \Exception(sprintf('PENDING:%s', $messages[$keyMessage]));
                        }

                        // validate in
                        $strIn = preg_quote('in', '~');
                        $keyRuleIn = array_keys(preg_grep('~' . $strIn . '~', $arrRules))[0];

                        if($keyRuleIn){
                            $getRuleIn = $arrRules[$keyRuleIn];

                            $arrRuleIn = explode(':', $getRuleIn);
                            $valueRuleIn = explode(',', $arrRuleIn[1]);

                            if(!in_array($value, $valueRuleIn)){
                                $keyMessage = sprintf('%s.%s', $key, $arrRuleIn[0]);
                                throw new \Exception(sprintf('PENDING:%s', $messages[$keyMessage]));
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $this->exceptionHandler($e->getMessage());
        }
    }
}