<?php

namespace App\sdi\lib;

/**
 * Statistik akses per daftar data (#11171, permintaan SDI Sumenep #11167): jumlah DILIHAT dan DIUNDUH.
 *
 * Tabel statistik_akses (DDL #11173) = agregat harian (daftar_data_id, tanggal WIB, jenis lihat|unduh, format) → jumlah,
 * dinaikkan dengan INSERT … ON DUPLICATE KEY UPDATE. Tanpa IP, sesi, atau akun.
 *  - lihat: halaman landing /sdi/dcat/index/{id}, buka baris di DCAT (dcat::detail) dan Terbuka (terbuka::detail)
 *  - unduh: /sdi/dcat/{csv|xlsx|data}/{id} (format = csv|xlsx|json)
 * Tidak dihitung: selain GET, User-Agent kosong/bot/klien skrip, dan kunjungan ulang data yang sama pada hari yang sama
 * (cookie sdi_akses, maks 300 kunci per hari). Pencatatan TIDAK PERNAH menggagalkan halaman: tabel belum ada / DB galat
 * → diam (satu baris error_log per permintaan). Matikan seluruhnya dengan env SDI_STATISTIK_AKSES=0.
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
    public static function tabel(?object $tbl): ?string
    {
        if (!$tbl || !isset($tbl->statistik_akses)) { return null; }
        $t = trim((string) $tbl->statistik_akses);
        return preg_match('/^[A-Za-z0-9_.`]+$/', $t) ? $t : null;
    }

    /** Catat satu akses. $tbl = $self->tbl model pemanggil. */
    public static function catat(?object $tbl, int $id, string $jenis, string $format = ''): void
    {
        if ($id <= 0 || !in_array($jenis, ['lihat', 'unduh'], true) || !in_array($format, self::FORMAT, true)) { return; }
        if (getenv('SDI_STATISTIK_AKSES') === '0') { return; }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { return; }
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua === '' || preg_match(self::BOT, $ua)) { return; }
        $tabel = self::tabel($tbl);
        if ($tabel === null) { return; }

        // satu hitungan per pengunjung per data per jenis/format per hari
        $hari = str_replace('-', '', self::hari());
        $kunci = $jenis[0] . $id . ($format !== '' ? $format[0] : '');
        [$h, $isi] = array_pad(explode(':', (string) ($_COOKIE[self::COOKIE] ?? ''), 2), 2, '');
        $daftar = ($h === $hari && $isi !== '') ? explode(',', $isi) : [];
        if (in_array($kunci, $daftar, true)) { return; }
        $daftar[] = $kunci;
        if (!headers_sent()) {
            setcookie(self::COOKIE, $hari . ':' . implode(',', array_slice($daftar, -self::MAKS_KUNCI)), [
                'expires' => (new \DateTimeImmutable('tomorrow', new \DateTimeZone('Asia/Jakarta')))->getTimestamp(),
                'path' => '/sdi', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
        }
        try {
            \DB::query("INSERT INTO {$tabel} (daftar_data_id, tanggal, jenis, format, jumlah) VALUES (%i, %s, %s, %s, 1)
                ON DUPLICATE KEY UPDATE jumlah = jumlah + 1", $id, self::hari(), $jenis, $format);
        } catch (\Throwable $e) {
            error_log(json_encode(['ev' => 'sdi.statistik_akses.gagal', 'id' => $id, 'jenis' => $jenis, 'sebab' => substr($e->getMessage(), 0, 160)]));
        }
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
