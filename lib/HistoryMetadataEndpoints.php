<?php

namespace App\sdi\lib;

/**
 * Endpoint POST (cmd) history metadata untuk controller metadata & daftardata — meniru produsendata::getHistory.
 * Model ($self) harus memakai HistoryMetadataTrait. Dipanggil vue/history-metadata.vue.
 */
trait HistoryMetadataEndpoints
{
    /** POST {cmd:'getHistory', data:{id}} -> daftar riwayat (terbaru dulu). */
    function getHistory()
    {
        global $self;

        $data = $_POST['data'] ?? [];
        return $self->getHistoryMetadata((int) ($data['id'] ?? 0));
    }

    /** POST {cmd:'pulihkanHistory', data:{history_id, versi:'sesudah'|'sebelum'}} -> response notifikasi. */
    function pulihkanHistory()
    {
        global $self, $doc;

        // memulihkan = menulis metadata: peran sama dengan halaman Daftar Data / Metadata (admin)
        if (!Gerbang::lolos('admin')) {
            return $doc->responseAuth();
        }

        $data = $_POST['data'] ?? [];
        return $self->pulihkanHistoryMetadata((int) ($data['history_id'] ?? 0), (string) ($data['versi'] ?? 'sesudah'));
    }
}
