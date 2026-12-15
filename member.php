<?php namespace App\sdi;
use Gov2lib\api;
class member  extends api{
    function __construct () {
        global $self;
        $self->takeAll("components");
        $self->scrollInterval=100;
        parent::__construct();
        // daftar akun (data pribadi): admin ke atas
        $self->ses->authenticate('admin');
    }

    function index () {
        global $self,$doc;
        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Member');
        $self->loadTable();
        $self->content();
    }

    function count($vars)
    {
        global $self, $doc, $scriptID;
        $_id = $self->setRememberId((int)($vars['id'] ?? 0));
        $data = $self->getCount($_id);
        return $doc->responseGet($data);
    }

    function table ($vars) {
        global $self, $doc, $scriptID;
        $data = $self->browse();
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function children ($vars) {
        global $self;
        $_id = $self->setRememberId((int)($vars['id'] ?? 0));
        $response = $self->readLevel($_id);
        return $response;
    }
}

?>
