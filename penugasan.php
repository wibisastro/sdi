<?php namespace App\sdi;

use App\sdi\model\penugasan as P;

/**
 * Penugasan — endpoint akses untuk konsumen + kelola role (port dari aisakip penugasan,
 * Lebah #11239, #11238).
 *
 *   GET  /sdi/penugasan/akses[?email=]   header X-Penugasan-Secret → ekspor akses semua akun
 *                                        (bentuk kancil_akses v0: gov3sdi/agen/sinkron hilir);
 *                                        tanpa header = akses akun yang login (email lain: webmaster)
 *   GET  /sdi/penugasan/pengguna?q=      admin ke atas: cari akun semua role (kelola role)
 *   POST /sdi/penugasan/ubahRole         webmaster: {cmd, email, role: guest|member|admin}
 *   GET  /sdi/penugasan/riwayat          admin ke atas: tagging_log terbaru
 *
 * Rahasia layanan = env SDI_PENUGASAN_SECRET (kosong → jalur rahasia mati, fail-closed).
 */
class penugasan {
    function __construct () {
    }

    function index () {
        header('Location: /sdi/opdmember');
        exit;
    }

    function akses () {
        global $self, $doc;
        $kiriman = (string) ($_SERVER[P::H_SECRET] ?? '');
        if ($kiriman !== '') {
            $rahasia = (string) (getenv('SDI_PENUGASAN_SECRET') ?: '');
            if ($rahasia === '' || !hash_equals($rahasia, $kiriman)) {
                P::kirimJson(401, ['error' => 'rahasia layanan tidak cocok atau belum dipasang']);
            }
            $ekspor = P::eksporAkses((string) ($_GET['email'] ?? ''));
            $etag = '"' . $ekspor['versi'] . '"';
            header('ETag: ' . $etag);
            if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
                http_response_code(304);
                exit;
            }
            P::kirimJson(200, $ekspor);
        }

        $self->ses->authenticate('guest');
        if (!empty($doc->error)) P::kirimJson(401, ['error' => 'perlu login']);
        $val = (array) ($self->ses->val ?? []);
        $email = strtolower(trim((string) ($_GET['email'] ?? '')));
        $diri = strtolower(trim((string) ($val['email'] ?? '')));
        if ($email !== '' && $email !== $diri) {
            if (($val['userRole'] ?? '') !== 'webmaster') P::kirimJson(403, ['error' => 'akses akun lain hanya untuk webmaster']);
            $ekspor = P::eksporAkses($email);
            P::kirimJson(200, $ekspor['akses'][0] ?? ['email' => $email, 'role' => '', 'peran' => '', 'semua' => false, 'slug' => []]);
        }
        P::kirimJson(200, ['email' => $diri, 'nama' => (string) ($val['fullname'] ?? '')] + P::aksesSesi());
    }

    function pengguna () {
        self::wajibAdmin();
        P::kirimJson(200, ['data' => P::daftarPengguna((string) ($_GET['q'] ?? ''), true)]);
    }

    function ubahRole ($vars = []) {
        self::wajibWebmaster();
        $aktor = P::aktorSesi();
        $p = P::payload($vars);
        $hasil = P::ubahRole((string) ($p['email'] ?? ''), (string) ($p['role'] ?? ''), $aktor);
        P::kirimJson($hasil['kode'], $hasil);
    }

    function riwayat () {
        self::wajibAdmin();
        P::kirimJson(200, ['data' => P::riwayat((int) ($_GET['batas'] ?? 100))]);
    }

    private static function wajibAdmin (): void {
        global $self, $doc;
        $self->ses->authenticate('admin');
        if (!empty($doc->error)) P::kirimJson(empty($self->ses->val['account_id']) ? 401 : 403, ['error' => 'hanya admin ke atas']);
    }

    private static function wajibWebmaster (): void {
        global $self, $doc;
        $self->ses->authenticate('webmaster');
        if (!empty($doc->error)) P::kirimJson(empty($self->ses->val['account_id']) ? 401 : 403, ['error' => 'hanya webmaster']);
    }
}
