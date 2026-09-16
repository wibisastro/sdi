<?php namespace App\sdi;

/**
 * Agen — pertukaran identitas kancil/gov3code → sesi portal (dipakai MCP gov3sdi).
 *
 * POST /sdi/agen  {"cmd":"sesi","email":"...","session":"ses_..."}  + header X-Sdi-Agen-Secret
 *   → {"token": <JWT Gov2Session>, "exp": ..., "csrf": ..., "member": {...}}
 *
 * Token = JWT HS256 dengan $publickey server, klaim persis seperti hasil login Beo + authenticate()
 * (account_id, fullname, email, id, userRole, status, ...) sehingga controller memperlakukannya
 * seperti pengguna itu login di browser. Tidak ada authenticate() di sini (pemanggil bukan
 * browser); gerbangnya rahasia bersama (env SDI_AGEN_SECRET atau berkas xml/agen.secret, tidak
 * di-commit). Tanpa rahasia terkonfigurasi → 503 (fitur mati). Semua penolakan fail-closed.
 * Hanya member yang SUDAH terdaftar (pernah login Beo ke portal) yang bisa ditukar; tidak ada
 * pembuatan member baru dari jalur ini.
 *
 * Rujukan: rencana/gov3sdi-mcp.md (repo sdi) — desain identitas B' #10842 (lebah-user mode venue).
 */
class agen extends \Gov2lib\api {

    function __construct() {
        global $self;
        $self->takeAll("components");
        parent::__construct();
    }

    /** GET /sdi/agen/ping — cek hidup + apakah rahasia terpasang (tanpa membocorkan nilainya). */
    function ping() {
        return [
            'status' => 'ok',
            'app' => 'sdi',
            'agen' => 'gov3sdi',
            'secret_configured' => $this->secret() !== '',
            'server' => $_SERVER['SERVER_NAME'] ?? '',
        ];
    }

    /** POST cmd=sesi — email → JWT Gov2Session member portal. */
    function sesi($vars) {
        global $self, $publickey;

        $secret = $this->secret();
        if ($secret === '') {
            return $this->tolak(503, 'AgenDisabled', 'SDI_AGEN_SECRET / xml/agen.secret belum dikonfigurasi');
        }
        $given = trim((string) ($_SERVER['HTTP_X_SDI_AGEN_SECRET'] ?? ''));
        if ($given === '' || !hash_equals($secret, $given)) {
            $this->audit('deny:BadSecret', $vars);
            return $this->tolak(403, 'BadSecret', 'X-Sdi-Agen-Secret tidak cocok');
        }

        $email = strtolower(trim((string) ($vars['email'] ?? '')));
        $sesi = trim((string) ($vars['session'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->tolak(422, 'EmailInvalid', 'email pemilik sesi kancil wajib dan harus valid');
        }
        if ($sesi === '') {
            return $this->tolak(422, 'SessionRequired', 'session (X-Gov3-Session kancil) wajib untuk audit');
        }

        $rows = $self->cariMember($email);
        if (count($rows) === 0) {
            $this->audit('deny:NoBecikAccount', $vars);
            return $this->tolak(404, 'NoBecikAccount', "tidak ada member portal dengan email {$email} — pengguna harus login sekali ke portal (SSO Beo) agar terdaftar");
        }
        if (count($rows) > 1) {
            $this->audit('deny:AmbiguousAccount', $vars);
            return $this->tolak(409, 'AmbiguousAccount', "email {$email} cocok dengan " . count($rows) . " member — rapikan tabel member dulu");
        }
        $m = $rows[0];
        if (($m['status'] ?? 'active') === 'suspended') {
            $this->audit('deny:Suspended', $vars, $m);
            return $this->tolak(403, 'Suspended', 'akun portal terblokir, hubungi Admin');
        }
        if (($m['status'] ?? 'active') === 'pending') {
            $this->audit('deny:Pending', $vars, $m);
            return $this->tolak(403, 'Pending', 'akun portal belum aktif');
        }

        $ttl = (int) ($vars['ttl'] ?? 0);
        if ($ttl <= 0 || $ttl > 24 * 3600) { $ttl = 8 * 3600; }
        $now = time();
        // Klaim = hasil login Beo (gov2login createSession) + yang ditambahkan authenticate()
        $claims = [
            'account_id'   => (int) $m['account_id'],
            'fullname'     => (string) $m['fullname'],
            'email'        => (string) $m['email'],
            'facebook'     => null,
            'photourl'     => null,
            'ssokey'       => '',
            'id'           => (int) $m['id'],
            'userRole'     => (string) $m['role'],
            'status'       => (string) $m['status'],
            'created_at'   => (string) $m['created_at'],
            'lastlogin_at' => (string) $m['lastlogin_at'],
            'counter'      => (int) $m['counter'],
            'pageID'       => 'sdi',
            'iat'          => $now,
            'exp'          => $now + $ttl,
            'agen'         => 'gov3sdi',
            'agen_session' => substr($sesi, 0, 64),
        ];
        $token = \Firebase\JWT\JWT::encode($claims, $publickey, 'HS256');
        // Token CSRF stateless framework (core/lib/csrf.php) — dipakai endpoint gov2option ber-guard
        $csrf = hash_hmac('sha256', 'gov2csrf.v2|' . $claims['account_id'], (string) $publickey);

        $this->audit('allow', $vars, $m);
        return [
            'token'  => $token,
            'exp'    => $claims['exp'],
            'csrf'   => $csrf,
            'member' => [
                'id' => (int) $m['id'], 'account_id' => (int) $m['account_id'], 'fullname' => $m['fullname'],
                'email' => $m['email'], 'role' => $m['role'], 'status' => $m['status'],
            ],
        ];
    }

    private function secret(): string {
        $env = trim((string) getenv('SDI_AGEN_SECRET'));
        if ($env !== '') { return $env; }
        $file = __DIR__ . '/xml/agen.secret';
        if (is_readable($file)) { return trim((string) file_get_contents($file)); }
        return '';
    }

    private function tolak(int $status, string $code, string $msg): array {
        http_response_code($status);
        return ['error' => $code, 'message' => $msg, 'class' => 'is-danger', 'notification' => "{$code}: {$msg}"];
    }

    private function audit(string $hasil, array $vars, array $m = []): void {
        error_log(json_encode([
            'ev' => 'sdi.agen.sesi', 'hasil' => $hasil,
            'email' => strtolower(trim((string) ($vars['email'] ?? ''))),
            'session' => substr((string) ($vars['session'] ?? ''), 0, 64),
            'klien' => (string) ($vars['klien'] ?? ''),
            'uid' => $m['id'] ?? null, 'role' => $m['role'] ?? null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]));
    }
}
