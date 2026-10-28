<?php namespace App\publik;

/**
 * Halaman publik portal Satu Data (#11221) — tema `publik-sdi-sumenep` (phpVB core/template), kerangka dari
 * bootstrap:hasil/tema/publik-sdi-sumenep/app. App ini terpisah dari app sdi supaya template-nya bisa beda
 * (body.html extends "@publik-sdi-sumenep/layout.html"); di sumenepkab.gov3.id menjadi domain default ("/"),
 * app pengelola tetap /sdi. Sengaja TANPA authenticate(): terbuka tanpa login. Tanpa Vue, tanpa DB.
 * Teks + data per tenant di json/{tenant}/; portal tanpa folder itu → 404. Data live (ringkasan, sektoral, dataset) =
 * snapshot yang dibangkitkan admin di app sdi (pemanfaatan::bangkitkanPublik); belum ada → JSON statik contoh.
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
            $portal['urlMasuk'] = '/sdi';  /* sudah login: tombol Masuk langsung ke app pengelola */
        }
        $live = $self->snapshot('beranda');
        if ($live && !empty($portal['catatanLive'])) {
            $t = strtotime((string) ($live['snapshot']['dibuat_pada'] ?? '')) ?: time();
            $bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            $portal['catatanContoh'] = str_replace('{tanggal}', date('j', $t).' '.$bulan[date('n', $t) - 1].' '.date('Y', $t), $portal['catatanLive']);
        }
        $doc->body("pageTitle", $portal['judul'].' - '.$portal['brand']);
        $doc->body("portal", $portal);
        $doc->body("menuAktif", $menuAktif);
        $doc->body("halamanJS", $js);
        $self->content($mvc);
    }

    /** Sajikan JSON app: snapshot live dari app sdi bila ada (beranda = JSON statik + kunci live ringkasan/sektoral;
     *  dataset = live utuh), selain itu JSON statik (Gov2lib\fileSource: allowlist format, filename pattern, containment,
     *  size cap, folder tenant lebih dulu). Tanpa portal.json tenant → 404. */
    private function data ($name) {
        global $self,$doc;
        $ada = $self->portalData() !== null;
        $info = $ada ? \Gov2lib\fileSource::forApp($doc->pageID)->resolve('json', $name) : null;
        $live = $ada ? $self->snapshot($name) : null;
        if (!$info && !$live) { http_response_code(404); header('Content-Type: application/json'); echo '{"error":"data tidak ditemukan"}'; exit; }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        if ($live) {
            $statik = $info ? (json_decode($info['content'], true) ?: []) : [];
            echo json_encode($name === 'beranda' ? array_replace($statik, $live) : $live, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            echo $info['content'];
        }
        exit; /* hentikan pipeline render — bila tidak, layout HTML ikut tercetak */
    }
}
