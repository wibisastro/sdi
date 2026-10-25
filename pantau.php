<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

/**
 * Dashboard per grup menu — pemantauan proses yang sedang berjalan, dibaca LIVE (#11162; rencana/sdi-dashboard-grup-menu.md).
 *
 * GET /sdi/pantau                                   → dashboard grup pertama yang boleh dilihat
 * GET /sdi/pantau/index/{grup}                      → halaman (sekretariat|perencanaan|pengumpulan|pemeriksaan|penyebarluasan)
 * GET /sdi/pantau/data/{grup}?opd=&tahun=           → JSON semua widget (tier A live, B cache 60 dtk, C lazy); ETag
 * GET /sdi/pantau/widget/{grup}/{slug}?opd=&tahun=&segar=1 → JSON satu widget
 * GET /sdi/pantau/rinci/{grup}/{slug}?kunci=&opd=&tahun=   → JSON daftar di balik satu angka (batas 500, batas laju)
 * GET /sdi/pantau/wilayahdata?opd=&tahun=           → daftar data untuk panel Wilayah
 * GET /sdi/pantau/wilayah/{id}?kec=&tahun=          → nilai per kecamatan / per desa (kebijakan sifat biasa)
 *
 * Semua perlu login member ke atas; grup ber-peran admin (Sekretariat) hanya admin/webmaster. Member ber-penugasan OPD
 * terkunci ke OPD-nya. SQL hanya dari xml/pantau.<grup>[.<id domain>].xml; kolom nilai ditolak (model::lint()).
 */
class pantau extends \Gov2lib\api {

    function __construct() {
        global $self;
        $self->takeAll("components");
        parent::__construct();
        $self->scrollInterval = 100;
        $self->ses->authenticate('member');
        ModelIndex::autoFillTagging();
    }

    /** true bila gerbang login sudah gagal (core membalas 401/403 dari $doc->error). */
    private function ditolak(): bool {
        global $doc;
        return is_array($doc->error) && (bool) $doc->error;
    }

    /** Status HTTP + notifikasi untuk hasil gagal model. */
    private function gagal(array $out): array {
        $kode = (string) ($out['kode'] ?? 'Gagal');
        $status = match ($kode) {
            'AccessDenied' => 403,
            'GrupTidakAda', 'WidgetTidakAda', 'RinciTidakAda', 'DataTidakAda' => 404,
            'TerlaluSering' => 429,
            'RinciDitolak' => 422,
            default => 503,
        };
        http_response_code($status);
        return $out + ['class' => 'is-warning', 'notification' => "{$kode}: " . (string) ($out['sebab'] ?? '')];
    }

    /** ETag atas isi (tanpa cap waktu) → 304 bila klien sudah punya versi yang sama. */
    private function etag(array $out): void {
        $bersih = $out;
        unset($bersih['meta']);
        array_walk_recursive($bersih, function (&$v, $k) {
            if (in_array($k, ['dihitung_pada', 'dari_cache', 'durasi_ms'], true)) { $v = null; }
        });
        $tag = '"' . sha1(json_encode($bersih)) . '"';
        header('Cache-Control: private, no-cache');
        header('ETag: ' . $tag);
        if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $tag) {
            http_response_code(304);
            exit;
        }
    }

    function index($vars = []) {
        global $self, $doc;

        if ($this->ditolak()) { return null; }
        $self->gov2nav->setDefaultNav('menu_all.xml');
        $grup = strtolower(trim((string) ($vars['id'] ?? '')));
        $g = $self->loadTable($grup);
        if ($g['slug'] === '') {
            $doc->error('AccessDenied', 'Tidak ada dashboard yang bisa dibuka dengan peran akun ini.');
            return null;
        }
        if ($grup !== '' && $grup !== $g['slug']) {
            // grup diminta tetapi tidak boleh/tidak ada → tampilkan grup pertama yang boleh, dengan pemberitahuan
            $GLOBALS['vueData']['pesanAwal'] = 'Dashboard "' . substr($grup, 0, 40) . '" tidak tersedia untuk akun ini.';
        }
        $doc->body("pageTitle", $g['judul']);
        if ($g['ringkas'] !== '') { $doc->body("subTitle", $g['ringkas']); }
        // ApexCharts vendor di luar #app (pola pemanfaatan)
        $self->externalJS('pemanfaatanAssets.html');
        $self->content();
    }

    /** GET /sdi/pantau/data/{grup} */
    function data($vars = []) {
        global $self;

        if ($this->ditolak()) { return null; }
        $out = $self->data(strtolower(trim((string) ($vars['id'] ?? ''))), $_GET);
        if (empty($out['ok'])) { return $this->gagal($out); }
        $this->etag($out);
        return $out;
    }

    /** GET /sdi/pantau/widget/{grup}/{slug} */
    function widget($vars = []) {
        global $self;

        if ($this->ditolak()) { return null; }
        $grup = strtolower(trim((string) ($vars['scroll'] ?? '')));
        $slug = strtolower(trim((string) ($vars['id'] ?? '')));
        $out = $self->widget($grup, $slug, $_GET, !empty($_GET['segar']));
        return empty($out['ok']) ? $this->gagal($out) : $out;
    }

    /** GET /sdi/pantau/rinci/{grup}/{slug}?kunci= */
    function rinci($vars = []) {
        global $self;

        if ($this->ditolak()) { return null; }
        $grup = strtolower(trim((string) ($vars['scroll'] ?? '')));
        $slug = strtolower(trim((string) ($vars['id'] ?? '')));
        $out = $self->rinci($grup, $slug, $_GET);
        return empty($out['ok']) ? $this->gagal($out) : $out;
    }

    /** GET /sdi/pantau/wilayahdata */
    function wilayahdata($vars = []) {
        global $self;

        if ($this->ditolak()) { return null; }
        $out = $self->wilayahData($_GET);
        return empty($out['ok']) ? $this->gagal($out) : $out;
    }

    /** GET /sdi/pantau/wilayah/{id daftar_data}?kec={id kecamatan} */
    function wilayah($vars = []) {
        global $self;

        if ($this->ditolak()) { return null; }
        $out = $self->wilayahNilai((int) ($vars['id'] ?? 0), (int) ($_GET['kec'] ?? 0), $_GET);
        return empty($out['ok']) ? $this->gagal($out) : $out;
    }
}
