<?php

namespace App\sdi\model;

use DB;
use App\sdi\lib\DcatVocab;

/**
 * Katalog DCAT-US 1.1 (data.json) atas daftar_data bersifat Terbuka — menu Penyebarluasan > DCAT.
 *
 * Pemetaan (pembanding: referensi/kedirikota.json di repo sdi; rancangan: rencana/sdi-dcat.md):
 *   satu dcat:Dataset  = satu baris daftar_data (indikator), bukan folder per urusan seperti Kediri;
 *   distribution       = unduhan nilai per wilayah per tahun dalam CSV, XLSX, JSON (/sdi/dcat/{csv|xlsx|data}/{id});
 *   identifier         = URI permanen /sdi/dcat/dataset/{id} (JSON), landingPage = /sdi/dcat/index/{id} (HTML);
 *   title/description/keyword/license/contactPoint/issued = kolom daftar_data (sql/dcat_metadata.sql) dengan
 *   fallback ke standar_data.definisi dan konfigurasi katalog xml/dcat.xml;
 *   theme = ref_urusan (prefiks "Urusan Pemerintahan Bidang" dibuang), publisher = kementerian (OPD),
 *   accessLevel = sifat_data, accrualPeriodicity = periode, temporal = rentang periode_tahun di tabel dataset.
 * Filter pencarian memakai WhereClause AND ber-parameter (bukan OR + string mentah seperti model terbuka).
 */
class dcat extends \Gov2lib\crudHandler
{
    private ?\SimpleXMLElement $konfigXml = null;

    private const SESI_CARI = 'dcat_search';

    function __construct ()
    {
        global $config, $doc;
        $this->templateDir=__DIR__."/../view";
        $path=explode("\\",__CLASS__);
        $this->className=$path[sizeof($path)-1];
        $this->controller=__DIR__."/../".$this->className.".php";
        // konteks Instansi dari cookie sesi (pola model lain); tamu tanpa cookie -> tanpa filter OPD
        $cookies = [];
        try {
            $cookies = $doc->envRead($_COOKIE['Gov2Session'] ?? '') ?: [];
        } catch (\Throwable $e) {
            $cookies = [];
        }
        $this->dsn = $cookies['opd'] ?? null;
        $this->dsn_id = $cookies['opd_id'] ?? null;
        parent::__construct(trim($config->domain->attr['dsn']));
        $this->tbl->table=$this->tbl->daftar_data;
        $this->tbl->daftar_data=$this->tbl->daftar_data;
        $this->tbl->dataset=$this->tbl->dataset;
        $this->tbl->kementerian=$this->tbl->kementerian;
        $this->tbl->sifat_data=$this->tbl->sifat_data;
        $this->tbl->ref_satuan=$this->tbl->ref_satuan;
        $this->tbl->ref_referensi=$this->tbl->ref_referensi;
        $this->tbl->ref_urusan=$this->tbl->ref_urusan;
        $this->tbl->standar_data=$this->tbl->standar_data;
        $this->tbl->wilayah=$this->tbl->wilayah;

        $berkas = __DIR__ . '/../xml/dcat.xml';
        if (file_exists($berkas)) {
            $this->konfigXml = simplexml_load_file($berkas) ?: null;
        }
    }

    // ------------------------------------------------------------------ halaman

    function loadTable (): void
    {
        //---gov2pagination
        $GLOBALS['vueData']['itemPerPage'] = 50;
        $GLOBALS['vueData']['interval'] = array(50, 100, 200, 300);
        $GLOBALS['vueData']['scrollInterval'] = $this->scrollInterval;
        $GLOBALS['vueData']['searchQuery'] = '';

        // kolom tabel = nama field DCAT (seperti data.json Kediri); id & kodeindikator untuk rujukan internal.
        // accessLevel sengaja bukan kolom: halaman ini hanya memuat data Terbuka (selalu "public") — tetap ada di detail & JSON.
        // Judul kolom lewat filter level_label (huruf besar); spasi di 'accrual Periodicity' agar bisa patah baris.
        $GLOBALS['vueData']['columns'] = ['id', 'kodeindikator', 'title', 'theme', 'publisher',
            'license', 'accrualPeriodicity', 'temporal', 'modified'];
        $GLOBALS['vueData']['columnNames'] = [
            'id' => 'ID', 'kodeindikator' => 'Kode', 'title' => 'title', 'theme' => 'theme', 'publisher' => 'publisher',
            'license' => 'license', 'accrualPeriodicity' => 'accrual Periodicity',
            'temporal' => 'temporal', 'modified' => 'modified',
        ];
        // tautan per baris (prop row-links sdi-tablepack) -> {getUrl}/{cmd}/{id}
        $GLOBALS['vueData']['rowLinks'] = [
            ['cmd' => 'index',   'caption' => 'Halaman dataset (landingPage)', 'icon' => 'fa-globe', 'target' => '_self'],
            ['cmd' => 'dataset', 'caption' => 'Metadata DCAT (JSON)',           'icon' => 'fa-code'],
            ['cmd' => 'csv',     'caption' => 'Unduh CSV',                      'icon' => 'fa-file-text-o'],
            ['cmd' => 'xlsx',    'caption' => 'Unduh XLSX',                     'icon' => 'fa-file-excel-o'],
            ['cmd' => 'data',    'caption' => 'Data JSON (API)',                'icon' => 'fa-plug'],
        ];
        $GLOBALS['vueData']['dcatId'] = 0;
        $GLOBALS['vueData']['catalogUrl'] = $this->urlDcat('catalog');
        $GLOBALS['vueData']['salinStatus'] = '';

        $GLOBALS['vueMethods'] .= 'salinUrl: function(){
            var vm = this;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(this.catalogUrl).then(function(){ vm.salinStatus = "tersalin"; setTimeout(function(){ vm.salinStatus = ""; }, 2000); });
            } else {
                var el = document.getElementById("dcat-url"); if (el) { el.select(); document.execCommand("copy"); }
            }
        },';
    }

    // ------------------------------------------------------------------ konfigurasi & URL

    /** Nilai konfigurasi katalog (xml/dcat.xml) dengan fallback. */
    public function konfig(string $kunci, string $default = ''): string
    {
        $v = $this->konfigXml ? trim((string) ($this->konfigXml->{$kunci} ?? '')) : '';
        return $v !== '' ? $v : $default;
    }

    /** URL dasar absolut portal, mis. https://sumenepkab.gov3.id (hormati proxy X-Forwarded-Proto). */
    public function baseUrl(): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
        return ($https ? 'https' : 'http') . '://' . $host;
    }

    /** URL absolut endpoint modul ini: urlDcat('catalog') -> https://host/sdi/dcat/catalog */
    public function urlDcat(string $path = ''): string
    {
        global $pageID;
        $app = $pageID ?: 'sdi';
        return $this->baseUrl() . "/{$app}/dcat" . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }

    // ------------------------------------------------------------------ pencarian (filter-search.vue)

    public function setSearch(array $data): void
    {
        $_SESSION[self::SESI_CARI] = [
            'keyword'   => trim((string) ($data['keyword'] ?? '')),
            'referensi' => array_values(array_filter(array_map('intval', (array) ($data['search_referensi'] ?? [])))),
            'type'      => array_values(array_filter(array_map('strval', (array) ($data['search_type'] ?? [])), 'strlen')),
            'jenis'     => trim((string) ($data['search_jenis'] ?? '')),
            'urusan'    => (int) ($data['search_urusan'] ?? 0),
        ];
    }

    public function resetSearch(): void
    {
        unset($_SESSION[self::SESI_CARI]);
    }

    /** WhereClause AND ber-parameter dari filter sesi; kosong = tanpa syarat. */
    private function searchWhere(): \WhereClause
    {
        $w = new \WhereClause('and');
        $s = $_SESSION[self::SESI_CARI] ?? [];
        if (!empty($s['keyword'])) {
            $kw = $s['keyword'];
            $w->add('(t1.nama LIKE %ss OR t1.kodeindikator LIKE %ss OR t1.deskripsi LIKE %ss OR t1.kata_kunci LIKE %ss)', $kw, $kw, $kw, $kw);
        }
        if (!empty($s['referensi'])) {
            $sub = $w->addClause('or');
            foreach ($s['referensi'] as $rid) {
                $sub->add('FIND_IN_SET(%i, t1.referensi_id)', (int) $rid);
            }
        }
        if (!empty($s['type'])) {
            $w->add('t1.type IN %ls', $s['type']);
        }
        if (!empty($s['jenis'])) {
            $w->add('t1.jenis = %s', $s['jenis']);
        }
        if (!empty($s['urusan'])) {
            // filter-search mengirim id kategori (level_label kategori); terima juga id urusan langsung
            $w->add("(t1.urusan_id = %i OR t1.urusan_id IN (SELECT id FROM {$this->tbl->ref_urusan} WHERE parent_id = %i))", $s['urusan'], $s['urusan']);
        }
        return $w;
    }

    /** Opsi filter-search: referensi & kategori urusan (id, text). */
    public function opsiFilter(): array
    {
        $referensi = [];
        $urusan = [];
        try {
            foreach (DB::query("SELECT id, nama FROM {$this->tbl->ref_referensi} ORDER BY nama") as $x) {
                $referensi[] = ['id' => (int) $x['id'], 'text' => $this->bersih((string) $x['nama'])];
            }
            foreach (DB::query("SELECT id, nama FROM {$this->tbl->ref_urusan} WHERE level_label = 'kategori' ORDER BY kode, id") as $x) {
                $urusan[] = ['id' => (int) $x['id'], 'text' => $this->bersih((string) $x['nama'])];
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return ['referensi' => $referensi, 'urusan' => $urusan];
    }

    // ------------------------------------------------------------------ query dasar

    private function sqlDaftar(): string
    {
        return "SELECT t1.id, t1.kodeindikator, t1.nama, t1.deskripsi, t1.kata_kunci, t1.lisensi, t1.kontak_nama, t1.kontak_email,
                       t1.tanggal_terbit, t1.periode, t1.jadwal_rilis, t1.referensi_id, t1.jenis, t1.type, t1.urusan_id, t1.opd_id,
                       t1.created_at, t1.modify_at,
                       opd.nama AS opd, urusan.nama AS urusan, satuan.nama AS satuan, kd.sifat
                FROM {$this->tbl->daftar_data} t1
                JOIN {$this->tbl->sifat_data} kd ON kd.id = t1.sifat_data_id
                LEFT JOIN {$this->tbl->kementerian} opd ON opd.id = t1.opd_id
                LEFT JOIN {$this->tbl->ref_urusan} urusan ON urusan.id = t1.urusan_id
                LEFT JOIN {$this->tbl->ref_satuan} satuan ON satuan.id = t1.satuan_id";
    }

    /** Baris tabel halaman (per scroll; konteks Instansi & filter pencarian ikut, seperti menu Terbuka). */
    function browse(array $vars): array
    {
        $limit = $this->scroll((int) ($vars['scroll'] ?? 1));
        $where = $this->searchWhere();
        if ((int) $this->dsn_id) {
            $where->add('t1.opd_id = %i', (int) $this->dsn_id);
        }
        $isLimit = (($vars['type'] ?? '') === 'all') ? '' : "LIMIT {$limit}";

        $out = [];
        try {
            $rows = DB::query($this->sqlDaftar() . " WHERE kd.sifat = 'Terbuka' AND %l ORDER BY t1.id {$isLimit}", $where);
            $temporal = $this->temporalMap(array_column($rows, 'id'));
            $peta = $this->peta();
            foreach ($rows as $r) {
                $out[] = $this->barisTabel($r, $this->toDataset($r, $temporal[$r['id']] ?? null, $peta));
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $out;
    }

    function hitung(): array
    {
        $where = $this->searchWhere();
        if ((int) $this->dsn_id) {
            $where->add('t1.opd_id = %i', (int) $this->dsn_id);
        }
        $result = ['totalRecord' => 0];
        try {
            $result = DB::queryFirstRow("SELECT COUNT(t1.id) AS totalRecord FROM {$this->tbl->daftar_data} t1
                JOIN {$this->tbl->sifat_data} kd ON kd.id = t1.sifat_data_id WHERE kd.sifat = 'Terbuka' AND %l", $where) ?: $result;
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return $result;
    }

    /** Seluruh katalog (data.json): tanpa filter sesi/konteks — endpoint publik untuk pemanen. */
    public function katalog(): array
    {
        $rows = DB::query($this->sqlDaftar() . " WHERE kd.sifat = 'Terbuka' ORDER BY t1.id");
        $temporal = $this->temporalMap();
        $peta = $this->peta();

        $datasets = [];
        $modified = null;
        foreach ($rows as $r) {
            $d = $this->toDataset($r, $temporal[$r['id']] ?? null, $peta);
            $datasets[] = $d;
            if (!empty($d['modified']) && ($modified === null || $d['modified'] > $modified)) {
                $modified = $d['modified'];
            }
        }

        return array_filter([
            '@context'     => 'https://project-open-data.cio.gov/v1.1/schema/catalog.jsonld',
            '@id'          => $this->urlDcat('catalog'),
            '@type'        => 'dcat:Catalog',
            'conformsTo'   => 'https://project-open-data.cio.gov/v1.1/schema',
            'describedBy'  => 'https://project-open-data.cio.gov/v1.1/schema/catalog.json',
            'title'        => $this->konfig('title'),
            'description'  => $this->konfig('description'),
            'publisher'    => ['@type' => 'org:Organization', 'name' => $this->konfig('publisher', 'Pemerintah Kabupaten Sumenep')],
            'contactPoint' => $this->kontak($this->konfig('contact_fn'), $this->konfig('contact_email')),
            'license'      => DcatVocab::lisensiUrl($this->konfig('license', 'CC-BY-4.0')),
            'spatial'      => $this->konfig('spatial'),
            'language'     => [$this->konfig('language', 'id')],
            'modified'     => $modified,
            'dataset'      => $datasets,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /** Satu dcat:Dataset; null bila tidak ada atau bukan data Terbuka. */
    public function datasetById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $r = DB::queryFirstRow($this->sqlDaftar() . " WHERE t1.id = %i AND kd.sifat = 'Terbuka'", $id);
        if (!$r) {
            return null;
        }
        $temporal = $this->temporalMap([$id]);
        return $this->toDataset($r, $temporal[$id] ?? null, $this->peta([$id]));
    }

    /** Rekaman DCAT rata untuk baris terbuka tabel (detail_card: skalar & array [{nama}]). */
    public function detail(int $id): array
    {
        $d = $this->datasetById($id);
        if (!$d) {
            return ['class' => 'danger', 'callback' => 'infoSnackbar', 'notification' => "Dataset #{$id} tidak ditemukan atau bukan data terbuka"];
        }
        $obj = fn (array $xs) => array_map(fn ($x) => ['nama' => (string) $x], array_values($xs));
        $kontak = $d['contactPoint']['fn'] ?? '';
        if (!empty($d['contactPoint']['hasEmail'])) {
            $kontak .= ' <' . substr($d['contactPoint']['hasEmail'], 7) . '>';
        }
        return [
            'identifier'         => $d['identifier'],
            'title'              => $d['title'],
            'description'        => $d['description'],
            'keyword'            => $obj($d['keyword'] ?? []),
            'theme'              => $obj($d['theme'] ?? []),
            'publisher'          => $d['publisher']['name'] ?? '',
            'contactPoint'       => $kontak,
            'accessLevel'        => $d['accessLevel'],
            'license'            => $d['license'] ?? '',
            'issued'             => $d['issued'] ?? '',
            'modified'           => $d['modified'] ?? '',
            'accrualPeriodicity' => $d['accrualPeriodicity'] ?? '',
            'temporal'           => $d['temporal'] ?? '',
            'spatial'            => $d['spatial'] ?? '',
            'language'           => implode(', ', $d['language'] ?? []),
            'landingPage'        => $d['landingPage'],
            'distribution'       => $obj(array_map(fn ($x) => strtoupper($x['format']) . ': ' . $x['downloadURL'], $d['distribution'])),
        ];
    }

    // ------------------------------------------------------------------ pemetaan DCAT

    /** Bangun satu dcat:Dataset dari baris sqlDaftar(). Urutan kunci meniru data.json Kediri, lalu field tambahan. */
    public function toDataset(array $r, ?array $temporal, array $peta): array
    {
        $id = (int) $r['id'];
        $judul = $this->bersih((string) $r['nama']);
        $deskripsi = $this->bersih((string) ($r['deskripsi'] ?? ''));
        if ($deskripsi === '') {
            $deskripsi = $this->bersih((string) ($peta['definisi'][$id] ?? ''));
        }
        if ($deskripsi === '') {
            $deskripsi = $judul;
        }
        $tema = $this->tema($r['urusan'] ?? null);
        $referensi = $this->namaReferensi((string) ($r['referensi_id'] ?? ''), $peta['referensi'] ?? []);
        $penerbit = $this->bersih((string) ($r['opd'] ?? '')) ?: $this->konfig('publisher', 'Pemerintah Kabupaten Sumenep');
        $kontakNama = $this->bersih((string) ($r['kontak_nama'] ?? '')) ?: $this->konfig('contact_fn', $penerbit);
        $kontakEmail = trim((string) ($r['kontak_email'] ?? '')) ?: $this->konfig('contact_email');
        $lisensi = trim((string) ($r['lisensi'] ?? '')) ?: $this->konfig('license', 'CC-BY-4.0');
        $terbit = $r['tanggal_terbit'] ?: substr((string) $r['created_at'], 0, 10);
        $ubah = substr((string) ($r['modify_at'] ?: $r['created_at']), 0, 10);

        $ds = [
            '@type'        => 'dcat:Dataset',
            'accessLevel'  => DcatVocab::akses($r['sifat'] ?? 'Terbuka'),
            'contactPoint' => $this->kontak($kontakNama, $kontakEmail),
            // ejaan pada contoh Kediri (contactpoint/hasemail) dipertahankan untuk kompatibilitas pemanen yang meniru contoh itu
            'contactpoint' => array_filter(['fn' => $kontakNama, 'hasemail' => $kontakEmail !== '' ? "mailto:{$kontakEmail}" : null]),
            'title'        => $judul,
            'description'  => $deskripsi,
            'distribution' => $this->distribusi($id, $judul),
            'identifier'   => $this->urlDcat("dataset/{$id}"),
            'issued'       => $terbit ?: null,
            'keyword'      => $this->kataKunci((string) ($r['kata_kunci'] ?? ''), $tema, $referensi, $judul),
            'landingPage'  => $this->urlDcat("index/{$id}"),
            'modified'     => $ubah ?: null,
            'publisher'    => ['@type' => 'org:Organization', 'name' => $penerbit],
            'theme'        => $tema !== null ? [$tema] : null,
            // field DCAT-US yang dikosongkan Kediri (temuan review §2) — diisi di sini
            'license'            => DcatVocab::lisensiUrl($lisensi),
            'spatial'            => $this->konfig('spatial', 'Kabupaten Sumenep, Provinsi Jawa Timur, Indonesia'),
            'temporal'           => $temporal ? sprintf('%d-01-01/%d-12-31', $temporal['mn'], $temporal['mx']) : null,
            'accrualPeriodicity' => DcatVocab::periodisitas($r['periode'] ?? null),
            'language'           => [$this->konfig('language', 'id')],
            // tambahan SDI di luar skema inti (prefiks sdi:, aman diabaikan pemanen)
            'sdi:kodeIndikator' => $r['kodeindikator'] ?: null,
            'sdi:satuan'        => $r['satuan'] ?: null,
            'sdi:jenis'         => $r['jenis'] ?: null,
            'sdi:jadwalRilis'   => $r['jadwal_rilis'] ?: null,
            'sdi:referensi'     => $referensi ?: null,
        ];
        return array_filter($ds, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    private function kontak(string $nama, string $email): array
    {
        $k = ['@type' => 'vcard:Contact', 'fn' => $nama];
        if ($email !== '') {
            $k['hasEmail'] = "mailto:{$email}";
        }
        return $k;
    }

    private function distribusi(int $id, string $judul): array
    {
        $format = [
            ['csv',  'csv',  'text/csv'],
            ['xlsx', 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            ['data', 'json', 'application/json'],
        ];
        $out = [];
        foreach ($format as [$cmd, $ext, $media]) {
            $label = strtoupper($ext);
            $out[] = [
                '@type'       => 'dcat:Distribution',
                'title'       => "{$judul} ({$label})",
                'description' => "Nilai {$judul} per wilayah (kabupaten, kecamatan, desa/kelurahan) per tahun, format {$label}",
                'downloadURL' => $this->urlDcat("{$cmd}/{$id}"),
                'mediaType'   => $media,
                'format'      => $ext,
            ];
        }
        return $out;
    }

    /** "URUSAN PEMERINTAHAN BIDANG PENDIDIKANÂ " -> "Pendidikan" (buang NBSP/mojibake, prefiks, Title Case seperti Kediri). */
    public function tema(?string $urusan): ?string
    {
        $u = $this->bersih((string) $urusan);
        if ($u === '') {
            return null;
        }
        $u = preg_replace('/^urusan\s+pemerintahan\s+bidang\s+/iu', '', $u);
        return mb_convert_case(mb_strtolower($u, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    /** kata_kunci (pisah koma/titik koma) atau fallback tema + referensi; DCAT-US mewajibkan minimal satu. */
    private function kataKunci(string $kataKunci, ?string $tema, array $referensi, string $judul): array
    {
        $kk = array_filter(array_map(fn ($x) => $this->bersih($x), preg_split('/[,;]/', $kataKunci)), 'strlen');
        if (!$kk) {
            $kk = array_merge($tema !== null ? [$tema] : [], $referensi);
        }
        if (!$kk) {
            $kk = [$judul];
        }
        return array_values(array_unique($kk));
    }

    private function namaReferensi(string $csv, array $peta): array
    {
        $out = [];
        foreach (array_filter(array_map('intval', explode(',', $csv))) as $rid) {
            if (isset($peta[$rid])) {
                $out[] = $peta[$rid];
            }
        }
        return array_values(array_unique($out));
    }

    /** Rapikan teks: NBSP & mojibake "Â" (temuan review §4.4) jadi spasi, spasi ganda dilipat. */
    private function bersih(string $s): string
    {
        $s = preg_replace('/[\x{00A0}\x{00C2}]+/u', ' ', $s) ?? $s;
        return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    }

    /** id -> definisi (standar_data) dan id -> nama referensi; $ids null = seluruh tabel (katalog). */
    private function peta(?array $ids = null): array
    {
        $definisi = [];
        $referensi = [];
        try {
            $q = "SELECT daftar_data_id, definisi FROM {$this->tbl->standar_data} WHERE definisi IS NOT NULL AND definisi <> ''";
            $rows = $ids !== null ? ($ids ? DB::query($q . ' AND daftar_data_id IN %li', $ids) : []) : DB::query($q);
            foreach ($rows as $x) {
                $definisi[(int) $x['daftar_data_id']] ??= (string) $x['definisi'];
            }
            foreach (DB::query("SELECT id, nama FROM {$this->tbl->ref_referensi}") as $x) {
                $referensi[(int) $x['id']] = $this->bersih((string) $x['nama']);
            }
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
        }
        return ['definisi' => $definisi, 'referensi' => $referensi];
    }

    /** id -> ['mn','mx'] tahun terisi di tabel dataset; $ids null = seluruh tabel. */
    private function temporalMap(?array $ids = null): array
    {
        if ($ids !== null && !$ids) {
            return [];
        }
        $q = "SELECT daftar_data_id, MIN(periode_tahun) AS mn, MAX(periode_tahun) AS mx
              FROM {$this->tbl->dataset} WHERE nilai IS NOT NULL AND nilai <> '' AND periode_tahun IS NOT NULL";
        $rows = $ids !== null ? DB::query($q . ' AND daftar_data_id IN %li GROUP BY daftar_data_id', $ids)
                              : DB::query($q . ' GROUP BY daftar_data_id');
        $out = [];
        foreach ($rows as $x) {
            $out[(int) $x['daftar_data_id']] = ['mn' => (int) $x['mn'], 'mx' => (int) $x['mx']];
        }
        return $out;
    }

    /** Baris tabel halaman: skalar rata dari dataset DCAT (tablepack tak merender objek). */
    private function barisTabel(array $r, array $d): array
    {
        return [
            'id'                 => (int) $r['id'],
            'kodeindikator'      => $r['kodeindikator'] ?: '',
            'title'              => $d['title'],
            'theme'              => $d['theme'][0] ?? '',
            'publisher'          => $d['publisher']['name'] ?? '',
            'accessLevel'        => $d['accessLevel'],
            // kode pendek (CC-BY-4.0) supaya tabel muat; label panjang & URL ada di detail
            'license'            => trim((string) ($r['lisensi'] ?? '')) ?: $this->konfig('license', 'CC-BY-4.0'),
            'accrualPeriodicity' => $d['accrualPeriodicity'] ?? '',
            'temporal'           => $d['temporal'] ?? '',
            'modified'           => $d['modified'] ?? '',
        ];
    }

    // ------------------------------------------------------------------ distribusi (nilai)

    /** Nilai terisi satu dataset di semua tingkat wilayah, urut kabupaten > kecamatan > desa, lalu tahun. */
    public function nilai(int $id): array
    {
        return DB::query(
            "SELECT d.level_label, d.periode_tahun, d.nilai,
                    COALESCE(d.kel_id, d.kec_id, d.kab_id) AS wilayah_id,
                    w.nama AS wilayah, w.kode_kab, w.kode_kec, w.kode_kel
             FROM {$this->tbl->dataset} d
             LEFT JOIN {$this->tbl->wilayah} w ON w.id = COALESCE(d.kel_id, d.kec_id, d.kab_id)
             WHERE d.daftar_data_id = %i AND d.nilai IS NOT NULL AND d.nilai <> ''
             ORDER BY FIELD(d.level_label, 'kabupaten', 'kecamatan', 'kelurahan'), w.kode_kec, w.kode_kel, w.nama, d.periode_tahun",
            $id
        );
    }

    /** Bentuk lebar: ['tahun' => [2018,...], 'baris' => [['level','kode','wilayah','nilai' => [tahun => nilai]]]] */
    public function tabelLebar(int $id): array
    {
        $tahun = [];
        $baris = [];
        foreach ($this->nilai($id) as $x) {
            $t = (int) $x['periode_tahun'];
            $tahun[$t] = $t;
            $key = $x['level_label'] . ':' . (int) $x['wilayah_id'];
            if (!isset($baris[$key])) {
                $baris[$key] = [
                    'level'   => $x['level_label'] === 'kelurahan' ? 'desa/kelurahan' : $x['level_label'],
                    'kode'    => (string) match ($x['level_label']) {
                        'kabupaten' => $x['kode_kab'], 'kecamatan' => $x['kode_kec'], default => $x['kode_kel'],
                    },
                    'wilayah' => $x['wilayah'] !== null ? (string) $x['wilayah'] : '#' . (int) $x['wilayah_id'],
                    'nilai'   => [],
                ];
            }
            $baris[$key]['nilai'][$t] = $this->angka($x['nilai']);
        }
        ksort($tahun);
        return ['tahun' => array_values($tahun), 'baris' => array_values($baris)];
    }

    /** Bentuk panjang (tidy) untuk JSON: satu baris per wilayah per tahun. */
    public function tabelPanjang(int $id): array
    {
        $out = [];
        foreach ($this->nilai($id) as $x) {
            $out[] = [
                'level'        => $x['level_label'] === 'kelurahan' ? 'desa/kelurahan' : $x['level_label'],
                'kode_wilayah' => (string) match ($x['level_label']) {
                    'kabupaten' => $x['kode_kab'], 'kecamatan' => $x['kode_kec'], default => $x['kode_kel'],
                },
                'wilayah'      => $x['wilayah'] !== null ? (string) $x['wilayah'] : '#' . (int) $x['wilayah_id'],
                'tahun'        => (int) $x['periode_tahun'],
                'nilai'        => $this->angka($x['nilai']),
            ];
        }
        return $out;
    }

    /** nilai longtext -> angka bila numerik (JSON number), selain itu string apa adanya. */
    private function angka(mixed $v): mixed
    {
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        if (is_numeric($s)) {
            return str_contains($s, '.') || str_contains(strtolower($s), 'e') ? (float) $s : (int) $s;
        }
        return $s;
    }
}
