<?php

namespace App\sdi\model;

/**
 * Model kueri kustom hanya-baca (MVC `kueri`, dipakai MCP gov3sdi tool sdi_kueri).
 *
 * Lapisan:
 *  1. kebijakan()  — dari sesi penanya: sifat yang boleh dilihat + OPD Tertutup (paritas terbuka/terbatas/tertutup).
 *  2. cte()        — skema virtual v_* sebagai CTE yang SUDAH disaring kebijakan; SQL pengguna hanya melihat v_*.
 *  3. periksa()    — satu SELECT, tanpa ';'/komentar/WITH; kata kunci tulis & skema sistem ditolak; setiap
 *                    referensi tabel (setelah FROM/JOIN/koma dalam FROM) wajib v_* atau subkueri.
 *  4. jalankan()   — bungkus `WITH ... SELECT q.* FROM (<sql>) q LIMIT n` (+ SET max_execution_time), jalankan di
 *                    START TRANSACTION READ ONLY, catat audit JSON ke error_log.
 *  0. Gerbang (controller): login wajib, hanya sesi agen gov3sdi kecuali webmaster, batas laju batasLaju().
 * Rencana & alasan: rencana/sdi-kueri-kustom.md (repo sdi). Kriteria terima: #11008 (C, D, E, F, G).
 */
class kueri extends basemodel
{
    /** Batas default/maks baris dan waktu (ms). Bisa ditimpa env SDI_KUERI_BARIS, SDI_KUERI_BARIS_MAKS, SDI_KUERI_DETIK. */
    const BARIS_DEFAULT = 5000;
    const BARIS_MAKS = 50000;
    const DETIK = 20;
    const SQL_MAKS = 20000; // karakter

    const VIRTUAL = ['v_daftar', 'v_nilai', 'v_status', 'v_telaah', 'v_wilayah', 'v_opd', 'v_urusan', 'v_tahun', 'v_akses'];

    /** true: audit tidak mencatat kueri yang berhasil (turunan dengan banyak kueri per permintaan mencatat ringkasan sendiri). */
    protected bool $auditSenyap = false;

    /** SQL yang sedang dijalankan jalankan(): CTE opsional (v_akses) hanya disertakan bila disebut — tabelnya belum ada di semua portal. */
    private string $sqlCte = '';

    const KATA_TERLARANG = [
        'insert', 'update', 'delete', 'replace', 'drop', 'alter', 'create', 'truncate', 'rename', 'grant', 'revoke',
        'load', 'outfile', 'dumpfile', 'infile', 'into', 'handler', 'call', 'lock', 'unlock', 'set', 'sleep', 'benchmark',
        'load_file', 'show', 'describe', 'desc', 'explain', 'analyze', 'optimize', 'flush', 'kill', 'prepare', 'execute',
        'deallocate', 'start', 'commit', 'rollback', 'savepoint', 'use', 'delimiter', 'get_lock', 'release_lock',
        'master_pos_wait', 'with', 'procedure', 'function', 'trigger', 'event', 'shutdown', 'reset', 'purge', 'change',
        'install', 'uninstall', 'import', 'binlog', 'cache', 'checksum', 'repair', 'backup', 'restore', 'help',
        'version', 'database', 'schema', 'user', 'current_user', 'session_user', 'system_user', 'connection_id',
    ];
    const SKEMA_SISTEM = ['information_schema', 'mysql', 'performance_schema', 'sys'];
    /** Token yang menutup daftar FROM (sesudahnya identifier bukan lagi nama tabel). */
    const PENUTUP_FROM = ['where', 'group', 'order', 'having', 'limit', 'on', 'using', 'union', 'select', 'inner', 'left', 'right', 'cross', 'natural', 'window', 'except', 'intersect', 'for', 'lock'];

    function __construct()
    {
        parent::__construct();
    }

    // ------------------------------------------------------------------ batas laju

    /** Hitung kueri per menit di sesi PHP (PHPSESSID per pengguna). @return string|null alasan penolakan */
    public function batasLaju(): ?string
    {
        $per = (int) (getenv('SDI_KUERI_PER_MENIT') !== false && getenv('SDI_KUERI_PER_MENIT') !== '' ? getenv('SDI_KUERI_PER_MENIT') : 30);
        if ($per <= 0 || session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }
        $menit = (int) floor(time() / 60);
        $l = $_SESSION['sdi_kueri_laju'] ?? ['menit' => $menit, 'n' => 0];
        if (($l['menit'] ?? 0) !== $menit) {
            $l = ['menit' => $menit, 'n' => 0];
        }
        $l['n'] = (int) ($l['n'] ?? 0) + 1;
        $_SESSION['sdi_kueri_laju'] = $l;
        if ($l['n'] > $per) {
            $this->audit('tolak:laju', $this->kebijakan(), '', ['n' => $l['n'], 'per_menit' => $per]);
            return "terlalu sering: lebih dari {$per} kueri per menit dari akun ini — tunggu sebentar atau gabungkan kueri";
        }
        return null;
    }

    // ------------------------------------------------------------------ kebijakan

    /** Batas efektif (env dapat menimpa; nilai di luar rentang dikembalikan ke default). */
    public function batas(): array
    {
        $baris = (int) (getenv('SDI_KUERI_BARIS') ?: self::BARIS_DEFAULT);
        $maks = (int) (getenv('SDI_KUERI_BARIS_MAKS') ?: self::BARIS_MAKS);
        $detik = (int) (getenv('SDI_KUERI_DETIK') ?: self::DETIK);
        if ($baris <= 0) { $baris = self::BARIS_DEFAULT; }
        if ($maks <= 0) { $maks = self::BARIS_MAKS; }
        if ($detik <= 0 || $detik > 120) { $detik = self::DETIK; }
        return ['baris_default' => $baris, 'baris_maks' => $maks, 'detik' => $detik, 'sql_maks' => self::SQL_MAKS];
    }

    /**
     * Kebijakan akses penanya — paritas menu Penyebarluasan:
     *  - tanpa login / guest        : Terbuka
     *  - member ke atas             : Terbuka + Terbatas
     *  - member ber-penugasan OPD   : + Tertutup milik OPD itu (tertutup::index menolak admin/guest/member tanpa OPD)
     * Konteks Instansi topbar TIDAK dipaksa (pimpinan melihat seluruh kabupaten); agen menyaring opd_id bila perlu.
     */
    public function kebijakan(): array
    {
        global $self, $config;

        $val = $self->ses->val ?? [];
        $login = !empty($val['account_id']);
        $role = $login ? (string) ($val['userRole'] ?? 'guest') : 'public';
        $sifat = ['Terbuka'];
        $opdTertutup = null;
        $opdNama = null;
        if ($login && in_array($role, ['member', 'admin', 'webmaster'], true)) { // pageroles.xml: level member ke atas
            $sifat[] = 'Terbatas';
        }
        $tag = $val['data_tagging_opd'] ?? null;
        if ($login && $role === 'member' && is_array($tag) && !empty($tag['id'])) {
            $sifat[] = 'Tertutup';
            $opdTertutup = (int) $tag['id'];
            $opdNama = (string) ($tag['nama'] ?? '');
        }
        $kab = (int) trim((string) $config->domain->attr['id']);
        $tahunAktif = null;
        try {
            $tahunAktif = (int) $self->opt->getActiveYear();
        } catch (\Throwable $e) {
            $tahunAktif = (int) date('Y');
        }
        return [
            'login' => $login,
            'role' => $role,
            'email' => $login ? (string) ($val['email'] ?? '') : '',
            'nama' => $login ? (string) ($val['fullname'] ?? '') : '',
            'sifat_terlihat' => $sifat,
            'opd_tertutup' => $opdTertutup,
            'opd_tertutup_nama' => $opdNama,
            'kabupaten_id' => $kab,
            'tahun_aktif' => $tahunAktif,
        ];
    }

    // ------------------------------------------------------------------ skema virtual

    /** Kolom opsional daftar_data (ditambah sql/dcat_metadata.sql); bila belum ada → NULL supaya kueri tetap jalan. */
    protected function kolomDaftar(): array
    {
        static $ada = null;
        if ($ada === null) {
            $ada = [];
            try {
                foreach (\DB::query("SHOW COLUMNS FROM {$this->tbl->daftar_data}") as $c) {
                    $ada[strtolower((string) $c['Field'])] = true;
                }
            } catch (\Throwable $e) {
                $ada = [];
            }
        }
        return $ada;
    }

    /** Kolom tabel instansi (memo per request) — wilayah_id baru ada setelah DDL produsen kecamatan (#11184). */
    protected function kolomInstansi(): array
    {
        static $ada = null;
        if ($ada === null) {
            $ada = [];
            try {
                foreach (\DB::query("SHOW COLUMNS FROM {$this->tbl->instansi}") as $c) {
                    $ada[strtolower((string) $c['Field'])] = true;
                }
            } catch (\Throwable $e) {
                $ada = [];
            }
        }
        return $ada;
    }

    protected function kolomAtauNull(string $kolom, string $alias = ''): string
    {
        $ada = $this->kolomDaftar();
        $alias = $alias ?: $kolom;
        return (isset($ada[$kolom]) || $ada === []) ? "d.`{$kolom}` AS `{$alias}`" : "NULL AS `{$alias}`";
    }

    /** Klausa WITH v_* yang sudah menegakkan kebijakan. */
    public function cte(array $kb): string
    {
        $sifatIn = implode(',', array_map(fn($s) => "'" . addslashes($s) . "'", array_diff($kb['sifat_terlihat'], ['Tertutup'])));
        $syarat = "sd.sifat IN ({$sifatIn})";
        if (!empty($kb['opd_tertutup'])) {
            $syarat = "({$syarat} OR (sd.sifat = 'Tertutup' AND d.opd_id = " . (int) $kb['opd_tertutup'] . "))";
        }
        if (!empty($kb['semua_sifat'])) {
            // mode pemantauan (model pantau): semua daftar data ikut DIHITUNG; kolom nilai tidak tersedia di mode itu
            $syarat = '1=1';
        }
        $kab = (int) $kb['kabupaten_id'];
        $t = $this->tbl;
        $deskripsi = $this->kolomAtauNull('deskripsi');
        $kataKunci = $this->kolomAtauNull('kata_kunci');
        $terbit = $this->kolomAtauNull('tanggal_terbit');
        // daftar_data di sdi_staging TIDAK punya kolom status (#11019) → NULL AS status_metadata; status pemeriksaan ada di v_status/v_telaah
        $statusMeta = $this->kolomAtauNull('status', 'status_metadata');
        $tingkat = $this->kolomAtauNull('tingkat_produsen');
        $ki = $this->kolomInstansi();
        $opdWilayah = (isset($ki['wilayah_id']) || $ki === []) ? 'k.wilayah_id' : 'NULL AS wilayah_id';

        return "WITH
v_daftar AS (
  SELECT d.id, d.nama, d.kodeindikator, d.jenis, d.type, d.periode, d.prioritas, sd.sifat,
         d.opd_id, opd.nama AS opd, opd.portal AS opd_portal,
         d.urusan_id, ur.nama AS urusan, d.satuan_id, sat.nama AS satuan, sat.rekap,
         d.referensi_id, {$deskripsi}, {$kataKunci}, {$terbit},
         {$statusMeta}, {$tingkat}, d.created_at, d.modify_at
  FROM {$t->daftar_data} d
  JOIN {$t->sifat_data} sd ON sd.id = d.sifat_data_id
  LEFT JOIN {$t->instansi} opd ON opd.id = d.opd_id
  LEFT JOIN {$t->ref_urusan} ur ON ur.id = d.urusan_id
  LEFT JOIN {$t->ref_satuan} sat ON sat.id = d.satuan_id
  WHERE {$syarat}
),
v_nilai AS (
  SELECT n.daftar_data_id, n.level_label AS level, COALESCE(n.kel_id, n.kec_id, n.kab_id) AS wilayah_id,
         n.kab_id, n.kec_id, n.kel_id, w.nama AS wilayah, n.periode_tahun AS tahun, n.nilai,
         CASE WHEN n.nilai REGEXP '^-?[0-9]+([.][0-9]+)?$' THEN CAST(n.nilai AS DECIMAL(24,6)) END AS nilai_angka,
         n.modify_at
  FROM {$t->dataset} n
  LEFT JOIN {$t->wilayah} w ON w.id = COALESCE(n.kel_id, n.kec_id, n.kab_id)
  WHERE n.daftar_data_id IN (SELECT id FROM v_daftar)
),
v_wilayah AS (
  SELECT w.id, w.parent_id, w.nama, w.level_label AS level,
         COALESCE(NULLIF(w.kode_kel, ''), NULLIF(w.kode_kec, ''), w.kode_kab) AS kode,
         w.kabupaten_id, w.kecamatan_id
  FROM {$t->wilayah} w
  WHERE w.id = {$kab} OR w.kabupaten_id = {$kab}
),
-- #11193: status gabungan per (daftar data, level, wilayah, tahun) dihitung dari tabel telaah dengan pewarisan
-- (desa ← kecamatan ← kabupaten; keputusan paling spesifik per jenjang menang). Baris hanya ada bila ada telaah
-- yang terhitung (pendukung, daerah; + pembina untuk Spasial) → tanpa baris = belum ditelaah, seperti dulu.
-- Filter level/wilayah_id/tahun di luar CTE turun (derived condition pushdown) ke JOIN v_wilayah & telaah.
-- #11220: keputusan keturunan juga naik ke induknya (c.naik): satu rejected → induk rejected; dasar approved dengan
-- keturunan advise/pending → bukan approved. Sama dengan lib/TelaahTrait::pilihEfektif().
v_status AS (
  SELECT e.daftar_data_id, e.opd_id, e.level, e.wilayah_id, e.wilayah_parent_id, e.tahun,
         CASE WHEN SUM(e.dihitung AND (e.naik_tolak OR e.dasar = 'rejected')) > 0 THEN 'rejected'
              WHEN SUM(e.dihitung AND e.dasar = 'approved' AND NOT e.naik_belum) >= 2 THEN 'approved'
              ELSE 'pending' END AS status,
         MAX(CASE WHEN e.dihitung THEN GREATEST(COALESCE(e.waktu, e.waktu_naik), COALESCE(e.waktu_naik, e.waktu)) END) AS created_at,
         NULL AS dibuat_oleh
  FROM (
    SELECT c.daftar_data_id, c.opd_id, c.tahun, c.level, c.wilayah_id, c.wilayah_parent_id, c.jenjang,
           SUBSTRING_INDEX(SUBSTRING_INDEX(MAX(IF(c.naik, NULL, CONCAT(c.spesifik, '|', c.review, '|', c.diputuskan_at))), '|', 2), '|', -1) AS dasar,
           CAST(SUBSTRING_INDEX(MAX(IF(c.naik, NULL, CONCAT(c.spesifik, '|', c.review, '|', c.diputuskan_at))), '|', -1) AS DATETIME) AS waktu,
           MAX(c.naik AND c.review = 'rejected') AS naik_tolak,
           MAX(c.naik AND c.review <> 'approved') AS naik_belum,
           MAX(IF(c.naik AND c.review <> 'approved', c.diputuskan_at, NULL)) AS waktu_naik,
           MAX(c.dihitung) AS dihitung
    FROM (
      SELECT t.daftar_data_id, d.opd_id, t.periode_tahun AS tahun, w.level, w.id AS wilayah_id,
             w.parent_id AS wilayah_parent_id, t.jenjang, t.review, t.diputuskan_at,
             FIELD(t.level_label, 'kabupaten', 'kecamatan', 'kelurahan') AS spesifik,
             FIELD(w.level, 'kabupaten', 'kecamatan', 'kelurahan') < FIELD(t.level_label, 'kabupaten', 'kecamatan', 'kelurahan') AS naik,
             (t.jenjang IN ('pendukung', 'daerah') OR (t.jenjang = 'pembina' AND d.jenis = 'Spasial')) AS dihitung
      FROM {$t->telaah} t
      JOIN v_daftar d ON d.id = t.daftar_data_id
      JOIN v_wilayah w ON (w.id = t.wilayah_id
                        OR (t.level_label = 'kabupaten' AND w.level IN ('kecamatan', 'kelurahan'))
                        OR (t.level_label = 'kecamatan' AND w.level = 'kelurahan' AND w.parent_id = t.wilayah_id)
                        OR (t.level_label IN ('kecamatan', 'kelurahan') AND w.level = 'kabupaten')
                        OR (t.level_label = 'kelurahan' AND w.level = 'kecamatan' AND w.id = t.wilayah_parent_id))
    ) c
    GROUP BY c.daftar_data_id, c.opd_id, c.tahun, c.level, c.wilayah_id, c.wilayah_parent_id, c.jenjang
    HAVING dasar IS NOT NULL OR naik_tolak
  ) e
  GROUP BY e.daftar_data_id, e.opd_id, e.tahun, e.level, e.wilayah_id, e.wilayah_parent_id
  HAVING SUM(e.dihitung) > 0
),
-- #11193: riwayat telaah (append-only). status_telaah = 'active' bila baris log itu keputusan yang sedang berlaku.
v_telaah AS (
  SELECT l.daftar_data_id, d.opd_id, l.level_label AS level, l.wilayah_id, l.periode_tahun AS tahun,
         CASE l.jenjang WHEN 'daerah' THEN 'Walidata Daerah'
                        WHEN 'pembina' THEN IF(d.jenis = 'Spasial', 'Pembina Spasial', 'Pembina Data')
                        ELSE 'Walidata Pendukung' END AS walidata,
         l.jenjang, l.review, IF(l.aksi <> 'cabut' AND a.id IS NOT NULL, 'active', 'archived') AS status_telaah,
         l.catatan, i.portal AS penelaah, l.aksi, l.diputuskan_at AS created_at
  FROM {$t->telaah_log} l
  JOIN v_daftar d ON d.id = l.daftar_data_id
  LEFT JOIN {$t->instansi} i ON i.id = l.penelaah_id
  LEFT JOIN {$t->telaah} a ON a.daftar_data_id = l.daftar_data_id AND a.periode_tahun = l.periode_tahun
        AND a.level_label = l.level_label AND a.wilayah_id = l.wilayah_id AND a.jenjang = l.jenjang
        AND a.diputuskan_at = l.diputuskan_at AND a.review = l.review
),
v_opd AS (
  SELECT k.id, k.parent_id, k.level_label AS level, k.nama, k.portal, k.kode, {$opdWilayah} FROM {$t->instansi} k
),
v_urusan AS (
  SELECT u.id, u.parent_id, u.level_label AS level, u.kode, u.nama FROM {$t->ref_urusan} u
),
v_tahun AS (
  SELECT CAST(c.nama AS UNSIGNED) AS tahun, (c.value = '1') AS aktif
  FROM {$t->options} p JOIN {$t->options} c ON c.parent_id = p.id
  WHERE p.nama = 'Tahun' AND p.app = 'sdi'
)" . (preg_match('/\bv_akses\b/i', $this->sqlCte) ? ",
v_akses AS (
  SELECT a.daftar_data_id, a.tanggal, a.jenis, a.format, a.jumlah
  FROM {$t->statistik_akses} a
  WHERE a.daftar_data_id IN (SELECT id FROM v_daftar)
)" : '');
    }

    /** Kamus skema untuk agen (bahan menyusun SQL) + kebijakan + batas. */
    public function skema(): array
    {
        $kb = $this->kebijakan();
        return [
            'ok' => true,
            'kebijakan' => $kb,
            'batas' => $this->batas(),
            'aturan' => [
                'Satu pernyataan SELECT (boleh subkueri, JOIN, GROUP BY, window function, UNION). Tanpa ; komentar, WITH, atau SET.',
                'Hanya tabel virtual v_* yang boleh disebut setelah FROM/JOIN; tabel nyata portal ditolak.',
                'Hasil dipotong pada batas baris; ORDER BY + LIMIT sendiri bila perlu. Waktu maksimum ' . self::DETIK . ' detik.',
                'nilai = teks apa adanya; pakai nilai_angka untuk SUM/AVG (NULL bila bukan angka → tidak dihitung 0).',
                'v_status sudah berisi satu status yang berlaku per (daftar_data_id, level, wilayah_id, tahun) — tidak perlu memilih created_at maksimum.',
                'Sebut v_status hanya SEKALI per kueri dan saring level (+ wilayah_id bila bukan kabupaten) serta tahun: v_status dihitung dengan pewarisan wilayah, dan rujukan kedua (self-join/subkueri) membuat seluruhnya dihitung → melebihi batas waktu. Untuk "terbaru lintas tahun" pakai ROW_NUMBER() OVER (PARTITION BY daftar_data_id ORDER BY created_at DESC).',
                'Dashboard pantau (#11162) menghitung status pada level = \'kabupaten\' (satu baris per daftar data per tahun; tanpa baris = belum ditelaah) dan "terisi" = nilai kabupaten tahun itu tidak kosong.',
            ],
            'tabel' => [
                'v_daftar' => ['keterangan' => 'Daftar data (metadata) yang BOLEH dilihat penanya — sudah disaring sifat/OPD.',
                    'kolom' => ['id', 'nama', 'kodeindikator', 'jenis (Statistik|Spasial|Keuangan)', 'type (angka|formula|pertumbuhan)', 'periode', 'prioritas', 'sifat (Terbuka|Terbatas|Tertutup)', 'opd_id', 'opd', 'opd_portal', 'urusan_id', 'urusan', 'satuan_id', 'satuan', 'rekap (akumulasi|rata-rata|formula|ss)', 'referensi_id', 'deskripsi', 'kata_kunci', 'tanggal_terbit', 'status_metadata (NULL bila tabel tidak punya kolom status — pakai v_status/v_telaah untuk status pemeriksaan)', 'tingkat_produsen (kabupaten|kecamatan — siapa memproduksi nilai; NULL bila portal belum punya kolomnya)', 'created_at', 'modify_at']],
                'v_nilai' => ['keterangan' => 'Nilai per wilayah per tahun (tabel dataset) untuk daftar data yang terlihat.',
                    'kolom' => ['daftar_data_id', 'level (kabupaten|kecamatan|kelurahan)', 'wilayah_id', 'kab_id', 'kec_id', 'kel_id', 'wilayah (nama)', 'tahun', 'nilai (teks)', 'nilai_angka (DECIMAL atau NULL)', 'modify_at']],
                'v_status' => ['keterangan' => 'Status pemeriksaan walidata yang BERLAKU per daftar data, level, wilayah, tahun — satu baris per kombinasi (dihitung dari telaah: keputusan kabupaten berlaku ke kecamatan & desa kecuali ditimpa keputusan di bawahnya; sebaliknya satu desa/kecamatan rejected membuat kecamatan & kabupaten induknya rejected, dan induk tidak approved selama ada wilayah di bawahnya yang belum approved). Tanpa baris = belum ditelaah. Selalu saring level (dan wilayah_id bila bukan kabupaten) serta tahun agar cepat.',
                    'kolom' => ['daftar_data_id', 'opd_id', 'level', 'wilayah_id', 'wilayah_parent_id', 'tahun', 'status (pending|approved|rejected)', 'created_at (waktu keputusan terakhir yang berlaku)', 'dibuat_oleh (selalu NULL)']],
                'v_telaah' => ['keterangan' => 'Riwayat keputusan telaah (satu baris per keputusan; dicatat di wilayah tempat keputusan dibuat): walidata daerah/pendukung/pembina.',
                    'kolom' => ['daftar_data_id', 'opd_id', 'level', 'wilayah_id', 'tahun', 'walidata (Walidata Pendukung|Walidata Daerah|Pembina Data|Pembina Spasial)', 'jenjang (pendukung|daerah|pembina)', 'review (approved|advise|rejected|pending)', 'status_telaah (active = keputusan yang sedang berlaku | archived)', 'catatan', 'penelaah (portal instansi)', 'aksi (putus|ganti|cabut|impor)', 'created_at']],
                'v_wilayah' => ['keterangan' => 'Wilayah kabupaten portal: kabupaten, kecamatan, desa/kelurahan.',
                    'kolom' => ['id', 'parent_id', 'nama', 'level (kabupaten|kecamatan|kelurahan)', 'kode (BPS)', 'kabupaten_id', 'kecamatan_id']],
                'v_opd' => ['keterangan' => 'Instansi (OPD dan kecamatan) pengampu/produsen data.', 'kolom' => ['id', 'parent_id', 'level (eselon1|eselon2)', 'nama', 'portal (slug)', 'kode', 'wilayah_id (id kecamatan untuk instansi kecamatan; NULL untuk OPD)']],
                'v_urusan' => ['keterangan' => 'Urusan pemerintahan (kategori > urusan).', 'kolom' => ['id', 'parent_id', 'level (kategori|urusan)', 'kode', 'nama']],
                'v_tahun' => ['keterangan' => 'Tahun yang tersedia di portal; aktif = tahun berjalan portal.', 'kolom' => ['tahun', 'aktif (0|1)']],
                'v_akses' => ['keterangan' => 'Statistik akses harian per daftar data (#11171): berapa kali dilihat/diunduh (tanggal WIB; dihitung sejak fitur dipasang, tanpa data pribadi).',
                    'kolom' => ['daftar_data_id', 'tanggal (DATE)', 'jenis (lihat|unduh)', 'format (\'\' untuk lihat; csv|xlsx|json)', 'jumlah']],
            ],
            'contoh' => [
                'rata_per_kecamatan' => "SELECT w.nama AS kecamatan, AVG(n.nilai_angka) AS rata, COUNT(n.nilai_angka) AS n_tahun FROM v_nilai n JOIN v_wilayah w ON w.id = n.wilayah_id WHERE n.daftar_data_id = 123 AND n.level = 'kecamatan' AND n.tahun BETWEEN 2023 AND 2025 GROUP BY w.nama ORDER BY rata DESC",
                'jumlah_per_urusan_sifat' => "SELECT COALESCE(urusan,'(tanpa urusan)') AS urusan, sifat, COUNT(*) AS jumlah FROM v_daftar GROUP BY urusan, sifat ORDER BY urusan, sifat",
                'belum_terisi_tahun_ini' => "SELECT d.opd, d.id, d.nama FROM v_daftar d LEFT JOIN v_nilai n ON n.daftar_data_id = d.id AND n.tahun = (SELECT tahun FROM v_tahun WHERE aktif = 1) WHERE n.daftar_data_id IS NULL AND d.jenis <> 'Spasial' ORDER BY d.opd, d.nama",
            ],
        ];
    }

    // ------------------------------------------------------------------ pemeriksaan SQL

    /** Buang literal string (jadi ''), kembalikan teks yang aman ditokenisasi; false bila literal tak tertutup. */
    private function tanpaLiteral(string $sql)
    {
        $out = preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'/s", "''", $sql);
        $out = preg_replace('/"(?:[^"\\\\]|\\\\.|"")*"/s', '""', (string) $out);
        if ($out === null || substr_count($out, "'") % 2 || substr_count($out, '"') % 2) {
            return false;
        }
        return str_replace('`', '', $out);
    }

    /** @return string|null alasan penolakan, null bila lolos */
    /** Tabel virtual yang boleh disebut SQL pengguna (turunan boleh menambah/mengurangi). */
    public function virtual(): array
    {
        return self::VIRTUAL;
    }

    public function periksa(string $sql): ?string
    {
        $sql = trim($sql);
        if ($sql === '') { return 'sql kosong'; }
        if (strlen($sql) > self::SQL_MAKS) { return 'sql terlalu panjang (> ' . self::SQL_MAKS . ' karakter)'; }
        if (str_contains($sql, "\0")) { return 'karakter NUL tidak diizinkan'; }
        $bersih = $this->tanpaLiteral($sql);
        if ($bersih === false) { return 'literal string tidak tertutup'; }
        if (str_contains($bersih, ';')) { return 'hanya satu pernyataan; tanda ; tidak diizinkan'; }
        if (preg_match('~--|#|/\*|\*/~', $bersih)) { return 'komentar SQL tidak diizinkan'; }
        if (str_contains($bersih, '@@')) { return 'variabel sistem @@ tidak diizinkan'; }

        preg_match_all('/[A-Za-z_][A-Za-z0-9_$]*|[(),.]/', $bersih, $m);
        $tok = array_map('strtolower', $m[0]);
        if (!$tok || $tok[0] !== 'select') { return 'pernyataan harus diawali SELECT'; }

        $terlarang = array_flip(self::KATA_TERLARANG);
        $sistem = array_flip(self::SKEMA_SISTEM);
        $daftarVirtual = $this->virtual();
        $virtual = array_flip($daftarVirtual);
        $n = count($tok);
        // Mesin keadaan: setiap referensi tabel (sesudah FROM/JOIN/STRAIGHT_JOIN/TABLE, sesudah koma di daftar FROM,
        // atau sesudah "(" yang membuka referensi tabel) WAJIB tabel virtual v_* atau subkueri SELECT.
        $stack = [];
        $dalamFrom = false;
        $harapTabel = false;
        for ($i = 0; $i < $n; $i++) {
            $t = $tok[$i];
            $sebelumnya = $i > 0 ? $tok[$i - 1] : '';
            $berikut = $i + 1 < $n ? $tok[$i + 1] : '';
            $identifier = (bool) preg_match('/^[a-z_][a-z0-9_$]*$/', $t);
            if ($identifier && $sebelumnya !== '.') {
                if (isset($terlarang[$t]) && !($t === 'desc' && $i > 0)) {
                    return "kata kunci '{$t}' tidak diizinkan (kueri hanya-baca)";
                }
                if (isset($sistem[$t])) { return "skema sistem '{$t}' tidak diizinkan"; }
                if (str_starts_with($t, 'v_') && !isset($virtual[$t])) {
                    return "tabel virtual '{$t}' tidak dikenal; yang ada: " . implode(', ', $daftarVirtual);
                }
            }
            if ($harapTabel) {
                $harapTabel = false;
                if ($t === '(') { $stack[] = $dalamFrom; $dalamFrom = true; $harapTabel = true; continue; }
                if ($t === 'select') { $dalamFrom = false; continue; }
                if ($t === 'lateral') { $harapTabel = true; continue; }
                if ($t === 'dual') { continue; }
                if (!$identifier) { return 'nama tabel tidak valid sesudah FROM/JOIN'; }
                if (!isset($virtual[$t])) {
                    return "'{$t}' bukan tabel virtual; hanya " . implode(', ', $daftarVirtual) . " yang boleh dibaca";
                }
                if ($berikut === '.') { return "nama tabel berkualifikasi skema ('{$t}.…') tidak diizinkan"; }
                continue;
            }
            if ($t === '(') { $stack[] = $dalamFrom; $dalamFrom = false; continue; }
            if ($t === ')') { $dalamFrom = $stack ? (bool) array_pop($stack) : false; continue; }
            if (in_array($t, ['from', 'join', 'straight_join', 'table'], true)) { $dalamFrom = true; $harapTabel = true; continue; }
            if ($t === ',' && $dalamFrom) { $harapTabel = true; continue; }
            if (in_array($t, self::PENUTUP_FROM, true)) { $dalamFrom = false; }
        }
        if ($harapTabel) { return 'nama tabel kurang sesudah FROM/JOIN'; }
        return null;
    }

    // ------------------------------------------------------------------ eksekusi

    /**
     * @return array ok=true: kolom, baris, jumlah, terpotong, durasi_ms, kebijakan, sumber, sql, batas
     *               ok=false: kode (KueriDitolak|KueriGagal), sebab
     */
    public function jalankan(string $sql, int $batas = 0, array $ids = [], string $judul = ''): array
    {
        $kb = $this->kebijakan();
        $b = $this->batas();
        if ($batas <= 0) { $batas = $b['baris_default']; }
        if ($batas > $b['baris_maks']) { $batas = $b['baris_maks']; }

        $sebab = $this->periksa($sql);
        if ($sebab !== null) {
            $this->audit('tolak', $kb, $sql, ['sebab' => $sebab, 'judul' => $judul]);
            return ['ok' => false, 'kode' => 'KueriDitolak', 'sebab' => $sebab, 'kebijakan' => $kb];
        }

        $ms = (int) ($b['detik'] * 1000);
        // Pembungkus: derived table dimaterialisasi (NO_MERGE) agar ORDER BY pengguna dipertahankan; LIMIT batas+1 untuk deteksi terpotong.
        $this->sqlCte = $sql;
        $penuh = $this->cte($kb) . "\nSELECT /*+ NO_MERGE(q) */ q.* FROM (\n" . rtrim($sql, " \t\n\r;") . "\n) q LIMIT " . ($batas + 1);
        $this->sqlCte = '';

        $mysqli = \DB::get();
        $kolom = [];
        $numerik = [];
        $baris = [];
        $t0 = microtime(true);
        // Dua pagar di luar pemeriksaan teks: transaksi hanya-baca (DML gagal) + batas waktu sesi (errno 3024).
        $mysqli->query("SET SESSION max_execution_time = {$ms}");
        $mysqli->query('START TRANSACTION READ ONLY');
        try {
            $res = $mysqli->query($penuh);
            if ($res === false) {
                $err = (string) $mysqli->error;
                $no = (int) $mysqli->errno;
                $kode = ($no === 3024) ? 'KueriDitolak' : 'KueriGagal';
                $sebab = ($no === 3024) ? "melebihi batas waktu {$b['detik']} detik — persempit saringan (tahun/level/wilayah) atau kirim sebagai berkas" : "MySQL {$no}: {$err}";
                $this->audit('gagal', $kb, $sql, ['errno' => $no, 'judul' => $judul]);
                return ['ok' => false, 'kode' => $kode, 'sebab' => $sebab, 'kebijakan' => $kb];
            }
            $tipeNumerik = [MYSQLI_TYPE_TINY, MYSQLI_TYPE_SHORT, MYSQLI_TYPE_LONG, MYSQLI_TYPE_LONGLONG, MYSQLI_TYPE_INT24,
                            MYSQLI_TYPE_FLOAT, MYSQLI_TYPE_DOUBLE, MYSQLI_TYPE_DECIMAL, MYSQLI_TYPE_NEWDECIMAL, MYSQLI_TYPE_YEAR];
            foreach ($res->fetch_fields() as $i => $f) {
                $kolom[] = $f->name;
                $numerik[$i] = in_array((int) $f->type, $tipeNumerik, true);
            }
            $baris = $res->fetch_all(MYSQLI_NUM);
            $res->free();
        } finally {
            $mysqli->query('ROLLBACK');
            $mysqli->query('SET SESSION max_execution_time = 0');
        }
        $durasi = (int) round((microtime(true) - $t0) * 1000);
        $terpotong = count($baris) > $batas;
        if ($terpotong) { array_pop($baris); }
        // Kolom bertipe numerik (menurut MySQL) → angka JSON; teks/kode wilayah tetap string.
        foreach ($baris as &$r) {
            foreach ($r as $i => &$v) {
                if ($v !== null && !empty($numerik[$i]) && is_numeric($v)) {
                    $v = (str_contains($v, '.') || str_contains($v, 'e') || str_contains($v, 'E')) ? (float) $v : (int) $v;
                }
            }
        }
        unset($r, $v);

        $sumber = $this->sumber($kb, $ids, $kolom, $baris);
        $this->audit('ok', $kb, $sql, ['jumlah' => count($baris), 'terpotong' => $terpotong, 'durasi_ms' => $durasi, 'judul' => $judul]);
        return [
            'ok' => true, 'judul' => $judul, 'kolom' => $kolom, 'baris' => $baris, 'jumlah' => count($baris),
            'terpotong' => $terpotong, 'batas' => $batas, 'durasi_ms' => $durasi, 'kebijakan' => $kb, 'sumber' => $sumber,
            'sql' => $sql, 'ditarik_pada' => date('c'),
        ];
    }

    /** Metadata daftar data sumber: id yang dideklarasikan + id di kolom daftar_data_id hasil — hanya dari v_daftar (tak bisa membocorkan judul tersembunyi). */
    private function sumber(array $kb, array $ids, array $kolom, array $baris): array
    {
        $set = array_fill_keys($ids, true);
        $idx = array_search('daftar_data_id', array_map('strtolower', $kolom), true);
        if ($idx !== false) {
            foreach ($baris as $r) {
                if (isset($r[$idx]) && is_numeric($r[$idx])) { $set[(int) $r[$idx]] = true; }
                if (count($set) > 200) { break; }
            }
        }
        $list = array_slice(array_keys(array_filter($set, fn($v, $k) => $k > 0, ARRAY_FILTER_USE_BOTH)), 0, 200);
        if (!$list) { return []; }
        $in = implode(',', array_map('intval', $list));
        $q = $this->cte($kb) . "\nSELECT id, nama, kodeindikator, opd, opd_portal, satuan, sifat, jenis, type, rekap, urusan FROM v_daftar WHERE id IN ({$in}) ORDER BY id";
        $out = [];
        try {
            $mysqli = \DB::get();
            $res = $mysqli->query($q);
            if ($res) {
                $out = $res->fetch_all(MYSQLI_ASSOC);
                $res->free();
            }
        } catch (\Throwable $e) {
            $out = [];
        }
        $terlihat = array_fill_keys(array_column($out, 'id'), true);
        foreach ($list as $id) {
            if (!isset($terlihat[$id])) { $out[] = ['id' => $id, 'nama' => null, 'catatan' => 'tidak terlihat oleh penanya (hak akses) atau tidak ada']; }
        }
        return $out;
    }

    private function audit(string $hasil, array $kb, string $sql, array $extra = []): void
    {
        if ($this->auditSenyap && $hasil === 'ok') { return; }
        error_log(json_encode(array_merge([
            'ev' => 'sdi.kueri', 'hasil' => $hasil, 'email' => $kb['email'], 'role' => $kb['role'],
            'sifat' => implode(',', $kb['sifat_terlihat']), 'opd_tertutup' => $kb['opd_tertutup'],
            'sql_sha1' => sha1($sql), 'sql_awal' => substr(preg_replace('/\s+/', ' ', $sql), 0, 160),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ], $extra)));
    }
}
