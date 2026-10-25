<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

/**
 * Menu Pemanfaatan — chart per tema dari kueri tetap atas skema virtual v_* (#11158).
 *
 * GET /sdi/pemanfaatan                → halaman tema pertama registry (IKU)
 * GET /sdi/pemanfaatan/index/{tema}   → halaman tema (slug registry: iku|ipm|pe|kemiskinan|tpt|iks|ikli|iklh)
 * GET /sdi/pemanfaatan/data/{tema}    → JSON {ok, tema, tema_list, widget[{kolom, baris, sumber, …}], kebijakan, tahun_aktif}
 * GET /sdi/pemanfaatan/tema           → JSON daftar tema
 *
 * Publik (authenticate 'public'): kebijakan model kueri memberi pengunjung anonim sifat Terbuka saja; member melihat
 * juga Terbatas. SQL tidak pernah datang dari klien — hanya dari xml/pemanfaatan.<id domain>.xml (model::registry()).
 * Vendor ApexCharts dimuat lewat externalJS (di luar #app). Rencana: rencana/sdi-pemanfaatan-kueri-chart.md (repo sdi).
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

    /** GET /sdi/pemanfaatan/data/{tema} — semua widget tema (JSON). */
    function data($vars = []) {
        global $self;

        $slug = strtolower(trim((string) ($vars['id'] ?? '')));
        $out = $self->data($slug);
        if (empty($out['ok'])) {
            $kode = (string) ($out['kode'] ?? 'Gagal');
            http_response_code($kode === 'TemaTidakAda' ? 404 : 503);
            $out['class'] = 'is-danger';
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
}
