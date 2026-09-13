<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class analisis extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->ses->authenticate('public');
        ModelIndex::autoFillTagging();
    }

    function index($vars) {
        global $self,$doc;

        $referensi = $vars['id'] ?? 'Analisis';
        $self->gov2nav->setCustomNav();

        $doc->body("pageTitle", $referensi);

        $self->content();
        $self->loadTable($referensi);
    }
}