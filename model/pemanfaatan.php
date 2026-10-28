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
 *  - Data Kecamatan (#11170): kecTahun/kecDaftar/kecNilai — kueri tetap atas v_* dengan kebijakan publik, di-cache berkas
 *    <dir>/<id domain>/kecamatan/*.json (1 jam, env SDI_PEMANFAATAN_KEC_DETIK) dan dibersihkan saat bangkitkan. Bukan snapshot
 *    penuh karena isinya ±1.100 daftar data × 27 kecamatan (+ desa); tiap kueri nilai tersaring satu id daftar data.
 * Kebijakan dipaksa publik karena berkas snapshot dibaca pengunjung anonim: data Terbatas/Tertutup yang terlihat oleh admin
 * yang menekan tombol tidak boleh ikut tersimpan. SQL widget tidak ikut ke snapshot (publik tidak membutuhkannya).
 * Lokasi snapshot: env SDI_PEMANFAATAN_SNAPSHOT_DIR → <app>/json/pemanfaatan (di-ignore git) → <temp>/sdi_pemanfaatan.
 * Halaman publik (#11221): bangkitkan('semua'|'publik') juga menulis <dir>/<id domain>/publik/{beranda,dataset}.json dalam
 * bentuk JSON tema publik-sdi-sumenep, dibaca app publik lewat snapshotDir() statis.
 */
class pemanfaatan extends kueri
{
    const BATAS_BARIS = 500;      // per widget
    const PUBLIK = 'publik';      // subfolder snapshot app publik (#11221); juga nama "tema" untuk bangkitkan('publik')
    const BATAS_PUBLIK = 20000;   // baris dataset publik (Sumenep ±4.400 daftar data Terbuka bernilai)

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

    private static function idDomain(): string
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

    /** Folder snapshot portal aktif (dibuat bila perlu). '' bila tidak ada yang bisa ditulis.
     *  Statis: app publik (#11221) membacanya tanpa membuat model (tanpa koneksi DB). */
    public static function snapshotDir(bool $buat = false): string
    {
        $env = trim((string) getenv('SDI_PEMANFAATAN_SNAPSHOT_DIR'));
        $kandidat = [];
        if ($env !== '') { $kandidat[] = rtrim($env, '/'); }
        $kandidat[] = __DIR__ . '/../json/pemanfaatan';
        $kandidat[] = rtrim(sys_get_temp_dir(), '/') . '/sdi_pemanfaatan';
        foreach ($kandidat as $akar) {
            $dir = "{$akar}/" . self::idDomain();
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
        $publik = in_array($slug, ['', 'semua', self::PUBLIK], true);
        if ($slug === '' || $slug === 'semua') {
            $daftar = array_values($reg['tema']);
        } elseif ($slug === self::PUBLIK) {
            $daftar = [];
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
            if ($publik) {
                $hasil[] = $this->bangkitkanPublik($dir);
            }
            $this->kecBersihkan($dir);
        } finally {
            flock($kunci, LOCK_UN);
            fclose($kunci);
        }
        error_log(json_encode(['ev' => 'sdi.pemanfaatan.bangkitkan', 'email' => $kb['email'], 'role' => $kb['role'], 'tema' => array_column($hasil, 'tema'),
            'ok' => count(array_filter(array_column($hasil, 'ok'))), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']));
        return ['ok' => true, 'hasil' => $hasil, 'dir' => basename(dirname($dir)) . '/' . basename($dir)];
    }

    /**
     * Snapshot app publik (#11221, tema phpVB publik-sdi-sumenep): <dir>/publik/beranda.json (ringkasan + sektoral) dan
     * <dir>/publik/dataset.json (raw per OPD), langsung dalam bentuk kontrak JSON tema (header public/publik-sdi-sumenep/js/
     * index.js & dataset.js di phpVB) — app publik hanya menyajikan berkas ini, tanpa kueri. Kebijakan publik seperti tema lain.
     * Dataset = daftar data Terbuka dengan minimal satu nilai: tahun = tahun terakhir bernilai, diperbarui = modify_at nilai
     * terakhir, dilihat/diunduh = total v_akses sejak #11171. SDI tidak menyimpan berkas (unduhan dibuat saat diminta,
     * csv/xlsx/json) → format 'csv' dan ukuran = perkiraan dari jumlah nilai (±60 byte per baris CSV).
     * @return array baris hasil bangkitkan(): {tema:'publik', ok, widget_ok, widget_galat, durasi_ms, sebab?}
     */
    private function bangkitkanPublik(string $dir): array
    {
        $t0 = microtime(true);
        $gagal = fn(string $sebab) => ['tema' => self::PUBLIK, 'ok' => false, 'widget_ok' => 0, 'widget_galat' => 1,
            'durasi_ms' => (int) round((microtime(true) - $t0) * 1000), 'sebab' => $sebab];

        $ringkas = $this->jalankan(
            "SELECT COUNT(*) AS daftar, SUM(d.prioritas = 'ya') AS prioritas, COUNT(DISTINCT d.opd_id) AS opd FROM v_daftar d WHERE d.sifat = 'Terbuka'",
            1, [], 'pemanfaatan:publik/ringkasan');
        if (empty($ringkas['ok'])) { return $gagal('ringkasan: ' . ($ringkas['sebab'] ?? 'kueri gagal')); }

        // kolom: 0 id, 1 nama, 2 opd_id, 3 opd, 4 periode, 5 tahun, 6 diperbarui, 7 nilai, 8 dilihat, 9 diunduh
        $ds = $this->jalankan(<<<'SQL'
SELECT d.id, d.nama, d.opd_id, COALESCE(NULLIF(TRIM(d.opd), ''), 'Tanpa perangkat daerah') AS opd, d.periode,
       x.tahun, DATE_FORMAT(x.diperbarui, '%Y-%m-%d') AS diperbarui, x.nilai,
       COALESCE(a.dilihat, 0) AS dilihat, COALESCE(a.diunduh, 0) AS diunduh
FROM v_daftar d
JOIN (
  SELECT n.daftar_data_id, MAX(n.tahun) AS tahun, MAX(n.modify_at) AS diperbarui, COUNT(*) AS nilai
  FROM v_nilai n
  WHERE n.nilai IS NOT NULL AND n.nilai <> ''
  GROUP BY n.daftar_data_id
) x ON x.daftar_data_id = d.id
LEFT JOIN (
  SELECT a.daftar_data_id,
         SUM(CASE WHEN a.jenis = 'lihat' THEN a.jumlah ELSE 0 END) AS dilihat,
         SUM(CASE WHEN a.jenis = 'unduh' THEN a.jumlah ELSE 0 END) AS diunduh
  FROM v_akses a
  GROUP BY a.daftar_data_id
) a ON a.daftar_data_id = d.id
WHERE d.sifat = 'Terbuka'
ORDER BY opd, d.nama
SQL, self::BATAS_PUBLIK, [], 'pemanfaatan:publik/dataset');
        if (empty($ds['ok'])) { return $gagal('dataset: ' . ($ds['sebab'] ?? 'kueri gagal')); }

        $raw = [];
        $posOpd = [];
        $item = [];   // [judul, opd, FORMAT, dilihat, diunduh, "i-k", diperbarui] — baris sektoral beranda
        foreach ($ds['baris'] as $r) {
            $kunci = (string) ($r[2] ?? 0);
            if (!isset($posOpd[$kunci])) {
                $posOpd[$kunci] = count($raw);
                $raw[] = [$r[3], $r[3], 'org', []];
            }
            $i = $posOpd[$kunci];
            $k = count($raw[$i][3]);
            $mb = max(0.1, round(((int) $r[7]) * 60 / 1048576, 1));
            $raw[$i][3][] = [$r[1], 'csv', (int) $r[5], (string) $r[6], ucfirst((string) ($r[4] ?: 'tahunan')), $mb, (int) $r[8], (int) $r[9]];
            $item[] = [$r[1], $r[3], 'CSV', (int) $r[8], (int) $r[9], "{$i}-{$k}", (string) $r[6]];
        }
        $terbaru = $item;
        usort($terbaru, fn($a, $b) => strcmp($b[6], $a[6]));
        $populer = array_values(array_filter($item, fn($x) => $x[3] + $x[4] > 0));
        usort($populer, fn($a, $b) => ($b[3] + $b[4]) <=> ($a[3] + $a[4]) ?: strcmp($b[6], $a[6]));

        [$daftar, $prioritas, $opd] = array_map('intval', $ringkas['baris'][0] ?? [0, 0, 0]);
        $meta = ['dibuat_pada' => date('c'), 'dataset' => count($item), 'terpotong' => (bool) $ds['terpotong']];
        $berkas = [
            'beranda' => [
                'ringkasan' => [
                    ['ikon' => 'fl', 'angka' => $daftar, 'label' => 'Total Daftar Data'],
                    ['ikon' => 'st', 'angka' => $prioritas, 'label' => 'Data Prioritas'],
                    ['ikon' => 'od', 'angka' => $daftar - $prioritas, 'label' => 'Data Non Prioritas'],
                    ['ikon' => 'org', 'angka' => $opd, 'label' => 'Produsen Data'],
                ],
                'sektoral' => ['a' => array_slice($terbaru, 0, 6), 'b' => array_slice($populer ?: $terbaru, 0, 6)],
                'snapshot' => $meta,
            ],
            'dataset' => ['raw' => $raw, 'snapshot' => $meta],
        ];

        $sub = "{$dir}/" . self::PUBLIK;
        if (!is_dir($sub) && !@mkdir($sub, 0775, true)) { return $gagal('gagal membuat folder snapshot publik'); }
        foreach ($berkas as $nama => $isi) {
            $f = "{$sub}/{$nama}.json";
            $tmp = $f . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false || !@rename($tmp, $f)) {
                return $gagal("gagal menulis {$nama}.json");
            }
        }
        return ['tema' => self::PUBLIK, 'ok' => true, 'widget_ok' => 2, 'widget_galat' => 0, 'durasi_ms' => (int) round((microtime(true) - $t0) * 1000)]
            + ($ds['terpotong'] ? ['sebab' => 'dataset terpotong pada ' . self::BATAS_PUBLIK . ' baris'] : []);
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

    // ------------------------------------------------------------------ data kecamatan (#11170)

    /** Detik cache berkas halaman Data Kecamatan (env SDI_PEMANFAATAN_KEC_DETIK, default 1 jam); dibersihkan saat bangkitkan. */
    private function kecDetik(): int
    {
        $env = (int) getenv('SDI_PEMANFAATAN_KEC_DETIK');
        return $env > 0 ? $env : 3600;
    }

    /**
     * Jalankan SQL atas v_* (kebijakan publik dipaksa, tanpa audit per permintaan) dengan cache berkas
     * <snapshot dir>/kecamatan/<kunci>.json. Tanpa folder yang bisa ditulis → langsung dijalankan.
     */
    private function kecKueri(string $kunci, string $sql, int $batas, string $judul): array
    {
        $dir = $this->snapshotDir(true);
        $f = $dir !== '' ? "{$dir}/kecamatan/" . preg_replace('/[^a-z0-9_-]/', '', $kunci) . '.json' : '';
        if ($f !== '' && is_file($f) && (time() - (int) filemtime($f)) < $this->kecDetik()) {
            $isi = json_decode((string) file_get_contents($f), true);
            if (is_array($isi) && !empty($isi['ok'])) { return $isi; }
        }
        $this->auditSenyap = true;
        $r = $this->jalankan($sql, $batas, [], $judul);
        $this->auditSenyap = false;
        if (empty($r['ok'])) {
            return ['ok' => false, 'kode' => (string) ($r['kode'] ?? 'KueriGagal'), 'sebab' => (string) ($r['sebab'] ?? 'kueri gagal')];
        }
        $isi = ['ok' => true, 'kolom' => $r['kolom'], 'baris' => $r['baris'], 'terpotong' => $r['terpotong'], 'dibuat_pada' => date('c')];
        if ($f !== '' && (is_dir(dirname($f)) || @mkdir(dirname($f), 0775, true))) {
            $tmp = $f . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false) { @rename($tmp, $f); }
        }
        return $isi;
    }

    /** Hapus cache Data Kecamatan (dipanggil bangkitkan) supaya angka ikut segar bersama snapshot tema. */
    private function kecBersihkan(string $dir): void
    {
        foreach (glob("{$dir}/kecamatan/*.json") ?: [] as $f) { @unlink($f); }
    }

    private static function baris(array $r): array
    {
        return array_map(fn($b) => array_combine($r['kolom'], $b), $r['baris']);
    }

    /** Tahun yang punya nilai tingkat kecamatan (daftar data Terbuka), terbaru dulu: [{tahun, jumlah}]. */
    public function kecTahun(): array
    {
        $r = $this->kecKueri('tahun', "SELECT n.tahun, COUNT(DISTINCT n.daftar_data_id) AS jumlah
FROM v_nilai n
WHERE n.level = 'kecamatan' AND n.nilai IS NOT NULL AND n.nilai <> ''
GROUP BY n.tahun
ORDER BY n.tahun DESC", 100, 'pemanfaatan:kecamatan/tahun');
        if (empty($r['ok'])) { return $r; }
        return ['ok' => true, 'tahun' => array_map(fn($x) => ['tahun' => (int) $x['tahun'], 'jumlah' => (int) $x['jumlah']], self::baris($r)), 'dibuat_pada' => $r['dibuat_pada'] ?? null];
    }

    /** Daftar data bernilai kecamatan pada satu tahun, dikelompokkan per urusan: {urusan: [{id, nama, n, data: [...]}]}. */
    public function kecDaftar(int $tahun): array
    {
        $r = $this->kecKueri("daftar-{$tahun}", "SELECT d.id, d.nama, d.opd, d.satuan, d.urusan_id, d.urusan, x.n_kec
FROM v_daftar d
JOIN (
  SELECT n.daftar_data_id, COUNT(DISTINCT n.kec_id) AS n_kec
  FROM v_nilai n
  WHERE n.level = 'kecamatan' AND n.tahun = {$tahun} AND n.nilai IS NOT NULL AND n.nilai <> ''
  GROUP BY n.daftar_data_id
) x ON x.daftar_data_id = d.id
WHERE d.jenis <> 'Spasial'
ORDER BY d.urusan, d.nama", 5000, "pemanfaatan:kecamatan/daftar/{$tahun}");
        if (empty($r['ok'])) { return $r; }
        $urusan = [];
        foreach (self::baris($r) as $x) {
            // nama urusan di ref_urusan ada yang ganda (id berbeda) dan berakhiran spasi tak terlihat → satukan per nama bersih
            $nama = trim(preg_replace('/[\s\x{00A0}\x{00C2}]+/u', ' ', (string) ($x['urusan'] ?? ''))) ?: '(tanpa urusan)';
            $nama = preg_replace('/^URUSAN PEMERINTAHAN BIDANG /i', '', $nama);
            $kunci = mb_strtolower($nama);
            $urusan[$kunci] ??= ['nama' => mb_convert_case(mb_strtolower($nama), MB_CASE_TITLE), 'data' => []];
            $urusan[$kunci]['data'][] = ['id' => (int) $x['id'], 'nama' => trim((string) $x['nama']), 'opd' => (string) ($x['opd'] ?? ''),
                'satuan' => (string) ($x['satuan'] ?? ''), 'n_kec' => (int) $x['n_kec']];
        }
        $urusan = array_values($urusan);
        usort($urusan, fn($a, $b) => count($b['data']) <=> count($a['data']) ?: strcmp($a['nama'], $b['nama']));
        foreach ($urusan as &$u) { $u['n'] = count($u['data']); }
        return ['ok' => true, 'tahun' => $tahun, 'urusan' => $urusan, 'jumlah' => count($r['baris']), 'terpotong' => $r['terpotong'], 'dibuat_pada' => $r['dibuat_pada'] ?? null];
    }

    /** Nilai satu daftar data per kecamatan (kec=0, + nilai kabupaten) atau per desa/kelurahan dalam satu kecamatan. */
    public function kecNilai(int $id, int $kec, int $tahun): array
    {
        $meta = $this->kecKueri("meta-{$id}-{$tahun}", "SELECT d.id, d.nama, d.opd, d.satuan, d.rekap, d.urusan,
  (SELECT MAX(k.nilai) FROM v_nilai k WHERE k.daftar_data_id = d.id AND k.level = 'kabupaten' AND k.tahun = {$tahun}) AS kabupaten,
  (SELECT GROUP_CONCAT(DISTINCT t.tahun ORDER BY t.tahun) FROM v_nilai t WHERE t.daftar_data_id = d.id AND t.level = 'kecamatan' AND t.nilai <> '') AS tahun_kecamatan
FROM v_daftar d
WHERE d.id = {$id}", 1, "pemanfaatan:kecamatan/meta/{$id}");
        if (empty($meta['ok'])) { return $meta; }
        $m = self::baris($meta)[0] ?? null;
        if (!$m) { return ['ok' => false, 'kode' => 'DataTidakAda', 'sebab' => 'daftar data tidak ada atau bukan data Terbuka']; }
        if ($kec > 0) {
            $sql = "SELECT w.id, w.nama, MAX(n.nilai) AS nilai
FROM v_wilayah w
LEFT JOIN v_nilai n ON n.kel_id = w.id AND n.daftar_data_id = {$id} AND n.level = 'kelurahan' AND n.tahun = {$tahun}
WHERE w.level = 'kelurahan' AND w.parent_id = {$kec}
GROUP BY w.id, w.nama
ORDER BY w.nama";
        } else {
            $sql = "SELECT w.id, w.nama, MAX(n.nilai) AS nilai
FROM v_wilayah w
LEFT JOIN v_nilai n ON n.kec_id = w.id AND n.daftar_data_id = {$id} AND n.level = 'kecamatan' AND n.tahun = {$tahun}
WHERE w.level = 'kecamatan'
GROUP BY w.id, w.nama
ORDER BY w.nama";
        }
        $r = $this->kecKueri("nilai-{$id}-{$kec}-{$tahun}", $sql, 1000, "pemanfaatan:kecamatan/nilai/{$id}");
        if (empty($r['ok'])) { return $r; }
        return ['ok' => true, 'tahun' => $tahun, 'kec' => $kec,
            'data' => ['id' => (int) $m['id'], 'nama' => trim((string) $m['nama']), 'opd' => (string) ($m['opd'] ?? ''), 'satuan' => (string) ($m['satuan'] ?? ''),
                'rekap' => (string) ($m['rekap'] ?? ''), 'kabupaten' => $m['kabupaten'],
                'tahun_kecamatan' => array_map('intval', array_filter(explode(',', (string) ($m['tahun_kecamatan'] ?? ''))))],
            'wilayah' => array_map(fn($x) => ['id' => (int) $x['id'], 'nama' => (string) $x['nama'], 'nilai' => $x['nilai']], self::baris($r)),
            'dibuat_pada' => $r['dibuat_pada'] ?? null];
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
