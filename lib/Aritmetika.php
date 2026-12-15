<?php namespace App\sdi\lib;

/**
 * Evaluator aritmetika untuk rumus daftar data (type = formula), tanpa eval().
 *
 * Rumus memakai referensi `#<id>` ke daftar data lain, mis. `(#12 / #13) * 100`.
 * Nilai referensi diberikan lewat peta $variabel ['12' => 40.0, '13' => 80.0]; rumus TIDAK pernah
 * digabung dengan nilai sebagai teks (dulu str_replace('#1', …) juga mengubah awalan `#12`).
 *
 * Tata bahasa (presedensi naik):
 *   ekspresi := suku (('+' | '-') suku)*
 *   suku     := unari (('*' | '/' | '%') unari)*
 *   unari    := ('+' | '-') unari | pangkat
 *   pangkat  := atom ('**' unari)?               (asosiatif kanan)
 *   atom     := ANGKA | '#'NAMA | FUNGSI '(' ekspresi (',' ekspresi)* ')' | '(' ekspresi ')'
 * FUNGSI: daftar putih min, max, round, abs, floor, ceil.
 *
 * Pasangan fasilitas kerangka yang direncanakan (Gov2lib\Aritmetika); bila kerangka sudah
 * menyediakannya, kelas ini bisa diganti tanpa mengubah pemanggil.
 */
final class Aritmetika
{
    public const MAKS_PANJANG = 2000;
    public const MAKS_KEDALAMAN = 64;
    private const FUNGSI = ['min', 'max', 'round', 'abs', 'floor', 'ceil'];

    /** @var array<int, array{0:string, 1:string}> */
    private array $token = [];
    private int $pos = 0;
    private int $kedalaman = 0;
    /** @var array<string, float> */
    private array $variabel = [];

    /**
     * Hitung rumus. Melempar \InvalidArgumentException bila rumus tidak sah, referensi tidak
     * punya nilai, atau hasilnya bukan bilangan hingga (termasuk pembagian nol).
     *
     * @param array<string|int, int|float|string> $variabel kunci = nama referensi tanpa '#'
     */
    public static function hitung(string $rumus, array $variabel = []): float
    {
        $p = new self();
        foreach ($variabel as $k => $v) {
            if (!is_numeric($v)) {
                throw new \InvalidArgumentException("Nilai #{$k} bukan angka");
            }
            $p->variabel[(string) $k] = (float) $v;
        }
        $p->token = self::tokenisasi($rumus);
        $hasil = $p->ekspresi();
        if ($p->pos !== count($p->token)) {
            throw new \InvalidArgumentException('Rumus tidak lengkap di dekat "' . $p->token[$p->pos][1] . '"');
        }
        if (!is_finite($hasil)) {
            throw new \InvalidArgumentException('Hasil rumus bukan bilangan hingga');
        }
        return $hasil;
    }

    /** Seperti hitung(), tetapi null bila gagal (dipakai saat menghitung nilai massal). */
    public static function coba(string $rumus, array $variabel = []): ?float
    {
        try {
            return self::hitung($rumus, $variabel);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Sintaks rumus sah? Semua referensi dianggap bernilai 1, jadi pembagian nol karena nilai
     * data tidak membuat rumus ditolak. Rumus kosong dianggap sah (kolom formula boleh kosong).
     */
    public static function sah(string $rumus): bool
    {
        if (trim($rumus) === '') {
            return true;
        }
        try {
            self::hitung($rumus, array_fill_keys(self::referensi($rumus), 1));
            return true;
        } catch (\InvalidArgumentException $e) {
            return str_contains($e->getMessage(), 'bilangan hingga');
        }
    }

    /**
     * Nama referensi (tanpa '#') sesuai urutan kemunculan, tanpa duplikat.
     * @return list<string>
     */
    public static function referensi(string $rumus): array
    {
        preg_match_all('/#(\w+)/', $rumus, $m);
        return array_values(array_unique($m[1]));
    }

    /** @return array<int, array{0:string, 1:string}> pasangan [jenis, teks] */
    private static function tokenisasi(string $rumus): array
    {
        if (strlen($rumus) > self::MAKS_PANJANG) {
            throw new \InvalidArgumentException('Rumus terlalu panjang');
        }
        $token = [];
        $i = 0;
        $n = strlen($rumus);
        while ($i < $n) {
            if (ctype_space($rumus[$i])) {
                $i++;
                continue;
            }
            if (!preg_match('/\G(?:(\d+(?:\.\d+)?|\.\d+)|#(\w+)|([A-Za-z_]\w*)|(\*\*|[-+*\/%(),]))/', $rumus, $m, 0, $i)) {
                throw new \InvalidArgumentException('Karakter tidak dikenal di posisi ' . ($i + 1));
            }
            $token[] = match (true) {
                ($m[1] ?? '') !== '' => ['angka', $m[1]],
                ($m[2] ?? '') !== '' => ['ref', $m[2]],
                ($m[3] ?? '') !== '' => ['nama', strtolower($m[3])],
                default => ['op', $m[4]],
            };
            $i += strlen($m[0]);
        }
        if (!$token) {
            throw new \InvalidArgumentException('Rumus kosong');
        }
        return $token;
    }

    private function lihat(): ?string
    {
        return isset($this->token[$this->pos]) && $this->token[$this->pos][0] === 'op' ? $this->token[$this->pos][1] : null;
    }

    private function harap(string $op): void
    {
        if ($this->lihat() !== $op) {
            throw new \InvalidArgumentException("Diharapkan \"{$op}\"");
        }
        $this->pos++;
    }

    private function ekspresi(): float
    {
        if (++$this->kedalaman > self::MAKS_KEDALAMAN) {
            throw new \InvalidArgumentException('Rumus terlalu bersarang');
        }
        $nilai = $this->suku();
        while (($op = $this->lihat()) === '+' || $op === '-') {
            $this->pos++;
            $kanan = $this->suku();
            $nilai = $op === '+' ? $nilai + $kanan : $nilai - $kanan;
        }
        $this->kedalaman--;
        return $nilai;
    }

    private function suku(): float
    {
        $nilai = $this->unari();
        while (($op = $this->lihat()) === '*' || $op === '/' || $op === '%') {
            $this->pos++;
            $kanan = $this->unari();
            if ($op === '*') {
                $nilai *= $kanan;
            } elseif ($kanan == 0.0) {
                throw new \InvalidArgumentException('Hasil rumus bukan bilangan hingga (pembagian nol)');
            } else {
                $nilai = $op === '/' ? $nilai / $kanan : fmod($nilai, $kanan);
            }
        }
        return $nilai;
    }

    private function unari(): float
    {
        if (++$this->kedalaman > self::MAKS_KEDALAMAN) {
            throw new \InvalidArgumentException('Rumus terlalu bersarang');
        }
        $op = $this->lihat();
        if ($op === '-' || $op === '+') {
            $this->pos++;
            $nilai = $this->unari();
            $this->kedalaman--;
            return $op === '-' ? -$nilai : $nilai;
        }
        $nilai = $this->atom();
        if ($this->lihat() === '**') {
            $this->pos++;
            $nilai = $nilai ** $this->unari();
        }
        $this->kedalaman--;
        return $nilai;
    }

    private function atom(): float
    {
        $t = $this->token[$this->pos] ?? null;
        if ($t === null) {
            throw new \InvalidArgumentException('Rumus berakhir terlalu cepat');
        }
        $this->pos++;
        switch ($t[0]) {
            case 'angka':
                return (float) $t[1];
            case 'ref':
                if (!array_key_exists($t[1], $this->variabel)) {
                    throw new \InvalidArgumentException("Referensi #{$t[1]} tidak punya nilai");
                }
                return $this->variabel[$t[1]];
            case 'nama':
                if (!in_array($t[1], self::FUNGSI, true)) {
                    throw new \InvalidArgumentException("Fungsi \"{$t[1]}\" tidak diizinkan");
                }
                $this->harap('(');
                $arg = [$this->ekspresi()];
                while ($this->lihat() === ',') {
                    $this->pos++;
                    $arg[] = $this->ekspresi();
                }
                $this->harap(')');
                return $this->panggil($t[1], $arg);
            default:
                if ($t[1] === '(') {
                    $nilai = $this->ekspresi();
                    $this->harap(')');
                    return $nilai;
                }
                throw new \InvalidArgumentException("Operator \"{$t[1]}\" tidak di tempatnya");
        }
    }

    /** @param list<float> $arg */
    private function panggil(string $fungsi, array $arg): float
    {
        $satu = fn () => count($arg) === 1 ? $arg[0] : throw new \InvalidArgumentException("{$fungsi}() menerima satu argumen");
        return match ($fungsi) {
            'min' => (float) min($arg),
            'max' => (float) max($arg),
            'abs' => abs($satu()),
            'floor' => floor($satu()),
            'ceil' => ceil($satu()),
            'round' => count($arg) <= 2
                ? round($arg[0], (int) ($arg[1] ?? 0))
                : throw new \InvalidArgumentException('round() menerima satu atau dua argumen'),
        };
    }
}
