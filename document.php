<?php namespace App\sdi;

class document extends \Gov2lib\api {

    function __construct() {
        global $self;
		$self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=100;
        $self->ses->authenticate('member');
    }

    function index() {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');
        $doc->body("pageTitle",'Dokumen');

        $self->content();
    }

    function table ($vars) {
        global $self, $doc, $scriptID;

       $data = [
            [
                "id" => "1IeukA5-UX0mZy-5rYRJFt3TD7csRQz94",
                "name" => "LPPD KABUPATEN BANGLI 2024 DILAPORKAN TAHUN 2025 kunci - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "1kww1A_2z6pkCjoD3XmmzOv2XYeWUrdvY",
                "name" => "2. Pohon_Kinerja_RPJMD_2025-2029 - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "1Cxiw90ptmVne8CKe8JkkaO6OyGcM4Le-",
                "name" => "2. Pohon Kinerja 2024 - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "1pxvvES5D0W8iiK4kAFYhUOZ8uIWVMztT",
                "name" => "1.RPJMD SB 2021-2026 KAB. BANGLI_compressed - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "1W5XT-V4ubNg02n_5BGOdhkkGLtEtIoeO",
                "name" => "5. RKPD-SB KAB. BANGLI TH 2025 - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "1SxCj_q2OU6hhY00CWbtSxXZq9otAnv9Q",
                "name" => "Perjanjian Kinerja Bupati_2025_2 - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "1CGnGc4RL3wNeiAniYhGJVitUf8Us0ZA3",
                "name" => "5. RKPD-SB KAB. BANGLI TH 2024 - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "1hXVrujC-o73DrIbbiizxz-0GKeCB3Fo-",
                "name" => "LPPD KABUPATEN BANGLI 2023 kunci - Ortal Kab. Bangli.pdf"
            ],
            [
                "id" => "13-97uUZ-loC2saCQPyrpQkiktLAjc0iX",
                "name" => "3. PK Bupati 2024 - Ortal Kab. Bangli.pdf"
            ]
        ];

        return $data;
    }

}