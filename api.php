<?php namespace App\sdi;

class api extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
    }

    function getPuskesmas () {
        global $self, $doc, $scriptID;

        $data = $self->getPuskesmas();
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }
}