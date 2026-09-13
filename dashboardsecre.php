<?php namespace App\sdi;

class dashboardsecre extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();
		$self->takeAll("components");
        $self->scrollInterval=100;
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Dashboard');
        $self->content();
        $self->loadTable();
    }

    // function dataPerTahun ($vars)
    // {
    //     global $self, $doc;

    //     $data = $self->dataPerTahun();
    //     return $doc->responseGet($data);
    // }

    // function dataSemuaTahun ($vars)
    // {
    //     global $self, $doc;

    //     $data = $self->dataSemuaTahun();
    //     return $doc->responseGet($data);
    // }
}