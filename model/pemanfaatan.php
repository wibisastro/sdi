<?php

namespace App\sdi\model;

/**
 * Model menu Pemanfaatan + beranda dashboard — chart per tema dari SNAPSHOT JSON statis (#11158;
 * rencana/sdi-pemanfaatan-kueri-chart.md §9–§11, repo sdi).
 *
 * Alur:
 *  - registry per portal  xml/pemanfaatan.<id domain>.xml (fallback xml/pemanfaatan.xml) → tema → widget {sql, chart, opsi}
 *  - bangkitkan(tema|semua) — HANYA admin/webmaster (gerbang di controller): jalankan semua widget lewat kueri::jalankan()
 *    (READ ONLY + batas + audit) dengan kebijakan PUBLIK yang dipaksa (sifat Terbuka saja, tanpa OPD Tertutup), lalu tulis
 *    snapshot <dir>/<id domain>/<tema>.json secara atomik. Satu proses pada satu waktu (flock).
 *  - data(tema) — publik: hanya MEMBACA snapshot; tidak pernah menjalankan kueri. Belum ada → SnapshotBelumAda.
 * Kebijakan dipaksa publik karena berkas snapshot dibaca pengunjung anonim: data Terbatas/Tertutup yang terlihat oleh admin
 * yang menekan tombol tidak boleh ikut tersimpan. SQL widget tidak ikut ke snapshot (publik tidak membutuhkannya).
 * Lokasi snapshot: env SDI_PEMANFAATAN_SNAPSHOT_DIR → <app>/json/pemanfaatan (di-ignore git) → <temp>/sdi_pemanfaatan.
 */
class pemanfaatan extends kueri
{
    const BATAS_BARIS = 500;      // per widget

    private ?array $registry = null;

    function __construct()
    {
        parent::__construct();
    }

    /** Kebijakan selalu PUBLIK untuk model ini (snapshot dibaca anonim). Identitas penekan tombol tetap tercatat di audit. */
    public function kebijakan(): array
    {
        $kb = parent::kebijakan();
        $kb['sifat_terlihat'] = ['Terbuka'];
        $kb['opd_tertutup'] = null;
        $kb['opd_tertutup_nama'] = null;
        return $kb;
    }

    // ------------------------------------------------------------------ registry

    private function idDomain(): string
    {
        global $config;
        return preg_replace('/[^0-9A-Za-z_-]/', '', trim((string) ($config->domain->attr['id'] ?? ''))) ?: 'umum';
    }

    /** Berkas registry portal aktif: xml/pemanfaatan.<id domain>.xml, lalu xml/pemanfaatan.xml. '' bila tidak ada. */
    public function registryBerkas(): string
    {
        $dir = __DIR__ . '/../xml';
        foreach (["{$dir}/pemanfaatan.{$this->idDomain()}.xml", "{$dir}/pemanfaatan.xml"] as $f) {
            if (is_file($f)) { return $f; }
        }
        return '';
    }

    /** Registry terurai: {ok, sebab?, kabupaten, id, versi, berkas, sha1, tema: {slug: {slug, judul, ikon, ringkas, keterangan, menu, widget: [...]}}} */
    public function registry(): array
    {
        if ($this->registry !== null) { return $this->registry; }
        $reg = ['ok' => false, 'sebab' => '', 'kabupaten' => '', 'id' => '', 'versi' => '', 'berkas' => '', 'sha1' => '', 'tema' => []];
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
        $reg['sha1'] = (string) sha1_file($f);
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
                'menu' => (string) ($t['menu'] ?? '1') !== '0',   // menu="0": tidak tampil di pil/daftar tema (mis. beranda)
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

    /** Daftar tema untuk navigasi (tanpa tema menu="0"): [{slug, judul, ikon, ringkas}] */
    public function daftarTema(): array
    {
        $out = [];
        foreach ($this->registry()['tema'] as $t) {
            if (!$t['menu']) { continue; }
            $out[] = ['slug' => $t['slug'], 'judul' => $t['judul'], 'ikon' => $t['ikon'], 'ringkas' => $t['ringkas']];
        }
        return $out;
    }

    public function tema(string $slug): ?array
    {
        return $this->registry()['tema'][strtolower(trim($slug))] ?? null;
    }

    /** Semua angka di dalam `IN (...)` SQL = id daftar_data yang dirujuk → metadata sumber (hanya yang lolos kebijakan). */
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

    // ------------------------------------------------------------------ snapshot

    /** Folder snapshot portal aktif (dibuat bila perlu). '' bila tidak ada yang bisa ditulis. */
    public function snapshotDir(bool $buat = false): string
    {
        $env = trim((string) getenv('SDI_PEMANFAATAN_SNAPSHOT_DIR'));
        $kandidat = [];
        if ($env !== '') { $kandidat[] = rtrim($env, '/'); }
        $kandidat[] = __DIR__ . '/../json/pemanfaatan';
        $kandidat[] = rtrim(sys_get_temp_dir(), '/') . '/sdi_pemanfaatan';
        foreach ($kandidat as $akar) {
            $dir = "{$akar}/{$this->idDomain()}";
            if (is_dir($dir) && (!$buat || is_writable($dir))) { return $dir; }
            if ($buat && (is_dir($akar) ? is_writable($akar) : @mkdir($akar, 0775, true)) && (is_dir($dir) || @mkdir($dir, 0775, true)) && is_writable($dir)) {
                return $dir;
            }
        }
        return '';
    }

    private function snapshotBerkas(string $slug, bool $buat = false): string
    {
        $dir = $this->snapshotDir($buat);
        return $dir === '' ? '' : "{$dir}/{$slug}.json";
    }

    /** Hitung satu tema (menjalankan kueri). Hanya dipanggil dari bangkitkan(). */
    private function hitung(array $t, array $reg, array $kb): array
    {
        $t0 = microtime(true);
        $widgets = [];
        $ok = 0;
        $galat = 0;
        foreach ($t['widget'] as $w) {
            $item = $w;
            unset($item['sql']);
            if ($w['sql'] === '' && !empty($w['opsi']['sumber'])) {
                // widget turunan (mis. ubin tema) memakai baris widget lain di klien — tanpa kueri sendiri
                $ok++;
            } elseif ($w['sql'] === '') {
                $item['galat'] = 'sql widget kosong di registry';
                $galat++;
            } else {
                $r = $this->jalankan($w['sql'], self::BATAS_BARIS, self::idDariSql($w['sql']), "pemanfaatan:{$t['slug']}/{$w['slug']}");
                if (empty($r['ok'])) {
                    $item['galat'] = (string) ($r['sebab'] ?? 'kueri gagal');
                    $galat++;
                } else {
                    $item['kolom'] = $r['kolom'];
                    $item['baris'] = $r['baris'];
                    $item['jumlah'] = $r['jumlah'];
                    $item['terpotong'] = $r['terpotong'];
                    $item['sumber'] = $r['sumber'];
                    $ok++;
                }
            }
            $widgets[] = $item;
        }
        $durasi = (int) round((microtime(true) - $t0) * 1000);
        return [
            'ok' => true,
            'tema' => ['slug' => $t['slug'], 'judul' => $t['judul'], 'ikon' => $t['ikon'], 'ringkas' => $t['ringkas'], 'keterangan' => $t['keterangan']],
            'widget' => $widgets,
            'kebijakan' => ['sifat_terlihat' => $kb['sifat_terlihat'], 'kabupaten_id' => $kb['kabupaten_id']],
            'tahun_aktif' => $kb['tahun_aktif'],
            'kabupaten' => $reg['kabupaten'],
            'snapshot' => [
                'dibuat_pada' => date('c'),
                'dibuat_oleh' => $kb['email'] ?: ($kb['role'] ?? ''),
                'registry' => $reg['berkas'], 'registry_versi' => $reg['versi'], 'registry_sha1' => $reg['sha1'],
                'durasi_ms' => $durasi, 'widget_ok' => $ok, 'widget_galat' => $galat,
            ],
        ];
    }

    /**
     * Bangkitkan snapshot satu tema atau semua (termasuk tema menu="0" seperti beranda). Gerbang admin ada di controller.
     * @return array {ok, hasil: [{tema, ok, widget_ok, widget_galat, durasi_ms, sebab?}], dir} | {ok:false, kode, sebab}
     */
    public function bangkitkan(string $slug): array
    {
        $reg = $this->registry();
        if (!$reg['ok']) {
            return ['ok' => false, 'kode' => 'RegistryKosong', 'sebab' => $reg['sebab']];
        }
        $slug = strtolower(trim($slug));
        if ($slug === '' || $slug === 'semua') {
            $daftar = array_values($reg['tema']);
        } else {
            $t = $this->tema($slug);
            if (!$t) {
                return ['ok' => false, 'kode' => 'TemaTidakAda', 'sebab' => "tema '" . substr($slug, 0, 40) . "' tidak ada di registry"];
            }
            $daftar = [$t];
        }
        $dir = $this->snapshotDir(true);
        if ($dir === '') {
            return ['ok' => false, 'kode' => 'SnapshotTakBisaDitulis', 'sebab' => 'tidak ada folder snapshot yang bisa ditulis (atur SDI_PEMANFAATAN_SNAPSHOT_DIR)'];
        }
        $kunci = @fopen("{$dir}/.bangkitkan.lock", 'c');
        if (!$kunci || !flock($kunci, LOCK_EX | LOCK_NB)) {
            return ['ok' => false, 'kode' => 'SedangBerjalan', 'sebab' => 'regenerasi lain sedang berjalan; coba lagi sebentar lagi'];
        }
        @set_time_limit(300);
        $kb = $this->kebijakan();
        $hasil = [];
        try {
            foreach ($daftar as $t) {
                $out = $this->hitung($t, $reg, $kb);
                $f = "{$dir}/{$t['slug']}.json";
                $tmp = $f . '.' . getmypid() . '.tmp';
                $tulis = @file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false && @rename($tmp, $f);
                $hasil[] = ['tema' => $t['slug'], 'ok' => $tulis] + array_intersect_key($out['snapshot'], array_flip(['widget_ok', 'widget_galat', 'durasi_ms']))
                    + ($tulis ? [] : ['sebab' => 'gagal menulis berkas snapshot']);
            }
        } finally {
            flock($kunci, LOCK_UN);
            fclose($kunci);
        }
        error_log(json_encode(['ev' => 'sdi.pemanfaatan.bangkitkan', 'email' => $kb['email'], 'role' => $kb['role'], 'tema' => array_column($hasil, 'tema'),
            'ok' => count(array_filter(array_column($hasil, 'ok'))), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']));
        return ['ok' => true, 'hasil' => $hasil, 'dir' => basename(dirname($dir)) . '/' . basename($dir)];
    }

    /**
     * Data satu tema dari snapshot (publik, tanpa kueri).
     * @return array ok=true: payload snapshot + tema_list ; ok=false: kode (RegistryKosong|TemaTidakAda|SnapshotBelumAda), sebab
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
        $f = $this->snapshotBerkas($t['slug']);
        $isi = ($f !== '' && is_file($f)) ? json_decode((string) file_get_contents($f), true) : null;
        if (!is_array($isi) || empty($isi['ok'])) {
            return ['ok' => false, 'kode' => 'SnapshotBelumAda', 'sebab' => "data tema '{$t['judul']}' belum dibangkitkan",
                'tema' => ['slug' => $t['slug'], 'judul' => $t['judul']], 'tema_list' => $this->daftarTema()];
        }
        $isi['tema_list'] = $this->daftarTema();
        $isi['registry_berubah'] = (($isi['snapshot']['registry_sha1'] ?? '') !== $reg['sha1']);
        return $isi;
    }

    // ------------------------------------------------------------------ halaman

    /** vueData halaman: tema aktif (slug tak dikenal → tema menu pertama), daftar tema, status registry, hak regenerasi. */
    public function loadTable(string $slug = ''): array
    {
        global $self;
        $reg = $this->registry();
        $list = $this->daftarTema();
        $slug = strtolower(trim($slug));
        if ($slug === '' || !isset($reg['tema'][$slug])) {
            $slug = $list ? $list[0]['slug'] : '';
        }
        $role = (string) ($self->ses->val['userRole'] ?? '');
        $GLOBALS['vueData']['tema'] = $slug;
        $GLOBALS['vueData']['temaList'] = $list;
        $GLOBALS['vueData']['registryOk'] = $reg['ok'];
        $GLOBALS['vueData']['registrySebab'] = $reg['sebab'];
        $GLOBALS['vueData']['kabupaten'] = $reg['kabupaten'];
        $GLOBALS['vueData']['bolehBangkitkan'] = !empty($self->ses->val['account_id']) && in_array($role, ['admin', 'webmaster'], true);
        return $slug !== '' ? ($reg['tema'][$slug] ?? []) : [];
    }
}
