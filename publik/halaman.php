<?php namespace App\publik;

/**
 * Halaman publik portal Satu Data (#11221) — tema `publik-sdi-sumenep` (phpVB core/template), kerangka dari
 * bootstrap:hasil/tema/publik-sdi-sumenep/app. App ini terpisah dari app sdi supaya template-nya bisa beda
 * (body.html extends "@publik-sdi-sumenep/layout.html"); di sumenepkab.gov3.id menjadi domain default ("/"),
 * app pengelola tetap /sdi. Sengaja TANPA authenticate(): terbuka tanpa login. Tanpa Vue, tanpa DB.
 * Teks + data per tenant di json/{tenant}/; portal tanpa folder itu → 404. Data live = snapshot yang dibangkitkan admin di
 * app sdi (pemanfaatan::bangkitkanPublik, sumber sama dengan dashboard /sdi): ringkasan, sektoral, dataset, insight,
 * infografis, publikasi (+ berkas CSV /publik/unduh/{nama}), statistik kaki halaman; belum ada → JSON statik contoh.
 */
class halaman {
    function __construct () {
    }

    /** Beranda, sekaligus endpoint data: /publik/data/{name} → JSON statik dari json/{tenant}/.
     *  "/" untuk akun yang sudah login → /sdi: framework selalu kembali ke "/" sesudah login Beo
     *  (gov2login createSession), padahal pengguna yang login mencari app pengelola. /publik tetap terbuka. */
    function index ($payload=[]) {
        global $self;
        if (!empty($payload['name'])) { $this->data($payload['name']); return; }
        if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/' && !empty($self->ses->val['account_id'])) {
            header('Location: /sdi');
            exit;
        }
        $this->render('index.html', 'beranda', 'index');
    }

    function dataset ($payload=[])  { $this->render('dataset.html', 'dataset', 'dataset'); }
    function insight ($payload=[])  { $this->render('insight.html', 'insight', 'insight'); }
    function publikasi ($payload=[]) { $this->render('publikasi.html', 'publikasi', 'publikasi'); }
    function tentang ($payload=[])  { $this->render('tentang.html', 'tentang', null); }

    /** GET /publik/unduh/{nama}.csv — berkas publikasi dari snapshot (katalog per OPD, tabel indikator per tema). */
    function unduh ($payload=[]) {
        global $self;
        $f = $self->portalData() !== null ? $self->unduhan((string) ($payload['name'] ?? '')) : '';
        if ($f === '') { http_response_code(404); header('Content-Type: application/json'); echo '{"error":"berkas tidak ditemukan"}'; exit; }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($f) . '"');
        header('Content-Length: ' . filesize($f));
        header('Cache-Control: public, max-age=300');
        readfile($f);
        exit;
    }

    /** Halaman 404 bergaya portal (opsional; error dispatcher tetap memakai errorLayout cube). */
    function galat ($payload=[]) {
        http_response_code(404);
        $this->render('galat404.html', '', null);
    }

    private function render ($mvc, $menuAktif, $js) {
        global $self,$doc;
        $portal = $self->portalData();
        if ($portal === null) {
            $doc->error('RouteNotFound', 'Halaman publik belum disiapkan untuk portal ini.');
            return;
        }
        if (!empty($self->ses->val['account_id'])) {
            /* sudah login: tombol Masuk → nama akun (JWT Gov2Session) yang membuka app pengelola */
            $portal['urlMasuk'] = '/sdi';
            $nama = trim((string) ($self->ses->val['fullname'] ?? '')) ?: trim((string) ($self->ses->val['email'] ?? ''));
            $portal['akun'] = ['nama' => $nama !== '' ? $nama : 'Akun saya', 'url' => '/sdi'];
        }
        $live = $self->snapshot('beranda');
        if ($live && !empty($portal['catatanLive'])) {
            $t = strtotime((string) ($live['snapshot']['dibuat_pada'] ?? '')) ?: time();
            $bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            $portal['catatanContoh'] = str_replace('{tanggal}', date('j', $t).' '.$bulan[date('n', $t) - 1].' '.date('Y', $t), $portal['catatanLive']);
        }
        if (!empty($live['statistik'])) {
            $portal['statistik'] = $live['statistik'];  /* kaki halaman: total dilihat/diunduh (statistik_akses) */
        }
        $doc->body("pageTitle", $portal['judul'].' - '.$portal['brand']);
        $doc->body("portal", $portal);
        $doc->body("menuAktif", $menuAktif);
        $doc->body("halamanJS", $js);
        $self->content($mvc);
    }

    /** Sajikan JSON app: snapshot live dari app sdi bila ada (beranda = JSON statik + kunci live, infografis disusun dari
     *  indikator live + gaya kartu statik; publikasi = url berkas diberi awalan /{app}/unduh/; lainnya live utuh), selain itu
     *  JSON statik (Gov2lib\fileSource: allowlist format, filename pattern, containment, size cap, folder tenant lebih dulu).
     *  Tanpa portal.json tenant → 404. */
    private function data ($name) {
        global $self,$doc;
        $ada = $self->portalData() !== null;
        $info = $ada ? \Gov2lib\fileSource::forApp($doc->pageID)->resolve('json', $name) : null;
        $live = $ada ? $self->snapshot($name) : null;
        if (!$info && !$live) { http_response_code(404); header('Content-Type: application/json'); echo '{"error":"data tidak ditemukan"}'; exit; }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        if (!$live) { echo $info['content']; exit; }
        $statik = $info ? (json_decode($info['content'], true) ?: []) : [];
        if ($name === 'beranda') {
            $out = array_replace($statik, $live);
            if (!empty($live['indikator'])) { $out['infografis'] = $this->infografis($live['indikator'], $statik); }
            unset($out['indikator'], $out['infografisGaya'], $out['statistik']);
        } elseif ($name === 'publikasi') {
            $out = $live;
            foreach ($out['dok'] as &$d) { $d[8] = $d[8] === '' ? '' : "/{$doc->pageID}/unduh/{$d[8]}"; }
            unset($d);
        } else {
            $out = $live;
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit; /* hentikan pipeline render — bila tidak, layout HTML ikut tercetak */
    }

    /** Kartu infografis beranda (kontrak index.js: grad, ikon, topik, judul, sub, url) dari capaian terakhir per tema.
     *  Gaya per tema (warna, label topik) = infografisGaya di beranda.json tenant; ikon = ikon kategori tema yang sama. */
    private function infografis (array $indikator, array $statik) {
        global $doc;
        $gaya = $statik['infografisGaya'] ?? [];
        $ikon = [];
        foreach ($statik['kategori'] ?? [] as $c) { $ikon[basename((string) $c['url'])] = $c['ikon']; }
        $fmt = function ($v) { $s = number_format(abs($v), 2, ',', '.'); return ($v < 0 ? '−' : '') . rtrim(rtrim($s, '0'), ','); };
        $out = [];
        foreach ($indikator as $x) {
            $g = ($gaya[$x['tema']] ?? []) + ($gaya['default'] ?? []) + ['grad' => ['#23405f', '#4f7cac']];
            $sub = $fmt($x['nilai']) . ' ' . mb_strtolower($x['satuan']) . ' (' . $x['tahun'] . ')';
            if ($x['delta'] !== null && $x['tahun_sebelum']) {
                $sub .= ' · ' . ($x['delta'] == 0 ? 'tetap' : ($x['delta'] > 0 ? 'naik ' : 'turun ') . $fmt(abs($x['delta']))) . ' dari ' . $x['tahun_sebelum'];
            }
            $out[] = [
                'grad' => $g['grad'], 'ikon' => $ikon[$x['tema']] ?? 'ins', 'topik' => $g['topik'] ?? $x['topik'],
                'judul' => $x['nama'], 'sub' => $sub . ' · ' . $x['opd'],
                'url' => $x['k'] !== '' ? "/{$doc->pageID}/insight#in-{$x['k']}" : "/sdi/pemanfaatan/index/{$x['tema']}",
            ];
        }
        return $out;
    }
}
