<?php

namespace App\sdi;

use App\sdi\model\index as ModelIndex;

class wilayahmember extends \Gov2lib\api
{
    function __construct()
    {
        global $self;
        $self->takeAll("components");
        $self->scrollInterval=500;
        parent::__construct();
        $self->ses->authenticate('member');

        if ($self->ses->val['userRole'] != 'webmaster') {
            ModelIndex::autoFillTagging();
        }
    }

    function index ()
    {
        global $self,$doc;
        $self->gov2nav->setDefaultNav('menu_all.xml');

        $role = $self->ses->val['userRole'];
        $dsnId = (string) $self->dsn_id;

        if($role == 'member' && ($self->ses->val['is_tagging_opd'] == 1 || !$dsnId)){
            throw new \Exception("AccessDenied:Halaman ini hanya dakses jika sudah memilih OPD");
        }

        $doc->body("pageTitle",'Penugasan Wilayah');
        $self->loadTable();
        $self->content();
    }

    function setTag () {
        global $self;
        $response=$self->postTagging($_POST,"wilayah","member",'','fullname');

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
        $response=$self->getBrowseTags($vars['id'],"wilayah","member",'','fullname');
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
}