<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

/**
 * Kueri kustom hanya-baca untuk pimpinan (dipakai MCP gov3sdi, tool sdi_kueri).
 *
 * POST /sdi/kueri {"cmd":"jalankan","sql":"SELECT ... FROM v_nilai ...","batas":5000,"daftar_data_id":[..],"judul":"..."}
 *   → {ok, kolom, baris, jumlah, terpotong, durasi_ms, kebijakan, sumber, sql}
 * GET  /sdi/kueri/skema   → kamus skema virtual (v_daftar, v_nilai, v_status, v_telaah, v_wilayah, v_opd, v_urusan, v_tahun)
 * GET  /sdi/kueri/ping
 *
 * SQL hanya boleh menyentuh skema virtual v_* — CTE yang dibangun model/kueri.php::cte() dari
 * kebijakan akses penanya (sifat Terbuka/Terbatas/Tertutup + OPD penugasan, paritas menu
 * Penyebarluasan). Tabel nyata, kata kunci tulis, dan banyak pernyataan ditolak di model::periksa();
 * eksekusi di dalam START TRANSACTION READ ONLY dengan MAX_EXECUTION_TIME dan LIMIT.
 * Publik seperti `terbuka` (tanpa login = hanya Terbuka). Rencana: rencana/sdi-kueri-kustom.md (repo sdi), uji #11008.
 */
class kueri extends \Gov2lib\api {

    function __construct() {
        global $self;
        $self->takeAll("components");
        parent::__construct();
        $self->ses->authenticate('public');
        if (($self->ses->val['userRole'] ?? '') != 'webmaster' && !empty($self->ses->val['account_id'])) {
            ModelIndex::autoFillTagging();
        }
    }

    /** GET /sdi/kueri/ping — hidup + batas (tanpa menjalankan kueri). */
    function ping() {
        global $self;
        return ['status' => 'ok', 'app' => 'sdi', 'mvc' => 'kueri', 'batas' => $self->batas(), 'kebijakan' => $self->kebijakan()];
    }

    /** GET/POST cmd=skema — kamus skema virtual + kebijakan penanya (bahan agen menyusun SQL). */
    function skema($vars = []) {
        global $self;
        return $self->skema();
    }

    /** POST cmd=jalankan — jalankan satu SELECT atas skema virtual. */
    function jalankan($vars) {
        global $self;

        $sql = trim((string) ($vars['sql'] ?? ''));
        if ($sql === '') {
            return $this->tolak(422, 'KueriDitolak', 'sql wajib diisi (SELECT atas v_daftar/v_nilai/v_status/v_telaah/v_wilayah/v_opd/v_urusan/v_tahun)');
        }
        $batas = (int) ($vars['batas'] ?? 0);
        $ids = $vars['daftar_data_id'] ?? [];
        if (!is_array($ids)) { $ids = [$ids]; }
        $ids = array_values(array_filter(array_map('intval', $ids)));
        $judul = trim((string) ($vars['judul'] ?? ''));

        $out = $self->jalankan($sql, $batas, $ids, $judul);
        if (empty($out['ok'])) {
            $kode = $out['kode'] ?? 'KueriDitolak';
            return $this->tolak($kode === 'KueriGagal' ? 400 : 422, $kode, (string) ($out['sebab'] ?? ''), $out);
        }
        return $out;
    }

    private function tolak(int $status, string $code, string $msg, array $extra = []): array {
        http_response_code($status);
        return array_merge($extra, ['ok' => false, 'error' => $code, 'message' => $msg, 'class' => 'is-danger', 'notification' => "{$code}: {$msg}"]);
    }
}
