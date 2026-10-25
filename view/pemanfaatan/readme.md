# Pemanfaatan — sdi/pemanfaatan

- Untuk apa: tahap **Pemanfaatan** (panduan 05-penyebarluasan-pemanfaatan): chart capaian kabupaten per tema — IKU (ikhtisar 7 indikator), IPM, Pertumbuhan Ekonomi, Kemiskinan, TPT, Indeks Kesalihan Sosial, IKLI, IKLH — dihitung dari data SDI sendiri lewat **kueri tetap atas skema virtual `v_*`** (model `kueri`), menggantikan iframe Looker Studio MVC `analisis`. **Halaman utamanya adalah landing** `/sdi` dan `/sdi/index/tema/{tema}` (controller `index.php::landing()` memasang komponen yang sama); `/sdi/pemanfaatan[/index/{tema}]` dipertahankan sebagai **alias tanpa menu** (uji, tautan dari kancil).
- Pengguna & peran: publik — `authenticate('public')`. Kebijakan data mengikuti model `kueri::kebijakan()`: anonim melihat sifat **Terbuka** saja, member juga Terbatas (Tertutup hanya member ber-penugasan OPD). Menu **Pemanfaatan** di `menu.xml` (anonim), `menu_all.xml` (member/admin/webmaster), `menu_karo.xml` (hanya IKU) → `/sdi/index/tema/{slug}`. Konstruktor memanggil `ModelIndex::autoFillTagging()` seperti `analisis`.
- Tabel: tidak membaca tabel nyata secara langsung — hanya CTE `v_daftar`, `v_nilai`, `v_tahun` (model `kueri::cte()`), dijalankan `READ ONLY` dengan batas waktu dan 500 baris per widget, diaudit ke `error_log` (`ev: sdi.kueri`, `judul: pemanfaatan:{tema}/{widget}`).
- Konfigurasi: **registry per portal** `xml/pemanfaatan.<id domain>.xml` (Sumenep = `pemanfaatan.50735.xml`; fallback `xml/pemanfaatan.xml`). Satu `<tema>` = satu halaman, satu `<widget>` = satu kartu `{chart, lebar, tinggi, polaritas, aktif, <opsi> JSON, <sql>, <catatan>}`. Id `daftar_data` berbeda per kabupaten → portal lain butuh berkas sendiri. Tanpa berkas → halaman menampilkan peringatan, tidak error.
- Relasi: `GET data/{tema}` (JSON) dipakai komponen `vue/pemanfaatan-tema.vue`; chart dirender `vue/apex-chart.vue` (ApexCharts dari `public/vendor/apex` framework, dimuat `view/pemanfaatanAssets.html` lewat `externalJS`). Tautan sumber per widget → `/sdi/dcat/index/{id}` (hanya data Terbuka). `GET tema` → daftar tema.
- Aturan bisnis: SQL tidak pernah berasal dari klien (slug hanya memilih entri registry). **Tahun tanpa nilai = celah** (null), bukan 0 — sengaja agar data yang belum lengkap terlihat; kartu KPI menulis "belum ada data {tahun aktif}". Widget `aktif="0"` disimpan tapi tidak dijalankan (menunggu koreksi data #11159). Cache berkas hasil per (portal, tema, kebijakan, mtime registry) 10 menit (`SDI_PEMANFAATAN_CACHE_DETIK`, 0 = mati). Hanya level kabupaten pada rilis pertama (data kecamatan kosong).
- Rujukan: rancangan `rencana/sdi-pemanfaatan-kueri-chart.md` (repo sdi); tiket dev #11158, koreksi data #11159; kueri kustom #11008 / `rencana/sdi-kueri-kustom.md`.

Kontrak API: `/sdi/pemanfaatan/artefak/manifes` · riwayat versi: `/sdi/pemanfaatan/artefak/rilis` · prompt spesifikasi: `/sdi/pemanfaatan/artefak/spek`.

## cmd

| cmd | method | URL | balasan |
|---|---|---|---|
| index | GET | `/sdi/pemanfaatan[/index/{tema}]` | halaman HTML alias (vueData: `tema`, `temaList`, `registryOk`, `registrySebab`, `kabupaten`); halaman utama = `/sdi` dan `/sdi/index/tema/{tema}` |
| data | GET | `/sdi/pemanfaatan/data/{tema}` | `{ok, tema{slug,judul,ikon,ringkas,keterangan}, tema_list[], widget[{slug,judul,chart,lebar,tinggi,polaritas,opsi,catatan,sql,kolom[],baris[[]],jumlah,terpotong,durasi_ms,sumber[{id,nama,opd,satuan,sifat,…}]} \| {…,galat}], kebijakan{role,sifat_terlihat,kabupaten_id}, tahun_aktif, kabupaten, registry{berkas,versi}, ditarik_pada, dari_cache}`; 404 `TemaTidakAda`, 503 `RegistryKosong` (class `is-danger`) |
| tema | GET | `/sdi/pemanfaatan/tema` | `{ok, sebab, kabupaten, registry, tema[{slug,judul,ikon,ringkas}]}` |
