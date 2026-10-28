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
 * Halaman publik (#11221): bangkitkan('semua'|'publik') juga menulis <dir>/<id domain>/publik/{beranda,dataset,insight,publikasi}.json
 * (+ publik/unduh/*.csv) dalam bentuk JSON tema publik-sdi-sumenep — insight/infografis/publikasi dipilih dari snapshot tema yang sama
 * dengan dashboard /sdi — dibaca app publik lewat snapshotDir() statis.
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
     * Snapshot app publik (#11221, tema phpVB publik-sdi-sumenep): <dir>/publik/beranda.json (ringkasan, sektoral, indikator
     * infografis, statistik akses), dataset.json (raw per OPD), insight.json, publikasi.json + unduh/*.csv, langsung dalam bentuk
     * kontrak JSON tema (header public/publik-sdi-sumenep/js/*.js di phpVB) — app publik hanya menyajikan berkas ini, tanpa kueri.
     * Kebijakan publik seperti tema lain. Dipanggil SESUDAH snapshot tema ditulis (publikTema() membacanya).
     * Dataset = daftar data Terbuka dengan minimal satu nilai: tahun = tahun terakhir bernilai, diperbarui = modify_at nilai
     * terakhir, dilihat/diunduh = total v_akses sejak #11171. SDI tidak menyimpan berkas (unduhan dibuat saat diminta,
     * csv/xlsx/json) → format utama 'csv' + distribusi XLSX (tema v5.1.16: [8] = daftar {format,url}), ukuran = perkiraan
     * CSV dari jumlah nilai (±60 byte per baris).
     * @return array baris hasil bangkitkan(): {tema:'publik', ok, widget_ok, widget_galat, durasi_ms, sebab?}
     */
    private function bangkitkanPublik(string $dir): array
    {
        $t0 = microtime(true);
        $gagal = fn(string $sebab) => ['tema' => self::PUBLIK, 'ok' => false, 'widget_ok' => 0, 'widget_galat' => 1,
            'durasi_ms' => (int) round((microtime(true) - $t0) * 1000), 'sebab' => $sebab];

        $ringkas = $this->jalankan(
            "SELECT COUNT(*) AS daftar, SUM(d.prioritas = 'ya') AS prioritas, COUNT(DISTINCT NULLIF(d.urusan_id, 0)) AS urusan, "
            . "COUNT(DISTINCT d.opd_id) AS opd FROM v_daftar d WHERE d.sifat = 'Terbuka'",
            1, [], 'pemanfaatan:publik/ringkasan');
        if (empty($ringkas['ok'])) { return $gagal('ringkasan: ' . ($ringkas['sebab'] ?? 'kueri gagal')); }

        // kolom: 0 id, 1 nama, 2 opd_id, 3 opd, 4 periode, 5 tahun, 6 diperbarui, 7 nilai, 8 dilihat, 9 diunduh,
        //        10 satuan, 11 urusan, 12 kode indikator, 13 deskripsi (metadata detail dataset)
        $ds = $this->jalankan(<<<'SQL'
SELECT d.id, d.nama, d.opd_id, COALESCE(NULLIF(TRIM(d.opd), ''), 'Tanpa perangkat daerah') AS opd, d.periode,
       x.tahun, DATE_FORMAT(x.diperbarui, '%Y-%m-%d') AS diperbarui, x.nilai,
       COALESCE(a.dilihat, 0) AS dilihat, COALESCE(a.diunduh, 0) AS diunduh,
       d.satuan, d.urusan, d.kodeindikator, SUBSTRING(d.deskripsi, 1, 400) AS deskripsi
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
        $item = [];   // [judul, opd, [FORMAT…], dilihat, diunduh, "i-k", diperbarui, id] — baris sektoral beranda (tema v5.1.17; id: hitungan live app publik)
        foreach ($ds['baris'] as $r) {
            $kunci = (string) ($r[2] ?? 0);
            if (!isset($posOpd[$kunci])) {
                $posOpd[$kunci] = count($raw);
                $raw[] = [$r[3], $r[3], 'org', []];
            }
            $i = $posOpd[$kunci];
            $k = count($raw[$i][3]);
            $mb = max(0.1, round(((int) $r[7]) * 60 / 1048576, 1));
            // [8] distribusi DCAT CSV + XLSX (mencatat diunduh), [9] metadata (kunci tema v5.1.13), [10] id daftar data
            $md = array_filter(['satuan' => (string) $r[10], 'klasifikasi' => (string) $r[11], 'kode_ref' => (string) $r[12],
                'definisi' => trim(preg_replace('/\s+/', ' ', strip_tags((string) $r[13])))], fn($v) => $v !== '');
            $raw[$i][3][] = [$r[1], 'csv', (int) $r[5], (string) $r[6], ucfirst((string) ($r[4] ?: 'tahunan')), $mb, (int) $r[8], (int) $r[9],
                [['format' => 'csv', 'url' => "/sdi/dcat/csv/{$r[0]}"], ['format' => 'xlsx', 'url' => "/sdi/dcat/xlsx/{$r[0]}"]],
                (object) $md, (int) $r[0]];
            $item[] = [$r[1], $r[3], ['CSV', 'XLSX'], (int) $r[8], (int) $r[9], "{$i}-{$k}", (string) $r[6], (int) $r[0]];
        }
        $terbaru = $item;
        usort($terbaru, fn($a, $b) => strcmp($b[6], $a[6]));
        $populer = array_values(array_filter($item, fn($x) => $x[3] + $x[4] > 0));
        usort($populer, fn($a, $b) => ($b[3] + $b[4]) <=> ($a[3] + $a[4]) ?: strcmp($b[6], $a[6]));

        // statistik_akses opsional (#11171): tabel belum ada → kueri gagal → tanpa statistik, bukan galat
        $akses = $this->jalankan("SELECT SUM(CASE WHEN a.jenis = 'lihat' THEN a.jumlah ELSE 0 END) AS dilihat, "
            . "SUM(CASE WHEN a.jenis = 'unduh' THEN a.jumlah ELSE 0 END) AS diunduh FROM v_akses a", 1, [], 'pemanfaatan:publik/akses');
        [$dilihat, $diunduh] = !empty($akses['ok']) ? array_map('intval', $akses['baris'][0] ?? [0, 0]) : [0, 0];

        [$daftar, $prioritas, $urusan, $opd] = array_map('intval', $ringkas['baris'][0] ?? [0, 0, 0, 0]);
        $tanggal = date('Y-m-d');
        $meta = ['dibuat_pada' => date('c'), 'dataset' => count($item), 'terpotong' => (bool) $ds['terpotong']];
        $tema = $this->publikTema($dir, $tanggal);

        // Publikasi: SDI tidak menyimpan dokumen laporan → berkas CSV yang dibangkitkan dari snapshot ini sendiri:
        // katalog daftar data Terbuka per OPD + tabel indikator per tema. Kolom url = nama berkas (app publik menambah /{app}/unduh/).
        $unduh = [];
        $dok = [];
        $opdNama = [];
        foreach ($raw as $o => [$nama, , , $baris]) {
            $opdNama[] = $nama;
            $isi = [['Judul', 'Tahun terakhir', 'Diperbarui', 'Frekuensi', 'Dilihat', 'Diunduh']];
            foreach ($baris as $b) { $isi[] = [$b[0], $b[2], $b[3], $b[4], $b[6], $b[7]]; }
            $file = 'katalog-' . array_search($o, $posOpd, true) . '.csv';
            $unduh[$file] = self::csv($isi);
            $dok[] = [$o, "Katalog Daftar Data Terbuka {$nama}", 0, max(array_column($baris, 2)), 'csv', self::mb($unduh[$file]), 0, $tanggal, $file];
        }
        $lintas = count($opdNama);
        if ($tema['tabel']) { $opdNama[] = 'Lintas perangkat daerah'; }
        foreach ($tema['tabel'] as $slugTema => [$judul, $isi, $tahun]) {
            $file = "indikator-{$slugTema}.csv";
            $unduh[$file] = self::csv($isi);
            $dok[] = [$lintas, "Tabel Indikator {$judul}", 1, $tahun, 'csv', self::mb($unduh[$file]), 0, $tanggal, $file];
        }

        $berkas = [
            'beranda' => [
                'ringkasan' => [
                    ['ikon' => 'fl', 'angka' => $daftar, 'label' => 'Total Daftar Data'],
                    ['ikon' => 'st', 'angka' => $prioritas, 'label' => 'Data Prioritas'],
                    ['ikon' => 'bk', 'angka' => $urusan, 'label' => 'Urusan Diampu'],
                    ['ikon' => 'org', 'angka' => $opd, 'label' => 'Produsen Data'],
                ],
                'sektoral' => ['a' => array_slice($terbaru, 0, 6), 'b' => array_slice($populer ?: $terbaru, 0, 6)],
                // bahan kartu infografis (gaya kartu = JSON statik app publik) + statistik kaki halaman
                'indikator' => $tema['indikator'],
                'statistik' => $dilihat + $diunduh > 0 ? [
                    ['ikon' => 'eye', 'angka' => $dilihat, 'label' => 'kali data dilihat'],
                    ['ikon' => 'dl', 'angka' => $diunduh, 'label' => 'kali data diunduh'],
                ] : [],
                'snapshot' => $meta,
            ],
            'dataset' => ['raw' => $raw, 'snapshot' => $meta],
            'insight' => ['ins' => $tema['insight'], 'contoh' => false, 'catatan' => '', 'snapshot' => $meta],
            'publikasi' => ['opd' => $opdNama, 'jenis' => ['Katalog Daftar Data', 'Tabel Indikator'], 'dok' => $dok, 'snapshot' => $meta],
        ];

        $sub = "{$dir}/" . self::PUBLIK;
        if (!is_dir("{$sub}/unduh") && !@mkdir("{$sub}/unduh", 0775, true)) { return $gagal('gagal membuat folder snapshot publik'); }
        $tulis = [];
        foreach ($berkas as $nama => $isi) { $tulis["{$nama}.json"] = json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
        foreach ($unduh as $file => $isi) { $tulis["unduh/{$file}"] = $isi; }
        foreach ($tulis as $nama => $isi) {
            $f = "{$sub}/{$nama}";
            $tmp = $f . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, $isi) === false || !@rename($tmp, $f)) {
                return $gagal("gagal menulis {$nama}");
            }
        }
        foreach (glob("{$sub}/unduh/*.csv") ?: [] as $f) {
            if (!isset($unduh[basename($f)])) { @unlink($f); }   // OPD/tema yang hilang dari snapshot ini
        }
        return ['tema' => self::PUBLIK, 'ok' => true, 'widget_ok' => count($berkas), 'widget_galat' => 0, 'durasi_ms' => (int) round((microtime(true) - $t0) * 1000)]
            + ($ds['terpotong'] ? ['sebab' => 'dataset terpotong pada ' . self::BATAS_PUBLIK . ' baris'] : []);
    }

    /**
     * Bahan halaman publik dari snapshot tema menu (berkas <dir>/<tema>.json yang baru ditulis bangkitkan(), atau yang ada bila
     * bangkitkan('publik') saja) — data yang SAMA dengan dashboard /sdi, dipilih ulang untuk tema publik-sdi-sumenep:
     *  - insight   : satu kartu per seri (id daftar data) widget garis/area/mixed/kolom berkolom id,nama,satuan,opd,tahun,nilai,
 *                judul = nama daftar data di widget kpi tema bila ada;
     *                hanya yang bisa digambar insight.js (≥ 2 tahun bernilai, nilai ≥ 0, maks > 0). Satu id = satu kartu.
     *  - indikator : capaian terakhir (widget kpi) pertama per tema yang belum dipakai tema lain → kartu infografis beranda.
     *  - tabel     : per tema [judul, baris CSV, tahun terakhir] — kpi + seri, unik per (id, tahun).
     */
    private function publikTema(string $dir, string $tanggal): array
    {
        $out = ['insight' => [], 'indikator' => [], 'tabel' => []];
        $kunciId = [];
        $kpiPakai = [];
        foreach ($this->daftarTema() as $t) {
            $snap = is_file("{$dir}/{$t['slug']}.json") ? json_decode((string) file_get_contents("{$dir}/{$t['slug']}.json"), true) : null;
            if (!is_array($snap) || empty($snap['ok'])) { continue; }
            $namaId = [];
            $sel = [];   // "id|tahun" => [indikator, satuan, produsen, tahun, nilai]
            $kpi = [];
            foreach ($snap['widget'] ?? [] as $w) {
                $kol = $w['kolom'] ?? [];
                if (array_slice($kol, 0, 6) !== ['id', 'nama', 'satuan', 'opd', 'tahun', 'nilai']) { continue; }
                $seri = [];
                foreach ($w['baris'] ?? [] as $r) {
                    if ($w['chart'] === 'kpi') {
                        $namaId[$r[0]] = $r[1];
                        if ($r[5] !== null && $r[4] !== null) { $kpi[] = $r + ['polaritas' => $w['polaritas'] ?? '']; }
                    } else {
                        $seri[$r[0]][] = $r;
                    }
                    if ($r[5] !== null && $r[4] !== null) { $sel["{$r[0]}|{$r[4]}"] ??= [$r[0], $r[1], $r[2], $r[3], (int) $r[4], $r[5]]; }
                }
                if (!in_array($w['chart'], ['line', 'area', 'mixed', 'column'], true)) { continue; }
                foreach ($seri as $id => $baris) {
                    $d = [];
                    foreach ($baris as $r) {
                        if ($r[5] !== null && $r[4] !== null) { $d[] = [(string) $r[4], (float) $r[5]]; }
                    }
                    $nilai = array_column($d, 1);
                    if (isset($kunciId[$id]) || count($d) < 2 || min($nilai) < 0 || max($nilai) <= 0) { continue; }
                    $nama = (string) $baris[0][1];
                    $kunciId[$id] = "{$t['slug']}-{$id}";
                    $out['insight'][] = [
                        'k' => $kunciId[$id],
                        // nama daftar data dari widget kpi tema (nama seri widget sering label sumber, mis. "BPS")
                        't' => trim((string) ($namaId[$id] ?? (count($seri) === 1 ? $w['judul'] : (mb_strlen($nama) > 15 ? $nama : "{$w['judul']}: {$nama}")))),
                        'u' => mb_strtolower((string) ($baris[0][2] ?: 'nilai')), 's' => (string) $baris[0][3],
                        'type' => $w['chart'] === 'column' ? 'bar' : 'line', 'h' => 'Tahun', 'date' => $tanggal, 'd' => $d,
                        'tema' => $t['slug'],
                    ];
                }
            }
            foreach ($kpi as $r) {
                if (isset($kpiPakai[$r[0]])) { continue; }
                $kpiPakai[$r[0]] = true;
                $out['indikator'][] = ['tema' => $t['slug'], 'topik' => $t['judul'], 'nama' => trim((string) $r[1]), 'satuan' => (string) $r[2],
                    'opd' => (string) $r[3], 'tahun' => (int) $r[4], 'nilai' => (float) $r[5], 'delta' => $r[6] === null ? null : (float) $r[6],
                    'tahun_sebelum' => $r[7] === null ? null : (int) $r[7], 'polaritas' => $r['polaritas'], 'k' => $r[0]];
                break;
            }
            if ($sel) {
                $isi = array_values($sel);
                foreach ($isi as &$b) { $b[1] = trim((string) ($namaId[$b[0]] ?? $b[1])); unset($b[0]); $b = array_values($b); }
                unset($b);
                usort($isi, fn($a, $b) => strcmp($a[0], $b[0]) ?: $a[3] <=> $b[3]);
                $out['tabel'][$t['slug']] = [$t['judul'], array_merge([['Indikator', 'Satuan', 'Produsen data', 'Tahun', 'Nilai']], $isi), max(array_column($isi, 3))];
            }
        }
        foreach ($out['indikator'] as &$x) { $x['k'] = $kunciId[$x['k']] ?? ''; }   // kartu → detail insight seri yang sama, bila ada
        unset($x);
        return $out;
    }

    private static function csv(array $baris): string
    {
        $h = fopen('php://temp', 'r+');
        fwrite($h, "\xEF\xBB\xBF");   // BOM: Excel membaca UTF-8
        foreach ($baris as $b) {
            // teks dari produsen data yang diawali = + - @ dibaca rumus oleh spreadsheet → awali kutip
            $b = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'{$v}" : $v, $b);
            fputcsv($h, $b, ',', '"', '');
        }
        rewind($h);
        $s = (string) stream_get_contents($h);
        fclose($h);
        return $s;
    }

    private static function mb(string $isi): float
    {
        return max(0.01, round(strlen($isi) / 1048576, 2));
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
