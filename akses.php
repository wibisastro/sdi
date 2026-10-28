<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

/**
 * Petunjuk minta akses untuk akun yang sudah login tetapi belum diberi peran (guest) — menu guest (#11230).
 * autoFillTagging() → syncRole() membaca role DB tiap permintaan, jadi begitu peran diberikan menu ikut berubah.
 */
class akses extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->ses->authenticate('guest');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $doc->body("pageTitle",'Minta Akses');
        $self->content();
    }
}
