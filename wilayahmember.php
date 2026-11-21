<?php namespace App\sdi;

use App\sdi\model\penugasan as P;

/**
 * Penugasan › Wilayah (Sekretariat > Penugasan Wilayah) — tag akun ke kecamatan/kelurahan.
 * Implementasi baru di-port dari aisakip wilayahmember (Lebah #11238). Hanya webmaster yang
 * menugaskan (K3); halaman terbaca admin ke atas. Tag di kecamatan = wilayah itu SAJA, tidak
 * menurun ke kelurahan di bawahnya (paritas tagging_wilayahmember lama). Kontrak JSON:
 *   GET  /sdi/wilayahmember/table[?parent=ID]   → kecamatan (parent 0) / kelurahan kecamatan ID
 *   GET  /sdi/wilayahmember/getTags?slug=
 *   GET  /sdi/wilayahmember/pengguna?q=
 *   POST /sdi/wilayahmember/setTag   {cmd, id, member_id | email}
 *   POST /sdi/wilayahmember/unSetTag {cmd, id}
 */
class wilayahmember {
    function __construct () {
        global $self;
        $self->takeAll("components");
        $self->ses->authenticate('admin');
    }

    function index () {
        global $self, $doc;
        P::navHalaman();
        $self->externalJS('penugasanAssets.html');
        $doc->body("pageTitle", 'Penugasan Wilayah');
        $doc->body("penugasanJenis", 'wilayah');
        $self->content('penugasan.html');
    }

    function table () {
        P::kirimJson(200, ['jenis' => 'wilayah', 'parent' => (int) ($_GET['parent'] ?? 0), 'data' => P::pohonWilayah((int) ($_GET['parent'] ?? 0))]);
    }

    function getTags () {
        P::kirimJson(200, ['jenis' => 'wilayah', 'slug' => P::normSlug($_GET['slug'] ?? ''), 'data' => P::tagsSlug('wilayah', (string) ($_GET['slug'] ?? ''))]);
    }

    function pengguna () {
        P::kirimJson(200, ['data' => P::daftarPengguna((string) ($_GET['q'] ?? ''))]);
    }

    function setTag ($vars = []) {
        $aktor = P::aktorSesi();
        $p = P::payload($vars);
        $target = P::targetWilayah((int) ($p['id'] ?? 0));
        if (!$target) {
            P::kirimJson(404, ['ok' => false, 'pesan' => 'wilayah (kabupaten/kecamatan/kelurahan) tidak ditemukan']);
        }
        $hasil = P::tag('wilayah', $target, P::memberIdDari($p), $aktor);
        P::kirimJson($hasil['kode'], $hasil);
    }

    function unSetTag ($vars = []) {
        $aktor = P::aktorSesi();
        $hasil = P::lepas('wilayah', (int) (P::payload($vars)['id'] ?? 0), $aktor);
        P::kirimJson($hasil['kode'], $hasil);
    }
}
