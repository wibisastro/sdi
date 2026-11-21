<?php
/**
 * Uji aturan murni model\penugasan SDI (port aisakip tests/penugasan_test.php) tanpa framework/DB:
 *   php tests/penugasan_test.php
 * Aturan SDI dikunci di sini — ubah tes hanya bila aturannya berubah:
 *   - webmaster = akses semua; admin TANPA penugasan = akses semua (Walidata Daerah);
 *     admin ber-penugasan = Walidata Pendukung (terbatas penugasannya).
 *   - member ber-penugasan = produsen; member tanpa penugasan = pengguna.
 *   - satu akun satu penugasan instansi dan satu wilayah; data boleh banyak.
 *   - tulis (tag/lepas/ubah role) hanya webmaster.
 */
namespace Gov2lib { if (!class_exists(document::class)) { class document {} } }

namespace {
require __DIR__ . '/../model/penugasan.php';
use App\sdi\model\penugasan as P;

$gagal = 0;
function cek (string $nama, bool $ok, $info = null): void {
    global $gagal;
    if (!$ok) { $gagal++; echo "GAGAL: {$nama} " . json_encode($info, JSON_UNESCAPED_UNICODE) . "\n"; }
}

// --- hitungAkses
$a = P::hitungAkses('webmaster', [], []);
cek('webmaster = semua', $a['semua'] && $a['slug'] === ['*'] && $a['peran'] === 'manager', $a);
$a = P::hitungAkses('admin', [], []);
cek('admin tanpa penugasan = walidata daerah (semua)', $a['semua'] && $a['peran'] === 'walidata_daerah', $a);
$a = P::hitungAkses('admin', ['diskominfo', 'Diskominfo'], []);
cek('admin ber-penugasan = pendukung, dedupe', !$a['semua'] && $a['slug'] === ['diskominfo'] && $a['peran'] === 'walidata_pendukung', $a);
$a = P::hitungAkses('admin', ['setda'], ['352901']);
cek('admin instansi + wilayah digabung', !$a['semua'] && $a['slug'] === ['setda', '352901'] && $a['peran'] === 'walidata_pendukung', $a);
cek('jejak dari', $a['dari'] === ['instansi' => ['setda'], 'wilayah' => ['352901'], 'data' => []], $a['dari']);
$a = P::hitungAkses('member', ['kec-ambunten'], []);
cek('member ber-OPD = produsen', !$a['semua'] && $a['slug'] === ['kec-ambunten'] && $a['peran'] === 'produsen', $a);
$a = P::hitungAkses('member', [], []);
cek('member tanpa penugasan = pengguna (tanpa akses)', !P::punyaAkses($a) && $a['peran'] === 'pengguna', $a);
$a = P::hitungAkses('guest', ['setda'], ['352901']);
cek('guest ber-tag = tanpa akses (role turun ke guest)', !P::punyaAkses($a) && $a['peran'] === '', $a);
$a = P::hitungAkses('member', [], [], ['data-15']);
cek('penugasan data dicatat di dari.data, tidak membuka konteks', !P::punyaAkses($a) && $a['dari']['data'] === ['data-15'], $a);
cek('bolehSlug', P::bolehSlug(P::hitungAkses('admin', ['setda'], []), 'SETDA') && !P::bolehSlug(P::hitungAkses('admin', ['setda'], []), 'bappeda'));
cek('slug tak sah dibuang', P::hitungAkses('member', ['x y', ''], [])['slug'] === []);

// --- slugAkses (topbar)
cek('topbar: slug penugasan member', P::slugAkses(P::hitungAkses('member', ['kec-ambunten'], [])) === ['kec-ambunten']);
cek('topbar: akses semua = tanpa batas', P::slugAkses(P::hitungAkses('webmaster', [], [])) === null && P::slugAkses(P::hitungAkses('admin', [], [])) === null);
cek('topbar: tanpa akses = kosong (panel dikunci)', P::slugAkses(P::hitungAkses('guest', ['setda'], [])) === []);

// --- alasanTolakTag
cek('admin tidak boleh menugaskan', P::alasanTolakTag('admin', 'member', 'active', 'instansi', 'setda', []) !== null);
cek('akun nonaktif', P::alasanTolakTag('webmaster', 'admin', 'suspended', 'instansi', 'setda', []) !== null);
cek('target guest ditolak', str_contains((string) P::alasanTolakTag('webmaster', 'guest', 'active', 'instansi', 'setda', []), 'naikkan role'));
$ada = [['jenis' => 'instansi', 'slug' => 'bappeda', 'nama' => 'Bappeda']];
$t = P::alasanTolakTag('webmaster', 'member', 'active', 'instansi', 'setda', $ada);
cek('satu akun satu OPD, pesan sebut OPD lama', str_contains((string) $t, 'Bappeda'), $t);
cek('admin juga satu OPD (sesi satu konteks)', P::alasanTolakTag('webmaster', 'admin', 'active', 'instansi', 'setda', $ada) !== null);
cek('tag ulang simpul sama boleh (idempoten di tag())', P::alasanTolakTag('webmaster', 'member', 'active', 'instansi', 'bappeda', $ada) === null);
cek('OPD + wilayah boleh bersamaan', P::alasanTolakTag('webmaster', 'member', 'active', 'wilayah', '352901', $ada) === null);
$adaW = [['jenis' => 'wilayah', 'slug' => '352901', 'nama' => 'Kecamatan Kota Sumenep']];
cek('satu akun satu wilayah', P::alasanTolakTag('webmaster', 'member', 'active', 'wilayah', '352902', $adaW) !== null);
cek('penugasan data boleh banyak', P::alasanTolakTag('webmaster', 'member', 'active', 'data', 'data-15', [['jenis' => 'data', 'slug' => 'data-12', 'nama' => 'D']]) === null);

// --- alasanTolakRole
cek('role hanya webmaster', P::alasanTolakRole('admin', 'guest', 'member', []) !== null);
cek('webmaster tidak diubah lewat penugasan', P::alasanTolakRole('webmaster', 'webmaster', 'admin', []) !== null);
cek('role tak dikenal', P::alasanTolakRole('webmaster', 'guest', 'owner', []) !== null);
cek('turun ke guest dgn tag ditolak', P::alasanTolakRole('webmaster', 'member', 'guest', [['slug' => 'setda']]) !== null);
cek('guest → admin boleh', P::alasanTolakRole('webmaster', 'guest', 'admin', []) === null);
cek('admin → member dgn 1 tag boleh', P::alasanTolakRole('webmaster', 'admin', 'member', [['slug' => 'setda']]) === null);

echo $gagal ? "{$gagal} uji gagal\n" : "semua uji lulus\n";
exit($gagal ? 1 : 0);
}
