<?php

namespace App\sdi\lib;

/**
 * Pembaca rahasia konfigurasi yang dilarang masuk repo (syarat hosting publik GitHub untuk HKI).
 *
 * Urutan: env (SDI_*) → berkas gitignored di xml/ — pola yang sama dengan agen.php::secret()
 * (SDI_AGEN_SECRET / xml/agen.secret). Berkas hanya berisi nilainya, tanpa komentar.
 *
 * Di server (sandi/staging): set env Apache/PHP-FPM, atau tulis berkasnya, contoh
 *   echo 'NilaiKunci' > /path/apps/sdi/xml/dssd.secret && chmod 600 berkas itu.
 */
class Rahasia
{
    public static function baca(string $env, string $berkas): string
    {
        $nilai = trim((string) getenv($env));
        if ($nilai !== '') { return $nilai; }

        $jalur = dirname(__DIR__) . '/xml/' . $berkas;
        if (is_readable($jalur)) { return trim((string) file_get_contents($jalur)); }

        return '';
    }
}
