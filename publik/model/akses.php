<?php namespace App\publik\model;

use App\sdi\lib\StatistikAkses;

/**
 * Model DB app publik (#11221): pencatatan + total statistik akses, memakai tabel & DSN app sdi
 * (xml/dbTables.xml dan xml/dsnSource.{STAGE}.xml berisi <share>sdi</share>). Logika ada di App\sdi\lib\StatistikAkses.
 * Dibuat lewat halaman::akses() hanya bila dsnSource terpasang; halaman tidak pernah gagal karena DB.
 */
class akses extends \Gov2lib\crudHandler {
    function __construct () {
        global $config;
        parent::__construct(trim((string) ($config->domain->attr['dsn'] ?? '')));
    }

    function catat (int $id): void {
        StatistikAkses::catat($this->tbl, $id, 'lihat');
    }

    function catatPortal (string $jenis, string $kunci): void {
        StatistikAkses::catatPortal($this->tbl, $jenis, $kunci);
    }

    function total (): ?array {
        return StatistikAkses::total($this->tbl);
    }
}
