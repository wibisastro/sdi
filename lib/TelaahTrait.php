<?php

namespace App\sdi\lib;

use App\sdi\model\index as ModelIndex;

/**
 * Telaah walidata model baru (#11190, K1 #11193) — satu keputusan = satu baris di tabel `telaah`, di level tempat
 * keputusan dibuat; wilayah di bawahnya MEWARISI saat dibaca (desa ← kecamatan ← kabupaten), baris eksplisit di
 * level bawah meng-override. Riwayat append-only di `telaah_log`. Status gabungan dihitung, tidak disimpan.
 * Rancangan: sdi.git rencana/sdi-telaah-redesign.md §3. DDL + backfill: sql/telaah.sql.
 *
 * Dipakai model walidata, pembinaspasial, pembinadata, ewalidata, perdataset (semuanya turunan crudHandler dengan
 * $this->tbl->{telaah, telaah_log, instansi, daftar_data, wilayah} dan $this->opt).
 *
 * Aturan yang dipertahankan dari kode lama (walidata.php/pembinaspasial.php sebelum #11193):
 * - Status gabungan: rejected bila ada penelaah terhitung yang rejected; approved bila ≥ 2 penelaah terhitung approved;
 *   selain itu pending; tanpa telaah terhitung = belum (null). Terhitung = pendukung + daerah; untuk data Spasial
 *   pembina (PUTR) ikut terhitung. Pembina Data (BPS) untuk Statistik tidak memengaruhi status (dulu penelaah_id != 42).
 * - Telaah kabupaten menimpa seluruh wilayah di bawahnya (dulu: arsip semua + 363 baris baru; kini: cabut override).
 * - Semua kecamatan sudah ditelaah satu jenjang → keputusan kabupaten otomatis; semua desa dalam satu kecamatan →
 *   keputusan kecamatan otomatis (promosi, tanpa mencabut override di bawahnya).
 *
 * Sinkronisasi berjenjang (#11220): status induk juga membaca keputusan keturunannya — satu keturunan rejected →
 * induk-induknya rejected (cabang lain tidak ikut); induk approved hanya bila tidak ada keturunan advise/pending.
 * Promosi berantai (desa → kecamatan → kabupaten) dengan review anak terberat.
 */
trait TelaahTrait
{
    /** Urutan kekhususan level: makin besar makin spesifik. */
    private static array $telaahSpesifik = ['kabupaten' => 1, 'kecamatan' => 2, 'kelurahan' => 3];

    private static array $telaahReview = ['approved', 'advise', 'rejected', 'pending'];

    // ---------------------------------------------------------------------------------------------------------
    // Siapa penelaah sesi ini
    // ---------------------------------------------------------------------------------------------------------

    /** Label tampilan jenjang (badge kolom telaah, pilihan review di vue/approval.vue). */
    public function telaahLabel(string $jenjang, string $jenis = 'Statistik'): string
    {
        if ($jenjang === 'pembina') {
            return $jenis === 'Spasial' ? 'Pembina Spasial' : 'Pembina Data';
        }
        return $jenjang === 'daerah' ? 'Walidata Daerah' : 'Walidata Pendukung';
    }

    /** id instansi berdasarkan portal (diskominfo, bps, putr), memo per request. */
    protected function instansiPortal(string $portal): int
    {
        static $memo = [];
        if (!array_key_exists($portal, $memo)) {
            $memo[$portal] = (int) \DB::queryFirstField("SELECT id FROM {$this->tbl->instansi} WHERE portal=%s LIMIT 1", $portal);
        }
        return $memo[$portal];
    }

    /**
     * Penelaah untuk sesi ini.
     * Statistik (halaman walidata): BPS → pembina; admin ber-penugasan instansi → pendukung atas data instansinya
     * (termasuk Diskominfo untuk datanya sendiri, dan instansi kecamatan); admin tanpa penugasan → daerah (Diskominfo).
     * Spasial (halaman pembinaspasial): PUTR → pembina; Diskominfo ber-penugasan → daerah; instansi lain → pendukung
     * atas datanya; tanpa instansi → daerah.
     *
     * @return array{jenjang:string, penelaah_id:int, label:string, saring_opd:int, kecamatan:?int}
     *   saring_opd = daftar data yang boleh ditelaah dibatasi ke opd_id ini (0 = semua);
     *   kecamatan  = id kecamatan bila sesi operator/admin instansi kecamatan (#11183), wilayah & data dibatasi ke sana.
     */
    public function penelaahSesi(string $jenis = 'Statistik'): array
    {
        global $self;

        $tag = $self->ses->val['data_tagging_opd'] ?? null;
        $tag = is_array($tag) ? $tag : (is_object($tag) ? (array) $tag : null);
        $portal = (string) ($tag['portal'] ?? '');
        $tagged = !empty($self->ses->val['is_tagging_opd']);
        $dsnId = (int) $this->dsn_id;
        $daerahId = $this->instansiPortal('diskominfo') ?: 14;

        if ($jenis === 'Spasial') {
            if ($tagged && $portal === 'putr') {
                $j = ['pembina', $dsnId, 0];
            } elseif ($tagged && $portal === 'diskominfo') {
                $j = ['daerah', $dsnId, 0];
            } elseif ($dsnId) {
                $j = ['pendukung', $dsnId, $dsnId];
            } else {
                $j = ['daerah', $daerahId, 0];
            }
        } else {
            if ($tag && $portal === 'bps') {
                $j = ['pembina', (int) ($tag['id'] ?? 0) ?: ($this->instansiPortal('bps') ?: 42), 0];
            } elseif ($tagged) {
                $j = ['pendukung', $dsnId, $dsnId];
            } else {
                $j = ['daerah', $daerahId, $dsnId];
            }
        }

        $kec = $j[0] === 'pendukung' ? ModelIndex::wilayahKunci() : null;

        return [
            'jenjang' => $j[0],
            'penelaah_id' => (int) $j[1],
            'label' => $this->telaahLabel($j[0], $jenis),
            'saring_opd' => $kec ? 0 : (int) $j[2],
            'kecamatan' => $kec,
        ];
    }

    /**
     * Saringan SQL daftar data yang boleh dilihat/ditelaah sesi ini (alias $a = daftar_data).
     * Operator/admin instansi kecamatan: data tingkat kecamatan (bersama + khas) dan hanya di dalam kecamatannya
     * ($wilayah null = tanpa cek wilayah, mis. hitung total). Pengampu/OPD: opd_id = instansi sesi. Lainnya: semua.
     */
    public function saringanTelaah(string $a, array $p, ?array $wilayah = null): string
    {
        if ($p['kecamatan']) {
            if ($wilayah !== null && !ModelIndex::dalamKecamatan($wilayah, $p['kecamatan'])) {
                return ' AND 1=0';
            }
            return (string) ModelIndex::kondisiOperatorKecamatan($a, $this->tbl->instansi);
        }
        return $p['saring_opd'] ? " AND {$a}.opd_id = " . (int) $p['saring_opd'] : '';
    }

    // ---------------------------------------------------------------------------------------------------------
    // Baca: pewarisan & status
    // ---------------------------------------------------------------------------------------------------------

    /** id kabupaten/kecamatan/kelurahan yang berlaku untuk satu baris wilayah (id, parent_id, level_label). */
    protected function rantaiWilayah(array $w): array
    {
        global $config;
        $kab = (int) trim((string) $config->domain->attr['id']);
        $lvl = (string) ($w['level_label'] ?? 'kabupaten');
        $id = (int) ($w['id'] ?? 0);
        $parent = (int) ($w['parent_id'] ?? 0);

        return match ($lvl) {
            'kelurahan' => ['kabupaten' => $kab, 'kecamatan' => $parent, 'kelurahan' => $id],
            'kecamatan' => ['kabupaten' => $kab, 'kecamatan' => $id, 'kelurahan' => 0],
            default => ['kabupaten' => $id ?: $kab, 'kecamatan' => 0, 'kelurahan' => 0],
        };
    }

    /**
     * Saringan SQL keputusan eksplisit di wilayah BAWAH wilayah rantai $r (kabupaten: semua kecamatan & desa;
     * kecamatan: desanya; desa: tidak ada) — bahan sinkronisasi status ke induk (#11220).
     */
    private function syaratBawah(array $r, string $a = 't'): string
    {
        if ($r['kelurahan']) {
            return '0';
        }
        if ($r['kecamatan']) {
            return "({$a}.level_label = 'kelurahan' AND {$a}.wilayah_parent_id = " . (int) $r['kecamatan'] . ')';
        }
        return "{$a}.level_label IN ('kecamatan','kelurahan')";
    }

    /**
     * Pilih telaah efektif per kelompok ($kunci: daftar_data_id atau periode_tahun) per jenjang dari baris rantai
     * (wilayah itu + induknya) dan baris bawah (keturunannya):
     * - dasar = baris rantai paling spesifik (pewarisan ke bawah, #11193);
     * - #11220 ada keturunan rejected → rejected: penolakan naik ke semua induk, tidak menyebar ke cabang lain
     *   (cabang lain tetap membaca rantainya sendiri);
     * - #11220 dasar approved tetapi ada keturunan advise/pending → ikut keturunan itu: induk approved hanya bila
     *   semua anak memenuhi syarat (anak tanpa keputusan sendiri mewarisi dasar, jadi ikut terpenuhi).
     * Tanpa dasar dan tanpa keturunan rejected = tetap belum ditelaah.
     */
    private function pilihEfektif(array $rows, array $r, string $kunci): array
    {
        $dasar = $tolak = $belum = [];
        $terbaru = fn(?array $lama, array $row) => !$lama || $row['diputuskan_at'] > $lama['diputuskan_at'];
        foreach ($rows as $row) {
            $k = (int) $row[$kunci];
            $j = $row['jenjang'];
            $diRantai = ($r[$row['level_label']] ?? 0) === (int) $row['wilayah_id'];
            if ($diRantai) {
                $lama = $dasar[$k][$j] ?? null;
                if (!$lama || self::$telaahSpesifik[$row['level_label']] > self::$telaahSpesifik[$lama['level_label']]) {
                    $dasar[$k][$j] = $row;
                }
            } elseif ($row['review'] === 'rejected') {
                if ($terbaru($tolak[$k][$j] ?? null, $row)) {
                    $tolak[$k][$j] = $row;
                }
            } elseif ($row['review'] !== 'approved') {
                if ($terbaru($belum[$k][$j] ?? null, $row)) {
                    $belum[$k][$j] = $row;
                }
            }
        }

        $hasil = $dasar;
        foreach ($belum as $k => $perJenjang) {
            foreach ($perJenjang as $j => $row) {
                if (($hasil[$k][$j]['review'] ?? null) === 'approved') {
                    $hasil[$k][$j] = $row;
                }
            }
        }
        foreach ($tolak as $k => $perJenjang) {
            foreach ($perJenjang as $j => $row) {
                $hasil[$k][$j] = $row;
            }
        }
        return $hasil;
    }

    /**
     * Telaah efektif per daftar data per jenjang di satu wilayah (pewarisan dari induk + sinkronisasi dari
     * keturunan, lihat pilihEfektif()).
     * @param int[] $ids
     * @return array<int, array<string, array>>  [daftar_data_id => [jenjang => baris telaah + penelaah_instansi]]
     */
    public function telaahEfektif(array $ids, int $tahun, array $wilayah): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $r = $this->rantaiWilayah($wilayah);

        $rows = \DB::query(
            "SELECT t.*, i.nama AS penelaah_instansi
               FROM {$this->tbl->telaah} t
               LEFT JOIN {$this->tbl->instansi} i ON i.id = t.penelaah_id
              WHERE t.daftar_data_id IN %li AND t.periode_tahun = %i
                AND ((t.level_label = 'kabupaten' AND t.wilayah_id = %i)
                  OR (t.level_label = 'kecamatan' AND t.wilayah_id = %i)
                  OR (t.level_label = 'kelurahan' AND t.wilayah_id = %i)
                  OR {$this->syaratBawah($r)})",
            $ids, $tahun, $r['kabupaten'], $r['kecamatan'], $r['kelurahan']
        );

        return $this->pilihEfektif($rows, $r, 'daftar_data_id');
    }

    /** Status gabungan dari telaah efektif satu daftar data; null = belum ada telaah yang terhitung. */
    public function statusGabungan(array $perJenjang, string $jenis = 'Statistik'): ?string
    {
        $setuju = 0;
        $ada = false;
        foreach ($perJenjang as $jenjang => $row) {
            if ($jenjang === 'pembina' && $jenis !== 'Spasial') {
                continue;
            }
            $ada = true;
            if ($row['review'] === 'rejected') {
                return 'rejected';
            }
            if ($row['review'] === 'approved') {
                $setuju++;
            }
        }
        if (!$ada) {
            return null;
        }
        return $setuju >= 2 ? 'approved' : 'pending';
    }

    /**
     * Badge kolom "telaah" (vue/column-telaah.vue): [{id, opd, label, review}] urut pendukung, pembina, daerah.
     */
    public function telaahBadge(array $perJenjang, string $jenis = 'Statistik'): array
    {
        $out = [];
        foreach (['pendukung', 'pembina', 'daerah'] as $j) {
            if (!empty($perJenjang[$j])) {
                $row = $perJenjang[$j];
                $out[] = [
                    'id' => (int) $row['daftar_data_id'],
                    'opd' => $row['penelaah_instansi'] ?? '',
                    'label' => $this->telaahLabel($j, $jenis),
                    'review' => $row['review'],
                    'tingkat' => $row['level_label'],
                ];
            }
        }
        return $out;
    }

    /**
     * Status per tahun satu daftar data di satu wilayah (pengganti SELECT status_daftar_data … tanpa filter tahun),
     * bentuk baris lama: [['periode_tahun' => 2025, 'nama' => 'approved'], …]. Tahun tanpa telaah tidak muncul.
     */
    public function statusPerTahun(int $id, array $wilayah): array
    {
        $r = $this->rantaiWilayah($wilayah);
        $jenis = (string) \DB::queryFirstField("SELECT jenis FROM {$this->tbl->daftar_data} WHERE id=%i", $id);

        $rows = \DB::query(
            "SELECT t.* FROM {$this->tbl->telaah} t
              WHERE t.daftar_data_id = %i
                AND ((t.level_label = 'kabupaten' AND t.wilayah_id = %i)
                  OR (t.level_label = 'kecamatan' AND t.wilayah_id = %i)
                  OR (t.level_label = 'kelurahan' AND t.wilayah_id = %i)
                  OR {$this->syaratBawah($r)})",
            $id, $r['kabupaten'], $r['kecamatan'], $r['kelurahan']
        );

        $out = [];
        foreach ($this->pilihEfektif($rows, $r, 'periode_tahun') as $tahun => $perJenjang) {
            $s = $this->statusGabungan($perJenjang, $jenis);
            if ($s !== null) {
                $out[] = ['periode_tahun' => $tahun, 'nama' => $s, 'daftar_data_id' => $id];
            }
        }
        return $out;
    }

    /** Riwayat telaah yang berlaku di wilayah ini (keputusan di wilayah itu dan di induk-induknya), terbaru dulu. */
    public function riwayatTelaah(int $id, int $tahun, array $wilayah): array
    {
        $r = $this->rantaiWilayah($wilayah);
        $jenis = (string) \DB::queryFirstField("SELECT jenis FROM {$this->tbl->daftar_data} WHERE id=%i", $id);

        $rows = \DB::query(
            "SELECT l.diputuskan_at AS timestamp, i.nama AS penelaah, l.jenjang, l.level_label AS tingkat,
                    l.diputuskan_nama AS member, l.review, l.catatan AS note, l.aksi
               FROM {$this->tbl->telaah_log} l
               LEFT JOIN {$this->tbl->instansi} i ON i.id = l.penelaah_id
              WHERE l.daftar_data_id = %i AND l.periode_tahun = %i
                AND ((l.level_label = 'kabupaten' AND l.wilayah_id = %i)
                  OR (l.level_label = 'kecamatan' AND l.wilayah_id = %i)
                  OR (l.level_label = 'kelurahan' AND l.wilayah_id = %i))
              ORDER BY l.diputuskan_at DESC, l.id DESC",
            $id, $tahun, $r['kabupaten'], $r['kecamatan'], $r['kelurahan']
        );
        foreach ($rows as &$row) {
            $row['jenjang'] = $this->telaahLabel($row['jenjang'], $jenis);
            if ($row['aksi'] === 'cabut') {
                $row['review'] = 'dicabut (' . $row['review'] . ')';
            }
            unset($row['aksi']);
        }
        unset($row);

        return [
            'fields' => ['timestamp', 'penelaah', 'jenjang', 'tingkat', 'member', 'review', 'note'],
            'data' => $rows,
        ];
    }

    // ---------------------------------------------------------------------------------------------------------
    // Tulis
    // ---------------------------------------------------------------------------------------------------------

    /**
     * Simpan satu keputusan (UPSERT) + riwayat, dalam satu transaksi.
     * $cabut = hapus override jenjang yang sama di wilayah bawahnya (kabupaten: semua kecamatan & desa;
     * kecamatan: desanya), dicatat di log sebagai 'cabut'.
     */
    protected function putuskan(int $id, int $tahun, array $wilayah, string $jenjang, int $penelaahId,
                                string $review, ?string $catatan, bool $cabut): int
    {
        global $self;

        $lvl = (string) $wilayah['level_label'];
        $wid = (int) $wilayah['id'];
        $parent = $lvl === 'kabupaten' ? 0 : (int) $wilayah['parent_id'];
        $oleh = (string) ($self->ses->val['account_id'] ?? '0');
        $nama = mb_substr((string) ($self->ses->val['fullname'] ?? ''), 0, 64);
        $catatan = ($catatan !== null && trim($catatan) !== '') ? mb_substr(trim($catatan), 0, 500) : null;
        $kolom = 'daftar_data_id, periode_tahun, level_label, wilayah_id, wilayah_parent_id, jenjang, penelaah_id,
                  review, catatan, diputuskan_oleh, diputuskan_nama, diputuskan_at';

        \DB::startTransaction();
        try {
            $lama = \DB::queryFirstRow(
                "SELECT id FROM {$this->tbl->telaah}
                  WHERE daftar_data_id=%i AND periode_tahun=%i AND level_label=%s AND wilayah_id=%i AND jenjang=%s FOR UPDATE",
                $id, $tahun, $lvl, $wid, $jenjang
            );
            \DB::query(
                "INSERT INTO {$this->tbl->telaah} ({$kolom})
                 VALUES (%i, %i, %s, %i, %i, %s, %i, %s, %?, %s, %s, NOW())
                 ON DUPLICATE KEY UPDATE wilayah_parent_id=VALUES(wilayah_parent_id), penelaah_id=VALUES(penelaah_id),
                   review=VALUES(review), catatan=VALUES(catatan), diputuskan_oleh=VALUES(diputuskan_oleh),
                   diputuskan_nama=VALUES(diputuskan_nama), diputuskan_at=VALUES(diputuskan_at)",
                $id, $tahun, $lvl, $wid, $parent, $jenjang, $penelaahId, $review, $catatan, $oleh, $nama
            );
            $telaahId = $lama ? (int) $lama['id'] : (int) \DB::insertId();

            \DB::query(
                "INSERT INTO {$this->tbl->telaah_log} (telaah_id, aksi, {$kolom})
                 SELECT id, %s, {$kolom} FROM {$this->tbl->telaah} WHERE id=%i",
                $lama ? 'ganti' : 'putus', $telaahId
            );

            if ($cabut && $lvl !== 'kelurahan') {
                $bawah = $lvl === 'kabupaten'
                    ? "level_label IN ('kecamatan','kelurahan')"
                    : "level_label = 'kelurahan' AND wilayah_parent_id = " . $wid;
                $syarat = "daftar_data_id = %i AND periode_tahun = %i AND jenjang = %s AND {$bawah}";
                // log 'cabut': isi keputusan yang dicabut, tetapi pelaku & waktu = yang mencabut (sesi ini, sekarang)
                \DB::query(
                    "INSERT INTO {$this->tbl->telaah_log} (telaah_id, aksi, {$kolom})
                     SELECT NULL, 'cabut', daftar_data_id, periode_tahun, level_label, wilayah_id, wilayah_parent_id,
                            jenjang, penelaah_id, review, catatan, %s, %s, NOW()
                       FROM {$this->tbl->telaah} WHERE {$syarat}",
                    $oleh, $nama, $id, $tahun, $jenjang
                );
                \DB::query("DELETE FROM {$this->tbl->telaah} WHERE {$syarat}", $id, $tahun, $jenjang);
            }

            \DB::commit();
        } catch (\Throwable $e) {
            \DB::rollback();
            throw $e;
        }
        return $telaahId;
    }

    /**
     * Keputusan eksplisit satu jenjang di level tertentu di bawah satu induk: jumlahnya dan yang terberat
     * (rejected > advise > pending > approved; seri → terbaru).
     * @return array{0:int, 1:?array}
     */
    protected function ringkasAnak(int $id, int $tahun, string $jenjang, string $level, int $parentId): array
    {
        $rows = \DB::query(
            "SELECT review, catatan FROM {$this->tbl->telaah}
              WHERE daftar_data_id=%i AND periode_tahun=%i AND jenjang=%s AND level_label=%s AND wilayah_parent_id=%i
              ORDER BY FIELD(review, 'rejected', 'advise', 'pending', 'approved'), diputuskan_at DESC",
            $id, $tahun, $jenjang, $level, $parentId
        );
        return [count($rows), $rows[0] ?? null];
    }

    /**
     * Promosi otomatis: bila semua anak $induk di $levelAnak sudah punya keputusan eksplisit jenjang ini, induk
     * diputuskan dengan review anak terberat (#11220: dulu review klik terakhir, sehingga satu anak rejected bisa
     * tertimpa approved di induk). Tanpa mencabut keputusan anak. true = induk diputuskan.
     */
    protected function promosiInduk(int $id, int $tahun, array $induk, string $levelAnak, string $jenjang, int $penelaahId): bool
    {
        [$jumlah, $terberat] = $this->ringkasAnak($id, $tahun, $jenjang, $levelAnak, (int) $induk['id']);
        if (!$terberat || $jumlah < $this->jumlahAnakWilayah((int) $induk['id'], $levelAnak)) {
            return false;
        }
        $this->putuskan($id, $tahun, $induk, $jenjang, $penelaahId, $terberat['review'], $terberat['catatan'], false);
        return true;
    }

    protected function jumlahAnakWilayah(int $parentId, string $level): int
    {
        return (int) \DB::queryFirstField(
            "SELECT COUNT(*) FROM {$this->tbl->wilayah} WHERE parent_id=%i AND level_label=%s", $parentId, $level
        );
    }

    protected function barisWilayah(int $wilayahId): ?array
    {
        $w = \DB::queryFirstRow("SELECT id, parent_id, level_label, nama FROM {$this->tbl->wilayah} WHERE id=%i", $wilayahId);
        return $w ?: null;
    }

    /**
     * Satu klik approval dari vue/approval.vue (cmd approvalKabupaten|approvalKecamatan|approvalKelurahan — ketiganya
     * sama; level diambil dari wilayah di server, bukan dari klien). Penelaah = sesi, bukan item kiriman klien.
     * $penelaah: penelaah tetap dari pemanggil (menu Pembina Data: instansi sesi sebagai jenjang pembina), bentuk
     * sama dengan penelaahSesi(); null = penelaahSesi($jenis).
     */
    public function simpanTelaah(array $data, string $jenis = 'Statistik', ?array $penelaah = null): array
    {
        global $self;

        $item = (array) ($data['item'] ?? []);
        $review = (string) ($data['review'] ?? '');
        $catatan = isset($data['notes']) ? (string) $data['notes'] : null;
        $id = (int) ($item['id'] ?? 0);
        $nama = (string) ($item['nama'] ?? $id);
        $gagal = fn(string $pesan, string $kelas = 'warning') => ['class' => $kelas, 'callback' => 'infoSnackbar', 'notification' => $pesan];

        $izin = ModelIndex::getPermissionCrud();
        if (empty($izin[($jenis === 'Spasial' && !$penelaah) ? 'approvalSpasial' : 'approval'])) {
            return $gagal("Akun ini tidak berwenang menelaah ({$nama})", 'danger');
        }
        if (!$id || !in_array($review, self::$telaahReview, true)) {
            return $gagal("Pilih review untuk ({$nama})");
        }
        if ($review === 'rejected' && trim((string) $catatan) === '') {
            return $gagal("Tidak dapat menolak ({$nama}) tanpa catatan");
        }

        $wilayah = $this->barisWilayah((int) ($item['wilayah_id'] ?? 0));
        if (!$wilayah) {
            global $config;
            $wilayah = $this->barisWilayah((int) trim((string) $config->domain->attr['id']));
        }
        if (!$wilayah) {
            return $gagal("Wilayah telaah tidak dikenal ({$nama})", 'danger');
        }

        $p = $penelaah ?? $this->penelaahSesi($jenis);
        if (!$p['penelaah_id']) {
            return $gagal('Instansi penelaah sesi tidak dikenal; pilih instansi di topbar atau hubungi admin', 'danger');
        }
        $dd = \DB::queryFirstRow("SELECT * FROM {$this->tbl->daftar_data} WHERE id=%i", $id);
        if (!$dd) {
            return $gagal("Daftar data ({$nama}) tidak ditemukan", 'danger');
        }
        if ($p['kecamatan']) {
            if (!ModelIndex::dalamKecamatan($wilayah, $p['kecamatan']) || ($dd['tingkat_produsen'] ?? '') !== 'kecamatan') {
                return $gagal("Instansi kecamatan hanya menelaah data tingkat kecamatan di wilayahnya ({$nama})", 'danger');
            }
        } elseif ($p['saring_opd'] && (int) $dd['opd_id'] !== $p['saring_opd']) {
            return $gagal("({$nama}) bukan data instansi Anda", 'danger');
        }

        $tahun = (int) $this->opt->getActiveYear();
        $j = $p['jenjang'];

        try {
            $this->putuskan($id, $tahun, $wilayah, $j, $p['penelaah_id'], $review, $catatan, true);

            // promosi otomatis (perilaku lama): semua desa satu kecamatan → kecamatan; semua kecamatan → kabupaten.
            // #11220: berantai — promosi desa → kecamatan lanjut diperiksa ke kabupaten (dulu berhenti di kecamatan)
            $anak = $wilayah;
            while (in_array($anak['level_label'], ['kelurahan', 'kecamatan'], true)) {
                $induk = $this->barisWilayah((int) $anak['parent_id']);
                if (!$induk || (self::$telaahSpesifik[$induk['level_label']] ?? 9) >= self::$telaahSpesifik[$anak['level_label']]
                    || !$this->promosiInduk($id, $tahun, $induk, (string) $anak['level_label'], $j, $p['penelaah_id'])) {
                    break;
                }
                $anak = $induk;
            }
        } catch (\Throwable $e) {
            error_log('sdi telaah: ' . $e->getMessage());
            return $gagal("Gagal menyimpan telaah ({$nama}), silakan coba lagi", 'danger');
        }

        return ['class' => 'success', 'callback' => 'infoSnackbar', 'notification' => "{$nama} berhasil di ({$review})"];
    }

    /**
     * Isi awal modal approval (cmd getApproval): review jenjang sesi yang berlaku di wilayah ini, dan apakah
     * Walidata Pendukung sudah menelaah (syarat form tampil untuk Pembina/Daerah — perilaku lama).
     */
    public function isiModalTelaah(array $data, string $jenis = 'Statistik', ?array $penelaah = null): array
    {
        global $config;

        $item = (array) ($data['item'] ?? []);
        $id = (int) ($item['id'] ?? 0);
        $wilayah = $this->barisWilayah((int) ($item['wilayah_id'] ?? 0))
            ?: $this->barisWilayah((int) trim((string) $config->domain->attr['id']));
        $p = $penelaah ?? $this->penelaahSesi($jenis);
        $ef = $wilayah ? ($this->telaahEfektif([$id], (int) $this->opt->getActiveYear(), $wilayah)[$id] ?? []) : [];

        return [
            'id' => $id,
            'nama' => $item['nama'] ?? null,
            'approval' => $ef[$p['jenjang']]['review'] ?? null,
            'pendukung' => !empty($ef['pendukung']) ? 'Walidata Pendukung' : null,
            'penelaah' => $p['label'],
        ];
    }
}
