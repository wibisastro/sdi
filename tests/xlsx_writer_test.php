<?php

$gagal = 0;
function cekXlsx(string $nama, bool $ok, $info = null): void {
    global $gagal;
    if (!$ok) {
        $gagal++;
        echo "GAGAL: {$nama} " . json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }
}

$controllers = [
    'terbuka.php' => 2,
    'terbatas.php' => 2,
    'tertutup.php' => 2,
    'daftardata.php' => 2,
    'datadelete.php' => 2,
    'perdataset.php' => 1,
    'dataset.php' => 1,
    'index.php' => 1,
    'produsendata.php' => 1,
];
foreach ($controllers as $file => $expected) {
    $source = file_get_contents(__DIR__ . '/../' . $file);
    $activeSource = preg_replace('/^\s*\/\/.*$/m', '', $source);
    cekXlsx("{$file} memakai XLSXWriter SDI", substr_count($activeSource, 'new \\App\\sdi\\lib\\XLSXWriter()') === $expected);
    cekXlsx("{$file} tidak memakai XLSXWriter framework langsung", !str_contains($activeSource, 'new \\Gov2lib\\XLSXWriter()'));
}

if (!class_exists(\Gov2lib\XLSXWriter::class)) {
    $path = getenv('SDI_XLSXWRITER');
    cekXlsx('path XLSXWriter framework tersedia', is_string($path) && $path !== '' && is_file($path), $path);
    if ($gagal) {
        echo "Set SDI_XLSXWRITER ke core/lib/XLSXWriter.php\n";
        exit(1);
    }
    require $path;
}
require __DIR__ . '/../lib/XLSXWriter.php';

$binary = null;
ob_start();
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
try {
    $writer = new \App\sdi\lib\XLSXWriter();
    $writer->writeSheetRow('Sheet 1', ['nama', 'kosong', 'nol']);
    $writer->writeSheetRow('Sheet 1', ['Dataset & <uji>', null, 0]);
    $binary = $writer->writeToString();
} catch (Throwable $e) {
    cekXlsx('tidak ada diagnostic PHP saat membuat XLSX', false, $e->getMessage());
} finally {
    $output = ob_get_clean();
    restore_error_handler();
}
cekXlsx('tidak ada output liar sebelum XLSX', $output === '', $output);
cekXlsx('workbook diawali signature ZIP', is_string($binary) && str_starts_with($binary, "PK\x03\x04"), is_string($binary) ? bin2hex(substr($binary, 0, 4)) : null);
cekXlsx('workbook tidak mengandung diagnostic PHP', is_string($binary) && !preg_match('/Deprecated|Warning|Notice|Fatal error/', $binary));

if (is_string($binary) && str_starts_with($binary, "PK\x03\x04")) {
    $tmp = tempnam(sys_get_temp_dir(), 'sdi_xlsx_test_');
    file_put_contents($tmp, $binary);
    $zip = new ZipArchive();
    $opened = $zip->open($tmp) === true;
    cekXlsx('workbook dapat dibuka sebagai ZIP/XLSX', $opened);
    if ($opened) {
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        cekXlsx('worksheet tersedia', is_string($sheet));
        cekXlsx('teks XML di-escape', str_contains($sheet, 'Dataset &amp; &lt;uji&gt;'));
        cekXlsx('null menjadi sel kosong', str_contains($sheet, '<c r="B2" s="0"/>'));
        cekXlsx('nol tetap numerik', str_contains($sheet, '<v>0</v>'));
        $zip->close();
    }
    unlink($tmp);
}

$emptyBinary = null;
ob_start();
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
try {
    $emptyWriter = new \App\sdi\lib\XLSXWriter();
    $emptyBinary = $emptyWriter->writeToString();
} catch (Throwable $e) {
    cekXlsx('ekspor tanpa baris tidak memicu diagnostic PHP', false, $e->getMessage());
} finally {
    $emptyOutput = ob_get_clean();
    restore_error_handler();
}
cekXlsx('ekspor tanpa baris tidak mengeluarkan diagnostic', $emptyOutput === '', $emptyOutput);
cekXlsx('ekspor tanpa baris tetap berupa XLSX', is_string($emptyBinary) && str_starts_with($emptyBinary, "PK\x03\x04"));
if (is_string($emptyBinary) && str_starts_with($emptyBinary, "PK\x03\x04")) {
    $tmp = tempnam(sys_get_temp_dir(), 'sdi_xlsx_empty_test_');
    file_put_contents($tmp, $emptyBinary);
    $zip = new ZipArchive();
    $opened = $zip->open($tmp) === true;
    cekXlsx('workbook kosong dapat dibuka', $opened);
    if ($opened) {
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        cekXlsx('workbook kosong memiliki satu worksheet valid', is_string($sheet) && str_contains($sheet, '<dimension ref="A1:A1"/>'));
        $zip->close();
    }
    unlink($tmp);
}

echo $gagal ? "{$gagal} uji gagal\n" : "semua uji XLSX lulus\n";
exit($gagal ? 1 : 0);
