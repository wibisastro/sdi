<?php
/**
 * Uji fetchDataset() model perdataset + dataset SDI (#11718) tanpa framework/DB:
 *   php tests/perdataset_fetch_test.php
 * Aturan yang dikunci di sini — ubah tes hanya bila aturannya berubah:
 *   - $ids kosong tidak pernah dikirim ke SQL (dulu "IN ()" -> MeekroDBException -> 500
 *     di pemanggil tanpa try/catch, mis. getDataWebgrid);
 *   - setiap id yang diminta SELALU punya kunci hasil (isi [] bila tidak ada baris dataset
 *     di level itu) — dulu kuncinya hilang sehingga $dataset[$id] = null dan array_filter()
 *     di controller melempar TypeError -> 500 "An error occurred processing your request";
 *   - galat DB tidak lepas: dicatat lewat exceptionHandler dan hasil tetap berbentuk peta aman.
 */
namespace Gov2lib {
    if (!class_exists(crudHandler::class)) {
        class crudHandler
        {
            public $tbl;
            public array $galat = [];

            public function exceptionHandler(string $pesan): void
            {
                $this->galat[] = $pesan;
            }
        }
    }
}

namespace Gov2lib\Traits {
    if (!trait_exists(FilterPanel::class)) {
        trait FilterPanel
        {
            public function filterWhere(string $instance = '')
            {
                return [];
            }
        }
    }
}

namespace {
    if (!class_exists(MeekroDBException::class)) {
        class MeekroDBException extends \Exception {}
    }

    /** Pengganti \DB: merekam kueri, mengembalikan baris, atau melempar galat. */
    class DB
    {
        public static array $kueri = [];
        public static array $baris = [];
        public static bool $galat = false;

        public static function reset(): void
        {
            self::$kueri = [];
            self::$baris = [];
            self::$galat = false;
        }

        public static function query(string $query, ...$args): array
        {
            self::$kueri[] = $query;
            if (self::$galat) {
                throw new \MeekroDBException('galat uji: sintaks SQL');
            }
            return self::$baris;
        }
    }

    require __DIR__ . '/../lib/TelaahTrait.php';
    require __DIR__ . '/../lib/FilterReferensiOptions.php';
    require __DIR__ . '/../model/perdataset.php';
    require __DIR__ . '/../model/dataset.php';

    use App\sdi\model\perdataset as Perdataset;
    use App\sdi\model\dataset as Dataset;

    $gagal = 0;
    function cek (string $nama, bool $ok, $info = null): void {
        global $gagal;
        if (!$ok) { $gagal++; echo "GAGAL: {$nama} " . json_encode($info, JSON_UNESCAPED_UNICODE) . "\n"; }
    }

    function model (string $kelas): object {
        $m = (new ReflectionClass($kelas))->newInstanceWithoutConstructor();
        $tbl = new stdClass();
        $tbl->dataset = 'dataset';
        $m->tbl = $tbl;
        return $m;
    }

    foreach (['Perdataset' => Perdataset::class, 'Dataset' => Dataset::class] as $label => $kelas) {
        // --- $ids kosong: tidak ada kueri sama sekali, hasil []
        DB::reset();
        $m = model($kelas);
        $hasil = $m->fetchDataset([], 'kabupaten', 50735);
        cek("{$label}: \$ids kosong tidak menghasilkan kueri", DB::$kueri === [], DB::$kueri);
        cek("{$label}: \$ids kosong -> []", $hasil === [], $hasil);

        // --- id tanpa baris dataset tetap punya kunci -> array_filter() di controller aman
        DB::reset();
        $m = model($kelas);
        $hasil = $m->fetchDataset([3], 'kecamatan');
        cek("{$label}: id 3 tanpa baris punya kunci", array_key_exists(3, $hasil), $hasil);
        cek("{$label}: kunci 3 berupa array kosong", $hasil[3] === [], $hasil);
        $aman = true;
        try {
            array_filter($hasil[3], fn ($x) => $x['periode_tahun'] == '2024');
        } catch (\TypeError $e) {
            $aman = false;
        }
        cek("{$label}: array_filter() atas id tanpa nilai tidak TypeError", $aman);
        cek("{$label}: kueri tidak berisi 'IN ()'", !str_contains(DB::$kueri[0] ?? '', 'IN ()'), DB::$kueri);

        // --- id bercampur: yang ada barisnya terisi, yang tidak tetap []
        DB::reset();
        DB::$baris = [
            ['daftar_data_id' => 5, 'periode_tahun' => '2024', 'nilai' => '10'],
            ['daftar_data_id' => 5, 'periode_tahun' => '2023', 'nilai' => '7'],
        ];
        $m = model($kelas);
        $hasil = $m->fetchDataset([3, 5], 'kabupaten', 50735);
        cek("{$label}: kunci 3 dan 5 keduanya ada", array_keys($hasil) === [3, 5], array_keys($hasil));
        cek("{$label}: 3 kosong, 5 punya 2 baris", $hasil[3] === [] && count($hasil[5]) === 2, $hasil);
        cek("{$label}: id masuk ke IN (3,5)", str_contains(DB::$kueri[0], 'IN (3,5)'), DB::$kueri);
        cek("{$label}: filter kabupaten memakai kab_id", str_contains(DB::$kueri[0], "level_label = 'kabupaten'")
            && str_contains(DB::$kueri[0], 'kab_id=50735'), DB::$kueri);

        // --- level kelurahan memakai kec_id induk; id scalar diterima
        DB::reset();
        $m = model($kelas);
        $hasil = $m->fetchDataset(4, 'kelurahan', null, 3201);
        cek("{$label}: id scalar diterima", array_keys($hasil) === [4], array_keys($hasil));
        cek("{$label}: kelurahan filter kec_id induk", str_contains(DB::$kueri[0], 'kec_id=3201'), DB::$kueri);

        // --- galat DB tidak lepas, hasil tetap berbentuk peta aman
        DB::reset();
        DB::$galat = true;
        $m = model($kelas);
        $hasil = null;
        $lepas = false;
        try {
            $hasil = $m->fetchDataset([3, 5], 'kabupaten', 50735);
        } catch (\Throwable $e) {
            $lepas = true;
        }
        cek("{$label}: galat DB tidak lepas ke pemanggil", !$lepas);
        cek("{$label}: galat DB dicatat exceptionHandler", $m->galat !== [], $m->galat);
        cek("{$label}: hasil galat tetap punya kunci id diminta",
            is_array($hasil) && array_key_exists(3, $hasil) && $hasil[3] === [], $hasil);
    }

    if ($gagal === 0) {
        echo "semua uji lulus\n";
    } else {
        echo "{$gagal} uji gagal\n";
        exit(1);
    }
}
