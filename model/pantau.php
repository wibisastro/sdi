<?php

namespace App\sdi\model;

/**
 * Model dashboard per grup menu — pemantauan proses yang sedang berjalan, dibaca LIVE (#11162;
 * rencana/sdi-dashboard-grup-menu.md, repo sdi). Menggantikan MVC dashboardsecre/dashboardplanning/
 * dashboardcollecting/dashboardverval/dashboardpublished/dashboard.
 *
 * Alur:
 *  - registry per grup  xml/pantau.<grup>.<id domain>.xml → xml/pantau.<grup>.xml : bagian → widget {sql, rinci, chart, tier, opsi}
 *  - placeholder SQL diganti server SEBELUM periksa(): {tahun} → tahun terpilih, {opd} / {opd:alias} → predikat OPD konteks,
 *    {hari} → awal jendela denyut (NOW() - INTERVAL n DAY), {kunci} (hanya <rinci>) → literal string yang sudah disaring.
 *  - kebijakan "pantau": wajib login (gerbang di controller), SEMUA sifat ikut dihitung (`semua_sifat`), tetapi kolom nilai
 *    tidak tersedia: v_nilai dikeluarkan dari tabel virtual dan identifier `nilai`/`nilai_angka` ditolak (lint()). Dashboard
 *    menghitung status & jumlah, tidak menampilkan isi data — jadi data Tertutup OPD lain ikut terhitung tanpa bocor.
 *  - tabel virtual tambahan (hanya untuk model ini, dimasukkan ke WITH hanya bila disebut SQL): v_isi, v_riwayat_nilai,
 *    v_akun, v_penugasan_opd, v_penugasan_data, v_penugasan_wilayah, v_standar, v_meta, v_dssd, v_ewalidata, v_pembina,
 *    v_daftar_hapus, v_jumlah_tabel.
 *  - kesegaran berjenjang: tier A kueri langsung tiap permintaan; tier B cache berkas 60 dtk; tier C cache 600 dtk dan
 *    dimuat belakangan (widget()). Cache per (grup, opd, tahun) di json/pantau/<id domain>/ (di-ignore git).
 *  - panel Wilayah (satu-satunya yang menampilkan nilai) memakai kebijakan biasa kueri::kebijakan() lewat wilayah*().
 *  - rinci() (daftar di balik satu angka) memuat judul daftar data → dijalankan dengan kebijakan sifat biasa ($modeRinci),
 *    jadi judul data Tertutup OPD lain tidak ikut tampil walau jumlahnya terhitung di kartu.
 */
class pantau extends kueri
{
    const BATAS_BARIS = 500;
    const TTL = ['A' => 0, 'B' => 60, 'C' => 600];
    /** Urutan = urutan grup menu. */
    const GRUP = ['sekretariat', 'perencanaan', 'pengumpulan', 'pemeriksaan', 'penyebarluasan'];
    const TAMBAHAN = ['v_isi', 'v_riwayat_nilai', 'v_akun', 'v_penugasan_opd', 'v_penugasan_data', 'v_penugasan_wilayah',
                      'v_standar', 'v_meta', 'v_dssd', 'v_ewalidata', 'v_pembina', 'v_daftar_hapus', 'v_jumlah_tabel'];
    const KOLOM_TERLARANG = ['nilai', 'nilai_angka'];
    const HARI_DEFAULT = 30;

    protected bool $auditSenyap = true;
    private array $registry = [];
    /** SQL yang sedang dijalankan — cte() hanya memasukkan tabel virtual tambahan yang disebut SQL ini. */
    private string $sqlKini = '';
    /** true selama rinci(): daftar baris memuat judul daftar data → pakai kebijakan sifat biasa (bukan semua sifat). */
    private bool $modeRinci = false;

    function __construct()
    {
        parent::__construct();
    }

    // ------------------------------------------------------------------ kebijakan & skema

    /** Semua sifat dihitung; tanpa kolom nilai (lihat lint()). Identitas & role tetap dari sesi (audit, gerbang). */
    public function kebijakan(): array
    {
        $kb = parent::kebijakan();
        if ($this->modeRinci) {
            $kb['mode'] = 'pantau-rinci';
            return $kb;
        }
        $kb['sifat_terlihat'] = ['Terbuka', 'Terbatas', 'Tertutup'];
        $kb['semua_sifat'] = true;
        $kb['opd_tertutup'] = null;
        $kb['opd_tertutup_nama'] = null;
        $kb['mode'] = 'pantau';
        return $kb;
    }

    /** Kebijakan biasa (paritas Penyebarluasan) — untuk panel Wilayah yang menampilkan nilai. */
    public function kebijakanNilai(): array
    {
        return parent::kebijakan();
    }

    /** Batas waktu per widget lebih ketat dari kueri agen (dashboard live). Env SDI_PANTAU_DETIK. */
    public function batas(): array
    {
        $b = parent::batas();
        $d = (int) (getenv('SDI_PANTAU_DETIK') ?: 10);
        $b['detik'] = ($d > 0 && $d <= $b['detik']) ? $d : min(10, $b['detik']);
        return $b;
    }

    public function virtual(): array
    {
        return array_values(array_merge(array_diff(parent::virtual(), ['v_nilai']), self::TAMBAHAN));
    }

    private function bendera(string $kolom): string
    {
        $ada = $this->kolomDaftar();
        if ($ada !== [] && !isset($ada[$kolom])) { return '0'; }
        return "(d.`{$kolom}` IS NOT NULL AND TRIM(d.`{$kolom}`) <> '')";
    }

    /** WITH dasar kueri + tabel virtual tambahan yang disebut SQL kini. */
    public function cte(array $kb): string
    {
        $t = $this->tbl;
        $def = [
            'v_isi' => "SELECT n.daftar_data_id, n.level_label AS level, COALESCE(n.kel_id, n.kec_id, n.kab_id) AS wilayah_id,
         n.kab_id, n.kec_id, n.kel_id, n.periode_tahun AS tahun,
         (n.nilai IS NOT NULL AND n.nilai <> '') AS terisi,
         (TRIM(n.nilai) IN ('0', '0.0', '0.00')) AS nol,
         n.modify_at AS diubah, n.modify_by AS diubah_oleh
  FROM {$t->dataset} n
  WHERE n.daftar_data_id IN (SELECT id FROM v_daftar)",
            'v_riwayat_nilai' => "SELECT h.daftar_data_id, h.level_label AS level, h.wilayah_id, h.periode_tahun AS tahun,
         h.created_at AS dibuat, h.created_by AS oleh
  FROM {$t->history_dataset} h
  WHERE h.daftar_data_id IN (SELECT id FROM v_daftar)",
            'v_akun' => "SELECT CAST(m.account_id AS UNSIGNED) AS akun_id, m.fullname AS nama, m.role AS peran, m.status,
         m.lastlogin_at AS login_terakhir, m.counter AS jumlah_login, m.created_at AS dibuat
  FROM {$t->member} m",
            'v_penugasan_opd' => "SELECT tg.account_id AS akun_id, tg.opd_id FROM {$t->tagging_opdmember} tg",
            'v_penugasan_data' => "SELECT tg.account_id AS akun_id, tg.data_id AS daftar_data_id FROM {$t->tagging_datamember} tg",
            'v_penugasan_wilayah' => "SELECT tg.account_id AS akun_id, tg.wilayah_id, tg.wilayah_level AS level FROM {$t->tagging_wilayahmember} tg",
            'v_standar' => "SELECT s.id, s.daftar_data_id, s.klasifikasi_data_id, s.kode,
         (s.definisi IS NOT NULL AND TRIM(s.definisi) <> '') AS ada_definisi, s.created_at, s.modify_at
  FROM {$t->standar_data} s",
            'v_meta' => "SELECT d.id,
         {$this->bendera('kodeindikator')} AS ada_kode,
         (d.satuan_id IS NOT NULL AND d.satuan_id > 0) AS ada_satuan,
         (d.urusan_id IS NOT NULL AND d.urusan_id > 0) AS ada_urusan,
         {$this->bendera('deskripsi')} AS ada_deskripsi,
         {$this->bendera('kata_kunci')} AS ada_kata_kunci,
         {$this->bendera('lisensi')} AS ada_lisensi,
         ({$this->bendera('kontak_nama')} OR {$this->bendera('kontak_email')}) AS ada_kontak,
         " . (isset($this->kolomDaftar()['tanggal_terbit']) || $this->kolomDaftar() === [] ? '(d.tanggal_terbit IS NOT NULL)' : '0') . " AS ada_terbit,
         {$this->bendera('cara_hitung')} AS ada_cara_hitung,
         {$this->bendera('jadwal_rilis')} AS ada_jadwal
  FROM {$t->daftar_data} d
  WHERE d.id IN (SELECT id FROM v_daftar)",
            'v_dssd' => "SELECT r.kodeindikator COLLATE utf8mb4_general_ci AS kodeindikator, r.uraian_indikator AS uraian, r.satuan,
         r.status, r.lastupdate AS diperbarui
  FROM {$t->dssd_ref} r",
            'v_ewalidata' => "SELECT e.daftar_data_id, e.periode_tahun AS tahun, e.pushed_at AS dikirim, e.pushed_by AS oleh FROM {$t->history_ewalidata} e",
            // #11193: keputusan Pembina Data kini di tabel telaah (jenjang pembina, tingkat kabupaten); kolom keluaran sama
            'v_pembina' => "SELECT t.daftar_data_id, d.opd_id, t.periode_tahun AS tahun, t.review AS status, t.diputuskan_at AS created_at
  FROM {$t->telaah} t JOIN {$t->daftar_data} d ON d.id = t.daftar_data_id
  WHERE t.jenjang = 'pembina' AND t.level_label = 'kabupaten'",
            'v_daftar_hapus' => "SELECT h.daftar_data_id, h.nama, h.opd_id, h.deleted_at AS dihapus, h.deleted_by AS dihapus_oleh
  FROM {$t->history_daftar_data} h WHERE h.deleted_at IS NOT NULL",
            'v_jumlah_tabel' => "SELECT 'standar_data' AS tabel, COUNT(*) AS jumlah, MAX(created_at) AS terakhir FROM {$t->standar_data}
  UNION ALL SELECT 'klasifikasi_data', COUNT(*), MAX(created_at) FROM {$t->klasifikasi_data}
  UNION ALL SELECT 'meta_data', COUNT(*), MAX(created_at) FROM {$t->meta_data}
  UNION ALL SELECT 'interop_data', COUNT(*), MAX(created_at) FROM {$t->interop_data}
  UNION ALL SELECT 'dataset_snapshot', COUNT(*), MAX(created_at) FROM {$t->dataset_snapshot}",
        ];
        $out = parent::cte($kb);
        foreach (self::TAMBAHAN as $nama) {
            if ($this->sqlKini !== '' && preg_match('/\b' . $nama . '\b/i', $this->sqlKini)) {
                $out .= ",\n{$nama} AS (\n  {$def[$nama]}\n)";
            }
        }
        return $out;
    }

    /** Tolak identifier kolom nilai (di luar literal string). null = lolos. */
    public function lint(string $sql): ?string
    {
        $tanpa = preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'/s", "''", $sql);
        foreach (self::KOLOM_TERLARANG as $k) {
            if (preg_match('/\b' . $k . '\b/i', (string) $tanpa)) {
                return "kolom '{$k}' tidak tersedia di dashboard pemantauan (hanya jumlah & status); pakai v_isi.terisi / v_isi.nol";
            }
        }
        return null;
    }

    // ------------------------------------------------------------------ registry

    private function idDomain(): string
    {
        global $config;
        return preg_replace('/[^0-9A-Za-z_-]/', '', trim((string) ($config->domain->attr['id'] ?? ''))) ?: 'umum';
    }

    public function registryBerkas(string $grup): string
    {
        if (!in_array($grup, self::GRUP, true)) { return ''; }
        $dir = __DIR__ . '/../xml';
        foreach (["{$dir}/pantau.{$grup}.{$this->idDomain()}.xml", "{$dir}/pantau.{$grup}.xml"] as $f) {
            if (is_file($f)) { return $f; }
        }
        return '';
    }

    /** Registry satu grup: {ok, sebab, slug, judul, ringkas, ikon, peran, versi, berkas, sha1, bagian: [{judul, ket, widget: [...]}], widget: {slug: w}} */
    public function registry(string $grup): array
    {
        $grup = strtolower(trim($grup));
        if (isset($this->registry[$grup])) { return $this->registry[$grup]; }
        $reg = ['ok' => false, 'sebab' => '', 'slug' => $grup, 'judul' => ucfirst($grup), 'ringkas' => '', 'ikon' => 'fa fa-dashboard',
                'peran' => 'member', 'versi' => '', 'berkas' => '', 'sha1' => '', 'bagian' => [], 'widget' => []];
        $f = $this->registryBerkas($grup);
        if ($f === '') {
            $reg['sebab'] = in_array($grup, self::GRUP, true) ? "registry dashboard {$grup} belum ada (xml/pantau.{$grup}.xml)" : "grup '" . substr($grup, 0, 40) . "' tidak dikenal";
            return $this->registry[$grup] = $reg;
        }
        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($f);
        if (!$xml) {
            $reg['sebab'] = 'registry tidak bisa dibaca: ' . basename($f);
            return $this->registry[$grup] = $reg;
        }
        $reg['ok'] = true;
        $reg['judul'] = trim((string) ($xml['judul'] ?? '')) ?: $reg['judul'];
        $reg['ringkas'] = trim((string) ($xml['ringkas'] ?? ''));
        $reg['ikon'] = trim((string) ($xml['ikon'] ?? '')) ?: $reg['ikon'];
        $reg['peran'] = ((string) ($xml['peran'] ?? '')) === 'admin' ? 'admin' : 'member';
        $reg['versi'] = trim((string) ($xml['versi'] ?? ''));
        $reg['berkas'] = basename($f);
        $reg['sha1'] = (string) sha1_file($f);
        foreach ($xml->bagian as $b) {
            $bag = ['judul' => trim((string) ($b['judul'] ?? '')), 'ket' => trim((string) ($b['ket'] ?? '')), 'widget' => []];
            foreach ($b->widget as $w) {
                if ((string) ($w['aktif'] ?? '1') === '0') { continue; }
                $slug = strtolower(trim((string) ($w['slug'] ?? '')));
                if (!preg_match('/^[a-z0-9_-]{1,40}$/', $slug) || isset($reg['widget'][$slug])) { continue; }
                $opsi = json_decode(trim((string) $w->opsi) ?: '{}', true);
                $lebar = (int) ($w['lebar'] ?? 12);
                $tier = strtoupper(trim((string) ($w['tier'] ?? 'A')));
                $hari = (int) ($w['hari'] ?? self::HARI_DEFAULT);
                $item = [
                    'slug' => $slug,
                    'judul' => trim((string) ($w['judul'] ?? $slug)),
                    'chart' => strtolower(trim((string) ($w['chart'] ?? 'angka'))) ?: 'angka',
                    'lebar' => ($lebar >= 1 && $lebar <= 12) ? $lebar : 12,
                    'tinggi' => max(120, (int) ($w['tinggi'] ?? 260)),
                    'tier' => isset(self::TTL[$tier]) ? $tier : 'A',
                    'hari' => ($hari >= 1 && $hari <= 366) ? $hari : self::HARI_DEFAULT,
                    'tautan' => trim((string) ($w['tautan'] ?? '')),
                    'opsi' => is_array($opsi) ? $opsi : [],
                    'catatan' => trim((string) $w->catatan),
                    'sql' => trim((string) $w->sql),
                    'sql_rinci' => trim((string) $w->rinci),
                    'bagian' => count($reg['bagian']),
                    // apakah kartu ini mengikuti konteks topbar (dibaca dari placeholder SQL, jadi selalu jujur)
                    'saring_opd' => str_contains((string) $w->sql, '{opd'),
                    'saring_wilayah' => (bool) preg_match('/\{(lokasi|dalam|level|wilayah|induk|lingkup)\b/', (string) $w->sql),
                ];
                $bag['widget'][] = $slug;
                $reg['widget'][$slug] = $item;
            }
            $reg['bagian'][] = $bag;
        }
        return $this->registry[$grup] = $reg;
    }

    /** Grup yang registry-nya ada dan boleh dilihat role sesi: [{slug, judul, ikon, ringkas, peran}] */
    public function daftarGrup(): array
    {
        $out = [];
        foreach (self::GRUP as $g) {
            $r = $this->registry($g);
            if (!$r['ok'] || !$this->bolehGrup($r)) { continue; }
            $out[] = ['slug' => $g, 'judul' => $r['judul'], 'ikon' => $r['ikon'], 'ringkas' => $r['ringkas'], 'peran' => $r['peran']];
        }
        return $out;
    }

    public function role(): string
    {
        global $self;
        $val = $self->ses->val ?? [];
        if (defined('STAGE') && STAGE === 'local' && empty($val['account_id'])) { return 'webmaster'; }
        return !empty($val['account_id']) ? (string) ($val['userRole'] ?? 'guest') : 'public';
    }

    public function bolehGrup(array $reg): bool
    {
        $role = $this->role();
        if ($reg['peran'] === 'admin') { return in_array($role, ['admin', 'webmaster'], true); }
        return in_array($role, ['member', 'admin', 'webmaster'], true);
    }

    // ------------------------------------------------------------------ konteks

    /** Tahun yang tersedia (opsi Tahun portal) + tahun aktif. */
    public function daftarTahun(): array
    {
        global $self;
        $aktif = 0;
        try { $aktif = (int) $self->opt->getActiveYear(); } catch (\Throwable $e) { $aktif = (int) date('Y'); }
        $list = [];
        try {
            $rows = \DB::query("SELECT c.nama FROM {$this->tbl->options} p JOIN {$this->tbl->options} c ON c.parent_id = p.id
                                WHERE p.nama = 'Tahun' AND p.app = 'sdi' ORDER BY c.nama");
            foreach ($rows as $r) { $n = (int) $r['nama']; if ($n > 1990 && $n < 2100) { $list[] = $n; } }
        } catch (\Throwable $e) {
            $list = [];
        }
        if ($aktif && !in_array($aktif, $list, true)) { $list[] = $aktif; sort($list); }
        return ['aktif' => $aktif, 'list' => $list];
    }

    /** OPD (eselon2) untuk pemilih konteks: [{id, nama}] */
    public function daftarOpd(): array
    {
        try {
            $rows = \DB::query("SELECT id, nama FROM {$this->tbl->instansi} WHERE level_label = 'eselon2' ORDER BY nama");
            return array_map(fn($r) => ['id' => (int) $r['id'], 'nama' => trim((string) $r['nama'])], $rows ?: []);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Konteks dashboard = konteks topbar framework (sesi): Instansi → opd_id (panel cube-instansi; member ber-penugasan
     * terkunci ke OPD-nya lewat autoFillTagging), Wilayah → wilayah_id (panel gov2wilayah / breadcrumb sdi-konteks).
     * Keduanya digabung AND. Tidak ada pemilih OPD/wilayah di halaman dashboard; hanya tahun lewat ?tahun=.
     */
    public function konteks(array $q = []): array
    {
        global $self;
        $val = $self->ses->val ?? [];
        $role = $this->role();
        $tag = $val['data_tagging_opd'] ?? null;
        $tagId = is_array($tag) ? (int) ($tag['id'] ?? 0) : 0;
        $terkunci = ($role === 'member' && $tagId > 0);
        $opd = $terkunci ? $tagId : max(0, (int) ($val['opd_id'] ?? 0));
        $th = $this->daftarTahun();
        $tahun = (isset($q['tahun']) && in_array((int) $q['tahun'], $th['list'], true)) ? (int) $q['tahun'] : $th['aktif'];
        $nama = '';
        if ($opd > 0) {
            foreach ($this->daftarOpd() as $o) { if ($o['id'] === $opd) { $nama = $o['nama']; break; } }
            if ($nama === '' && !$terkunci) { $opd = 0; }
        }
        $w = $this->wilayahKonteks((int) ($val['wilayah_id'] ?? 0));
        return ['opd' => $opd, 'opd_nama' => $nama, 'opd_terkunci' => $terkunci,
                'wilayah' => $w['id'], 'wilayah_nama' => $w['nama'], 'wilayah_level' => $w['level'], 'wilayah_induk' => $w['induk'],
                'wilayah_jalur' => $w['jalur'], 'wilayah_diabaikan' => $w['diabaikan'],
                'tahun' => $tahun, 'tahun_aktif' => $th['aktif'], 'role' => $role];
    }

    /**
     * Wilayah konteks tervalidasi terhadap kabupaten portal. {id, nama, level kabupaten|kecamatan|kelurahan, induk, jalur[], diabaikan}
     * induk = wilayah yang anak-anaknya didaftar (kabupaten → kabupaten, kecamatan → dirinya, desa → kecamatannya).
     * Wilayah di luar kabupaten portal (mis. provinsi dari panel) → kembali ke kabupaten, diabaikan=true.
     */
    private function wilayahKonteks(int $id): array
    {
        global $config;
        $attr = trim((string) ($config->domain->attr['id'] ?? ''));
        $t = $this->tbl;
        $hasil = ['id' => (int) $attr, 'nama' => '', 'level' => 'kabupaten', 'induk' => (int) $attr, 'jalur' => [], 'diabaikan' => false];
        try {
            $kab = \DB::queryFirstRow("SELECT id, nama FROM {$t->wilayah} WHERE level_label = 'kabupaten' AND (id = %i OR kode_kab = %s) LIMIT 1", (int) $attr, $attr);
            if (!$kab) { return $hasil; }
            $kabId = (int) $kab['id'];
            $hasil = ['id' => $kabId, 'nama' => (string) $kab['nama'], 'level' => 'kabupaten', 'induk' => $kabId, 'jalur' => [(string) $kab['nama']], 'diabaikan' => false];
            if ($id <= 0 || $id === $kabId) { return $hasil; }
            $baca = fn(int $i) => \DB::queryFirstRow("SELECT id, parent_id, level_label, nama FROM {$t->wilayah} WHERE id = %i", $i);
            $w = $baca($id);
            if ($w && $w['level_label'] === 'kecamatan' && (int) $w['parent_id'] === $kabId) {
                return ['id' => (int) $w['id'], 'nama' => (string) $w['nama'], 'level' => 'kecamatan', 'induk' => (int) $w['id'],
                        'jalur' => [(string) $kab['nama'], (string) $w['nama']], 'diabaikan' => false];
            }
            if ($w && $w['level_label'] === 'kelurahan') {
                $k = $baca((int) $w['parent_id']);
                if ($k && $k['level_label'] === 'kecamatan' && (int) $k['parent_id'] === $kabId) {
                    return ['id' => (int) $w['id'], 'nama' => (string) $w['nama'], 'level' => 'kelurahan', 'induk' => (int) $k['id'],
                            'jalur' => [(string) $kab['nama'], (string) $k['nama'], (string) $w['nama']], 'diabaikan' => false];
                }
            }
            $hasil['diabaikan'] = true;
        } catch (\Throwable $e) {
            $hasil['diabaikan'] = $id > 0;
        }
        return $hasil;
    }

    // ------------------------------------------------------------------ SQL

    /** Ganti placeholder; null + $sebab bila gagal. */
    public function sqlAkhir(string $sql, array $kt, int $hari = self::HARI_DEFAULT, ?string $kunci = null, ?string &$sebab = null): ?string
    {
        $opd = (int) $kt['opd'];
        $sql = preg_replace_callback('/\{opd(?::([a-z_][a-z0-9_]*))?\}/i', function ($m) use ($opd) {
            $alias = (isset($m[1]) && $m[1] !== '') ? $m[1] : 'd';
            return $opd > 0 ? "({$alias}.opd_id = {$opd})" : '(1=1)';
        }, $sql);
        // Wilayah konteks: {lokasi}/{lokasi:a} = baris PADA wilayah terpilih (level + wilayah_id; kabupaten cukup level),
        // {dalam:kolom} = baris yang wilayahnya DI DALAM wilayah terpilih (kecamatan → dirinya + desanya), {level} {wilayah} {induk}.
        $lv = in_array($kt['wilayah_level'] ?? '', ['kecamatan', 'kelurahan'], true) ? $kt['wilayah_level'] : 'kabupaten';
        $wid = (int) ($kt['wilayah'] ?? 0);
        $sql = preg_replace_callback('/\{lokasi(?::([a-z_][a-z0-9_]*))?\}/i', function ($m) use ($lv, $wid) {
            $a = (isset($m[1]) && $m[1] !== '') ? $m[1] . '.' : '';
            return $lv === 'kabupaten' ? "({$a}level = 'kabupaten')" : "({$a}level = '{$lv}' AND {$a}wilayah_id = {$wid})";
        }, (string) $sql);
        $sql = preg_replace_callback('/\{dalam:([a-z_][a-z0-9_]*(?:\.[a-z_][a-z0-9_]*)?)\}/i', function ($m) use ($lv, $wid) {
            $k = $m[1];
            if ($lv === 'kabupaten') { return '(1=1)'; }
            if ($lv === 'kelurahan') { return "({$k} = {$wid})"; }
            return "({$k} = {$wid} OR {$k} IN (SELECT id FROM v_wilayah WHERE parent_id = {$wid}))";
        }, (string) $sql);
        // {lingkup}/{lingkup:a}: di kecamatan/desa, semesta = daftar data yang memang dikumpulkan di tingkat itu (punya baris
        // level itu pada tahun konteks di wilayah mana pun) — data yang hanya diisi di kabupaten tidak dihitung "belum terisi".
        $th = (int) $kt['tahun'];
        $sql = preg_replace_callback('/\{lingkup(?::([a-z_][a-z0-9_]*))?\}/i', function ($m) use ($lv, $th) {
            $a = (isset($m[1]) && $m[1] !== '') ? $m[1] : 'd';
            return $lv === 'kabupaten' ? '(1=1)' : "({$a}.id IN (SELECT daftar_data_id FROM v_isi WHERE level = '{$lv}' AND tahun = {$th}))";
        }, (string) $sql);
        $sql = str_replace(['{tahun}', '{hari}', '{level}', '{wilayah}', '{induk}'],
            [(string) (int) $kt['tahun'], "(NOW() - INTERVAL {$hari} DAY)", "'{$lv}'", (string) $wid, (string) (int) ($kt['wilayah_induk'] ?? $wid)], (string) $sql);
        if (str_contains($sql, '{kunci}')) {
            if ($kunci === null || !preg_match('/^[\p{L}\p{N} _.\-\/]{1,80}$/u', $kunci)) {
                $sebab = 'kunci rincian tidak valid';
                return null;
            }
            $sql = str_replace('{kunci}', "'" . addslashes($kunci) . "'", $sql);
        }
        if (preg_match('/\{[a-z_:.]+\}/i', $sql, $m)) {
            $sebab = "placeholder {$m[0]} tidak dikenal";
            return null;
        }
        $l = $this->lint($sql);
        if ($l !== null) { $sebab = $l; return null; }
        return $sql;
    }

    /** Jalankan satu SQL widget (sudah diganti placeholder). */
    private function eksekusi(string $sql, string $judul): array
    {
        $this->sqlKini = $sql;
        try {
            return $this->jalankan($sql, self::BATAS_BARIS, [], $judul);
        } finally {
            $this->sqlKini = '';
        }
    }

    /** Hitung satu widget → item publik (tanpa SQL). */
    public function hitungWidget(string $grup, array $w, array $kt): array
    {
        $item = array_diff_key($w, array_flip(['sql', 'sql_rinci']));
        $item['rinci'] = $w['sql_rinci'] !== '';
        $item['dihitung_pada'] = date('c');
        $item['dari_cache'] = false;
        if ($w['sql'] === '') {
            if ($w['chart'] === 'wilayah') { return $item; }          // panel Wilayah: klien memanggil wilayahdata/wilayah
            if (($w['opsi']['sumber'] ?? '') === 'snapshot_pemanfaatan') { return $this->snapshotPemanfaatan($item); }
            $item['galat'] = 'sql widget kosong di registry';
            return $item;
        }
        $sebab = null;
        $sql = $this->sqlAkhir($w['sql'], $kt, $w['hari'], null, $sebab);
        if ($sql === null) {
            $item['galat'] = (string) $sebab;
            return $item;
        }
        $r = $this->eksekusi($sql, "pantau:{$grup}/{$w['slug']}");
        if (empty($r['ok'])) {
            $item['galat'] = (string) ($r['sebab'] ?? 'kueri gagal');
            return $item;
        }
        $item['kolom'] = $r['kolom'];
        $item['baris'] = $r['baris'];
        $item['jumlah'] = $r['jumlah'];
        $item['terpotong'] = $r['terpotong'];
        $item['durasi_ms'] = $r['durasi_ms'];
        return $item;
    }

    /**
     * Kesehatan snapshot Pemanfaatan (#11158) dari berkas JSON, bukan DB: umur, widget gagal, registry berubah sejak
     * dibangkitkan, siapa yang membangkitkan. Lokasi sama dengan model pemanfaatan::snapshotDir().
     */
    private function snapshotPemanfaatan(array $item): array
    {
        $env = trim((string) getenv('SDI_PEMANFAATAN_SNAPSHOT_DIR'));
        $akar = array_filter([$env !== '' ? rtrim($env, '/') : '', __DIR__ . '/../json/pemanfaatan', rtrim(sys_get_temp_dir(), '/') . '/sdi_pemanfaatan']);
        $dir = '';
        foreach ($akar as $a) { if (is_dir("{$a}/{$this->idDomain()}")) { $dir = "{$a}/{$this->idDomain()}"; break; } }
        $regF = __DIR__ . "/../xml/pemanfaatan.{$this->idDomain()}.xml";
        $sha = is_file($regF) ? (string) sha1_file($regF) : '';
        $baris = [];
        foreach ($dir !== '' ? (glob("{$dir}/*.json") ?: []) : [] as $f) {
            $isi = json_decode((string) @file_get_contents($f), true);
            $s = is_array($isi) ? ($isi['snapshot'] ?? []) : [];
            $t = strtotime((string) ($s['dibuat_pada'] ?? '')) ?: filemtime($f);
            $baris[] = [
                (string) ($isi['tema']['judul'] ?? basename($f, '.json')),
                date('c', $t),
                (int) floor((time() - $t) / 3600),
                (int) ($s['widget_galat'] ?? 0),
                ($sha !== '' && ($s['registry_sha1'] ?? '') !== $sha) ? 'ya' : 'tidak',
                (string) ($s['dibuat_oleh'] ?? ''),
            ];
        }
        usort($baris, fn($a, $b) => $b[2] <=> $a[2]);
        $item['kolom'] = ['tema', 'dibangkitkan', 'umur_jam', 'widget_gagal', 'registry_berubah', 'oleh'];
        $item['baris'] = $baris;
        $item['jumlah'] = count($baris);
        $item['terpotong'] = false;
        if (!$baris) { $item['kosong'] = $dir === '' ? 'Snapshot Pemanfaatan belum pernah dibangkitkan.' : 'Folder snapshot kosong.'; }
        return $item;
    }

    // ------------------------------------------------------------------ cache tier B/C

    public function cacheDir(): string
    {
        $env = trim((string) getenv('SDI_PANTAU_CACHE_DIR'));
        $kandidat = [];
        if ($env !== '') { $kandidat[] = rtrim($env, '/'); }
        $kandidat[] = __DIR__ . '/../json/pantau';
        $kandidat[] = rtrim(sys_get_temp_dir(), '/') . '/sdi_pantau';
        foreach ($kandidat as $akar) {
            $dir = "{$akar}/{$this->idDomain()}";
            if (is_dir($dir) && is_writable($dir)) { return $dir; }
            if ((is_dir($akar) ? is_writable($akar) : @mkdir($akar, 0775, true)) && (is_dir($dir) || @mkdir($dir, 0775, true)) && is_writable($dir)) {
                return $dir;
            }
        }
        return '';
    }

    private function cacheBerkas(string $grup, array $kt): string
    {
        $dir = $this->cacheDir();
        return $dir === '' ? '' : "{$dir}/{$grup}.{$kt['opd']}.{$kt['wilayah']}.{$kt['tahun']}.json";
    }

    private function cacheBaca(string $f): array
    {
        if ($f === '' || !is_file($f)) { return []; }
        $isi = json_decode((string) @file_get_contents($f), true);
        return is_array($isi) ? $isi : [];
    }

    /** Gabung hasil baru ke cache secara atomik (kunci non-blok: bila proses lain sedang menulis, lewati). */
    private function cacheTulis(string $f, array $baru, string $sha1): void
    {
        if ($f === '' || !$baru) { return; }
        $kunci = @fopen("{$f}.lock", 'c');
        if (!$kunci || !flock($kunci, LOCK_EX | LOCK_NB)) { if ($kunci) { fclose($kunci); } return; }
        try {
            $isi = $this->cacheBaca($f);
            if (($isi['_sha1'] ?? '') !== $sha1) { $isi = ['_sha1' => $sha1]; }
            foreach ($baru as $slug => $hasil) { $isi[$slug] = ['t' => time(), 'hasil' => $hasil]; }
            $tmp = $f . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false) {
                @rename($tmp, $f);
            }
        } finally {
            flock($kunci, LOCK_UN);
            fclose($kunci);
        }
    }

    // ------------------------------------------------------------------ data

    /**
     * Semua widget satu grup. Tier A dihitung, tier B dari cache bila umur < 60 dtk, tier C dari cache bila umur < 600 dtk
     * (bila tidak, item ditandai `lazy` dan klien memanggil widget()).
     */
    public function data(string $grup, array $q = []): array
    {
        $reg = $this->registry($grup);
        if (!$reg['ok']) { return ['ok' => false, 'kode' => 'GrupTidakAda', 'sebab' => $reg['sebab']]; }
        if (!$this->bolehGrup($reg)) { return ['ok' => false, 'kode' => 'AccessDenied', 'sebab' => "dashboard {$reg['judul']} hanya untuk admin/webmaster"]; }
        $kt = $this->konteks($q);
        $t0 = microtime(true);
        $f = $this->cacheBerkas($grup, $kt);
        $cache = $this->cacheBaca($f);
        if (($cache['_sha1'] ?? '') !== $reg['sha1']) { $cache = []; }
        $baru = [];
        $hasil = [];
        $ok = 0;
        $galat = 0;
        foreach ($reg['widget'] as $slug => $w) {
            $ttl = self::TTL[$w['tier']];
            $c = $cache[$slug] ?? null;
            if ($ttl > 0 && $c && (time() - (int) $c['t']) < $ttl && empty($c['hasil']['galat'])) {
                $item = $c['hasil'];
                $item['dari_cache'] = true;
            } elseif ($w['tier'] === 'C') {
                $item = array_diff_key($w, array_flip(['sql', 'sql_rinci'])) + ['rinci' => $w['sql_rinci'] !== '', 'lazy' => true];
            } else {
                $item = $this->hitungWidget($grup, $w, $kt);
                if ($ttl > 0 && empty($item['galat'])) { $baru[$slug] = $item; }
            }
            empty($item['galat']) ? $ok++ : $galat++;
            $hasil[$slug] = $item;
        }
        $this->cacheTulis($f, $baru, $reg['sha1']);
        $durasi = (int) round((microtime(true) - $t0) * 1000);
        error_log(json_encode(['ev' => 'sdi.pantau', 'grup' => $grup, 'opd' => $kt['opd'], 'tahun' => $kt['tahun'], 'role' => $kt['role'],
            'durasi_ms' => $durasi, 'dihitung' => count(array_filter($hasil, fn($x) => empty($x['dari_cache']) && empty($x['lazy']))),
            'galat' => $galat, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']));
        $bagian = [];
        foreach ($reg['bagian'] as $b) {
            $bagian[] = ['judul' => $b['judul'], 'ket' => $b['ket'], 'widget' => array_values(array_intersect_key($hasil, array_flip($b['widget'])))];
        }
        return [
            'ok' => true,
            'grup' => ['slug' => $grup, 'judul' => $reg['judul'], 'ringkas' => $reg['ringkas'], 'ikon' => $reg['ikon'], 'peran' => $reg['peran'], 'versi' => $reg['versi']],
            'konteks' => $kt,
            'bagian' => $bagian,
            'meta' => ['dibuat_pada' => date('c'), 'durasi_ms' => $durasi, 'widget_ok' => $ok, 'widget_galat' => $galat],
        ];
    }

    /** Satu widget (tier C lazy / tombol segarkan satu kartu). $segar=true mengabaikan cache. */
    public function widget(string $grup, string $slug, array $q = [], bool $segar = false): array
    {
        $reg = $this->registry($grup);
        if (!$reg['ok']) { return ['ok' => false, 'kode' => 'GrupTidakAda', 'sebab' => $reg['sebab']]; }
        if (!$this->bolehGrup($reg)) { return ['ok' => false, 'kode' => 'AccessDenied', 'sebab' => "dashboard {$reg['judul']} hanya untuk admin/webmaster"]; }
        $w = $reg['widget'][strtolower(trim($slug))] ?? null;
        if (!$w) { return ['ok' => false, 'kode' => 'WidgetTidakAda', 'sebab' => "widget '" . substr($slug, 0, 40) . "' tidak ada"]; }
        $kt = $this->konteks($q);
        $f = $this->cacheBerkas($grup, $kt);
        $ttl = self::TTL[$w['tier']];
        if (!$segar && $ttl > 0) {
            $cache = $this->cacheBaca($f);
            $c = $cache[$w['slug']] ?? null;
            if (($cache['_sha1'] ?? '') === $reg['sha1'] && $c && (time() - (int) $c['t']) < $ttl && empty($c['hasil']['galat'])) {
                return ['ok' => true, 'widget' => $c['hasil'] + ['dari_cache' => true], 'konteks' => $kt];
            }
        }
        $item = $this->hitungWidget($grup, $w, $kt);
        if ($ttl > 0 && empty($item['galat'])) { $this->cacheTulis($f, [$w['slug'] => $item], $reg['sha1']); }
        return ['ok' => true, 'widget' => $item, 'konteks' => $kt];
    }

    /** Daftar baris di balik satu angka (modal). Tanpa cache; batas laju per sesi. */
    public function rinci(string $grup, string $slug, array $q = []): array
    {
        $reg = $this->registry($grup);
        if (!$reg['ok']) { return ['ok' => false, 'kode' => 'GrupTidakAda', 'sebab' => $reg['sebab']]; }
        if (!$this->bolehGrup($reg)) { return ['ok' => false, 'kode' => 'AccessDenied', 'sebab' => "dashboard {$reg['judul']} hanya untuk admin/webmaster"]; }
        $w = $reg['widget'][strtolower(trim($slug))] ?? null;
        if (!$w || $w['sql_rinci'] === '') { return ['ok' => false, 'kode' => 'RinciTidakAda', 'sebab' => 'widget ini tidak punya rincian']; }
        $laju = $this->batasLaju();
        if ($laju !== null) { return ['ok' => false, 'kode' => 'TerlaluSering', 'sebab' => $laju]; }
        $kt = $this->konteks($q);
        $kunci = isset($q['kunci']) ? trim((string) $q['kunci']) : null;
        $sebab = null;
        $sql = $this->sqlAkhir($w['sql_rinci'], $kt, $w['hari'], $kunci, $sebab);
        if ($sql === null) { return ['ok' => false, 'kode' => 'RinciDitolak', 'sebab' => (string) $sebab]; }
        $this->modeRinci = true;
        try {
            $r = $this->eksekusi($sql, "pantau-rinci:{$grup}/{$w['slug']}");
        } finally {
            $this->modeRinci = false;
        }
        if (empty($r['ok'])) { return ['ok' => false, 'kode' => $r['kode'] ?? 'KueriGagal', 'sebab' => (string) ($r['sebab'] ?? 'kueri gagal')]; }
        return ['ok' => true, 'judul' => $w['judul'], 'kunci' => $kunci, 'kolom' => $r['kolom'], 'baris' => $r['baris'], 'jumlah' => $r['jumlah'],
                'terpotong' => $r['terpotong'], 'konteks' => $kt,
                'catatan' => 'Daftar hanya memuat daftar data yang boleh dilihat akun ini menurut sifat data; angka di kartu menghitung semua sifat.',
                'opsi' => ['label' => $w['opsi']['rinci_label'] ?? [], 'tautan' => $w['opsi']['rinci_tautan'] ?? '']];
    }

    // ------------------------------------------------------------------ panel Wilayah (menampilkan nilai; kebijakan biasa)

    /** Syarat sifat untuk alias d (daftar_data) ⨝ sd (sifat_data) menurut kebijakan biasa. */
    private function syaratSifatNilai(): string
    {
        $kb = $this->kebijakanNilai();
        $in = implode(',', array_map(fn($s) => "'" . addslashes($s) . "'", array_diff($kb['sifat_terlihat'], ['Tertutup'])));
        $syarat = "sd.sifat IN ({$in})";
        if (!empty($kb['opd_tertutup'])) {
            $syarat = "({$syarat} OR (sd.sifat = 'Tertutup' AND d.opd_id = " . (int) $kb['opd_tertutup'] . '))';
        }
        return $syarat;
    }

    /** Daftar data yang punya nilai desa/kelurahan pada tahun konteks (untuk pemilih panel Wilayah). */
    public function wilayahData(array $q = []): array
    {
        $kt = $this->konteks($q);
        $opd = $kt['opd'] > 0 ? ' AND d.opd_id = ' . (int) $kt['opd'] : '';
        $t = $this->tbl;
        try {
            $rows = \DB::query("SELECT d.id, d.nama, kl.nama AS opd, sat.nama AS satuan, sat.rekap
                FROM {$t->daftar_data} d
                JOIN {$t->sifat_data} sd ON sd.id = d.sifat_data_id
                LEFT JOIN {$t->instansi} kl ON kl.id = d.opd_id
                LEFT JOIN {$t->ref_satuan} sat ON sat.id = d.satuan_id
                JOIN (SELECT DISTINCT daftar_data_id FROM {$t->dataset}
                      WHERE level_label = 'kelurahan' AND periode_tahun = %i AND nilai IS NOT NULL AND nilai <> '') n ON n.daftar_data_id = d.id
                WHERE d.jenis <> 'Spasial' AND {$this->syaratSifatNilai()} {$opd}
                ORDER BY kl.nama, d.nama", $kt['tahun']);
        } catch (\Throwable $e) {
            return ['ok' => false, 'kode' => 'KueriGagal', 'sebab' => 'gagal membaca daftar data'];
        }
        return ['ok' => true, 'konteks' => $kt, 'data' => array_map(fn($r) => [
            'id' => (int) $r['id'], 'nama' => (string) $r['nama'], 'opd' => (string) ($r['opd'] ?? ''),
            'satuan' => (string) ($r['satuan'] ?? ''), 'rekap' => (string) ($r['rekap'] ?? ''),
        ], $rows ?: [])];
    }

    /** Nilai satu daftar data per kecamatan (kec=0) atau per desa/kelurahan di satu kecamatan. */
    public function wilayahNilai(int $id, int $kec, array $q = []): array
    {
        global $config;
        $kt = $this->konteks($q);
        $t = $this->tbl;
        $kab = (int) trim((string) ($config->domain->attr['id'] ?? 0));
        try {
            $dd = \DB::queryFirstRow("SELECT d.id, d.nama, sat.nama AS satuan FROM {$t->daftar_data} d
                JOIN {$t->sifat_data} sd ON sd.id = d.sifat_data_id LEFT JOIN {$t->ref_satuan} sat ON sat.id = d.satuan_id
                WHERE d.id = %i AND {$this->syaratSifatNilai()}", $id);
            if (!$dd) { return ['ok' => false, 'kode' => 'DataTidakAda', 'sebab' => 'daftar data tidak ada atau tidak boleh dilihat']; }
            if ($kec > 0) {
                $rows = \DB::query("SELECT w.id, w.nama, n.nilai FROM {$t->wilayah} w
                    LEFT JOIN {$t->dataset} n ON n.kel_id = w.id AND n.daftar_data_id = %i AND n.level_label = 'kelurahan' AND n.periode_tahun = %i
                    WHERE w.parent_id = %i AND w.level_label = 'kelurahan' ORDER BY w.nama", $id, $kt['tahun'], $kec);
                $total = null;
            } else {
                $rows = \DB::query("SELECT w.id, w.nama, n.nilai FROM {$t->wilayah} w
                    LEFT JOIN {$t->dataset} n ON n.kec_id = w.id AND n.daftar_data_id = %i AND n.level_label = 'kecamatan' AND n.periode_tahun = %i
                    WHERE w.parent_id = %i AND w.level_label = 'kecamatan' ORDER BY w.nama", $id, $kt['tahun'], $kab);
                $total = \DB::queryFirstField("SELECT nilai FROM {$t->dataset} WHERE daftar_data_id = %i AND level_label = 'kabupaten' AND periode_tahun = %i LIMIT 1", $id, $kt['tahun']);
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'kode' => 'KueriGagal', 'sebab' => 'gagal membaca nilai wilayah'];
        }
        return ['ok' => true, 'konteks' => $kt, 'data' => ['id' => (int) $dd['id'], 'nama' => (string) $dd['nama'], 'satuan' => (string) ($dd['satuan'] ?? '')],
            'kabupaten' => $total, 'wilayah' => array_map(fn($r) => ['id' => (int) $r['id'], 'nama' => (string) $r['nama'], 'nilai' => $r['nilai']], $rows ?: [])];
    }

    // ------------------------------------------------------------------ halaman

    /** vueData halaman: grup aktif (tak dikenal/tak boleh → grup pertama yang boleh), daftar grup, pemilih OPD & tahun. */
    public function loadTable(string $grup = ''): array
    {
        $list = $this->daftarGrup();
        $grup = strtolower(trim($grup));
        $slugs = array_column($list, 'slug');
        if (!in_array($grup, $slugs, true)) { $grup = $slugs[0] ?? ''; }
        $reg = $grup !== '' ? $this->registry($grup) : ['judul' => 'Dashboard', 'ringkas' => ''];
        $kt = $this->konteks($_GET);
        $th = $this->daftarTahun();
        $GLOBALS['vueData']['grup'] = $grup;
        $GLOBALS['vueData']['grupList'] = $list;
        $GLOBALS['vueData']['konteks'] = $kt;
        $GLOBALS['vueData']['tahunList'] = $th['list'];
        $GLOBALS['vueData']['pesanAwal'] = $GLOBALS['vueData']['pesanAwal'] ?? '';
        return ['slug' => $grup, 'judul' => $reg['judul'] ?? 'Dashboard', 'ringkas' => $reg['ringkas'] ?? ''];
    }
}
