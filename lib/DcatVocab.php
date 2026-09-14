<?php

namespace App\sdi\lib;

/**
 * Kosakata tetap DCAT-US 1.1 (data.json) yang dipakai model `dcat` (katalog) dan modul Metadata.
 * Acuan: https://resources.data.gov/resources/dcat-us/ — accessLevel, license (URL), accrualPeriodicity
 * (ISO 8601 repeating duration). Pembanding contoh: referensi/kedirikota.json di repo sdi.
 * Opsi `lisensi` di json/metadata.json dan webgrid-meta-data-*.vue harus sinkron dengan LISENSI di sini.
 */
final class DcatVocab
{
    /** kode lisensi (nilai kolom daftar_data.lisensi) => [label, URL] */
    public const LISENSI = [
        'CC-BY-4.0'    => ['Creative Commons Attribution 4.0 (CC BY 4.0)', 'https://creativecommons.org/licenses/by/4.0/'],
        'CC-BY-SA-4.0' => ['Creative Commons Attribution-ShareAlike 4.0 (CC BY-SA 4.0)', 'https://creativecommons.org/licenses/by-sa/4.0/'],
        'CC0-1.0'      => ['Creative Commons Zero 1.0 (CC0, domain publik)', 'https://creativecommons.org/publicdomain/zero/1.0/'],
        'ODbL-1.0'     => ['Open Data Commons Open Database License 1.0 (ODbL)', 'https://opendatacommons.org/licenses/odbl/1-0/'],
    ];

    /** daftar_data.periode => dcat accrualPeriodicity */
    public const PERIODISITAS = [
        'harian'       => 'R/P1D',
        'mingguan'     => 'R/P1W',
        'bulanan'      => 'R/P1M',
        'triwulanan'   => 'R/P3M',
        'caturwulanan' => 'R/P4M',
        'semesteran'   => 'R/P6M',
        'tahunan'      => 'R/P1Y',
        '3 tahunan'    => 'R/P3Y',
        '5 tahunan'    => 'R/P5Y',
        '10 tahunan'   => 'R/P10Y',
    ];

    /** sifat_data.sifat => dcat accessLevel */
    public const AKSES = [
        'Terbuka'  => 'public',
        'Terbatas' => 'restricted public',
        'Tertutup' => 'non-public',
    ];

    public static function kodeLisensi(): array
    {
        return array_keys(self::LISENSI);
    }

    public static function lisensiUrl(?string $kode): ?string
    {
        $kode = trim((string) $kode);
        return self::LISENSI[$kode][1] ?? ($kode !== '' && preg_match('~^https?://~i', $kode) ? $kode : null);
    }

    public static function lisensiLabel(?string $kode): ?string
    {
        $kode = trim((string) $kode);
        return self::LISENSI[$kode][0] ?? ($kode !== '' ? $kode : null);
    }

    public static function periodisitas(?string $periode): ?string
    {
        return self::PERIODISITAS[strtolower(trim((string) $periode))] ?? null;
    }

    public static function akses(?string $sifat): string
    {
        return self::AKSES[trim((string) $sifat)] ?? 'public';
    }
}
