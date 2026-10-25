<?php

namespace App\sdi\model;

/**
 * Model menu Pemanfaatan — chart per tema (IKU, IPM, PE, Kemiskinan, TPT, IKS, IKLI, IKLH) dari KUERI TETAP
 * atas skema virtual v_* (#11158; rencana/sdi-pemanfaatan-kueri-chart.md repo sdi).
 *
 * Mewarisi model `kueri`: kebijakan() (sifat terlihat per sesi — publik = Terbuka), cte() v_*, periksa() (tokenizer),
 * jalankan() (READ ONLY + batas waktu/baris + audit). Yang ditambah di sini hanya:
 *  - registry per portal: xml/pemanfaatan.<domain id>.xml (fallback xml/pemanfaatan.xml) → tema → widget {sql, chart, opsi}
 *  - data(tema): jalankan semua widget tema, metadata sumber dari v_daftar, cache berkas 10 menit per (tema, kebijakan)
 *  - loadTable(): vueData halaman.
 * Tidak ada SQL dari klien: slug tema hanya memilih entri registry. Celah data (tahun tanpa nilai) sengaja TIDAK diisi 0.
 */
class pemanfaatan extends kueri
{
    const BATAS_BARIS = 500;      // per widget — chart deret tahun kabupaten jauh di bawah ini
    const CACHE_DETIK = 600;      // env SDI_PEMANFAATAN_CACHE_DETIK (0 = tanpa cache)

    private ?array $registry = null;

    function __construct()
    {
        parent::__construct();
    }

    // ------------------------------------------------------------------ registry

    /** Berkas registry portal aktif: xml/pemanfaatan.<id domain>.xml, lalu xml/pemanfaatan.xml. '' bila tidak ada. */
    public function registryBerkas(): string
    {
        global $config;
        $id = preg_replace('/[^0-9A-Za-z_-]/', '', trim((string) ($config->domain->attr['id'] ?? '')));
        $dir = __DIR__ . '/../xml';
        $kandidat = [];
        if ($id !== '') { $kandidat[] = "{$dir}/pemanfaatan.{$id}.xml"; }
        $kandidat[] = "{$dir}/pemanfaatan.xml";
        foreach ($kandidat as $f) {
            if (is_file($f)) { return $f; }
        }
        return '';
    }

    /** Registry terurai: {ok, sebab?, kabupaten, id, versi, berkas, tema: {slug: {slug, judul, ikon, ringkas, keterangan, widget: [...]}}} */
    public function registry(): array
    {
        if ($this->registry !== null) { return $this->registry; }
        $reg = ['ok' => false, 'sebab' => '', 'kabupaten' => '', 'id' => '', 'versi' => '', 'berkas' => '', 'mtime' => 0, 'tema' => []];
        $f = $this->registryBerkas();
        if ($f === '') {
            $reg['sebab'] = 'registry Pemanfaatan belum dikonfigurasi untuk portal ini (xml/pemanfaatan.<id domain>.xml)';
            return $this->registry = $reg;
        }
        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($f);
        if (!$xml) {
            $reg['sebab'] = 'registry Pemanfaatan tidak bisa dibaca: ' . basename($f);
            return $this->registry = $reg;
        }
        $reg['ok'] = true;
        $reg['kabupaten'] = trim((string) ($xml['kabupaten'] ?? ''));
        $reg['id'] = trim((string) ($xml['id'] ?? ''));
        $reg['versi'] = trim((string) ($xml['versi'] ?? ''));
        $reg['berkas'] = basename($f);
        $reg['mtime'] = (int) filemtime($f);
        foreach ($xml->tema as $t) {
            $slug = strtolower(trim((string) ($t['slug'] ?? '')));
            if (!preg_match('/^[a-z0-9_-]{1,40}$/', $slug) || isset($reg['tema'][$slug])) { continue; }
            if ((string) ($t['aktif'] ?? '1') === '0') { continue; }
            $tema = [
                'slug' => $slug,
                'judul' => trim((string) ($t['judul'] ?? $slug)),
                'ikon' => trim((string) ($t['ikon'] ?? '')) ?: 'fa fa-bar-chart',
                'ringkas' => trim((string) ($t['ringkas'] ?? '')),
                'keterangan' => trim((string) $t->keterangan),
                'widget' => [],
            ];
            foreach ($t->widget as $w) {
                if ((string) ($w['aktif'] ?? '1') === '0') { continue; }
                $wslug = strtolower(trim((string) ($w['slug'] ?? '')));
                if (!preg_match('/^[a-z0-9_-]{1,40}$/', $wslug)) { continue; }
                $opsi = json_decode(trim((string) $w->opsi) ?: '{}', true);
                $lebar = (int) ($w['lebar'] ?? 12);
                $tema['widget'][] = [
                    'slug' => $wslug,
                    'judul' => trim((string) ($w['judul'] ?? $wslug)),
                    'chart' => strtolower(trim((string) ($w['chart'] ?? 'line'))) ?: 'line',
                    'lebar' => ($lebar >= 1 && $lebar <= 12) ? $lebar : 12,
                    'tinggi' => max(120, (int) ($w['tinggi'] ?? 320)),
                    'polaritas' => ((string) ($w['polaritas'] ?? '')) === 'turun_baik' ? 'turun_baik' : 'naik_baik',
                    'opsi' => is_array($opsi) ? $opsi : [],
                    'sql' => trim((string) $w->sql),
                    'catatan' => trim((string) $w->catatan),
                ];
            }
            $reg['tema'][$slug] = $tema;
        }
        return $this->registry = $reg;
    }

    /** Daftar tema untuk navigasi: [{slug, judul, ikon, ringkas}] */
    public function daftarTema(): array
    {
        $out = [];
        foreach ($this->registry()['tema'] as $t) {
            $out[] = ['slug' => $t['slug'], 'judul' => $t['judul'], 'ikon' => $t['ikon'], 'ringkas' => $t['ringkas']];
        }
        return $out;
    }

    public function tema(string $slug): ?array
    {
        return $this->registry()['tema'][strtolower(trim($slug))] ?? null;
    }

    /** Semua angka di dalam `IN (...)` SQL = id daftar_data yang dirujuk → metadata sumber (hanya yang lolos kebijakan, lihat kueri::sumber()). */
    public static function idDariSql(string $sql): array
    {
        $ids = [];
        if (preg_match_all('/\bIN\s*\(\s*((?:\d+\s*,\s*)*\d+)\s*\)/i', $sql, $m)) {
            foreach ($m[1] as $daftar) {
                foreach (preg_split('/\s*,\s*/', trim($daftar)) as $n) {
                    if ($n !== '' && ctype_digit($n)) { $ids[(int) $n] = true; }
                }
            }
        }
        return array_keys($ids);
    }

    // ------------------------------------------------------------------ data

    /**
     * Data satu tema: tiap widget dijalankan lewat kueri::jalankan() (kebijakan sesi penanya → publik = Terbuka saja).
     * @return array ok=true: tema, tema_list, widget[{slug,judul,chart,lebar,tinggi,polaritas,opsi,catatan,sql,kolom,baris,jumlah,terpotong,durasi_ms,sumber}|{…,galat}],
     *               kebijakan, tahun_aktif, kabupaten, registry, ditarik_pada, dari_cache
     *               ok=false: kode (RegistryKosong|TemaTidakAda), sebab, tema_list
     */
    public function data(string $slug): array
    {
        $reg = $this->registry();
        if (!$reg['ok']) {
            return ['ok' => false, 'kode' => 'RegistryKosong', 'sebab' => $reg['sebab'], 'tema_list' => []];
        }
        $t = $this->tema($slug);
        if (!$t) {
            return ['ok' => false, 'kode' => 'TemaTidakAda', 'sebab' => "tema '" . substr($slug, 0, 40) . "' tidak ada di registry", 'tema_list' => $this->daftarTema()];
        }
        $kb = $this->kebijakan();
        $cache = $this->cacheBaca($t['slug'], $kb, $reg['mtime']);
        if ($cache !== null) {
            $cache['dari_cache'] = true;
            return $cache;
        }
        $widgets = [];
        foreach ($t['widget'] as $w) {
            $item = $w;
            if ($w['sql'] === '') {
                $item['galat'] = 'sql widget kosong di registry';
            } else {
                $ids = self::idDariSql($w['sql']);
                $r = $this->jalankan($w['sql'], self::BATAS_BARIS, $ids, "pemanfaatan:{$t['slug']}/{$w['slug']}");
                if (empty($r['ok'])) {
                    $item['galat'] = (string) ($r['sebab'] ?? 'kueri gagal');
                } else {
                    $item['kolom'] = $r['kolom'];
                    $item['baris'] = $r['baris'];
                    $item['jumlah'] = $r['jumlah'];
                    $item['terpotong'] = $r['terpotong'];
                    $item['durasi_ms'] = $r['durasi_ms'];
                    $item['sumber'] = $r['sumber'];
                }
            }
            $widgets[] = $item;
        }
        $out = [
            'ok' => true,
            'tema' => ['slug' => $t['slug'], 'judul' => $t['judul'], 'ikon' => $t['ikon'], 'ringkas' => $t['ringkas'], 'keterangan' => $t['keterangan']],
            'tema_list' => $this->daftarTema(),
            'widget' => $widgets,
            'kebijakan' => ['role' => $kb['role'], 'sifat_terlihat' => $kb['sifat_terlihat'], 'kabupaten_id' => $kb['kabupaten_id']],
            'tahun_aktif' => $kb['tahun_aktif'],
            'kabupaten' => $reg['kabupaten'],
            'registry' => ['berkas' => $reg['berkas'], 'versi' => $reg['versi']],
            'ditarik_pada' => date('c'),
            'dari_cache' => false,
        ];
        $this->cacheTulis($t['slug'], $kb, $reg['mtime'], $out);
        return $out;
    }

    // ------------------------------------------------------------------ cache berkas

    private function cacheDetik(): int
    {
        $v = getenv('SDI_PEMANFAATAN_CACHE_DETIK');
        if ($v === false || trim((string) $v) === '') { return self::CACHE_DETIK; }
        $n = (int) $v;
        return $n < 0 ? 0 : min($n, 86400);
    }

    /** Kunci = portal + tema + kebijakan (sifat, OPD Tertutup) + mtime registry → ubah registry = cache kedaluwarsa. */
    private function cacheBerkas(string $slug, array $kb, int $mtime): string
    {
        $kunci = sha1(implode('|', [(string) $kb['kabupaten_id'], $slug, implode(',', $kb['sifat_terlihat']), (string) ($kb['opd_tertutup'] ?? ''), (string) $mtime]));
        return rtrim(sys_get_temp_dir(), '/') . "/sdi_pemanfaatan_{$kunci}.json";
    }

    private function cacheBaca(string $slug, array $kb, int $mtime): ?array
    {
        $ttl = $this->cacheDetik();
        if ($ttl <= 0) { return null; }
        $f = $this->cacheBerkas($slug, $kb, $mtime);
        if (!is_file($f) || (time() - (int) filemtime($f)) > $ttl) { return null; }
        $isi = json_decode((string) file_get_contents($f), true);
        return (is_array($isi) && !empty($isi['ok'])) ? $isi : null;
    }

    private function cacheTulis(string $slug, array $kb, int $mtime, array $out): void
    {
        if ($this->cacheDetik() <= 0) { return; }
        $f = $this->cacheBerkas($slug, $kb, $mtime);
        $tmp = $f . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, json_encode($out)) !== false) {
            @rename($tmp, $f);
        }
    }

    // ------------------------------------------------------------------ halaman

    /** vueData halaman: tema aktif (slug tak dikenal → tema pertama), daftar tema, status registry. */
    public function loadTable(string $slug = ''): array
    {
        $reg = $this->registry();
        $list = $this->daftarTema();
        $slug = strtolower(trim($slug));
        if ($slug === '' || !isset($reg['tema'][$slug])) {
            $slug = $list ? $list[0]['slug'] : '';
        }
        $GLOBALS['vueData']['tema'] = $slug;
        $GLOBALS['vueData']['temaList'] = $list;
        $GLOBALS['vueData']['registryOk'] = $reg['ok'];
        $GLOBALS['vueData']['registrySebab'] = $reg['sebab'];
        $GLOBALS['vueData']['kabupaten'] = $reg['kabupaten'];
        return $slug !== '' ? ($reg['tema'][$slug] ?? []) : [];
    }
}
