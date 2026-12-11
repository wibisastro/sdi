# SDI — aplikasi Satu Data Indonesia untuk instansi pemerintah

Aplikasi web **`sdi`** untuk pengelolaan, publikasi (DCAT), dan pemanfaatan data satu data
instansi pemerintah (pusat maupun daerah). Implementasi pertama berjalan untuk Kabupaten Sumenep;
aplikasinya dibuat agar dipakai instansi lain — identitas instansi (wilayah, instansi, DSN, menu)
datang dari konfigurasi server, bukan dari kode.

Repositori ini adalah mirror publik dengan riwayat commit lengkap sebagai bukti penciptaan dan
kronologi pengerjaan karya (keperluan hak cipta).

| | |
|---|---|
| Pencipta / pemegang hak cipta | Wibisono Sastrodiwiryo (Cyber Gov Labs) |
| Tahun cipta | 2026 |
| Status | *staging* — implementasi aktif: `sumenepkab.gov3.id` |
| Lisensi | [GNU AGPL-3.0](LICENSE) |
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
4. Ganti isi `xml/superuser.xml` dengan akun webmaster instansi Anda (templat: `xml/_superuser.xml`);
   isi bawaan adalah akun implementasi pertama.
5. Petakan domain → app `sdi` di `core/config/config.dev.xml` pada instance server, beserta
   registry wilayah/instansi yang bersangkutan.

## Keamanan

Kunci API dan kredensial DSN **tidak** disimpan di repo ini (lihat `.gitignore` dan `lib/Rahasia.php`).
Semua berkas rahasia dibuat manual di server. Kunci yang pernah ada di riwayat commit lama sudah
diganti dan dihapus dari riwayat.

## Lisensi

Hak Cipta (c) 2026 Wibisono Sastrodiwiryo.

Program ini adalah perangkat lunak bebas: Anda boleh menyebarluaskan dan/atau mengubahnya menurut ketentuan
[GNU Affero General Public License versi 3](LICENSE) sebagaimana diterbitkan Free Software Foundation.
Instansi pemerintah, pusat maupun daerah, atau pihak lain boleh memakai, mengubah, dan menjalankan program
ini; bila versi yang diubah dijalankan sebagai layanan jaringan, kode sumber versi itu wajib disediakan bagi
penggunanya (Pasal 13 AGPL-3.0). Program ini disebarluaskan dengan harapan bermanfaat, tetapi TANPA JAMINAN APA PUN.

## Kredit & authorship

- **Pencipta / pemegang hak cipta:** Wibisono Sastrodiwiryo (Cyber Gov Labs; E-Government Research Lab, Universitas Indonesia).
- **Kontribusi personel:** Rizky Fathurahman ([@rizky172](https://github.com/rizky172)) — perbaikan staging #10801 (13 September 2026), interoperabilitas (katalog DCAT, manifest/API publik MVC), modul spasial, dan pengujian fungsional/UAT. Commit atas pekerjaannya dibuat memakai identitas agen yang ia pakai saat mengerjakan (`Agen Sandbox` untuk #10801) atau atas nama pencipta; sejak Desember 2026 commit atas pekerjaannya dibuat dengan author atas namanya.
- **Kontribusi agen** (tercatat sebagai author commit): `gov3code`, `Agen Sandbox`, `Agen Pesut`.

## Pernyataan penggunaan AI

Sebagian kode, dokumentasi, dan pengujian dalam repositori ini disusun dengan bantuan alat AI
generatif (Claude, Anthropic) dan agen pengembang yang tercatat sebagai author commit; commit
terkait ditandai trailer `Co-Authored-By`. Rancangan, keputusan, dan pemeriksaan akhir dilakukan
pencipta.
