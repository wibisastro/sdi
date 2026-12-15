<?php namespace App\sdi\lib;

/**
 * Helper berkas: semua jalur yang dibangun dari kiriman pengguna harus lewat sini.
 *
 * Prinsip: komponen jalur dari klien diperiksa satu per satu (id = angka, nama berkas = satu
 * komponen tanpa pemisah direktori), lalu jalur hasil di-realpath dan wajib tetap di dalam akar.
 * Nama berkas unggahan diterbitkan server (prefiks dari server + nama asli yang disaring ke
 * karakter aman dengan ekstensi daftar putih).
 *
 * Pasangan fasilitas kerangka yang direncanakan (Gov2lib\BerkasAman); bila kerangka sudah
 * menyediakannya, kelas ini bisa diganti tanpa mengubah pemanggil.
 */
final class BerkasAman
{
    /** Ekstensi berkas pendukung/spasial produsen data (sama dengan daftar di vue/upload-produsen-data.vue). */
    public const EKSTENSI_PRODUSEN = ['kml', 'shp', 'csv', 'xml'];

    /** Id dari klien sebagai segmen jalur: hanya digit, > 0. null = tidak sah. */
    public static function segmenId(mixed $id): ?string
    {
        if (is_int($id)) {
            return $id > 0 ? (string) $id : null;
        }
        $id = is_string($id) ? $id : '';
        return preg_match('/\A[1-9]\d{0,18}\z/', $id) ? $id : null;
    }

    /**
     * Satu komponen nama berkas yang aman dipakai apa adanya: tanpa '/', '\', NUL, karakter kontrol,
     * bukan '.'/'..', tidak diawali titik, panjang 1–255.
     */
    public static function namaSah(mixed $nama): bool
    {
        if (!is_string($nama) || $nama === '' || strlen($nama) > 255) {
            return false;
        }
        if ($nama[0] === '.' || preg_match('/[\/\\\\\x00-\x1F\x7F]/', $nama)) {
            return false;
        }
        return true;
    }

    /**
     * Jalur berkas/direktori yang SUDAH ADA di dalam $akar. $bagian = komponen-komponen relatif,
     * masing-masing harus namaSah(). Symlink yang mengarah ke luar akar ikut ditolak (realpath).
     */
    public static function resolusi(string $akar, string ...$bagian): ?string
    {
        $akarAsli = realpath($akar);
        if ($akarAsli === false || !$bagian) {
            return null;
        }
        foreach ($bagian as $b) {
            if (!self::namaSah($b)) {
                return null;
            }
        }
        $jalur = realpath($akarAsli . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $bagian));
        if ($jalur === false || !str_starts_with($jalur, $akarAsli . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $jalur;
    }

    /**
     * Direktori di dalam $akar (dibuat bila belum ada, satu tingkat per komponen). null bila akar
     * tidak ada, komponen tidak sah, atau hasilnya keluar akar.
     */
    public static function direktori(string $akar, string ...$bagian): ?string
    {
        $akarAsli = realpath($akar);
        if ($akarAsli === false) {
            return null;
        }
        $kini = $akarAsli;
        foreach ($bagian as $b) {
            if (!self::namaSah($b)) {
                return null;
            }
            $berikut = $kini . DIRECTORY_SEPARATOR . $b;
            if (!is_dir($berikut) && !@mkdir($berikut, 0775) && !is_dir($berikut)) {
                return null;
            }
            $kini = realpath($berikut);
            if ($kini === false || !str_starts_with($kini, $akarAsli . DIRECTORY_SEPARATOR)) {
                return null;
            }
        }
        return $kini;
    }

    /**
     * Nama asli unggahan → bagian nama yang aman: huruf kecil, spasi/garis bawah → '-', hanya
     * [a-z0-9.-], titik/strip di awal dibuang, awalan angka-strip dibuang (perilaku lama), maks. 120
     * karakter, ekstensi wajib di $ekstensi. null = ditolak.
     *
     * @param list<string> $ekstensi
     */
    public static function namaUnggahan(string $asli, array $ekstensi): ?string
    {
        $nama = strtolower(basename(str_replace('\\', '/', $asli)));
        $nama = preg_replace('/[_\s]+/', '-', $nama);
        $nama = preg_replace('/[^a-z0-9.-]+/', '', $nama);
        $nama = preg_replace('/\.{2,}/', '.', $nama);
        $nama = ltrim($nama, '.-');
        $nama = preg_replace('/^(\d+-)+/', '', $nama);
        $ext = pathinfo($nama, PATHINFO_EXTENSION);
        if ($ext === '' || !in_array($ext, $ekstensi, true)) {
            return null;
        }
        $dasar = substr(pathinfo($nama, PATHINFO_FILENAME), 0, 120 - strlen($ext) - 1);
        if ($dasar === '' || $dasar === false) {
            return null;
        }
        return "{$dasar}.{$ext}";
    }

    /** Kirim berkas sebagai lampiran lalu hentikan eksekusi. $jalur harus hasil resolusi(). */
    public static function kirim(string $jalur, ?string $namaUnduh = null): never
    {
        $nama = $namaUnduh ?? basename($jalur);
        $nama = preg_replace('/[^\w.\- ]+/u', '_', $nama) ?: 'berkas';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . (mime_content_type($jalur) ?: 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . $nama . '"');
        header('Content-Length: ' . filesize($jalur));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($jalur);
        exit;
    }
}
