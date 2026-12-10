# SDI — Satu Data Indonesia Kabupaten Sumenep

Aplikasi web **`sdi`** untuk pengelolaan, publikasi (DCAT), dan pemanfaatan data satu data
Kabupaten Sumenep. Repositori ini adalah mirror publik dengan riwayat commit lengkap sebagai
bukti penciptaan dan kronologi pengerjaan karya (keperluan hak cipta).

| | |
|---|---|
| Pencipta / pemegang hak cipta | Wibisono Sastrodiwiryo (CyberGL) untuk Pemkab Sumenep |
| Tahun cipta | 2026 |
| Status | *staging* — berjalan di sandbox `sumenepkab.gov3.id` |
| Lisensi | Tertutup, lihat [LICENSE](LICENSE) |

## Fungsi utama

- Registrasi & metadata data (DCAT: `dcat`, `metadata`, `klasifikasidata`, `koderef`)
- Kueri & gerbang data terbatas (`kueri`, `apidata`, `apispatial`, `interopdata`)
- Referensi wilayah/instansi dan peta (`wilayah`, `opd`, `pembinaspasial`)
- Dashboard pemantauan per grup proses (`pantau`) dan beranda publik (`pemanfaatan`, `publik/`)
- Sinkronisasi e-Walidata/DSSD (`ewalidata`, `ewalidata_ref_dssd`)
- Manajemen member, penugasan OPD, hak akses (`member`, `penugasan`, `datamember`)
- Gerbang agen MCP (`agen`, `kueri`) untuk akses portal oleh agen AI

## Teknologi

PHP 8.4 di framework **phpVB v5.1.x** (component-based MVC, PSR-4) · MySQL 8 · Vue 3 tanpa build
(runtime SFC loader) · Bootstrap 5 tema Cube (overlay gelap) · login SSO **Beo** (`beo.gov3.id`).

## Menjalankan

1. Sediakan framework phpVB v5.1.x; clone repo ini lalu jadikan app `sdi`:
   `ln -sfn <clone> <framework-root>/apps/sdi` (nama folder wajib `sdi` — namespace `App\sdi`).
2. Buat DSN app di `xml/dsnSource.dev.xml` (tidak di-commit; template `xml/_dsnSource.dev.xml`).
3. Sediakan kunci yang sengaja tidak ada di repo:
   - `SDI_DSSD_API_KEY` atau `xml/dssd.secret` — kunci DSSD/e-Walidata
   - `SDI_XENDIT_SECRET_KEY` atau `xml/xendit.secret` — kunci Xendit (payment)
   - `js/sdi-kunci.js` (salin dari `js/_sdi-kunci.dev.js`) — kunci Google Maps
   - `SDI_AGEN_SECRET` atau `xml/agen.secret` — gerbang sesi agen MCP
4. Petakan domain → app `sdi` di `core/config/config.dev.xml` pada instance server.

## Keamanan

Kunci API dan kredensial DSN **tidak** disimpan di repo ini (lihat `.gitignore` dan `lib/Rahasia.php`).
Semua berkas rahasia dibuat manual di server. Kunci yang pernah ada di riwayat commit lama sudah
diganti/dihapus dari riwayat.
