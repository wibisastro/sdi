<?php namespace App\sdi;

use App\sdi\model\penugasan as P;

/**
 * Penugasan › OPD (Sekretariat > Penugasan OPD) — tag akun ke OPD / instansi kecamatan.
 * Implementasi baru di-port dari aisakip instansimember (Lebah #11238): halaman satu pohon +
 * panel akun (seret-lepas), kontrak JSON untuk halaman dan agen. Hanya webmaster yang
 * menugaskan (K3); halaman terbaca admin ke atas. Kontrak JSON:
 *   GET  /sdi/opdmember/table[?parent=ID]   → akar eselon1 (parent 0) / eselon2 di bawah ID
 *   GET  /sdi/opdmember/getTags?slug=      → akun yang ditugaskan di satu simpul
 *   GET  /sdi/opdmember/pengguna?q=        → akun member/admin yang bisa ditugaskan
 *   POST /sdi/opdmember/setTag   {cmd, id, member_id | email}
 *   POST /sdi/opdmember/unSetTag {cmd, id}
 */
class opdmember {
    function __construct () {
        global $self;
        $self->takeAll("components");
        $self->ses->authenticate('admin');
    }

    function index () {
        global $self, $doc;
        P::navHalaman();
        $self->externalJS('penugasanAssets.html');
        $doc->body("pageTitle", 'Penugasan OPD');
        $doc->body("penugasanJenis", 'instansi');
        $self->content('penugasan.html');
    }

    function table () {
        P::kirimJson(200, ['jenis' => 'instansi', 'data' => P::pohonInstansi((int) ($_GET['parent'] ?? 0))]);
    }

    function getTags () {
        P::kirimJson(200, ['jenis' => 'instansi', 'slug' => P::normSlug($_GET['slug'] ?? ''), 'data' => P::tagsSlug('instansi', (string) ($_GET['slug'] ?? ''))]);
    }

    function pengguna () {
        P::kirimJson(200, ['data' => P::daftarPengguna((string) ($_GET['q'] ?? ''))]);
    }

    function setTag ($vars = []) {
        $aktor = P::aktorSesi();
        $p = P::payload($vars);
        $target = P::targetInstansi((int) ($p['id'] ?? 0));
        if (!$target) {
            P::kirimJson(404, ['ok' => false, 'pesan' => 'instansi tidak ditemukan (OPD eselon2 atau instansi kecamatan)']);
        }
        $hasil = P::tag('instansi', $target, P::memberIdDari($p), $aktor);
        P::kirimJson($hasil['kode'], $hasil);
    }

    function unSetTag ($vars = []) {
        $aktor = P::aktorSesi();
        $hasil = P::lepas('instansi', (int) (P::payload($vars)['id'] ?? 0), $aktor);
        P::kirimJson($hasil['kode'], $hasil);
    }
}
