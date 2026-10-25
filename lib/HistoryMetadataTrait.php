<?php

namespace App\sdi\lib;

use DB;

/**
 * Log perubahan metadata daftar_data + pemulihan ke versi tertentu (tabel history_metadata).
 *
 * Meniru pola history nilai di model produsendata (generateHistoryDataset/getHistory atas history_dataset),
 * dipakai bersama oleh model `metadata` dan `daftardata` (keduanya beroperasi atas tabel daftar_data).
 * Endpoint controller ada di HistoryMetadataEndpoints; UI di vue/history-metadata.vue.
 */
trait HistoryMetadataTrait
{
    /** Kolom daftar_data yang dilacak & dipulihkan (di luar id dan kolom audit created_by/at, modify_by/at). */
    protected array $historyMetadataFields = [
        'opd_id', 'sifat_data_id', 'satuan_id', 'referensi_id', 'pertumbuhan_id', 'urusan_id', 'data_formula_id',
        'kodeindikator', 'nama', 'jenis', 'jenis_spasial', 'type', 'prioritas', 'periode', 'urusan', 'formula',
        'cara_hitung', 'periode_tahun', 'jadwal_rilis',
        // produsen kecamatan (#11183, sql/instansi_kecamatan.sql)
        'tingkat_produsen',
        // metadata DCAT (sql/dcat_metadata.sql)
        'deskripsi', 'kata_kunci', 'lisensi', 'kontak_nama', 'kontak_email', 'tanggal_terbit',
    ];

    /** Label tampilan mengikuti json/metadata.json. */
    protected array $historyMetadataLabels = [
        'opd_id' => 'Produsen Data (pengampu)',
        'tingkat_produsen' => 'Tingkat Produsen Nilai',
        'sifat_data_id' => 'Sifat Data',
        'satuan_id' => 'Satuan',
        'referensi_id' => 'Referensi',
        'pertumbuhan_id' => 'Data Pertumbuhan',
        'urusan_id' => 'Urusan',
        'data_formula_id' => 'Data Formula',
        'kodeindikator' => 'Kode Indikator',
        'nama' => 'Nama',
        'jenis' => 'Jenis',
        'jenis_spasial' => 'Jenis Spasial',
        'type' => 'Type',
        'prioritas' => 'Prioritas',
        'periode' => 'Periode',
        'urusan' => 'Urusan (teks lama)',
        'formula' => 'Formula',
        'cara_hitung' => 'Cara Hitung',
        'periode_tahun' => 'Periode Tahun',
        'jadwal_rilis' => 'Jadwal Rilis',
        'deskripsi' => 'Deskripsi (DCAT)',
        'kata_kunci' => 'Kata Kunci',
        'lisensi' => 'Lisensi',
        'kontak_nama' => 'Kontak (nama)',
        'kontak_email' => 'Kontak (email)',
        'tanggal_terbit' => 'Tanggal Terbit',
    ];

    /** Cache terjemahan FK -> nama, per request. */
    private array $historyMetadataNamaCache = [];

    /** Snapshot satu baris daftar_data apa adanya (semua kolom). */
    public function snapshotDaftarData(int $id): ?array
    {
        if (!$id) {
            return null;
        }
        try {
            $row = \DB::queryFirstRow("SELECT * FROM {$this->tbl->daftar_data} WHERE id=%i", $id);
        } catch (\MeekroDBException $e) {
            error_log(sprintf('history_metadata snapshot #%d: %s', $id, $e->getMessage()));
            return null;
        }
        return $row ?: null;
    }

    /**
     * Catat satu perubahan. Untuk aksi ubah/webgrid tanpa perbedaan nilai tidak ada yang dicatat.
     * Kegagalan pencatatan TIDAK menggagalkan operasi utama (hanya error_log) — tabel bisa belum ada di server lama;
     * modal History akan menampilkan errornya saat dibuka.
     *
     * @return int|null id history_metadata yang dibuat
     */
    public function catatHistoryMetadata(int $id, string $aksi, ?array $sebelum, ?array $sesudah, ?int $pulihDariId = null): ?int
    {
        global $self;

        $perubahan = $this->diffHistoryMetadata($sebelum, $sesudah);
        if (!$perubahan && in_array($aksi, ['ubah', 'webgrid'], true)) {
            return null;
        }

        try {
            \DB::insert($this->tbl->history_metadata, [
                'daftar_data_id' => $id,
                'aksi' => $aksi,
                'sumber' => $this->className,
                'perubahan' => json_encode($perubahan, JSON_UNESCAPED_UNICODE),
                'sebelum' => $sebelum ? json_encode($sebelum, JSON_UNESCAPED_UNICODE) : null,
                'sesudah' => $sesudah ? json_encode($sesudah, JSON_UNESCAPED_UNICODE) : null,
                'pulih_dari_id' => $pulihDariId,
                'created_by' => (string) ($self->ses->val['account_id'] ?? ''),
                'created_at' => new \DateTime(),
            ]);
            return (int) \DB::insertId();
        } catch (\MeekroDBException $e) {
            error_log(sprintf('history_metadata catat #%d (%s): %s', $id, $aksi, $e->getMessage()));
        }
        return null;
    }

    /** Ringkasan perubahan: hanya kolom yang nilainya berbeda, FK diterjemahkan ke nama. */
    public function diffHistoryMetadata(?array $sebelum, ?array $sesudah): array
    {
        $out = [];
        foreach ($this->historyMetadataFields as $field) {
            $lama = $this->normalisasiHistoryMetadata($sebelum[$field] ?? null);
            $baru = $this->normalisasiHistoryMetadata($sesudah[$field] ?? null);
            if ($lama === $baru) {
                continue;
            }
            $out[] = [
                'field' => $field,
                'label' => $this->historyMetadataLabels[$field] ?? $field,
                'lama' => $this->terjemahHistoryMetadata($field, $lama),
                'baru' => $this->terjemahHistoryMetadata($field, $baru),
            ];
        }
        return $out;
    }

    /** Daftar riwayat satu daftar_data, terbaru dulu. Mengembalikan response danger bila tabel belum ada. */
    public function getHistoryMetadata(int $id): array
    {
        try {
            $rows = \DB::query(
                "SELECT h.id, h.aksi, h.sumber, h.perubahan, h.pulih_dari_id, h.created_at, h.created_by,
                        COALESCE(m.fullname, NULLIF(h.created_by, ''), '-') AS fullname,
                        (h.sebelum IS NOT NULL) AS ada_sebelum, (h.sesudah IS NOT NULL) AS ada_sesudah
                 FROM {$this->tbl->history_metadata} h
                 LEFT JOIN {$this->tbl->member} m ON m.account_id = h.created_by
                 WHERE h.daftar_data_id=%i
                 ORDER BY h.id DESC",
                $id
            );
        } catch (\MeekroDBException $e) {
            return [
                'class' => 'danger',
                'callback' => 'infoSnackbar',
                'notification' => sprintf('History metadata: %s', $e->getMessage()),
            ];
        }

        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['pulih_dari_id'] = $r['pulih_dari_id'] !== null ? (int) $r['pulih_dari_id'] : null;
            $r['ada_sebelum'] = (bool) $r['ada_sebelum'];
            $r['ada_sesudah'] = (bool) $r['ada_sesudah'];
            $r['perubahan'] = json_decode((string) $r['perubahan'], true) ?: [];
            $r['waktu'] = $r['created_at'] ? date('d-m-Y H:i', strtotime($r['created_at'])) : '';
        }
        unset($r);

        return $rows;
    }

    /**
     * Kembalikan daftar_data ke snapshot suatu entri riwayat.
     * $versi 'sesudah' = kondisi tepat setelah perubahan itu (default); 'sebelum' = kondisi sebelum perubahan itu
     * (dipakai untuk "kondisi awal" dari entri tertua). Pemulihan sendiri dicatat sebagai aksi 'pulihkan'.
     */
    public function pulihkanHistoryMetadata(int $historyId, string $versi = 'sesudah'): array
    {
        global $self;

        $versi = $versi === 'sebelum' ? 'sebelum' : 'sesudah';
        $danger = fn (string $msg) => ['class' => 'danger', 'callback' => 'infoSnackbar', 'notification' => $msg];

        try {
            $h = \DB::queryFirstRow("SELECT * FROM {$this->tbl->history_metadata} WHERE id=%i", $historyId);
            if (!$h) {
                return $danger("Riwayat #{$historyId} tidak ditemukan");
            }

            $snapshot = json_decode((string) $h[$versi], true);
            if (!is_array($snapshot)) {
                return $danger("Riwayat #{$historyId} tidak punya snapshot {$versi}");
            }

            $id = (int) $h['daftar_data_id'];
            $sebelum = $this->snapshotDaftarData($id);
            if (!$sebelum) {
                return $danger("Data induk #{$id} sudah tidak ada (terhapus) — pulihkan dulu lewat menu Data Terhapus");
            }

            // hanya kolom terlacak; kolom yang tak ada di snapshot (skema lama) dibiarkan
            $data = array_intersect_key($snapshot, array_flip($this->historyMetadataFields));
            if (!$this->diffHistoryMetadata($sebelum, $data + $sebelum)) {
                return ['class' => 'info', 'callback' => 'infoSnackbar',
                        'notification' => "Metadata sudah sama dengan versi #{$historyId}, tidak ada yang diubah"];
            }

            $data['modify_by'] = $self->ses->val['account_id'] ?? 0;
            $data['modify_at'] = new \DateTime();
            \DB::update($this->tbl->daftar_data, $data, 'id=%i', $id);

            $this->catatHistoryMetadata($id, 'pulihkan', $sebelum, $this->snapshotDaftarData($id), $historyId);
        } catch (\MeekroDBException $e) {
            return $danger(sprintf('Error pulihkan: %s', $e->getMessage()));
        }

        return [
            'class' => 'success',
            'callback' => 'infoSnackbar',
            'notification' => sprintf('Metadata dipulihkan ke %s riwayat #%d', $versi === 'sebelum' ? 'kondisi sebelum' : 'versi', $historyId),
        ];
    }

    private function normalisasiHistoryMetadata(mixed $v): string
    {
        return $v === null ? '' : trim((string) $v);
    }

    /** Terjemahkan nilai FK ke nama supaya ringkasan terbaca manusia; non-FK dikembalikan apa adanya. */
    private function terjemahHistoryMetadata(string $field, string $nilai): string
    {
        if ($nilai === '') {
            return '';
        }

        $peta = [
            'opd_id' => [$this->tbl->instansi, 'nama', false],
            'satuan_id' => [$this->tbl->ref_satuan, 'nama', false],
            'urusan_id' => [$this->tbl->ref_urusan, 'nama', false],
            'sifat_data_id' => [$this->tbl->sifat_data, 'sifat', false],
            'referensi_id' => [$this->tbl->ref_referensi, 'nama', true],
            'pertumbuhan_id' => [$this->tbl->daftar_data, 'nama', false],
            'data_formula_id' => [$this->tbl->daftar_data, 'nama', true],
        ];
        if (!isset($peta[$field])) {
            return $nilai;
        }
        [$tabel, $kolom, $csv] = $peta[$field];

        $ids = $csv ? array_filter(array_map('trim', explode(',', $nilai)), 'strlen') : [$nilai];
        $nama = [];
        foreach ($ids as $idStr) {
            $idInt = (int) $idStr;
            if ($idInt <= 0) {
                continue;
            }
            $key = "{$tabel}:{$idInt}";
            if (!array_key_exists($key, $this->historyMetadataNamaCache)) {
                try {
                    $this->historyMetadataNamaCache[$key] = \DB::queryFirstField("SELECT {$kolom} FROM {$tabel} WHERE id=%i", $idInt);
                } catch (\MeekroDBException $e) {
                    $this->historyMetadataNamaCache[$key] = null;
                }
            }
            $nama[] = $this->historyMetadataNamaCache[$key] !== null ? (string) $this->historyMetadataNamaCache[$key] : "#{$idInt}";
        }
        return $nama ? implode(', ', $nama) : $nilai;
    }
}
