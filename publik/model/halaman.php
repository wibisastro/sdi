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

    private $akses = false;

    /** Model DB (statistik akses) — null bila xml/dsnSource.{STAGE}.xml belum dipasang atau koneksi gagal: halaman tetap
     *  jalan dari snapshot. Galat koneksi tidak boleh menjadi halaman galat → $doc->error dikembalikan seperti semula. */
    function akses (): ?akses {
        global $doc;
        if ($this->akses === false) {
            $this->akses = null;
            if (defined('STAGE') && is_file(__DIR__ . '/../xml/dsnSource.' . STAGE . '.xml') && class_exists('\App\sdi\lib\StatistikAkses')) {
                $err = $doc->error;
                try { $a = new akses(); } catch (\Throwable $e) { $a = null; }
                if ($doc->error !== $err) { $doc->error = $err; $a = null; }
                $this->akses = $a;
            }
        }
        return $this->akses;
    }

    /**
     * Hitungan live (≤ 60 detik, env SDI_PUBLIK_LIVE_DETIK) untuk menimpa angka snapshot: total statistik_akses per daftar
     * data Terbuka di snapshot dataset, terpopuler, unduhan publikasi, dan statistik kaki halaman. Satu kueri agregat per
     * jendela waktu, hasilnya berkas <snapshot>/publik/live.json; null bila tanpa DB/snapshot (pemanggil memakai snapshot).
     * @return array{waktu:int, akses:array, ids:int[], populer:array, unduh:array, statistik:array}|null
     */
    function live (): ?array {
        $f = $this->snapshotBerkas('dataset.json');
        if ($f === '') { return null; }
        $cache = dirname($f) . '/live.json';
        $detik = (int) getenv('SDI_PUBLIK_LIVE_DETIK') ?: 60;
        if (is_file($cache) && time() - filemtime($cache) < $detik && filemtime($cache) >= filemtime($f)) {
            $isi = json_decode((string) file_get_contents($cache), true);
            if (is_array($isi)) { return $isi; }
        }
        $a = $this->akses();
        $tot = $a ? $a->total() : null;
        if ($tot === null) { return null; }

        $ds = json_decode((string) file_get_contents($f), true);
        $akses = [];
        $ids = [];
        $item = [];   // baris sektoral [judul, opd, [FORMAT…], dilihat, diunduh, "i-k", diperbarui, id]
        $lihat = 0;
        $unduh = 0;
        foreach ($ds['raw'] ?? [] as $i => $o) {
            foreach ($o[3] as $k => $r) {
                $id = (int) ($r[10] ?? 0);
                if ($id <= 0) { continue; }
                $ids[] = $id;
                [$l, $u] = $tot['akses'][$id] ?? [0, 0];
                if ($l + $u === 0) { continue; }
                $akses[$id] = [$l, $u];
                $lihat += $l;
                $unduh += $u;
                // format = semua distribusi [8] (CSV + XLSX), [1] bila [8] masih string (snapshot lama)
                $fmt = is_array($r[8] ?? null) ? array_map(fn($z) => strtoupper((string) ($z['format'] ?? '')), $r[8]) : [strtoupper((string) $r[1])];
                $item[] = [$r[0], $o[0], $fmt, $l, $u, "{$i}-{$k}", (string) $r[3], $id];
            }
        }
        usort($item, fn($x, $y) => ($y[3] + $y[4]) <=> ($x[3] + $x[4]) ?: strcmp($y[6], $x[6]));
        $kunjungan = array_sum($tot['portal']['kunjungan']);
        $unduhPub = array_sum($tot['portal']['unduh']);
        $isi = [
            'waktu' => time(), 'akses' => $akses, 'ids' => $ids, 'populer' => array_slice($item, 0, 6), 'unduh' => $tot['portal']['unduh'],
            'statistik' => array_values(array_filter([
                ['ikon' => 'hm', 'angka' => $kunjungan, 'label' => 'kali halaman dikunjungi'],
                ['ikon' => 'eye', 'angka' => $lihat, 'label' => 'kali data dilihat'],
                ['ikon' => 'dl', 'angka' => $unduh + $unduhPub, 'label' => 'kali data diunduh'],
            ], fn($x) => $x['angka'] > 0)),
        ];
        $tmp = $cache . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false) { @rename($tmp, $cache); }
        return $isi;
    }

	function dependencies () {
	}
}
