<?php

namespace App\sdi\lib;

/**
 * Trait model (crudHandler) untuk statistik akses per daftar data (#11171): $this->tbl hanya terjangkau dari dalam model,
 * jadi controller memanggil $self->catatAkses() / $self->ringkasAkses(). Logika ada di StatistikAkses.
 */
trait StatistikAksesModel
{
    public function catatAkses(int $id, string $jenis, string $format = ''): void
    {
        StatistikAkses::catat($this->tbl, $id, $jenis, $format);
    }

    /** {dilihat, diunduh, sejak} atau null bila tabel statistik_akses belum ada. */
    public function ringkasAkses(int $id): ?array
    {
        return StatistikAkses::ringkas($this->tbl, $id);
    }
}
