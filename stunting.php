<?php namespace App\sdi;

class stunting extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/stunting.json");
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $dsn = (string)$self->dsn;
        $opdTagging = $self->getTaggingOpd();

        if($dsn != $opdTagging['opd_portal'] && $self->ses->val['userRole'] != 'webmaster'){
            throw new \Exception("Access Denied: Tidak Ada Penugasan. Mohon minta penugasan ke Admin untuk mengakses OPD ini");
        }

        // $opdDaftardata = $self->getDaftarDataByOpd();
        // if($dsn != $opdDaftardata['opd']){
        //     throw new \Exception("Access Denied: OPD ini tidak bisa akses menu stunting. Mohon minta ke admin");
        // }

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Stunting');
        $self->loadTable();
        $self->content();
    }

    function fields () {
        global $self;
        return $self->fields;
    }

    function count ($vars) {
        global $self;
        $response=$self->getCount((int)($vars['id'] ?? 0));
        return $response;
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

        $data = $self->browse($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function add () {
        global $self;

        unset($_POST['id']);

        $response=$self->postAdd($_POST);
        return $response;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);
        return $response;
    }

    function update () {
        global $self;

        $response=$self->postUpdate($_POST);
        return $response;
    }

    function del () {
        global $self;
        $response=$self->postDel($_POST);
        return $response;
    }

    function detail ($vars): array
    {
        global $self, $doc;

        $data = $self->getRecord($vars['id']);
        return $doc->responseGet($data);
    }

    function getWilayah ($vars)
    {
        global $self, $doc;

        $id = $vars['id'];

        $kecamatan = $self->getKecamatan($id)['data'];
        $kelurahan = $self->getKelurahan($id)['data'];

        $newKel = [];
        foreach($kelurahan as $key => $value){
            $newKel[$key] = $value['nama'];
        }
        $data = [
            'kecamatan' => [$kecamatan['nama']],
            'kelurahan' => $newKel
        ];

        return $doc->responseGet($data);
    }

    function save () 
    {
        global $self, $doc;

        $vars = $_POST['data'];

        $data = $vars['data'];
        $wilayahId = $vars['id'];

        $this->validate($data, $wilayahId);

        $response = [];
        if(!$doc->error){
            $response = $self->save($data, $wilayahId);
        }

        return $doc->responseGet($response);
    }

    function validate($list, $wilayahId)
    {
        global $self;

        $wilayah = $self->getWilayahParentChild($wilayahId)['data'];
        $wilayahKelurahan = $self->getKelurahan($wilayah['kec_id'])['data'];

        $listKel = [];
        foreach($wilayahKelurahan as $x){
            $listKel[] = $x['nama'];
        }
        
        try{
            foreach ($list AS $index => $row) {
                $strListKel = implode(',', $listKel);

                $nik = trim($row[0]);
                $nama = trim($row[1]);
                $jk = trim($row[2]);
                $prov = trim($row[7]);
                $kab = trim($row[8]);
                $kec = trim($row[9]);
                $kel = trim($row[11]);
                $bb_u = trim($row[20]);
                $tb_u = trim($row[21]);
                $bb_tb = trim($row[22]);

                $fields = [
                    'nik' => $nik,
                    'nama' => $nama,
                    'jk' => $jk,
                    'prov' => $prov,
                    'kab' => $kab,
                    'kec' => $kec,
                    'kel' => $kel,
                    'bb_u' => $bb_u,
                    'tb_u' => $tb_u,
                    'bb_tb' => $bb_tb
                ];

                $rules = [
                    'nik' => 'required|numeric|digit',
                    'nama' => 'required',
                    'jk' => 'required|in:P,L',
                    'prov' => 'required|in:KALIMANTAN TIMUR',
                    'kab' => 'required|in:KUTAI KARTANEGARA',
                    'kec' => 'required|in:'.$wilayah['kec'],
                    'kel' => 'required|in:'.$strListKel,
                    'bb_u' => 'required|in:Sangat Kurang,Kurang,Berat Badan Normal,Risiko Lebih',
                    'tb_u' => 'required|in:Sangat Pendek,Pendek,Normal,Tinggi',
                    'bb_tb' => 'required|in:Gizi Baik,Gizi Buruk,Gizi Kurang,Normal,Risiko Gizi Lebih,Gizi Lebih,Obesitas',
                ];

                $messages = [
                    'nik.required' => sprintf('NIK baris ke=%s wajib diisi', $index + 1),
                    'nik.numeric' => sprintf('NIK baris ke=%s harus angka', $index + 1),
                    'nik.digit' => sprintf('NIK baris ke=%s harus 16 digit', $index + 1),

                    'nama.required' => sprintf('Nama baris ke=%s wajib diisi', $index + 1),

                    'jk.required' => sprintf('Jenis Kelamin baris ke=%s wajib diisi', $index + 1),
                    'jk.in' => sprintf('Jenis Kelamin baris ke=%s tidak valid', $index + 1),

                    'prov.required' => sprintf('Provinsi baris ke=%s wajib diisi', $index + 1),
                    'prov.in' => sprintf('Provinsi baris ke=%s tidak valid', $index + 1),

                    'kab.required' => sprintf('Kabupaten baris ke=%s wajib diisi', $index + 1),
                    'kab.in' => sprintf('Kabupaten baris ke=%s tidak valid', $index + 1),

                    'kec.required' => sprintf('Kecamatan baris ke=%s wajib diisi', $index + 1),
                    'kec.in' => sprintf('Kecamatan baris ke=%s tidak valid', $index + 1),

                    'kel.required' => sprintf('Kelurahan baris ke=%s wajib diisi', $index + 1),
                    'kel.in' => sprintf('Kelurahan baris ke=%s tidak valid', $index + 1),

                    'bb_u.required' => sprintf('BB/U baris ke=%s wajib diisi', $index + 1),
                    'bb_u.in' => sprintf('BB/U baris ke=%s tidak valid', $index + 1),

                    'tb_u.required' => sprintf('TB/U baris ke=%s wajib diisi', $index + 1),
                    'tb_u.in' => sprintf('TB/U baris ke=%s tidak valid', $index + 1),

                    'bb_tb.required' => sprintf('BB/TB baris ke=%s wajib diisi', $index + 1),
                    'bb_tb.in' => sprintf('BB/TB baris ke=%s tidak valid', $index + 1),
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

    function saveStatus()
    {
        global $self, $doc;

        $data = $_POST['data'];

        $response = $self->saveStatus($data['id'], $data['status']);
        return $doc->responseGet($response);
    }
}