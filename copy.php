<?php

namespace App\sdi;

class copy
{
    public function __construct()
    {
        global $self;
        $self->takeAll("components");
        $self->scrollInterval=50;
        $self->ses->authenticate('admin');
    }

    public function index()
    {
        global $self, $doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Copy Data');

        $self->content();
    }

    public function count($vars)
    {
        global $self, $doc;
        
        $result = $self->count();
        return $result;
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