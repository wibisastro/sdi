<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class forumdata extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->ses->authenticate('guest');
        ModelIndex::autoFillTagging();
    }

    function index() {
        global $self,$doc;

        $role = $self->ses->val['userRole'];
        $self->gov2nav->setDefaultNav('menu_all.xml');

        // if($role == 'webmaster'){
        //     throw new \Exception("Access Denied: Menu ini hanya boleh diakses selain Role Webmaster");
        // }

        $doc->body("pageTitle",'Forum Data');
        $self->content();
    }
}