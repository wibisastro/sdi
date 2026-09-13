<?php namespace App\sdi;

class webgrid_statistik extends \Gov2lib\api {

    function __construct() {
        global $self;
        parent::__construct();

		$self->takeAll("components");
        $self->scrollInterval=300;
        $self->ses->authenticate('admin');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Webgrid Statistik');
        $self->content();
    }
}