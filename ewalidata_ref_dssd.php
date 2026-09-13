<?php

namespace App\sdi;

class ewalidata_ref_dssd
{

    public function __construct()
    {
        global $self;
        $self->takeAll("components");
        // parent::__construct();
        $self->scrollInterval=50;
        $self->ses->authenticate('member');
    }

    public function index()
    {
        global $self, $doc;

        // if($self->ses->val['account_id']){
        //     $self->ses->authenticate('admin');
        // }

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'E-Wali Data Reference');

        $self->setTable();

        $self->content();
    }

    public function table($vars)
    {
        global $self, $doc;
    
        $data = $self->browse($vars);
        
        if (!isset($data['status'])) {
            $total = $data[0]['rowtotal'];

            $self->ses->val['get_ref_dssd_scroll'] = $vars['scroll'];
            $self->ses->val['get_ref_dssd_size'] = $self->scrollInterval;
            $self->ses->val['get_ref_dssd_total'] = $total;
            $self->ses->sesSave($self->ses->val);

            header("X-Row-Total: {$total}");
        };

        if (sizeof($data) == 0) {
            $data = ["data" => "empty", "level" => "1"];
        }

        return $doc->responseGet($data);
    }

    public function count($vars)
    {
        global $self, $doc;
        return $self->doCountChildren($vars['id']);
        $total = $self->ses->val['get_ref_dssd_total'];
        return $doc->responseGet(['totalRecord' => $total]);
    }

    public function detail($vars)
    {
        global $self, $doc;

        $data = $self->get($vars);

        return $doc->responseGet($data);
    }

    public function sync($vars)
    {
        global $self, $doc;
        \DB::startTransaction();

        $result = $self->sync();

        if ($result['status'] != 200) {
            \DB::rollback();
            return json_encode($result);
        } else {
            \DB::commit();
        }

        return json_encode($result);
    }

    public function copy($vars){
        global $self;

        $data = $vars['data'];
        $start = $data['start'];
        $end = $data['end'];

        $result = $self->copy($start, $end);

        return $result;
    }
}