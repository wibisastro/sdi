<?php
/**
 * Uji pustaka lib/Aritmetika, lib/BerkasAman, dan aturan murni lib/PenjagaData tanpa framework/DB:
 *   php tests/keamanan_lib_test.php
 * Aturan akses dikunci di sini — ubah tes hanya bila aturannya berubah (lihat docblock PenjagaData).
 */
namespace Gov2lib { if (!class_exists(crudHandler::class)) { class crudHandler {} } }

namespace {
require __DIR__ . '/../lib/Aritmetika.php';
require __DIR__ . '/../lib/BerkasAman.php';
require __DIR__ . '/../lib/PenjagaData.php';
require __DIR__ . '/../model/index.php';

use App\sdi\lib\Aritmetika as A;
use App\sdi\lib\BerkasAman as B;
use App\sdi\lib\PenjagaData as P;

$gagal = 0;
$jumlah = 0;
function cek (string $nama, bool $ok, $info = null): void {
    global $gagal, $jumlah;
    $jumlah++;
    if (!$ok) { $gagal++; echo "GAGAL: {$nama} " . json_encode($info, JSON_UNESCAPED_UNICODE) . "\n"; }
}
function hampir (?float $a, float $b): bool { return $a !== null && abs($a - $b) < 1e-9; }

// ------------------------------------------------------------------ Aritmetika
cek('angka & presedensi', hampir(A::coba('2 + 3 * 4'), 14.0));
cek('kurung', hampir(A::coba('(2 + 3) * 4'), 20.0));
cek('unari', hampir(A::coba('-2 * -(3)'), 6.0));
cek('pangkat asosiatif kanan', hampir(A::coba('2 ** 3 ** 2'), 512.0));
cek('modulo', hampir(A::coba('10 % 4'), 2.0));
cek('desimal', hampir(A::coba('.5 + 1.25'), 1.75));
cek('referensi', hampir(A::coba('(#12 / #13) * 100', ['12' => 40, '13' => 80]), 50.0));
cek('referensi berawalan sama tidak tertukar', hampir(A::coba('#1 + #12', ['1' => 1, '12' => 100]), 101.0));
cek('fungsi daftar putih', hampir(A::coba('max(#1, 3) + round(2.567, 2) + abs(-1)', ['1' => 2]), 3 + 2.57 + 1));
cek('pembagian nol = null', A::coba('#1 / #2', ['1' => 1, '2' => 0]) === null);
cek('modulo nol = null', A::coba('5 % 0') === null);
cek('referensi tanpa nilai = null', A::coba('#1 + #2', ['1' => 1]) === null);
cek('nilai referensi bukan angka = null', A::coba('#1', ['1' => 'abc']) === null);
foreach ([
    'phpinfo()', 'system("id")', '`id`', '$x', '1;2', '1 ? 2 : 3', 'exec(1)', '"a"', "1\n;phpinfo()",
    '1 +', '(1', '1)', '1 2', '#', 'max()', 'round(1,2,3)', 'abs(1,2)', '1 ^ 2', '1 // 2', 'PHP_EOL',
] as $jahat) {
    cek("ditolak: {$jahat}", A::coba($jahat) === null);
}
cek('terlalu panjang ditolak', A::coba(str_repeat('1+', 1100) . '1') === null);
cek('terlalu bersarang ditolak', A::coba(str_repeat('(', 100) . '1' . str_repeat(')', 100)) === null);
cek('sah: rumus normal', A::sah('(#10 + #11) / #12 * 100'));
cek('sah: kosong', A::sah(''));
cek('sah: referensi pembagi nol tetap sah', A::sah('#1 / (#2 - #2)'));
cek('tidak sah: kode', !A::sah('#1 + system("id")'));
cek('tidak sah: titik koma', !A::sah('#1; #2'));
cek('referensi()', A::referensi('#3 + #1 * #3') === ['3', '1']);

// ------------------------------------------------------------------ BerkasAman
cek('segmenId angka', B::segmenId('123') === '123' && B::segmenId(7) === '7');
foreach (['0', '-1', '../1', '1/..', '1a', '', ' ', '01', '1e3', '١٢', "1\0"] as $x) {
    cek('segmenId tolak ' . json_encode($x), B::segmenId($x) === null);
}
cek('namaSah biasa', B::namaSah('12_34_peta-desa.kml') && B::namaSah('data (1).csv'));
foreach (['', '.', '..', '../x', 'a/b', 'a\\b', ".htaccess", "a\0b", "a\nb", str_repeat('a', 256)] as $x) {
    cek('namaSah tolak ' . json_encode($x), !B::namaSah($x));
}
cek('namaUnggahan rapi', B::namaUnggahan('Peta Desa_Baru.KML', B::EKSTENSI_PRODUSEN) === 'peta-desa-baru.kml');
cek('namaUnggahan buang awalan angka', B::namaUnggahan('12-34-peta.csv', B::EKSTENSI_PRODUSEN) === 'peta.csv');
cek('namaUnggahan buang jalur', B::namaUnggahan('../../etc/x.csv', B::EKSTENSI_PRODUSEN) === 'x.csv');
cek('namaUnggahan buang titik depan', B::namaUnggahan('..x.kml', B::EKSTENSI_PRODUSEN) === 'x.kml');
cek('namaUnggahan tolak ekstensi', B::namaUnggahan('shell.php', B::EKSTENSI_PRODUSEN) === null);
cek('namaUnggahan tolak ekstensi ganda', B::namaUnggahan('x.php.kml', B::EKSTENSI_PRODUSEN) === 'x.php.kml'
    && B::namaUnggahan('x.kml.php', B::EKSTENSI_PRODUSEN) === null);
cek('namaUnggahan tolak tanpa nama', B::namaUnggahan('.kml', B::EKSTENSI_PRODUSEN) === null);

$akar = sys_get_temp_dir() . '/sdi_berkas_' . bin2hex(random_bytes(4));
mkdir("$akar/12", 0775, true);
file_put_contents("$akar/12/a.kml", 'x');
file_put_contents(dirname($akar) . '/rahasia_' . basename($akar), 'y');
@symlink(dirname($akar), "$akar/12/keluar");
cek('resolusi di dalam akar', B::resolusi($akar, '12', 'a.kml') === realpath("$akar/12/a.kml"));
cek('resolusi tidak ada = null', B::resolusi($akar, '12', 'b.kml') === null);
cek('resolusi keluar akar = null', B::resolusi($akar, '12', '../../rahasia_' . basename($akar)) === null);
cek('resolusi komponen .. = null', B::resolusi($akar, '..', 'rahasia_' . basename($akar)) === null);
cek('resolusi symlink keluar = null', !is_link("$akar/12/keluar") || B::resolusi($akar, '12', 'keluar', 'rahasia_' . basename($akar)) === null);
cek('resolusi akar sendiri = null', B::resolusi($akar) === null);
cek('direktori baru di dalam akar', B::direktori($akar, '99') === realpath("$akar/99"));
cek('direktori keluar akar = null', B::direktori($akar, '..') === null && B::direktori($akar, 'a/b') === null);
cek('direktori lewat symlink keluar = null', !is_link("$akar/12/keluar") || B::direktori($akar, '12', 'keluar') === null);
@unlink("$akar/12/keluar");
@unlink("$akar/12/a.kml");
@rmdir("$akar/12");
@rmdir("$akar/99");
@rmdir($akar);
@unlink(dirname($akar) . '/rahasia_' . basename($akar));

// ------------------------------------------------------------------ PenjagaData (aturan murni)
$akses = fn (string $role, ?array $inst = null, array $data = [], ?array $wil = null, string $akun = '123')
    => ['akun' => $akun, 'role' => $role, 'instansi' => $inst, 'data' => $data, 'wilayah' => $wil];
$opd = fn (int $id, string $portal = 'dinkes', int $kec = 0) => ['id' => $id, 'portal' => $portal, 'wilayah_id' => $kec];
$dd = fn (int $id, int $opdId, string $sifat = 'Tertutup', string $tingkat = 'kabupaten')
    => ['id' => $id, 'opd_id' => $opdId, 'sifat' => $sifat, 'tingkat_produsen' => $tingkat];
$kab = ['id' => 3529, 'parent_id' => 35, 'level_label' => 'kabupaten'];
$kec = ['id' => 500, 'parent_id' => 3529, 'level_label' => 'kecamatan'];
$kecLain = ['id' => 501, 'parent_id' => 3529, 'level_label' => 'kecamatan'];
$desa = ['id' => 9000, 'parent_id' => 500, 'level_label' => 'kelurahan'];

$anonim = $akses('', null, [], null, '');
cek('anonim lihat Terbuka', P::putuskanLihat($anonim, $dd(1, 5, 'Terbuka')));
cek('anonim tidak lihat Terbatas', !P::putuskanLihat($anonim, $dd(1, 5, 'Terbatas')));
cek('anonim tidak lihat Tertutup', !P::putuskanLihat($anonim, $dd(1, 5)));
cek('guest tidak lihat Terbatas', !P::putuskanLihat($akses('guest'), $dd(1, 5, 'Terbatas')));
cek('member lihat Terbatas', P::putuskanLihat($akses('member'), $dd(1, 5, 'Terbatas')));
cek('pengguna data tidak lihat Tertutup', !P::putuskanLihat($akses('member'), $dd(1, 5)));
cek('produsen lihat Tertutup miliknya', P::putuskanLihat($akses('member', $opd(5)), $dd(1, 5)));
cek('produsen tidak lihat Tertutup instansi lain', !P::putuskanLihat($akses('member', $opd(6)), $dd(1, 5)));
cek('penugasan data lihat Tertutup', P::putuskanLihat($akses('member', null, [1]), $dd(1, 5)));
cek('walidata pendukung tidak lihat Tertutup lain', !P::putuskanLihat($akses('admin', $opd(6)), $dd(1, 5)));
cek('walidata daerah lihat semua', P::putuskanLihat($akses('admin'), $dd(1, 5)));
cek('pembina lihat semua', P::putuskanLihat($akses('admin', $opd(42, 'bps')), $dd(1, 5)));
cek('webmaster lihat semua', P::putuskanLihat($akses('webmaster', $opd(6)), $dd(1, 5)));
cek('sifat kosong = tertutup', !P::putuskanLihat($akses('member'), ['id' => 1, 'opd_id' => 5, 'sifat' => null]));

cek('anonim tidak tulis', !P::putuskanTulis($anonim, $dd(1, 5), $kab));
cek('guest tidak tulis', !P::putuskanTulis($akses('guest', $opd(5)), $dd(1, 5), $kab));
cek('pengguna data tidak tulis', !P::putuskanTulis($akses('member'), $dd(1, 5), $desa));
cek('produsen tulis miliknya', P::putuskanTulis($akses('member', $opd(5)), $dd(1, 5), $desa));
cek('produsen tidak tulis instansi lain', !P::putuskanTulis($akses('member', $opd(6)), $dd(1, 5), $desa));
cek('penugasan data tulis', P::putuskanTulis($akses('member', null, [1]), $dd(1, 5), $desa));
cek('penugasan data tidak tulis data lain', !P::putuskanTulis($akses('member', null, [2]), $dd(1, 5), $desa));
cek('penugasan wilayah kec: data non-kabupaten di desanya', P::putuskanTulis(
    $akses('member', null, [], ['id' => 500, 'level' => 'kecamatan']), $dd(1, 5, 'Tertutup', 'kecamatan'), $desa));
cek('penugasan wilayah kec: bukan data tingkat kabupaten', !P::putuskanTulis(
    $akses('member', null, [], ['id' => 500, 'level' => 'kecamatan']), $dd(1, 5), $desa));
cek('penugasan wilayah kec: bukan kecamatan lain', !P::putuskanTulis(
    $akses('member', null, [], ['id' => 500, 'level' => 'kecamatan']), $dd(1, 5, 'Tertutup', 'kecamatan'), $kecLain));
cek('penugasan wilayah tanpa wilayah tujuan = tolak', !P::putuskanTulis(
    $akses('member', null, [], ['id' => 500, 'level' => 'kecamatan']), $dd(1, 5, 'Tertutup', 'kecamatan'), null));
$opKec = $akses('member', $opd(77, 'kec-a', 500));
cek('operator kecamatan: data kecamatan bersama di kecamatannya', P::putuskanTulis($opKec, $dd(1, 5, 'Tertutup', 'kecamatan'), $kec, true));
cek('operator kecamatan: data khas instansinya', P::putuskanTulis($opKec, $dd(1, 77, 'Tertutup', 'kecamatan'), $desa, false));
cek('operator kecamatan: bukan data khas kecamatan lain', !P::putuskanTulis($opKec, $dd(1, 78, 'Tertutup', 'kecamatan'), $kec, false));
cek('operator kecamatan: bukan kecamatan lain', !P::putuskanTulis($opKec, $dd(1, 5, 'Tertutup', 'kecamatan'), $kecLain, true));
cek('operator kecamatan: bukan tingkat kabupaten', !P::putuskanTulis($opKec, $dd(1, 77), $kec, false));
cek('operator kecamatan: bukan wilayah kabupaten', !P::putuskanTulis($opKec, $dd(1, 77, 'Tertutup', 'kecamatan'), $kab, false));
cek('walidata pendukung tulis instansinya', P::putuskanTulis($akses('admin', $opd(5)), $dd(1, 5), $kab));
cek('walidata pendukung tidak tulis instansi lain', !P::putuskanTulis($akses('admin', $opd(6)), $dd(1, 5), $kab));
cek('walidata daerah tulis semua', P::putuskanTulis($akses('admin'), $dd(1, 5), $kab));
cek('pembina tulis lintas instansi', P::putuskanTulis($akses('member', $opd(42, 'bps')), $dd(1, 5), $kab));
cek('webmaster tulis semua', P::putuskanTulis($akses('webmaster'), $dd(1, 5), null));

echo $gagal ? "{$gagal} dari {$jumlah} cek GAGAL\n" : "OK {$jumlah} cek\n";
exit($gagal ? 1 : 0);
}
