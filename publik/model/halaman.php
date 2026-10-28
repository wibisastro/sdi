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

    /**
     * Data live dari app sdi: snapshot <folder snapshot pemanfaatan>/publik/{beranda|dataset|insight|publikasi}.json yang ditulis
     * App\sdi\model\pemanfaatan::bangkitkanPublik() saat admin menekan Bangkitkan (semua). Hanya membaca berkas —
     * snapshotDir() statis, tanpa model/DB. null bila belum dibangkitkan (pemanggil memakai JSON statik json/{tenant}/).
     */
    function snapshot (string $name): ?array {
        if (!in_array($name, ['beranda', 'dataset', 'insight', 'publikasi'], true)) {
            return null;
        }
        $f = $this->snapshotBerkas("{$name}.json");
        $isi = $f !== '' ? json_decode((string) file_get_contents($f), true) : null;
        return is_array($isi) ? $isi : null;
    }

    /** Berkas publikasi CSV (publik/unduh/<nama>.csv) dari snapshot yang sama; '' bila nama tidak sah / tidak ada. */
    function unduhan (string $name): string {
        return preg_match('/^[a-z0-9-]{1,64}\.csv$/', $name) ? $this->snapshotBerkas("unduh/{$name}") : '';
    }

    private function snapshotBerkas (string $rel): string {
        if (!class_exists('\App\sdi\model\pemanfaatan')) {
            return '';
        }
        $dir = \App\sdi\model\pemanfaatan::snapshotDir();
        $f = $dir === '' ? '' : "{$dir}/" . \App\sdi\model\pemanfaatan::PUBLIK . "/{$rel}";
        return ($f !== '' && is_file($f)) ? $f : '';
    }

	function dependencies () {
	}
}
