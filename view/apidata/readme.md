# API Data (referensi Puskesmas) — sdi/apidata

- Untuk apa: endpoint JSON referensi tanpa halaman. Satu-satunya cmd, `getPuskesmas`, memberi daftar puskesmas untuk komponen `vue/field-puskesmas.vue` (field kustom bernama `puskesmas` di `json/stunting.json` & `json/daftardata_stunting.json`) yang dipasang form entri stunting.
- Pengguna & peran: tanpa menu; tidak ada `authenticate()` — publik tanpa login. Rute memakai prefiks **`/sdi/api`** (`xml/route.xml` → handler `sdi\model\apidata`); nama kelas `apidata` karena `api` bertabrakan dengan properti framework `dsnSource::$api` (TypeError di `/sdi/role/{role}`). Memuat seluruh isi tabel ke publik — pastikan tidak ada kolom pribadi.
- Tabel: baca `puskesmas` (`SELECT *`). Bukan `ref_puskesmas` — tabel itu dikelola MVC `ref_puskesmas` (Perencanaan > Data Dasar) dan berbeda isi.
- Relasi: dipakai `field-puskesmas.vue` di halaman `stunting` (dan kerangka `daftardata_stunting`); data `puskesmas` diisi lewat impor (`importxls`). Tidak ada `{id}`.
- Aturan bisnis: baca-saja; bila tabel kosong balasan `{data:'empty', level:'1'}` (bukan array kosong), bila tabel belum ada di DB balasan galat 422. Tidak ada penyaringan per instansi/wilayah — semua puskesmas kabupaten dikembalikan.

Kontrak API: `/sdi/api/artefak/manifes` · riwayat versi: `/sdi/api/artefak/rilis` · prompt spesifikasi: `/sdi/api/artefak/spek`.
