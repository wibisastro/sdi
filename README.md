# SDI — aplikasi Satu Data Indonesia untuk instansi pemerintah

Aplikasi web **`sdi`** untuk pengelolaan, publikasi (DCAT), dan pemanfaatan data satu data
instansi pemerintah (pusat maupun daerah). Implementasi pertama berjalan untuk Kabupaten Sumenep;
aplikasinya dibuat agar dipakai instansi lain — identitas instansi (wilayah, instansi, DSN, menu)
datang dari konfigurasi server, bukan dari kode.

Repositori ini adalah mirror publik dengan riwayat commit lengkap sebagai bukti penciptaan dan
kronologi pengerjaan karya (keperluan hak cipta).

| | |
|---|---|
| Pencipta / pemegang hak cipta | Wibisono Sastrodiwiryo (CyberGL) |
| Tahun cipta | 2026 |
| Status | *staging* — implementasi aktif: `sumenepkab.gov3.id` |
| Lisensi | Tertutup, lihat [LICENSE](LICENSE) |
| Kerangka | [phpVB v5.1.x](https://github.com/wibisastro/phpVB) |

## Fungsi utama

- Registrasi & metadata data (DCAT: `dcat`, `metadata`, `klasifikasidata`, `koderef`)
- Kueri & gerbang data terbatas (`kueri`, `apidata`, `apispatial`, `interopdata`)
- Referensi wilayah/instansi dan peta (`wilayah`, `opd`, `pembinaspasial`)
- Dashboard pemantauan per grup proses (`pantau`) dan beranda publik (`pemanfaatan`, `publik/`)
- Sinkronisasi e-Walidata/DSSD (`ewalidata`, `ewalidata_ref_dssd`)
- Manajemen member, penugasan OPD, hak akses (`member`, `penugasan`, `datamember`)
- Gerbang agen MCP (`agen`, `kueri`) untuk akses portal oleh agen AI

## Teknologi

PHP 8.4 di framework **[phpVB v5.1.x](https://github.com/wibisastro/phpVB)** (component-based MVC,
PSR-4) · MySQL 8 · Vue 3 tanpa build (runtime SFC loader) · Bootstrap 5 tema Cube (overlay gelap) ·
login SSO **Beo** (`beo.gov3.id`). Komponen gov2* pendukung ada di akun GitHub yang sama.

## Menjalankan

1. Sediakan framework [phpVB v5.1.x](https://github.com/wibisastro/phpVB); clone repo ini lalu
   jadikan app `sdi`: `ln -sfn <clone> <framework-root>/apps/sdi` (nama folder wajib `sdi` —
   namespace `App\sdi`).
2. Buat DSN app di `xml/dsnSource.dev.xml` (tidak di-commit; template `xml/_dsnSource.dev.xml`).
3. Sediakan kunci yang sengaja tidak ada di repo:
   - `SDI_DSSD_API_KEY` atau `xml/dssd.secret` — kunci DSSD/e-Walidata
   - `js/sdi-kunci.js` (salin dari `js/_sdi-kunci.dev.js`) — kunci Google Maps
   - `SDI_AGEN_SECRET` atau `xml/agen.secret` — gerbang sesi agen MCP
4. Petakan domain → app `sdi` di `core/config/config.dev.xml` pada instance server, beserta
   registry wilayah/instansi yang bersangkutan.

## Keamanan

Kunci API dan kredensial DSN **tidak** disimpan di repo ini (lihat `.gitignore` dan `lib/Rahasia.php`).
Semua berkas rahasia dibuat manual di server. Kunci yang pernah ada di riwayat commit lama sudah
diganti dan dihapus dari riwayat.

## Kredit & authorship

- **Pencipta / pemegang hak cipta:** Wibisono Sastrodiwiryo (CyberGL).
- **Kontribusi agen** (tercatat sebagai author commit): `gov3code`, `Agen Sandbox`, `Agen Pesut`.
- Sebagian pengerjaan dibantu asisten AI; tercatat pada trailer `Co-Authored-By` di commit terkait.
