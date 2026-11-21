<?php namespace App\sdi;

use App\sdi\model\penugasan as P;

/**
 * Penugasan › Data (Sekretariat > Penugasan Data) — tag akun ke daftar data (Produsen Data
 * Tematik/UPTD). Implementasi baru di-port dari aisakip penugasan (Lebah #11238). Hanya
 * webmaster yang menugaskan (K3); halaman terbaca admin ke atas. Daftar data dicari di server
 * (?q=) karena jumlahnya bisa ratusan. Kontrak JSON:
 *   GET  /sdi/datamember/table[?q=]        → daftar data (flat, maks 200) + tag per baris
 *   GET  /sdi/datamember/getTags?slug=
 *   GET  /sdi/datamember/pengguna?q=
 *   POST /sdi/datamember/setTag   {cmd, id, member_id | email}
 *   POST /sdi/datamember/unSetTag {cmd, id}
 */
class datamember {
    function __construct () {
        global $self;
        $self->takeAll("components");
        $self->ses->authenticate('admin');
    }

    function index () {
        global $self, $doc;
        P::navHalaman();
        $self->externalJS('penugasanAssets.html');
        $doc->body("pageTitle", 'Penugasan Data');
        $doc->body("penugasanJenis", 'data');
        $self->content('penugasan.html');
    }

    function table () {
        P::kirimJson(200, ['jenis' => 'data', 'data' => P::pohonData((string) ($_GET['q'] ?? ''))]);
    }

    function getTags () {
        P::kirimJson(200, ['jenis' => 'data', 'slug' => P::normSlug($_GET['slug'] ?? ''), 'data' => P::tagsSlug('data', (string) ($_GET['slug'] ?? ''))]);
    }

    function pengguna () {
        P::kirimJson(200, ['data' => P::daftarPengguna((string) ($_GET['q'] ?? ''))]);
    }

    function setTag ($vars = []) {
        $aktor = P::aktorSesi();
        $p = P::payload($vars);
        $target = P::targetData((int) ($p['id'] ?? 0));
        if (!$target) {
            P::kirimJson(404, ['ok' => false, 'pesan' => 'daftar data tidak ditemukan']);
        }
        $hasil = P::tag('data', $target, P::memberIdDari($p), $aktor);
        P::kirimJson($hasil['kode'], $hasil);
    }

    function unSetTag ($vars = []) {
        $aktor = P::aktorSesi();
        $hasil = P::lepas('data', (int) (P::payload($vars)['id'] ?? 0), $aktor);
        P::kirimJson($hasil['kode'], $hasil);
    }
}
