<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class interopdata extends \Gov2lib\api {

    public $IS_DEV;
    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=300;
        $self->ses->authenticate('admin');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Interop Data');
        $self->loadTable();
        $self->content();
    }

    function count ($vars) {
        global $self;
        $response=$self->getCounts($vars['id']);
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $self->ses->val['interop_data_scroll'] = $vars['scroll'];
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars['scroll']);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function detail ($vars): array
    {
        global $self, $doc;
        $data = $self->getDetail($vars['id']);
        return $doc->responseGet($data);
    }

    function getDataWebgrid ($vars)
    {
        global $self, $doc;

        $scroll = $self->ses->val['interop_data_scroll'];

        $data = $self->browse($scroll);

        $list = [];
        foreach($data as $key => $value){
            $auth = null;
            if($value['authtentication']){
                if($value['authtentication'] == 'true'){
                    $auth = 'Ya';
                }else{
                    $auth = 'Tidak';
                }
            }

            $list[$key] = [
                $value['interop_data_id'],
                $value['daftar_data_id'],
                $value['konsep_data'],
                $value['satuan'],
                $value['protocol'],
                $value['data_endpoint'],
                $auth,
                $value['authorization_endpoint'],
                $value['format'],
                $value['size'],
                $value['keterangan']
            ];
        }

        return $doc->responseGet($list);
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
                $protocol = trim($row[4]);
                $dataEndpoint = trim($row[5]);
                $auth = trim($row[6]);
                $authEndpoint = trim($row[7]);
                $format = trim($row[8]);
                $size = trim($row[9]);

                $fields = [
                    'protocol' => $protocol,
                    'dataEndpoint' => $dataEndpoint,
                    'auth' => $auth,
                    'authEndpoint' => $authEndpoint,
                    'format' => $format,
                    'size' => $size
                ];

                $rules = [
                    'protocol' => 'required|in:http,ftp,soap',
                    'dataEndpoint' => 'required',
                    'auth' => 'required|in:Ya,Tidak',
                    'authEndpoint' => 'required',
                    'format' => 'required|csv,json,xml',
                    'size' => 'required',
                ];

                $messages = [
                    'protocol.required' => sprintf('Protocol baris ke=%s wajib diisi', $index + 1),
                    'protocol.in' => sprintf('Protocol baris ke=%s tidak valid', $index + 1),

                    'dataEndpoint.required' => sprintf('Data Endpoint baris ke=%s wajib diisi', $index + 1),

                    'auth.required' => sprintf('Auth baris ke=%s wajib diisi', $index + 1),
                    'auth.in' => sprintf('Auth baris ke=%s tidak valid', $index + 1),

                    'authEndpoint.required' => sprintf('Auth Endpoint baris ke=%s wajib diisi', $index + 1),

                    'format.required' => sprintf('Format baris ke=%s wajib diisi', $index + 1),
                    'format.in' => sprintf('Format baris ke=%s tidak valid', $index + 1),

                    'size.required' => sprintf('Size baris ke=%s wajib diisi', $index + 1),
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
                            throw new \Exception(sprintf('ERROR:%s', $messages[$keyMessage]));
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
                                throw new \Exception(sprintf('ERROR:%s', $messages[$keyMessage]));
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