<?php namespace App\sdi;

// Controller /sdi/api/... — nama kelas `apidata` (bukan `api`), lihat model/apidata.php.
class apidata extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function getPuskesmas () {
        global $self, $doc, $scriptID;

        $data = $self->getPuskesmas() ?? [];
        if (sizeof($data) == 0) { // null bila query gagal (tabel puskesmas belum ada, O6)
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }
}