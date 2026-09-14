<?php namespace App\sdi;

use App\sdi\model\index as ModelIndex;

/**
 * Menu Penyebarluasan > DCAT — katalog data terbuka format DCAT-US 1.1 (data.json) untuk integrasi
 * Satu Data Provinsi Jawa Timur. Tabel = daftar_data bersifat Terbuka (seperti menu Terbuka) dengan kolom
 * bernama field DCAT (pembanding: referensi/kedirikota.json di repo sdi). Rancangan: rencana/sdi-dcat.md.
 *
 * Endpoint publik (tanpa login, JSON/berkas mentah, CORS *):
 *   GET /sdi/dcat/catalog          dcat:Catalog lengkap = data.json   (alias: /sdi/dcat/datajson)
 *   GET /sdi/dcat/dataset/{id}     satu dcat:Dataset (= identifier)
 *   GET /sdi/dcat/index/{id}       halaman dataset (= landingPage)
 *   GET /sdi/dcat/csv/{id}         distribusi CSV  (lebar: level, kode_wilayah, wilayah, tahun...)
 *   GET /sdi/dcat/xlsx/{id}        distribusi XLSX (sheet Data + sheet Metadata)
 *   GET /sdi/dcat/data/{id}        distribusi JSON (panjang/tidy: level, kode_wilayah, wilayah, tahun, nilai)
 * Endpoint halaman (sdi-tablepack): table/{scroll}/0, count/0, detail/{id}; POST cmd search; GET resetSearch.
 */
class dcat extends \Gov2lib\api {

    function __construct() {
        global $self;
        $self->takeAll("components");
        parent::__construct();
        $self->scrollInterval=300;

        $self->ses->authenticate('public');

        if (($self->ses->val['userRole'] ?? '') != 'webmaster') {
            ModelIndex::autoFillTagging();
        }
    }

    /** Halaman katalog; /sdi/dcat/index/{id} = landingPage satu dataset (kartu di atas tabel). */
    function index($vars = []) {
        global $self,$doc;

        $self->gov2nav->setDefaultNav('menu_all.xml');

        $doc->body("pageTitle",'Katalog DCAT (Data Terbuka)');
        $self->loadTable();
        $GLOBALS['vueData']['dcatId'] = (int) ($vars['id'] ?? 0);
        $self->content();

        $self->resetSearch();
    }

    function resetSearch() {
        global $self,$doc;
        $self->resetSearch();
        return $doc->response('success', 'infoSnackbar');
    }

    function search () {
        global $self, $doc;
        $self->setSearch((array) ($_POST['data'] ?? []));
        return $doc->response('success', 'infoSnackbar');
    }

    function count ($vars) {
        global $self;
        return $self->hitung();
    }

    function table ($vars) {
        global $self, $doc;

        $self->ses->val['dcat_scroll'] = (int) ($vars['scroll'] ?? 1);
        $self->ses->sesSave($self->ses->val);

        $data = $self->browse($vars);
        if (sizeof($data) == 0) {
            $data = array("data" => "empty", "level" => "1");
        }
        return $doc->responseGet($data);
    }

    function detail ($vars) {
        global $self, $doc;
        return $doc->responseGet($self->detail((int) ($vars['id'] ?? 0)));
    }

    /** GET /sdi/dcat/filterOptions -> {referensi:[{id,text}], urusan:[{id,text}]} untuk filter-search (tanpa login;
     *  bawaan filter-search memanggil /sdi/ref_referensi/table yang menuntut role admin -> toast NotLogin bagi tamu). */
    function filterOptions () {
        global $self, $doc;
        return $doc->responseGet($self->opsiFilter());
    }

    // ------------------------------------------------------------------ endpoint publik

    /** data.json — dcat:Catalog seluruh data Terbuka. */
    function catalog () {
        global $self;
        $this->emitJson($self->katalog(), 200, 3600, false); // kompak: 4.473 dataset, pretty-print = +50% ukuran
    }

    function datajson () {
        $this->catalog();
    }

    /** identifier: satu dcat:Dataset. */
    function dataset ($vars) {
        global $self;
        $id = (int) ($vars['id'] ?? 0);
        $d = $self->datasetById($id);
        if (!$d) {
            $this->emitJson(['error' => "Dataset #{$id} tidak ditemukan atau bukan data terbuka"], 404);
        }
        $this->emitJson($d);
    }

    /** Distribusi JSON (tidy). */
    function data ($vars) {
        global $self;
        $id = (int) ($vars['id'] ?? 0);
        $d = $self->datasetById($id);
        if (!$d) {
            $this->emitJson(['error' => "Dataset #{$id} tidak ditemukan atau bukan data terbuka"], 404);
        }
        $this->emitJson([
            'dataset'   => [
                'identifier' => $d['identifier'],
                'title'      => $d['title'],
                'satuan'     => $d['sdi:satuan'] ?? null,
                'publisher'  => $d['publisher']['name'] ?? null,
                'license'    => $d['license'] ?? null,
                'modified'   => $d['modified'] ?? null,
                'temporal'   => $d['temporal'] ?? null,
            ],
            'kolom'     => ['level', 'kode_wilayah', 'wilayah', 'tahun', 'nilai'],
            'baris'     => $self->tabelPanjang($id),
        ]);
    }

    /** Distribusi CSV (lebar): level, kode_wilayah, wilayah, <tahun...> */
    function csv ($vars) {
        global $self;
        $id = (int) ($vars['id'] ?? 0);
        $d = $self->datasetById($id);
        if (!$d) {
            $this->emitJson(['error' => "Dataset #{$id} tidak ditemukan atau bukan data terbuka"], 404);
        }
        $tabel = $self->tabelLebar($id);

        $this->bersihkanBuffer();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $this->namaBerkas($id, $d['title'], 'csv') . '"');
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: public, max-age=3600');

        $out = fopen('php://output', 'w');
        // $escape='' eksplisit: PHP 8.4 mendeprekasi default-nya (notice bisa bocor ke isi CSV)
        fputcsv($out, array_merge(['level', 'kode_wilayah', 'wilayah'], array_map('strval', $tabel['tahun'])), ',', '"', '');
        foreach ($tabel['baris'] as $b) {
            $sel = [];
            foreach ($tabel['tahun'] as $t) {
                $sel[] = $b['nilai'][$t] ?? '';
            }
            fputcsv($out, array_merge([$b['level'], $b['kode'], $b['wilayah']], $sel), ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /** Distribusi XLSX: sheet "Data" (lebar) + sheet "Metadata" (rekaman DCAT). */
    function xlsx ($vars) {
        global $self;
        $id = (int) ($vars['id'] ?? 0);
        $d = $self->datasetById($id);
        if (!$d) {
            $this->emitJson(['error' => "Dataset #{$id} tidak ditemukan atau bukan data terbuka"], 404);
        }
        $tabel = $self->tabelLebar($id);

        $xlsx = new \Gov2lib\XLSXWriter();
        $xlsx->writeSheetRow('Data', array_merge(['level', 'kode_wilayah', 'wilayah'], array_map('strval', $tabel['tahun'])));
        foreach ($tabel['baris'] as $b) {
            $sel = [];
            foreach ($tabel['tahun'] as $t) {
                $sel[] = $b['nilai'][$t] ?? '';
            }
            $xlsx->writeSheetRow('Data', array_merge([$b['level'], $b['kode'], $b['wilayah']], $sel));
        }
        $xlsx->writeSheetRow('Metadata', ['field', 'nilai']);
        foreach ($self->detail($id) as $k => $v) {
            if (is_array($v)) {
                $v = implode('; ', array_map(fn ($x) => $x['nama'] ?? (string) $x, $v));
            }
            $xlsx->writeSheetRow('Metadata', [$k, (string) $v]);
        }

        // Tulis ke berkas sementara di dalam output buffer yang dibuang: XLSXWriter framework (core/lib/XLSXWriter.php:771)
        // memicu Deprecated htmlspecialchars(null) di PHP 8.4 dan pada stage dev (display_errors) teksnya ikut ke stream
        // sebelum tanda tangan PK -> berkas rusak (juga menimpa xlsAll legacy). Framework pull-only, jadi ditangani di sini.
        $tmp = tempnam(sys_get_temp_dir(), 'dcat_xlsx_');
        ob_start();
        $xlsx->writeToFile($tmp);
        ob_end_clean();

        $this->bersihkanBuffer();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $this->namaBerkas($id, $d['title'], 'xlsx') . '"');
        header('Content-Length: ' . (string) filesize($tmp));
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: public, max-age=3600');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    // ------------------------------------------------------------------ util

    /** Keluarkan JSON mentah lalu berhenti — melewati pembungkus halaman/JSON framework (pola xlsAll legacy). */
    private function emitJson(array $data, int $status = 200, int $maxAge = 3600, bool $pretty = true): void {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | ($pretty ? JSON_PRETTY_PRINT : 0);
        $body = json_encode($data, $flags);
        $this->bersihkanBuffer();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . (string) strlen($body));
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: ' . ($status === 200 ? "public, max-age={$maxAge}" : 'no-store'));
        echo $body;
        exit;
    }

    private function bersihkanBuffer(): void {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    private function namaBerkas(int $id, string $judul, string $ext): string {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $judul), '-'));
        return \Gov2lib\XLSXWriter::sanitize_filename("sdi-sumenep-{$id}-" . substr($slug, 0, 60) . ".{$ext}");
    }
}
