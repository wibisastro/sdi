<?php namespace App\sdi\lib;

use App\sdi\model\index as ModelIndex;

/**
 * Penjaga akses objek daftar data: siapa boleh MELIHAT nilai dan siapa boleh MENULIS nilai satu
 * daftar data (opsional di satu wilayah). Dipakai controller/model yang menerima id dari klien.
 *
 * Profil akses sesi (akses()) dibaca dari tabel penugasan setiap request, bukan dari konteks
 * instansi yang dipilih di topbar (opd_id sesi bisa diganti pengguna lewat panel Instansi).
 *
 * Aturan (sejalan dengan model\penugasan::hitungAkses dan xml/userroles.xml):
 *  - Lihat: Terbuka = semua orang. Terbatas = akun ber-role member ke atas. Tertutup/lainnya =
 *    lintas instansi (webmaster, admin tanpa penugasan instansi = Walidata Daerah, instansi pembina
 *    BPS/Bappeda), instansi pemilik data, atau akun yang ditugaskan pada data itu.
 *  - Tulis: webmaster dan Walidata Daerah = semua; operator kecamatan = data tingkat kecamatan
 *    (bersama atau milik instansinya) di kecamatannya; instansi pembina = lintas instansi (perilaku
 *    lama); selain itu instansi pemilik, penugasan data, atau penugasan wilayah (data selain tingkat
 *    kabupaten di wilayah penugasan). Akun tanpa penugasan apa pun (Pengguna Data) tidak menulis.
 *
 * Fungsi putuskan*() murni (tanpa DB) supaya aturannya dikunci tes (tests/penjaga_data_test.php).
 * Pasangan fasilitas kerangka yang direncanakan (penjaga objek Gov2lib).
 */
final class PenjagaData
{
    /** Portal instansi pembina (Pembina Data Statistik / Spasial). */
    public const PEMBINA = ['bps', 'bappeda'];

    private static ?array $akses = null;
    /** @var array<int, ?array> */
    private static array $dd = [];
    /** @var array<int, bool> */
    private static array $bersama = [];

    // ---------------------------------------------------------------------------------------------
    // Profil akses sesi
    // ---------------------------------------------------------------------------------------------

    /**
     * @return array{akun:string, role:string, instansi:?array{id:int, portal:string, wilayah_id:int},
     *               data:list<int>, wilayah:?array{id:int, level:string}}
     */
    public static function akses(): array
    {
        global $self;
        if (self::$akses !== null) {
            return self::$akses;
        }
        $val = (array) ($self->ses->val ?? []);
        $akun = (string) ($val['account_id'] ?? '');
        $role = '';
        $instansi = null;
        $data = [];
        $wilayah = null;
        if ($akun !== '') {
            $role = ModelIndex::syncRole() ?: (string) ($val['userRole'] ?? '');
            try {
                $r = \DB::queryFirstRow(
                    "SELECT t.opd_id, i.portal, i.wilayah_id FROM tagging_opdmember t
                       JOIN instansi i ON i.id = t.opd_id WHERE t.account_id = %s ORDER BY t.id LIMIT 1", $akun);
                if ($r) {
                    $instansi = ['id' => (int) $r['opd_id'], 'portal' => (string) $r['portal'], 'wilayah_id' => (int) ($r['wilayah_id'] ?? 0)];
                }
                $data = array_map('intval', (array) \DB::queryFirstColumn(
                    "SELECT data_id FROM tagging_datamember WHERE account_id = %s AND data_id > 0", $akun));
                $w = \DB::queryFirstRow(
                    "SELECT wilayah_id, wilayah_level FROM tagging_wilayahmember WHERE account_id = %s ORDER BY id LIMIT 1", $akun);
                if ($w && (int) $w['wilayah_id'] > 0) {
                    $wilayah = ['id' => (int) $w['wilayah_id'], 'level' => (string) $w['wilayah_level']];
                }
            } catch (\MeekroDBException $e) {
                // gagal baca penugasan = tanpa penugasan (fail-closed untuk member)
                error_log('sdi PenjagaData::akses: ' . $e->getMessage());
            }
        }
        return self::$akses = ['akun' => $akun, 'role' => $role, 'instansi' => $instansi, 'data' => $data, 'wilayah' => $wilayah];
    }

    /** Untuk tes dan pemanggil yang sudah mengubah penugasan di request yang sama. */
    public static function lupakan(): void
    {
        self::$akses = null;
        self::$dd = [];
        self::$bersama = [];
    }

    // ---------------------------------------------------------------------------------------------
    // Keputusan murni
    // ---------------------------------------------------------------------------------------------

    /** Webmaster atau Walidata Daerah (admin tanpa penugasan instansi). */
    public static function semua(array $akses): bool
    {
        return $akses['role'] === 'webmaster' || ($akses['role'] === 'admin' && empty($akses['instansi']));
    }

    public static function pembina(array $akses): bool
    {
        return !empty($akses['instansi']) && in_array($akses['instansi']['portal'], self::PEMBINA, true);
    }

    /** @param array{id:int|string, opd_id:int|string, sifat?:?string} $dd */
    public static function putuskanLihat(array $akses, array $dd): bool
    {
        $sifat = (string) ($dd['sifat'] ?? '');
        if ($sifat === 'Terbuka') {
            return true;
        }
        if ($akses['akun'] === '' || !in_array($akses['role'], ['member', 'admin', 'webmaster'], true)) {
            return false;
        }
        if ($sifat === 'Terbatas' || self::semua($akses) || self::pembina($akses)) {
            return true;
        }
        if (!empty($akses['instansi']) && (int) $dd['opd_id'] === $akses['instansi']['id']) {
            return true;
        }
        return in_array((int) $dd['id'], $akses['data'], true);
    }

    /**
     * @param array{id:int|string, opd_id:int|string, tingkat_produsen?:?string} $dd
     * @param ?array{id:int|string, parent_id?:int|string, level_label:string} $wilayah tujuan tulis (null = tidak spesifik)
     * @param bool $bersama data milik instansi non-kecamatan (dipakai bersama oleh semua kecamatan)
     */
    public static function putuskanTulis(array $akses, array $dd, ?array $wilayah, bool $bersama = false): bool
    {
        if ($akses['akun'] === '' || !in_array($akses['role'], ['member', 'admin', 'webmaster'], true)) {
            return false;
        }
        if (self::semua($akses)) {
            return true;
        }
        $tingkat = (string) ($dd['tingkat_produsen'] ?? 'kabupaten') ?: 'kabupaten';
        $inst = $akses['instansi'];
        if ($inst && $inst['wilayah_id'] > 0) {
            // operator kecamatan: hanya di kecamatannya, hanya data tingkat kecamatan (bersama / khas instansinya)
            return $wilayah !== null
                && ModelIndex::dalamKecamatan($wilayah, $inst['wilayah_id'])
                && $tingkat === 'kecamatan'
                && ((int) $dd['opd_id'] === $inst['id'] || $bersama);
        }
        if (self::pembina($akses)) {
            return true;
        }
        if ($inst && (int) $dd['opd_id'] === $inst['id']) {
            return true;
        }
        if (in_array((int) $dd['id'], $akses['data'], true)) {
            return true;
        }
        $tw = $akses['wilayah'];
        if ($tw && $wilayah !== null && $tingkat !== 'kabupaten') {
            return match ($tw['level']) {
                'kecamatan' => ModelIndex::dalamKecamatan($wilayah, $tw['id']),
                'kelurahan' => (int) $wilayah['id'] === $tw['id'],
                default => false,
            };
        }
        return false;
    }

    // ---------------------------------------------------------------------------------------------
    // Pemeriksaan dengan DB
    // ---------------------------------------------------------------------------------------------

    /** Baris daftar data (id, opd_id, tingkat_produsen, type, formula, pertumbuhan_id, sifat); null = tidak ada. */
    public static function daftarData(mixed $id): ?array
    {
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }
        if (!array_key_exists($id, self::$dd)) {
            $r = \DB::queryFirstRow(
                "SELECT d.id, d.opd_id, d.tingkat_produsen, d.type, d.formula, d.pertumbuhan_id, d.jenis, s.sifat
                   FROM daftar_data d LEFT JOIN sifat_data s ON s.id = d.sifat_data_id WHERE d.id = %i", $id);
            self::$dd[$id] = $r ?: null;
        }
        return self::$dd[$id];
    }

    public static function bolehLihat(mixed $id): bool
    {
        $dd = self::daftarData($id);
        return $dd !== null && self::putuskanLihat(self::akses(), $dd);
    }

    /** @param ?array $wilayah baris wilayah (id, parent_id, level_label) tujuan tulis */
    public static function bolehTulis(mixed $id, ?array $wilayah = null): bool
    {
        $dd = self::daftarData($id);
        if ($dd === null) {
            return false;
        }
        $akses = self::akses();
        $bersama = false;
        if (!empty($akses['instansi']) && $akses['instansi']['wilayah_id'] > 0) {
            $opd = (int) $dd['opd_id'];
            if (!array_key_exists($opd, self::$bersama)) {
                self::$bersama[$opd] = !\DB::queryFirstField(
                    "SELECT COUNT(*) FROM instansi WHERE id = %i AND wilayah_id IS NOT NULL", $opd);
            }
            $bersama = self::$bersama[$opd];
        }
        return self::putuskanTulis($akses, $dd, $wilayah, $bersama);
    }

    /**
     * Predikat SQL "boleh melihat nilai" untuk daftar daftar data (diawali ' AND ').
     * $d = alias tabel daftar_data, $s = alias tabel sifat_data (wajib di-JOIN pemanggil).
     */
    public static function predikatLihat(string $d, string $s): string
    {
        $akses = self::akses();
        if ($akses['akun'] === '' || !in_array($akses['role'], ['member', 'admin', 'webmaster'], true)) {
            return " AND {$s}.sifat = 'Terbuka'";
        }
        if (self::semua($akses) || self::pembina($akses)) {
            return '';
        }
        $milik = [];
        if (!empty($akses['instansi'])) {
            $milik[] = "{$d}.opd_id = " . (int) $akses['instansi']['id'];
        }
        if ($akses['data']) {
            $milik[] = "{$d}.id IN (" . implode(',', array_map('intval', $akses['data'])) . ')';
        }
        $milik = $milik ? ' OR ' . implode(' OR ', $milik) : '';
        return " AND ({$s}.sifat IN ('Terbuka', 'Terbatas'){$milik})";
    }

    /**
     * Tolak permintaan: isi $doc->error (status 403) dan kembalikan respons snackbar, supaya
     * pemanggil cukup `return PenjagaData::tolak('…');`.
     */
    public static function tolak(string $pesan = 'Akun ini tidak berwenang atas data tersebut'): array
    {
        global $doc;
        if (!headers_sent()) {
            header('HTTP/1.1 403 Forbidden');
        }
        if (isset($doc) && method_exists($doc, 'response')) {
            $doc->error('AccessDenied', $pesan);
            return $doc->response('danger', 'infoSnackbar');
        }
        return ['class' => 'danger', 'callback' => 'infoSnackbar', 'notification' => $pesan];
    }
}
