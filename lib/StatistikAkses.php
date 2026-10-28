<?php

namespace App\sdi\lib;

/**
 * Statistik akses per daftar data (#11171, permintaan SDI Sumenep #11167): jumlah DILIHAT dan DIUNDUH.
 *
 * Tabel statistik_akses (DDL #11173) = agregat harian (daftar_data_id, tanggal WIB, jenis lihat|unduh, format) → jumlah,
 * dinaikkan dengan INSERT … ON DUPLICATE KEY UPDATE. Tanpa IP, sesi, atau akun.
 *  - lihat: halaman landing /sdi/dcat/index/{id}, buka baris di DCAT (dcat::detail) dan Terbuka (terbuka::detail)
 *  - unduh: /sdi/dcat/{csv|xlsx|data}/{id} (format = csv|xlsx|json) — juga tombol Unduh halaman publik (#11221)
 *  - lihat dari halaman publik: GET /publik/catat/{id} saat detail dataset dibuka (#11221)
 * Halaman publik (#11221) juga mencatat ke tabel statistik_portal (DDL sql/statistik_portal.sql) lewat catatPortal():
 * jenis kunjungan (kunci = halaman) dan unduh (kunci = nama berkas publikasi CSV).
 * Tidak dihitung: selain GET, User-Agent kosong/bot/klien skrip, dan kunjungan ulang data/halaman yang sama pada hari yang
 * sama (cookie sdi_akses path "/", dipakai bersama /sdi dan /publik, maks 300 kunci per hari). Pencatatan TIDAK PERNAH
 * menggagalkan halaman: tabel belum ada / DB galat → diam (satu baris error_log per permintaan). Matikan seluruhnya dengan
 * env SDI_STATISTIK_AKSES=0.
 */
final class StatistikAkses
{
    const COOKIE = 'sdi_akses';
    const MAKS_KUNCI = 300;
    const BOT = '~bot|crawl|spider|slurp|curl|wget|python|httpclient|okhttp|java/|go-http|headless|lighthouse|preview|monitor|uptime|facebookexternalhit|scrapy|axios/|node-fetch|libwww|feedfetcher~i';
    const FORMAT = ['', 'csv', 'xlsx', 'json'];

    private static function hari(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    }

    /** Nama tabel dari $self->tbl (dbTables.xml); null bila tidak terdaftar. */
    public static function tabel(?object $tbl, string $nama = 'statistik_akses'): ?string
    {
        if (!$tbl || !isset($tbl->{$nama})) { return null; }
        $t = trim((string) $tbl->{$nama});
        return preg_match('/^[A-Za-z0-9_.`]+$/', $t) ? $t : null;
    }

    /** Catat satu akses. $tbl = $self->tbl model pemanggil. */
    public static function catat(?object $tbl, int $id, string $jenis, string $format = ''): void
    {
        if ($id <= 0 || !in_array($jenis, ['lihat', 'unduh'], true) || !in_array($format, self::FORMAT, true)) { return; }
        $tabel = self::tabel($tbl);
        if ($tabel === null || !self::layakDicatat($jenis[0] . $id . ($format !== '' ? $format[0] : ''))) { return; }
        try {
            \DB::query("INSERT INTO {$tabel} (daftar_data_id, tanggal, jenis, format, jumlah) VALUES (%i, %s, %s, %s, 1)
                ON DUPLICATE KEY UPDATE jumlah = jumlah + 1", $id, self::hari(), $jenis, $format);
        } catch (\Throwable $e) {
            error_log(json_encode(['ev' => 'sdi.statistik_akses.gagal', 'id' => $id, 'jenis' => $jenis, 'sebab' => substr($e->getMessage(), 0, 160)]));
        }
    }

    /**
     * Catat satu kunjungan halaman publik (kunci = beranda|dataset|…) atau unduhan berkas publikasi (kunci = nama berkas).
     * Tabel statistik_portal opsional: belum terdaftar di dbTables.xml / belum dibuat → diam.
     */
    public static function catatPortal(?object $tbl, string $jenis, string $kunci): void
    {
        if (!in_array($jenis, ['kunjungan', 'unduh'], true) || !preg_match('/^[a-z0-9.-]{1,64}$/', $kunci)) { return; }
        $tabel = self::tabel($tbl, 'statistik_portal');
        if ($tabel === null || !self::layakDicatat(($jenis === 'kunjungan' ? 'k' : 'u') . $kunci)) { return; }
        try {
            \DB::query("INSERT INTO {$tabel} (jenis, kunci, tanggal, jumlah) VALUES (%s, %s, %s, 1)
                ON DUPLICATE KEY UPDATE jumlah = jumlah + 1", $jenis, $kunci, self::hari());
        } catch (\Throwable $e) {
            error_log(json_encode(['ev' => 'sdi.statistik_portal.gagal', 'jenis' => $jenis, 'kunci' => $kunci, 'sebab' => substr($e->getMessage(), 0, 160)]));
        }
    }

    /**
     * Total sepanjang waktu untuk halaman publik: {akses: {id: [dilihat, diunduh]}, portal: {kunjungan: {kunci: n}, unduh: {kunci: n}}}.
     * null bila statistik_akses belum ada / galat; portal kosong bila statistik_portal belum ada.
     */
    public static function total(?object $tbl): ?array
    {
        $tabel = self::tabel($tbl);
        if ($tabel === null) { return null; }
        $out = ['akses' => [], 'portal' => ['kunjungan' => [], 'unduh' => []]];
        try {
            foreach (\DB::query("SELECT daftar_data_id AS id, SUM(CASE WHEN jenis = 'lihat' THEN jumlah ELSE 0 END) AS dilihat,
                    SUM(CASE WHEN jenis = 'unduh' THEN jumlah ELSE 0 END) AS diunduh FROM {$tabel} GROUP BY daftar_data_id") as $r) {
                $out['akses'][(int) $r['id']] = [(int) $r['dilihat'], (int) $r['diunduh']];
            }
        } catch (\Throwable $e) {
            return null;
        }
        $portal = self::tabel($tbl, 'statistik_portal');
        if ($portal !== null) {
            try {
                foreach (\DB::query("SELECT jenis, kunci, SUM(jumlah) AS n FROM {$portal} GROUP BY jenis, kunci") as $r) {
                    $out['portal'][$r['jenis']][$r['kunci']] = (int) $r['n'];
                }
            } catch (\Throwable $e) {
                // tabel belum dibuat → tanpa statistik portal
            }
        }
        return $out;
    }

    /** Penyaring bersama: GET, bukan bot, dan kunci belum tercatat hari ini untuk pengunjung ini (cookie). */
    private static function layakDicatat(string $kunci): bool
    {
        if (getenv('SDI_STATISTIK_AKSES') === '0') { return false; }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { return false; }
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua === '' || preg_match(self::BOT, $ua)) { return false; }

        // satu hitungan per pengunjung per kunci per hari
        $hari = str_replace('-', '', self::hari());
        [$h, $isi] = array_pad(explode(':', (string) ($_COOKIE[self::COOKIE] ?? ''), 2), 2, '');
        $daftar = ($h === $hari && $isi !== '') ? explode(',', $isi) : [];
        if (in_array($kunci, $daftar, true)) { return false; }
        $daftar[] = $kunci;
        $_COOKIE[self::COOKIE] = $hari . ':' . implode(',', array_slice($daftar, -self::MAKS_KUNCI));   // pemanggilan berikutnya di permintaan yang sama
        if (!headers_sent()) {
            setcookie(self::COOKIE, $_COOKIE[self::COOKIE], [
                'expires' => (new \DateTimeImmutable('tomorrow', new \DateTimeZone('Asia/Jakarta')))->getTimestamp(),
                'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
        }
        return true;
    }

    /** Ringkasan satu data: {dilihat, diunduh, sejak (Y-m-d)} — null bila tabel belum ada / galat. */
    public static function ringkas(?object $tbl, int $id): ?array
    {
        $tabel = self::tabel($tbl);
        if ($tabel === null || $id <= 0) { return null; }
        try {
            $r = \DB::queryFirstRow("SELECT COALESCE(SUM(CASE WHEN jenis = 'lihat' THEN jumlah END), 0) AS dilihat,
                    COALESCE(SUM(CASE WHEN jenis = 'unduh' THEN jumlah END), 0) AS diunduh, MIN(tanggal) AS sejak
                FROM {$tabel} WHERE daftar_data_id = %i", $id);
        } catch (\Throwable $e) {
            return null;
        }
        return ['dilihat' => (int) ($r['dilihat'] ?? 0), 'diunduh' => (int) ($r['diunduh'] ?? 0), 'sejak' => $r['sejak'] ?? null];
    }
}
