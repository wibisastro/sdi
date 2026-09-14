<?php

namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class datamember extends \Gov2lib\api
{
    function __construct()
    {
        global $self;
        $self->takeAll("components");
        $self->scrollInterval=500;
        parent::__construct();
        $self->ses->authenticate('admin');

        ModelIndex::autoFillTagging();
    }

    function index ()
    {
        global $self,$doc;
        $self->gov2nav->setDefaultNav('menu_all.xml');

        $role = $self->ses->val['userRole'];
        $dsnId = (string) $self->dsn_id;

        // if($role == 'admin' && $self->ses->val['is_tagging_opd'] == 1){
        //     throw new \Exception("AccessDenied:Halaman ini hanya dakses oleh admin GLOBAL");
        // }

        if($role != ('admin' || 'webmaster')){
            throw new \Exception("AccessDenied:Menu ini hanya boleh diakses oleh Role ADMIN atau WEBMASTER");
        }

        $doc->body("pageTitle",'Penugasan Data');
        $self->loadTable();
        $self->content();
    }

    function count ($vars) {
        global $self;
        $response=$self->count($vars['id']);
        return $response;
    }

    function setTag () {
        global $self;
        $response=$self->postTagging($_POST,"data","member",'','fullname');

        if($response['class'] == 'is-danger'){
            $notif = $response['notification']['Notif'];
            $response['notification'] = $notif;
        }

        return $response;
    }

    function unSetTag () {
        global $self;
        $response=$self->postDelTag($_POST);
        return $response;
    }

    function getTags ($vars) {
        global $self;
        $response=$self->getBrowseTags($vars['id'],"data","member",'','fullname');
        return $response;
    }

    function table($vars)
    {
        global $self, $doc;
        $_id = $self->setRememberId((int)($vars['id'] ?? 0));
        $data = $self->browse($_id, $vars['scroll']);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function table2($vars)
    {
        global $self, $doc;
        $data = $self->getMember($vars['scroll']);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }
}