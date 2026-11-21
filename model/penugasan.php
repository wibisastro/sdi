<?php namespace App\sdi\model;

/**
 * Penugasan akun SDI (OPD / wilayah / daftar data) + kelola role + ekspor akses + riwayat.
 * Di-port dari aisakip model\penugasan (Lebah #11237 payung, #11238–#11241) dengan adaptasi SDI:
 *
 *  - Pohon Instansi  = tabel lokal `instansi` (akar Bupati + Kecamatan → eselon2; #11183),
 *                      slug = kolom `portal` (setda, diskominfo, kec-ambunten, …).
 *  - Pohon Wilayah   = tabel lokal `wilayah` (kabupaten portal → kecamatan → kelurahan),
 *                      slug = kode wilayah (kode_kab/kode_kec/kode_kel) atau "wilayah-{id}".
 *  - Pohon Data      = tabel `daftar_data` (flat), slug = "data-{id}".
 *  - Tanpa registry gov3_central / monitor_snapshot, tanpa propagasi gurita, tanpa publikasi.
 *  - Selalu aktif (tanpa atribut domain). Penegakan topbar (K4) opsional via atribut domain
 *    penugasan="tegakkan" + sumberPenugasan="App\sdi\model\penugasan::slugTopbar" (phpVB ≥ 5.1.20).
 *
 * Aturan (selaras SDI lama):
 *  - Tulis (tag/lepas/ubah role) hanya webmaster. Halaman terbaca admin ke atas.
 *  - Satu akun = satu penugasan instansi dan satu penugasan wilayah (sesi portal mengambil satu
 *    konteks OPD); penugasan data boleh banyak (Produsen Data Tematik/UPTD).
 *  - Admin tanpa penugasan = Walidata Daerah (akses semua); admin ber-penugasan = Walidata Pendukung.
 *
 * Pembaca lama (getTaggingOpd di model/index.php, p3ke*, walidata, pembinaspasial, stunting,
 * perdataset, pantau) membaca VIEW kompatibilitas `tagging_opdmember` (sql/penugasan.sql).
 */
class penugasan extends \Gov2lib\document
{
    public const T_INSTANSI = 'tagging_instansimember';
    public const T_WILAYAH  = 'tagging_wilayahmember';
    public const T_DATA     = 'tagging_datamember';
    public const T_LOG      = 'tagging_log';

    /** Role yang boleh ditugaskan ke instansi/wilayah/data. */
    public const PERAN_DITUGASKAN = ['member', 'admin'];
    /** Role yang boleh diubah lewat halaman Penugasan (webmaster framework tidak disentuh). */
    public const ROLE_DAPAT_DIUBAH = ['guest', 'member', 'admin'];
    public const LEVEL_ROLE = ['guest' => 1, 'member' => 3, 'admin' => 4, 'webmaster' => 5];

    /** Header rahasia layanan untuk GET /sdi/penugasan/akses (konsumen tanpa sesi). */
    public const H_SECRET = 'HTTP_X_PENUGASAN_SECRET';

    private static ?\MeekroDB $db = null;
    private static ?array $aksesSesi = null;

    function __construct () {
        $this->templateDir=__DIR__."/../view";
        $path=explode("\\",__CLASS__);
        $this->className=$path[sizeof($path)-1];
        $this->controller=__DIR__."/../".$this->className.".php";
    }

    function dependencies () {
    }

    // ---------- aturan murni (diuji tanpa DB: tests/penugasan_test.php) ----------

    public static function normSlug (mixed $s): string {
        $s = strtolower(trim((string) $s));
        return preg_match('/^[a-z0-9_-]+$/', $s) ? $s : '';
    }

    /**
     * Akses efektif dari role + slug penugasan. webmaster = semua; admin tanpa penugasan =
     * semua (Walidata Daerah); admin/member ber-penugasan = gabungan slug instansi + wilayah.
     * Data penugasan (tematik) dicatat di dari.data, tidak membuka konteks instansi.
     *
     * @param string[] $instansi slug OPD/instansi kecamatan (kolom portal)
     * @param string[] $wilayah  slug wilayah
     * @param string[] $data     slug daftar data ("data-{id}")
     * @return array{role: string, peran: string, semua: bool, slug: string[], dari: array}
     */
    public static function hitungAkses (string $role, array $instansi, array $wilayah, array $data = []): array {
        $role = strtolower(trim($role));
        $slug = [];
        $dariI = [];
        $dariW = [];
        $dariD = [];
        if (in_array($role, self::PERAN_DITUGASKAN, true)) {
            foreach ($instansi as $s) {
                $s = self::normSlug($s);
                if ($s === '') continue;
                $dariI[$s] = $s;
                $slug[$s] = $s;
            }
            foreach ($wilayah as $s) {
                $s = self::normSlug($s);
                if ($s === '') continue;
                $dariW[$s] = $s;
                $slug[$s] = $s;
            }
            foreach ($data as $s) {
                $s = self::normSlug($s);
                if ($s !== '') $dariD[$s] = $s;
            }
        }
        $semua = $role === 'webmaster' || ($role === 'admin' && $slug === []);
        $peran = match (true) {
            $role === 'webmaster' => 'manager',
            $role === 'admin' && $semua => 'walidata_daerah',
            $role === 'admin' => 'walidata_pendukung',
            $role === 'member' && $slug !== [] => 'produsen',
            $role === 'member' => 'pengguna',
            default => '',
        };
        return [
            'role'  => $role,
            'peran' => $peran,
            'semua' => $semua,
            'slug'  => $semua ? ['*'] : array_values($slug),
            'dari'  => ['instansi' => array_values($dariI), 'wilayah' => array_values($dariW), 'data' => array_values($dariD)],
        ];
    }

    public static function punyaAkses (array $akses): bool {
        return $akses['semua'] || $akses['slug'] !== [];
    }

    public static function bolehSlug (array $akses, string $slug): bool {
        return $akses['semua'] || in_array(self::normSlug($slug), $akses['slug'], true);
    }

    /** Slug penugasan untuk topbar (logika murni slugTopbar): null = tanpa batas (akses semua). */
    public static function slugAkses (array $akses): ?array {
        return $akses['semua'] ? null : $akses['slug'];
    }

    /**
     * null = tag boleh; string = alasan menolak.
     *
     * @param array<int, array{jenis: string, slug: string, nama: string}> $tagAda penugasan target saat ini (ketiga jenis)
     */
    public static function alasanTolakTag (string $aktorRole, string $targetRole, string $targetStatus,
                                           string $jenis, string $slug, array $tagAda): ?string {
        if ($aktorRole !== 'webmaster') return 'hanya webmaster yang boleh menugaskan';
        if ($targetStatus !== 'active') return 'akun tidak aktif';
        if (!in_array($targetRole, self::PERAN_DITUGASKAN, true)) {
            return "akun ber-role {$targetRole}: naikkan role ke member atau admin dulu";
        }
        if (in_array($jenis, ['instansi', 'wilayah'], true)) {
            foreach ($tagAda as $t) {
                if ($t['jenis'] === $jenis && $t['slug'] !== $slug) {
                    return "satu akun hanya boleh satu penugasan {$jenis} — sudah ditugaskan di {$t['nama']}; lepas dulu";
                }
            }
        }
        return null;
    }

    /** null = ubah role boleh; string = alasan menolak. */
    public static function alasanTolakRole (string $aktorRole, string $roleLama, string $roleBaru, array $tagAda): ?string {
        if ($aktorRole !== 'webmaster') return 'hanya webmaster yang boleh mengubah role';
        if ($roleLama === 'webmaster') return 'role webmaster tidak diubah lewat penugasan — pakai halaman Role framework';
        if (!in_array($roleBaru, self::ROLE_DAPAT_DIUBAH, true)) return 'role hanya guest / member / admin';
        if ($roleBaru === 'guest' && $tagAda) {
            return 'lepas semua penugasan akun dulu sebelum menurunkan role ke guest';
        }
        return null;
    }

    // ---------- konfigurasi ----------

    /** Penegakan topbar (K4) opsional: atribut domain penugasan="tegakkan" di config instance. */
    public static function tegakkan (): bool {
        global $config;
        return strtolower(trim((string) ($config->domain->attr['penugasan'] ?? ''))) === 'tegakkan';
    }

    /**
     * Koneksi DB DSN app (tempat member + tabel tagging). Model MVC ini extends document
     * (bukan crudHandler) sehingga TIDAK ada yang memasang DSN app ke facade \DB — jangan
     * pakai \DB:: ambient (ia menunjuk DSN terakhir, bisa master sesudah authenticate).
     * Pola sama seperti aisakip model\penugasan::db().
     */
    private static function db (): \MeekroDB {
        global $config;
        if (self::$db === null) {
            $dsn = trim((string) ($config->domain->attr['dsn'] ?? ''));
            self::$db = (new \Gov2lib\DBConnector($dsn !== '' ? $dsn : 'master'))->db;
        }
        return self::$db;
    }

    // ---------- member & akses ----------

    private const KOLOM_MEMBER = 'id, account_id, fullname, email, role, status';

    public static function memberById (int $id): ?array {
        $m = self::db()->queryFirstRow('SELECT ' . self::KOLOM_MEMBER . ' FROM member WHERE id=%i', $id);
        return $m ?: null;
    }

    public static function memberByAccount (string $accountId): ?array {
        if ($accountId === '') return null;
        $m = self::db()->queryFirstRow('SELECT ' . self::KOLOM_MEMBER . ' FROM member WHERE account_id=%s ORDER BY id LIMIT 1', $accountId);
        return $m ?: null;
    }

    public static function memberByEmail (string $email): ?array {
        $email = strtolower(trim($email));
        if ($email === '') return null;
        $m = self::db()->queryFirstRow('SELECT ' . self::KOLOM_MEMBER . ' FROM member WHERE LOWER(email)=%s ORDER BY id LIMIT 1', $email);
        return $m ?: null;
    }

    /**
     * Penugasan satu member di ketiga jenis (instansi/wilayah/data).
     *
     * @return array<int, array{id: int, jenis: string, slug: string, nama: string}>
     */
    public static function tagMember (int $memberId): array {
        $out = [];
        foreach ([['instansi', self::T_INSTANSI], ['wilayah', self::T_WILAYAH], ['data', self::T_DATA]] as [$jenis, $tabel]) {
            $rows = (array) self::db()->query(
                "SELECT id, {$jenis}_slug AS slug, {$jenis}_nama AS nama FROM {$tabel} WHERE member_id=%i ORDER BY id",
                $memberId
            );
            foreach ($rows as $r) {
                $out[] = ['id' => (int) $r['id'], 'jenis' => $jenis, 'slug' => (string) $r['slug'], 'nama' => (string) $r['nama']];
            }
        }
        return $out;
    }

    public static function aksesMember (array $m, string $role = ''): array {
        $role = $role !== '' ? $role : (string) ($m['role'] ?? '');
        if (($m['status'] ?? 'active') !== 'active') return self::hitungAkses('', [], []);
        $tag = self::tagMember((int) $m['id']);
        $instansi = array_column(array_filter($tag, fn ($t) => $t['jenis'] === 'instansi'), 'slug');
        $wilayah = array_column(array_filter($tag, fn ($t) => $t['jenis'] === 'wilayah'), 'slug');
        $data = array_column(array_filter($tag, fn ($t) => $t['jenis'] === 'data'), 'slug');
        return self::hitungAkses($role, $instansi, $wilayah, $data);
    }

    /** Akses akun yang sedang login; role dari sesi (superuser.xml ikut), di-cache per request. */
    public static function aksesSesi (): array {
        global $self;
        if (self::$aksesSesi !== null) return self::$aksesSesi;
        $val = (array) ($self->ses->val ?? []);
        $role = (string) ($val['userRole'] ?? '');
        $m = self::memberByAccount((string) ($val['account_id'] ?? ''));
        if (!$m) {
            return self::$aksesSesi = self::hitungAkses($role === 'webmaster' ? 'webmaster' : ($role === 'admin' ? 'admin' : ''), [], []);
        }
        return self::$aksesSesi = self::aksesMember($m, $role);
    }

    /**
     * Ekspor akses semua akun ber-akses efektif — bentuk kancil_akses v0 (konsumen: gov3sdi,
     * agen, sinkronisasi hilir). Email ganda di tabel member digabung: role tertinggi +
     * gabungan penugasan.
     */
    public static function eksporAkses (string $email = ''): array {
        $email = strtolower(trim($email));
        $sql = 'SELECT ' . self::KOLOM_MEMBER . " FROM member WHERE status='active' AND role IN %ls";
        $rows = $email !== ''
            ? (array) self::db()->query($sql . ' AND LOWER(email)=%s', ['member', 'admin', 'webmaster'], $email)
            : (array) self::db()->query($sql, ['member', 'admin', 'webmaster']);

        $perEmail = [];
        $emailMember = [];
        foreach ($rows as $m) {
            $e = strtolower(trim((string) $m['email']));
            if (!str_contains($e, '@')) continue;
            $lama = $perEmail[$e] ?? null;
            if (!$lama || (self::LEVEL_ROLE[$m['role']] ?? 0) > (self::LEVEL_ROLE[$lama['role']] ?? 0)) {
                $perEmail[$e] = ['nama' => trim((string) $m['fullname']), 'role' => (string) $m['role']];
            }
            $emailMember[(int) $m['id']] = $e;
        }

        $tag = ['instansi' => [], 'wilayah' => [], 'data' => []];
        if ($emailMember) {
            foreach ([['instansi', self::T_INSTANSI], ['wilayah', self::T_WILAYAH], ['data', self::T_DATA]] as [$jenis, $tabel]) {
                $rs = (array) self::db()->query(
                    "SELECT member_id, {$jenis}_slug AS slug FROM {$tabel} WHERE member_id IN %li",
                    array_keys($emailMember)
                );
                foreach ($rs as $r) {
                    $tag[$jenis][$emailMember[(int) $r['member_id']]][] = (string) $r['slug'];
                }
            }
        }

        $akses = [];
        foreach ($perEmail as $e => $info) {
            $a = self::hitungAkses($info['role'], $tag['instansi'][$e] ?? [], $tag['wilayah'][$e] ?? [], $tag['data'][$e] ?? []);
            if (!self::punyaAkses($a)) continue;
            $akses[] = ['email' => $e, 'nama' => $info['nama']] + $a;
        }
        usort($akses, fn ($a, $b) => strcmp($a['email'], $b['email']));

        return [
            'versi'  => substr(sha1(json_encode($akses)), 0, 16),
            'dibuat' => date('c'),
            'sumber' => ($_SERVER['SERVER_NAME'] ?? '') . '/sdi/penugasan',
            'akses'  => $akses,
        ];
    }

    // ---------- pohon & target ----------

    /**
     * Pohon Penugasan › OPD: akar = level eselon1 (Bupati, Kecamatan) parent 0; anak = eselon2
     * di bawahnya — paritas dengan browse() opdmember lama.
     */
    public static function pohonInstansi (int $parent = 0): array {
        $level = 'eselon1';
        if ($parent > 0) {
            $l = (string) self::db()->queryFirstField("SELECT level_label FROM instansi WHERE id=%i", $parent);
            if ($l === 'eselon1') $level = 'eselon2';
        } else {
            $parent = 0;
        }
        $rows = (array) self::db()->query(
            "SELECT i.id, i.parent_id, i.nama, i.level_label, i.portal, i.wilayah_id,
                    EXISTS(SELECT 1 FROM instansi c WHERE c.parent_id = i.id AND c.level_label = 'eselon2') AS punya_anak
               FROM instansi i WHERE i.level_label=%s AND i.parent_id=%i ORDER BY i.nama",
            $level, $parent
        );
        $nodes = [];
        foreach ($rows as $r) {
            $slug = self::normSlug($r['portal'] ?? '');
            if ($slug === '') $slug = 'instansi-' . (int) $r['id'];
            $nodes[] = [
                'id' => (int) $r['id'], 'parent_id' => (int) $r['parent_id'], 'slug' => $slug,
                'nama' => (string) $r['nama'], 'level' => (string) $r['level_label'],
                'punya_anak' => (bool) $r['punya_anak'],
                'kecamatan' => !empty($r['wilayah_id']),
            ];
        }
        return self::lampirkanTag($nodes, self::T_INSTANSI, 'instansi');
    }

    /**
     * Pohon Penugasan › Wilayah: parent 0 = kecamatan di bawah kabupaten portal (atribut domain
     * id = id wilayah kabupaten, seperti wilayahmember lama); parent = id kecamatan → kelurahan.
     */
    public static function pohonWilayah (int $parent = 0): array {
        global $config;
        $level = 'kecamatan';
        if ($parent > 0) {
            $l = (string) self::db()->queryFirstField("SELECT level_label FROM wilayah WHERE id=%i", $parent);
            if ($l !== 'kecamatan') return self::lampirkanTag([], self::T_WILAYAH, 'wilayah');
            $level = 'kelurahan';
        } else {
            $parent = (int) trim((string) ($config->domain->attr['id'] ?? ''));
        }
        $rows = (array) self::db()->query(
            "SELECT w.id, w.parent_id, w.nama, w.level_label, w.kode_kab, w.kode_kec, w.kode_kel,
                    EXISTS(SELECT 1 FROM wilayah c WHERE c.parent_id = w.id AND c.level_label = 'kelurahan') AS punya_anak
               FROM wilayah w WHERE w.level_label=%s AND w.parent_id=%i ORDER BY w.nama",
            $level, $parent
        );
        $nodes = [];
        foreach ($rows as $r) {
            $slug = self::slugWilayah($r);
            if ($slug === '') continue;
            $nodes[] = [
                'id' => (int) $r['id'], 'parent_id' => (int) $r['parent_id'], 'slug' => $slug,
                'nama' => (string) $r['nama'], 'level' => (string) $r['level_label'],
                'punya_anak' => $level === 'kecamatan' && (bool) $r['punya_anak'],
            ];
        }
        return self::lampirkanTag($nodes, self::T_WILAYAH, 'wilayah');
    }

    /**
     * Daftar Penugasan › Data (flat): daftar_data + nama OPD pengampu. Pencarian server-side
     * (?q=) karena jumlah daftar data bisa ratusan. Admin ber-penugasan OPD hanya melihat
     * daftar data OPD-nya (paritas datamember lama); webmaster melihat semua.
     */
    public static function pohonData (string $cari = '', int $batas = 200): array {
        global $self;
        $where = '';
        if (!empty($self->ses->val['is_tagging_opd']) && ($self->ses->val['userRole'] ?? '') !== 'webmaster') {
            $opdId = (int) ($self->ses->val['opd_id'] ?? 0);
            if ($opdId > 0) $where = " AND d.opd_id={$opdId}";
        }
        $cari = trim($cari);
        if ($cari !== '') $where .= ' AND d.nama LIKE %ss';
        $sql = "SELECT d.id, d.nama, i.nama AS opd FROM daftar_data d
                LEFT JOIN instansi i ON i.id = d.opd_id
                WHERE 1=1{$where} ORDER BY d.nama LIMIT %i";
        $rows = $cari !== '' ? (array) self::db()->query($sql, $cari, $batas) : (array) self::db()->query($sql, $batas);
        $nodes = [];
        foreach ($rows as $r) {
            $nodes[] = [
                'id' => (int) $r['id'], 'parent_id' => 0, 'slug' => 'data-' . (int) $r['id'],
                'nama' => (string) $r['nama'], 'level' => 'data', 'punya_anak' => false,
                'opd' => (string) ($r['opd'] ?? ''),
            ];
        }
        return self::lampirkanTag($nodes, self::T_DATA, 'data');
    }

    /** Pasang daftar akun yang ditugaskan ke tiap simpul (satu query). */
    private static function lampirkanTag (array $nodes, string $tabel, string $jenis): array {
        $slugs = array_values(array_unique(array_column($nodes, 'slug')));
        $per = [];
        if ($slugs) {
            $rs = (array) self::db()->query(
                "SELECT t.id, t.{$jenis}_slug AS slug, t.member_id, t.member_fullname, t.member_email, m.role
                 FROM {$tabel} t LEFT JOIN member m ON m.id = t.member_id
                 WHERE t.{$jenis}_slug IN %ls ORDER BY t.member_fullname",
                $slugs
            );
            foreach ($rs as $r) {
                $per[$r['slug']][] = [
                    'id' => (int) $r['id'], 'member_id' => (int) $r['member_id'], 'nama' => (string) $r['member_fullname'],
                    'email' => (string) $r['member_email'], 'role' => (string) ($r['role'] ?? ''),
                ];
            }
        }
        foreach ($nodes as &$n) {
            $n['tags'] = $per[$n['slug']] ?? [];
        }
        unset($n);
        return $nodes;
    }

    public static function slugWilayah (array $r): string {
        $slug = self::normSlug($r['kode_kel'] ?? '');
        if ($slug === '') $slug = self::normSlug($r['kode_kec'] ?? '');
        if ($slug === '') $slug = self::normSlug($r['kode_kab'] ?? '');
        if ($slug === '') $slug = 'wilayah-' . (int) ($r['id'] ?? 0);
        return $slug;
    }

    public static function targetInstansi (int $id): ?array {
        $r = self::db()->queryFirstRow(
            "SELECT id, parent_id, nama, level_label, portal FROM instansi WHERE id=%i AND level_label IN ('eselon1','eselon2')", $id);
        if (!$r) return null;
        $slug = self::normSlug($r['portal'] ?? '');
        if ($slug === '') $slug = 'instansi-' . (int) $r['id'];
        return ['id' => (int) $r['id'], 'parent_id' => (int) $r['parent_id'], 'slug' => $slug,
                'nama' => (string) $r['nama'], 'level' => (string) $r['level_label']];
    }

    public static function targetWilayah (int $id): ?array {
        $r = self::db()->queryFirstRow(
            "SELECT id, parent_id, nama, level_label, kode_kab, kode_kec, kode_kel FROM wilayah
             WHERE id=%i AND level_label IN ('kabupaten','kecamatan','kelurahan')", $id);
        if (!$r) return null;
        return ['id' => (int) $r['id'], 'parent_id' => (int) $r['parent_id'], 'slug' => self::slugWilayah($r),
                'nama' => (string) $r['nama'], 'level' => (string) $r['level_label']];
    }

    public static function targetData (int $id): ?array {
        $r = self::db()->queryFirstRow("SELECT id, nama FROM daftar_data WHERE id=%i", $id);
        if (!$r) return null;
        return ['id' => (int) $r['id'], 'parent_id' => 0, 'slug' => 'data-' . (int) $r['id'],
                'nama' => (string) $r['nama'], 'level' => 'data'];
    }

    /** Akun yang bisa ditugaskan (member/admin aktif) atau, dengan $semuaRole, seluruh akun untuk kelola role. */
    public static function daftarPengguna (string $cari, bool $semuaRole = false, int $batas = 50): array {
        $cari = trim($cari);
        $where = "status='active'" . ($semuaRole ? '' : " AND role IN ('member','admin')");
        $rows = $cari !== ''
            ? (array) self::db()->query('SELECT ' . self::KOLOM_MEMBER . " FROM member WHERE {$where} AND (fullname LIKE %ss OR email LIKE %ss) ORDER BY fullname LIMIT %i", $cari, $cari, $batas)
            : (array) self::db()->query('SELECT ' . self::KOLOM_MEMBER . " FROM member WHERE {$where} ORDER BY fullname LIMIT %i", $batas);
        $ids = array_map(fn ($r) => (int) $r['id'], $rows);
        $jml = [];
        if ($ids) {
            foreach ([self::T_INSTANSI, self::T_WILAYAH, self::T_DATA] as $tabel) {
                foreach ((array) self::db()->query("SELECT member_id, COUNT(*) AS n FROM {$tabel} WHERE member_id IN %li GROUP BY member_id", $ids) as $c) {
                    $jml[(int) $c['member_id']] = ($jml[(int) $c['member_id']] ?? 0) + (int) $c['n'];
                }
            }
        }
        return array_map(fn ($r) => [
            'id' => (int) $r['id'], 'nama' => trim((string) $r['fullname']), 'email' => strtolower(trim((string) $r['email'])),
            'role' => (string) $r['role'], 'penugasan' => $jml[(int) $r['id']] ?? 0,
        ], $rows);
    }

    // ---------- tulis ----------

    /**
     * Tag satu akun ke target (hasil targetInstansi/targetWilayah/targetData). Idempoten:
     * tag yang sama → ok + sudah=true.
     *
     * @param array{role: string, email: string, account_id: string} $aktor
     * @return array{kode: int, ok: bool, pesan: string, sudah?: bool, tag?: array}
     */
    public static function tag (string $jenis, array $target, int $memberId, array $aktor): array {
        $tabel = self::tabel($jenis);
        $m = self::memberById($memberId);
        if (!$m) return ['kode' => 404, 'ok' => false, 'pesan' => 'akun tidak ditemukan'];
        $ada = self::tagMember($memberId);
        foreach ($ada as $t) {
            if ($t['jenis'] === $jenis && $t['slug'] === $target['slug']) {
                return ['kode' => 200, 'ok' => true, 'sudah' => true, 'pesan' => "{$m['fullname']} sudah ditugaskan di {$target['nama']}", 'tag' => $t];
            }
        }
        $tolak = self::alasanTolakTag((string) $aktor['role'], (string) $m['role'], (string) $m['status'], $jenis, $target['slug'], $ada);
        if ($tolak !== null) {
            return ['kode' => $aktor['role'] === 'webmaster' ? 422 : 403, 'ok' => false, 'pesan' => $tolak];
        }

        $kolom = match ($jenis) {
            'instansi' => ['id' => 'instansi_id', 'parent' => 'instansi_parent', 'nama' => 'instansi_nama', 'slug' => 'instansi_slug', 'level' => 'instansi_level'],
            'wilayah'  => ['id' => 'wilayah_id', 'parent' => 'wilayah_parent', 'nama' => 'wilayah_nama', 'slug' => 'wilayah_slug', 'level' => 'wilayah_level'],
            'data'     => ['id' => 'data_id', 'nama' => 'data_nama', 'slug' => 'data_slug'],
            default    => throw new \InvalidArgumentException("jenis penugasan tidak dikenal: {$jenis}"),
        };
        $baris = [
            'account_id'      => (string) $m['account_id'],
            $kolom['id']      => (int) $target['id'],
            $kolom['nama']    => (string) $target['nama'],
            $kolom['slug']    => (string) $target['slug'],
            'member_id'       => (int) $m['id'],
            'member_fullname' => trim((string) $m['fullname']),
            'member_email'    => strtolower(trim((string) $m['email'])),
            'dibuat_oleh'     => (string) $aktor['email'],
        ];
        if (isset($kolom['parent'])) $baris[$kolom['parent']] = (int) $target['parent_id'];
        if (isset($kolom['level'])) $baris[$kolom['level']] = (string) $target['level'];
        self::db()->insert($tabel, $baris);
        $id = (int) self::db()->insertId();
        self::catat('tag', $jenis, $m, (int) $target['id'], (string) $target['slug'], $aktor);
        return ['kode' => 200, 'ok' => true, 'pesan' => "{$m['fullname']} ditugaskan di {$target['nama']}",
                'tag' => ['id' => $id, 'jenis' => $jenis, 'slug' => $target['slug'], 'nama' => $target['nama']]];
    }

    /** Lepas satu baris penugasan (id baris tagging). */
    public static function lepas (string $jenis, int $tagId, array $aktor): array {
        if ($aktor['role'] !== 'webmaster') return ['kode' => 403, 'ok' => false, 'pesan' => 'hanya webmaster yang boleh melepas penugasan'];
        $tabel = self::tabel($jenis);
        $t = self::db()->queryFirstRow("SELECT * FROM {$tabel} WHERE id=%i", $tagId);
        if (!$t) return ['kode' => 404, 'ok' => false, 'pesan' => 'penugasan tidak ditemukan'];
        self::db()->delete($tabel, 'id=%i', $tagId);
        $m = ['id' => $t['member_id'], 'email' => $t['member_email']];
        self::catat('lepas', $jenis, $m, (int) $t["{$jenis}_id"], (string) $t["{$jenis}_slug"], $aktor);
        return ['kode' => 200, 'ok' => true, 'pesan' => "{$t['member_fullname']} dilepas dari {$t["{$jenis}_nama"]}"];
    }

    /** Ubah role akun (guest / member / admin) — bagian provisioning di menu Penugasan. */
    public static function ubahRole (string $email, string $roleBaru, array $aktor): array {
        $roleBaru = strtolower(trim($roleBaru));
        $m = self::memberByEmail($email);
        if (!$m) return ['kode' => 404, 'ok' => false, 'pesan' => 'akun belum pernah login ke portal — minta ia login sekali lewat beo'];
        if ($m['role'] === $roleBaru) return ['kode' => 200, 'ok' => true, 'sudah' => true, 'pesan' => "role {$m['email']} sudah {$roleBaru}"];
        $tolak = self::alasanTolakRole((string) $aktor['role'], (string) $m['role'], $roleBaru, self::tagMember((int) $m['id']));
        if ($tolak !== null) return ['kode' => $aktor['role'] === 'webmaster' ? 422 : 403, 'ok' => false, 'pesan' => $tolak];
        self::db()->update('member', ['role' => $roleBaru], 'id=%i', (int) $m['id']);
        self::catat('role', 'role', $m, 0, $roleBaru, $aktor, "dari {$m['role']}");
        return ['kode' => 200, 'ok' => true, 'pesan' => "role {$m['email']}: {$m['role']} → {$roleBaru}"];
    }

    private static function tabel (string $jenis): string {
        return match ($jenis) {
            'instansi' => self::T_INSTANSI,
            'wilayah'  => self::T_WILAYAH,
            'data'     => self::T_DATA,
            default    => throw new \InvalidArgumentException("jenis penugasan tidak dikenal: {$jenis}"),
        };
    }

    /** Riwayat append-only; gagal menulis log tidak membatalkan aksi. */
    private static function catat (string $aksi, string $jenis, array $m, int $targetId, string $targetSlug, array $aktor, string $catatan = ''): void {
        try {
            self::db()->insert(self::T_LOG, [
                'aksi' => $aksi, 'jenis' => $jenis, 'member_id' => (int) ($m['id'] ?? 0),
                'member_email' => strtolower(trim((string) ($m['email'] ?? ''))), 'target_id' => $targetId,
                'target_slug' => $targetSlug, 'oleh_account_id' => (string) ($aktor['account_id'] ?? ''),
                'oleh_email' => (string) ($aktor['email'] ?? ''), 'catatan' => $catatan,
            ]);
        } catch (\Throwable $e) {
            error_log('sdi penugasan: gagal menulis tagging_log (' . $e->getMessage() . ')');
        }
    }

    /** Akun yang ditugaskan pada satu simpul. */
    public static function tagsSlug (string $jenis, string $slug): array {
        $tabel = self::tabel($jenis);
        return array_map(fn ($r) => [
            'id' => (int) $r['id'], 'member_id' => (int) $r['member_id'], 'nama' => (string) $r['member_fullname'],
            'email' => (string) $r['member_email'], 'dibuat_oleh' => (string) $r['dibuat_oleh'], 'sejak' => (string) $r['created_at'],
        ], (array) self::db()->query(
            "SELECT id, member_id, member_fullname, member_email, dibuat_oleh, created_at FROM {$tabel} WHERE {$jenis}_slug=%s ORDER BY member_fullname",
            self::normSlug($slug)
        ));
    }

    /** Riwayat terbaru (halaman Penugasan & audit). */
    public static function riwayat (int $batas = 100): array {
        return (array) self::db()->query('SELECT * FROM ' . self::T_LOG . ' ORDER BY id DESC LIMIT %i', max(1, min($batas, 500)));
    }

    // ---------- HTTP: dipakai controller opdmember / wilayahmember / datamember / penugasan ----------

    /** Menu halaman Penugasan — sama dengan halaman sekretariat SDI lain. */
    public static function navHalaman (): void {
        global $self;
        $self->gov2nav->setDefaultNav('menu_all.xml');
    }

    /** Aktor cmd tulis = sesi login; CSRF wajib (header X-Gov2-Csrf dipasang cubeHead). */
    public static function aktorSesi (): array {
        global $self;
        \Gov2lib\csrf::guard();
        $val = (array) ($self->ses->val ?? []);
        return [
            'role'       => (string) ($val['userRole'] ?? ''),
            'email'      => strtolower(trim((string) ($val['email'] ?? ''))),
            'account_id' => (string) ($val['account_id'] ?? ''),
        ];
    }

    /** Payload POST: $_POST hasil dispatch framework, atau body JSON mentah. */
    public static function payload (mixed $vars): array {
        if (is_array($vars) && $vars) return $vars;
        $p = json_decode((string) file_get_contents('php://input'), true);
        return is_array($p) ? $p : [];
    }

    /** member_id dari payload: member_id langsung, atau email (dipakai MCP/impor). */
    public static function memberIdDari (array $p): int {
        if (!empty($p['member_id'])) return (int) $p['member_id'];
        $m = self::memberByEmail((string) ($p['email'] ?? ''));
        return $m ? (int) $m['id'] : 0;
    }

    public static function kirimJson (int $kode, array $data): void {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($kode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // ---------- K4 (opsional): topbar instansi/wilayah dikunci ke penugasan ----------

    /**
     * Kait penugasan topbar framework (\Gov2lib\context::penugasan, phpVB ≥ v5.1.20, #11249):
     * satu penugasan → panel Instansi/Wilayah dikunci padanya; banyak → daftar hanya yang
     * ditugaskan. Dipasang lewat atribut domain sumberPenugasan="App\sdi\model\penugasan::slugTopbar"
     * + penugasan="tegakkan". null (tanpa batas) bila tegakkan mati, belum login, atau akses semua.
     *
     * @return string[]|null
     */
    public static function slugTopbar (): ?array {
        global $self;
        if (!self::tegakkan() || empty($self->ses->val['account_id'])) return null;
        return self::slugAkses(self::aksesSesi());
    }
}
