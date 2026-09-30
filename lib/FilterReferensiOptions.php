<?php

namespace App\sdi\lib;

/**
 * Opsi dropdown filter panel (pola M9) yang dibutuhkan banyak MVC sdi: daftar referensi & kategori urusan.
 * Dipakai di controller (cmd filterReferensi / filterUrusan) DAN di model (filterReferensiData / filterUrusanData).
 *
 * Sengaja endpoint per-controller, bukan /sdi/ref_referensi/bulk: ref_referensi menuntut role admin,
 * padahal filter dipakai juga di halaman publik/member (terbuka, terbatas, dcat, ...).
 */
trait FilterReferensiOptions
{
    /** GET {mvc}/filterReferensi -> [{id, nama}] */
    public function filterReferensi(): mixed
    {
        global $self, $doc;
        return $doc->responseGet($self->filterReferensiData());
    }

    /** GET {mvc}/filterUrusan -> [{id, nama}] (level kategori) */
    public function filterUrusan(): mixed
    {
        global $self, $doc;
        return $doc->responseGet($self->filterUrusanData());
    }

    public function filterReferensiData(): array
    {
        try {
            return \DB::query("SELECT id, nama FROM {$this->tbl->ref_referensi} ORDER BY nama") ?: [];
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
            return [];
        }
    }

    public function filterUrusanData(): array
    {
        try {
            return \DB::query("SELECT id, nama FROM {$this->tbl->ref_urusan} WHERE level_label = 'kategori' ORDER BY kode, id") ?: [];
        } catch (\MeekroDBException $e) {
            $this->exceptionHandler($e->getMessage());
            return [];
        }
    }
}
