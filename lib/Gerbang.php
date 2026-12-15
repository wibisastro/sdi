<?php namespace App\sdi\lib;

/**
 * Gerbang per cmd yang berhenti (fail-closed).
 *
 * authenticate() kerangka hanya mencatat kegagalan ke $doc->error lalu kembali; dispatcher
 * memeriksanya sekali, sesudah konstruktor. Gerbang yang dipanggil DI DALAM method cmd karena itu
 * wajib diikuti pemeriksaan $doc->error sebelum menyentuh model:
 *
 *     if (!Gerbang::lolos('admin')) { return $doc->responseAuth(); }
 *
 * Gerbang dasar tiap controller tetap di __construct() (menutup semua cmd); helper ini untuk cmd
 * yang butuh peran lebih tinggi dari gerbang konstruktor.
 */
final class Gerbang
{
    public static function lolos(string $peran): bool
    {
        global $self, $doc;
        if (!empty($doc->error)) {
            return false;
        }
        $self->ses->authenticate($peran);
        return empty($doc->error);
    }
}
