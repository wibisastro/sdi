<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

/**
 * Menu Pemanfaatan + penyedia data beranda — chart per tema dari SNAPSHOT JSON statis (#11158).
 *
 * GET  /sdi/pemanfaatan                → halaman tema menu pertama registry (IKU)
 * GET  /sdi/pemanfaatan/index/{tema}   → halaman tema (iku|ipm|pe|kemiskinan|tpt|iks|ikli|iklh)
 * GET  /sdi/pemanfaatan/data/{tema}    → JSON snapshot tema (publik, tanpa kueri; beranda = tema 'beranda')
 * GET  /sdi/pemanfaatan/tema           → JSON daftar tema
 * POST /sdi/pemanfaatan {cmd:"bangkitkan", tema:"<slug>"|"semua"} → hitung ulang snapshot — HANYA admin/webmaster
 *
 * Halaman & data publik (authenticate 'public'). Snapshot selalu dihitung dengan kebijakan publik (sifat Terbuka)
 * apa pun role penekan tombol (model::kebijakan()). SQL hanya dari xml/pemanfaatan.<id domain>.xml.
 * Rencana: rencana/sdi-pemanfaatan-kueri-chart.md §9–§11 (repo sdi).
 */
class pemanfaatan extends \Gov2lib\api {

    function __construct() {
        global $self;
        $self->takeAll("components");
        parent::__construct();
        $self->scrollInterval = 100;
        $self->ses->authenticate('public');
        ModelIndex::autoFillTagging();
    }

    function index($vars = []) {
        global $self, $doc;

        $slug = strtolower(trim((string) ($vars['id'] ?? '')));
        $self->gov2nav->setDefaultNav('menu_all.xml');
        $tema = $self->loadTable($slug);
        $doc->body("pageTitle", $tema ? ('Pemanfaatan — ' . $tema['judul']) : 'Pemanfaatan');
        if (!empty($tema['ringkas'])) {
            $doc->body("subTitle", $tema['ringkas']);
        }
        // Vendor apex di luar #app supaya loader Vue tidak membuang <script> (pola apps/home/grafik).
        $self->externalJS('pemanfaatanAssets.html');
        $self->content();
    }

    /** GET /sdi/pemanfaatan/data/{tema} — snapshot tema (JSON). */
    function data($vars = []) {
        global $self;

        $slug = strtolower(trim((string) ($vars['id'] ?? '')));
        $out = $self->data($slug);
        if (empty($out['ok'])) {
            $kode = (string) ($out['kode'] ?? 'Gagal');
            http_response_code(in_array($kode, ['TemaTidakAda', 'SnapshotBelumAda'], true) ? 404 : 503);
            $out['class'] = 'is-warning';
            $out['notification'] = "{$kode}: " . (string) ($out['sebab'] ?? '');
        }
        return $out;
    }

    /** GET /sdi/pemanfaatan/tema — daftar tema registry (JSON). */
    function tema($vars = []) {
        global $self;
        $reg = $self->registry();
        return ['ok' => $reg['ok'], 'sebab' => $reg['sebab'], 'kabupaten' => $reg['kabupaten'], 'registry' => ['berkas' => $reg['berkas'], 'versi' => $reg['versi']], 'tema' => $self->daftarTema()];
    }

    /** POST cmd=bangkitkan {tema} — hitung ulang snapshot; hanya admin/webmaster. */
    function bangkitkan($vars = []) {
        global $self, $doc;

        // Gerbang: authenticate() mengisi $doc->error (NotLogin/Unauthorized) → core membalas 401 JSON (responseAuth).
        $self->ses->authenticate('admin');
        if (is_array($doc->error) && $doc->error) {
            return null;
        }
        $role = (string) ($self->ses->val['userRole'] ?? '');
        if (!in_array($role, ['admin', 'webmaster'], true)) {
            $doc->error('AccessDenied', 'Regenerasi data Pemanfaatan hanya untuk admin/webmaster.');
            return null;
        }
        $slug = strtolower(trim((string) ($vars['tema'] ?? 'semua')));
        $out = $self->bangkitkan($slug);
        if (empty($out['ok'])) {
            http_response_code(($out['kode'] ?? '') === 'SedangBerjalan' ? 409 : 422);
            return $out + ['class' => 'is-danger', 'notification' => ($out['kode'] ?? 'Gagal') . ': ' . ($out['sebab'] ?? '')];
        }
        $n = count($out['hasil']);
        $gagal = count(array_filter($out['hasil'], fn($h) => empty($h['ok']) || !empty($h['widget_galat'])));
        return $out + [
            'class' => $gagal ? 'is-warning' : 'is-success',
            'notification' => $gagal ? "Snapshot {$n} tema dibangkitkan; {$gagal} tema punya widget gagal." : "Snapshot {$n} tema berhasil dibangkitkan.",
        ];
    }
}
