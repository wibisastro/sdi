<?php namespace App\sdi;

use App\sdi\lib\Gerbang;
class ref_wilayah extends \Gov2lib\api {

    function __construct () {
        global $self,$loader;
        $self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->fields = $self->gov2formfield->getFields(__DIR__ . "/json/ref_wilayah.json");
        // gerbang dasar semua cmd; cmd tulis menaikkan peran lewat lib/Gerbang
        $self->ses->authenticate('member');
    }

    function index () {
        global $self,$doc;

        $self->ses->authenticate('admin');

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Ref Wilayah');
        $self->loadTable();
        $self->content();
    }

    function fields ($vars)
    {
        global $self;
        return $self->fields;
    }

    function edit ($vars) {
        global $self;
        $response=$self->getRecord($vars['id']);
        return $response;
    }

    function count ($vars) {
        global $self;
        $response=$self->getCount((int)($vars['id'] ?? 0));
        return $response;
    }

    function listWilayah ($vars) {
        global $self;
        $response=$self->getRecords($vars);
        return $response;
    }

    function children ($vars) {
        global $self;
        $response=$self->getChildren($vars['id']);
        return (array)$response;
    }

    function breadcrumb ($vars) {
        global $self,$config;
        
        // if($self->ses->val['userRole'] == 'webmaster'){
            $id = trim($config->domain->attr['id']);
            $level = 3;
        // }else{
        //     $getTagging = $self->getTagging();

        //     if($getTagging['wilayah_level'] == 'kelurahan'){
        //         $id = $getTagging['wilayah_id'];
        //         $level = 4;
        //     }else if($getTagging['wilayah_level'] == 'kecamatan'){
        //         $id = $getTagging['wilayah_id'];
        //         $level = 4;
        //     }else{
        //         $id = trim($config->domain->attr['id']);
        //         $level = 3;
        //     }
        // }

        // Dulu menulis $self->ses->val['wilayah_id'] = $id (kab portal). Dihapus: kunci itu kini milik
        // panel Wilayah framework (gov2wilayah/sidepanel.php) dan dibaca index/konteks.

        $response=$self->getBreadcrumb("INDONESIA");
        if ($response[sizeof($response)-1]['level'] < $level) {
            $response=$self->getBreadcrumb("INDONESIA", $id);
        }
        return $response;
    }

    function table ($vars) {
        global $self,$config,$doc;

        // if($self->ses->val['userRole'] == 'webmaster'){
            $id = trim($config->domain->attr['id']);
            $level = 3;
        // }else{
        //     $getTagging = $self->getTagging();

        //     if($getTagging['wilayah_level'] == 'kelurahan'){
        //         $id = $getTagging['wilayah_id'];
        //         $level = 4;
        //     }else if($getTagging['wilayah_level'] == 'kecamatan'){
        //         $id = $getTagging['wilayah_id'];
        //         $level = 4;
        //     }else{
        //         $id = trim($config->domain->attr['id']);
        //         $level = 3;
        //     }
        // }

        $_wilayah=$self->getBreadcrumb("INDONESIA");
        if ($_wilayah[sizeof($_wilayah)-1]['level'] < $level) {
            $vars['id'] = $id;
        }
        $_response=$self->getRecords($vars);
        return $_response;
    }

    function add () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $_id = $self->setRememberId(-1);
        $getParent   = $self->getRecord($_id);

        if($getParent['level_label'] == 'kabupaten'){
            $data = array(
                'parent_id' => $getParent['id'],
                'level' => 3,
                'level_label' => 'kecamatan',
                'nama' => $_POST['nama'],
            );
        }else{
            $data = array(
                'parent_id' => $getParent['id'],
                'level' => 4,
                'level_label' => 'kelurahan',
                'nama' => $_POST['nama'],
            );
        }

        $response=$self->postAdd($data);
        return $response;
    }

    function update () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }

        $getParent   = $self->getRecord($_POST['id']);
        if($getParent['level_label'] == 'kabupaten'){
            $data = array(
                'id' => $_POST['id'],
                'parent_id' => $getParent['id'],
                'level' => 3,
                'level_label' => 'kecamatan',
                'nama' => $_POST['nama'],
            );
        }else{
            $data = array(
                'id' => $_POST['id'],
                'parent_id' => $getParent['id'],
                'level' => 4,
                'level_label' => 'kelurahan',
                'nama' => $_POST['nama'],
            );
        }

        $response=$self->postUpdate($data);
        return $response;
    }

    function del () {
        global $self, $doc;
        if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }
        $response=$self->postDel($_POST);
        return $response;
    }

    function bulk(){
        global $self, $doc;

        $response = $self->bulk();

        return $doc->responseGet($response);
    }
}