<?php namespace App\publik\model;

class halaman extends \Gov2lib\document {
	function __construct () {
		$this->templateDir=__DIR__."/../view";
        $path=explode("\\",__CLASS__);
        $this->className=$path[sizeof($path)-1];
		$this->controller=__DIR__."/../".$this->className.".php";
	}

    /**
     * Teks shell portal dari json/{tenant}/portal.json (#11221). apps/ dipakai bersama semua portal
     * *.gov3.id, jadi teks TIDAK di kode: tiap portal yang memakai app ini punya folder json/{tenant}/
     * sendiri (tenant = atribut tenant domain di config, lihat Gov2lib\fileSource::tenant()).
     * Sengaja tanpa json/portal.json generik → portal tanpa folder sendiri dapat null (controller: 404).
     * Kunci = kontrak variabel portal.* tema publik-sdi-sumenep (bootstrap:hasil/tema/publik-sdi-sumenep/SUMBER.md).
     */
    function portalData (): ?array {
        global $doc;
        $info = \Gov2lib\fileSource::forApp($doc->pageID)->read('json', 'portal');
        return is_array($info['data'] ?? null) ? $info['data'] : null;
    }

	function dependencies () {
	}
}
