# Manifest API — sdi/dcat v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "dcat",
  "judul": "Katalog DCAT (Data Terbuka)",
  "versi": "1.0.0",
  "dibangkitkan": "2026-10-15T22:18:29+00:00",
  "generator": "gov3phpvb 0.1.0",
  "framework_min": "5.1.8",
  "portal": "https://becik.kukarkab.go.id",
  "transport": {
    "json": "Hanya bila header Accept diawali application/json; selain itu balasan HTML (J01).",
    "get": "/{app}/{mvc}/{cmd}[/{id}] dan /{app}/{mvc}/{cmd}/{scroll}/{id} → controller::{cmd}($vars); segmen ke-2 = id (J02).",
    "post": "/{app}/{mvc} body JSON {\"cmd\": \"...\", ...} → controller::{cmd}($_POST); multipart → $_FILES.",
    "sesi": "cookie Gov2Session (JWT HS256) — diterbitkan ulang oleh portal, klien wajib menyerap Set-Cookie; agen: POST /{app}/agen cmd=sesi (v5.1.6).",
    "galat": {
      "401": "NotLogin — belum login",
      "403": "Unauthorized — role kurang",
      "422": "validasi / kueri gagal; class is-warning|is-danger"
    },
    "kelas_sukses": [
      "is-primary",
      "is-info",
      "success",
      "is-success"
    ],
    "kelas_gagal": [
      "is-danger",
      "danger",
      "warning",
      "is-warning"
    ],
    "catatan": [
      "200 ≠ sukses: baca class/notification pada balasan cmd tulis (J18).",
      "balasan JSON hanya bila header Accept DIAWALI application/json; selain itu Twig merender HTML"
    ]
  }
}
```
<!-- manifest:app end -->

Dokumen MVC ini: `/sdi/dcat/artefak` (konteks) · `/sdi/dcat/artefak/manifes` (kontrak API) · `/sdi/dcat/artefak/rilis` (riwayat) · `/sdi/dcat/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:dcat start -->
### dcat — Katalog DCAT (Data Terbuka)

Konteks: Penyebarluasan: katalog mesin-baca DCAT-US 1.1 (data.json) atas seluruh daftar data bersifat Terbuka untuk dipanen Portal Satu Data Provinsi Jawa Timur, plus halaman tabel berfilter. Agen: semua endpoint publik tanpa login dengan CORS *; `catalog` = seluruh katalog tanpa filter sesi (besar, cache 1 jam); per dataset pakai `dataset/{id}`, nilai pakai `data/{id}` (bentuk panjang) atau `csv`/`xlsx`; id = daftar_data.id dan hanya sah untuk data Terbuka (selain itu 404). (narasi: `…/dcat/artefak`). Pola P9 + P5b + M2 + M4 + M9 + P12; tabel `daftar_data`; auth `public` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/dcat/count/{id} | wajib: id | {totalRecord} | jumlah daftar data Terbuka yang lolos panel filter (termasuk urusan beserta sub-urusannya) dan instansi konteks bila ada; id diabaikan |
| table | GET | /sdi/dcat/table/{scroll}/{id} | wajib: scroll, id | array baris / {data:'empty', level:'1'} | satu halaman tabel katalog: kolom bernama field DCAT (id, kodeindikator, title, theme, publisher, license, accrualPeriodicity, temporal, modified); filter panel & instansi konteks ikut; id diabaikan |
| detail | GET | /sdi/dcat/detail/{id} | wajib: id | objek detail / {class:'danger', notification:'Dataset #id tidak ditemukan atau bukan data terbuka'} | rekaman DCAT rata satu daftar data Terbuka untuk baris dibentangkan (identifier, title, description, keyword, theme, publisher, contactPoint, accessLevel, license, issued, modified, accrualPeriodicity, temporal, spatial, language, landingPage, distribution) |
| catalog | GET | /sdi/dcat/catalog | — | JSON DCAT-US 1.1 {@context, @id, @type:'dcat:Catalog', conformsTo, title, description, publisher, contactPoint, license, spatial, language, modified, dataset:[…]} | data.json: dcat:Catalog lengkap seluruh daftar data bersifat Terbuka (tanpa filter sesi/instansi) — endpoint pemanenan; JSON kompak, CORS *, cache 1 jam |
| datajson | GET | /sdi/dcat/datajson | — | sama dengan catalog | alias catalog (data.json) |
| dataset | GET | /sdi/dcat/dataset/{id} | wajib: id | JSON dcat:Dataset (title, description, keyword, theme, publisher, contactPoint, identifier, accessLevel, license, issued, modified, accrualPeriodicity, temporal, landingPage, distribution, …) / 404 {error} | satu dcat:Dataset (URI identifier) untuk daftar data Terbuka; CORS * |
| data | GET | /sdi/dcat/data/{id} | wajib: id | JSON {dataset:{identifier, title, satuan, publisher, license, modified, temporal}, kolom:['level','kode_wilayah','wilayah','tahun','nilai'], baris:[…]} / 404 {error} | distribusi JSON bentuk panjang: satu baris per wilayah (kabupaten, kecamatan, desa/kelurahan) per tahun untuk satu daftar data Terbuka; hanya nilai terisi |
| csv | GET | /sdi/dcat/csv/{id} | wajib: id | berkas sdi-sumenep-{id}-{judul}.csv (text/csv) / 404 {error} | distribusi CSV bentuk lebar (level, kode_wilayah, wilayah, satu kolom per tahun) untuk satu daftar data Terbuka; CORS *; balasan berkas |
| xlsx | GET | /sdi/dcat/xlsx/{id} | wajib: id | berkas sdi-sumenep-{id}-{judul}.xlsx / 404 {error} | distribusi XLSX: sheet Data (bentuk lebar seperti CSV) + sheet Metadata (rekaman DCAT) untuk satu daftar data Terbuka; balasan berkas |
| filterFields | GET | /sdi/dcat/filterFields | — | array elemen | definisi elemen panel filter (json/dcat_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/dcat | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/dcat | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/dcat | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/dcat/filterReferensi | — | JSON array [{id, nama}] | opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama (tanpa login) |
| filterUrusan | GET | /sdi/dcat/filterUrusan | — | JSON array [{id, nama}] | opsi dropdown Urusan panel filter: kategori ref_urusan (level_label='kategori') urut kode; memilih kategori ikut menyaring sub-urusannya (tanpa login) |
| filterReferensiData | GET | /sdi/dcat/filterReferensiData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi |
| filterUrusanData | GET | /sdi/dcat/filterUrusanData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan |

Alur: **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

```json manifest
{
  "mvc": "dcat",
  "judul": "Katalog DCAT (Data Terbuka)",
  "pola": [
    "P9",
    "P5b",
    "M2",
    "M4",
    "M9",
    "P12"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "public",
    "scope": "ctor"
  },
  "konteks": "Penyebarluasan: katalog mesin-baca DCAT-US 1.1 (data.json) atas seluruh daftar data bersifat Terbuka untuk dipanen Portal Satu Data Provinsi Jawa Timur, plus halaman tabel berfilter. Agen: semua endpoint publik tanpa login dengan CORS *; `catalog` = seluruh katalog tanpa filter sesi (besar, cache 1 jam); per dataset pakai `dataset/{id}`, nilai pakai `data/{id}` (bentuk panjang) atau `csv`/`xlsx`; id = daftar_data.id dan hanya sah untuk data Terbuka (selain itu 404).",
  "menu": "Penyebarluasan > DCAT (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/dcat/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data Terbuka yang lolos panel filter (termasuk urusan beserta sub-urusannya) dan instansi konteks bila ada; id diabaikan",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/dcat/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman tabel katalog: kolom bernama field DCAT (id, kodeindikator, title, theme, publisher, license, accrualPeriodicity, temporal, modified); filter panel & instansi konteks ikut; id diabaikan",
      "balasan": "array baris / {data:'empty', level:'1'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/dcat/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "rekaman DCAT rata satu daftar data Terbuka untuk baris dibentangkan (identifier, title, description, keyword, theme, publisher, contactPoint, accessLevel, license, issued, modified, accrualPeriodicity, temporal, spatial, language, landingPage, distribution)",
      "balasan": "objek detail / {class:'danger', notification:'Dataset #id tidak ditemukan atau bukan data terbuka'}"
    },
    "catalog": {
      "method": "GET",
      "uri": "/sdi/dcat/catalog",
      "wajib": [],
      "ringkas": "data.json: dcat:Catalog lengkap seluruh daftar data bersifat Terbuka (tanpa filter sesi/instansi) — endpoint pemanenan; JSON kompak, CORS *, cache 1 jam",
      "balasan": "JSON DCAT-US 1.1 {@context, @id, @type:'dcat:Catalog', conformsTo, title, description, publisher, contactPoint, license, spatial, language, modified, dataset:[…]}"
    },
    "datajson": {
      "method": "GET",
      "uri": "/sdi/dcat/datajson",
      "wajib": [],
      "ringkas": "alias catalog (data.json)",
      "balasan": "sama dengan catalog"
    },
    "dataset": {
      "method": "GET",
      "uri": "/sdi/dcat/dataset/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu dcat:Dataset (URI identifier) untuk daftar data Terbuka; CORS *",
      "balasan": "JSON dcat:Dataset (title, description, keyword, theme, publisher, contactPoint, identifier, accessLevel, license, issued, modified, accrualPeriodicity, temporal, landingPage, distribution, …) / 404 {error}"
    },
    "data": {
      "method": "GET",
      "uri": "/sdi/dcat/data/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "distribusi JSON bentuk panjang: satu baris per wilayah (kabupaten, kecamatan, desa/kelurahan) per tahun untuk satu daftar data Terbuka; hanya nilai terisi",
      "balasan": "JSON {dataset:{identifier, title, satuan, publisher, license, modified, temporal}, kolom:['level','kode_wilayah','wilayah','tahun','nilai'], baris:[…]} / 404 {error}"
    },
    "csv": {
      "method": "GET",
      "uri": "/sdi/dcat/csv/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "distribusi CSV bentuk lebar (level, kode_wilayah, wilayah, satu kolom per tahun) untuk satu daftar data Terbuka; CORS *",
      "download": true,
      "balasan": "berkas sdi-sumenep-{id}-{judul}.csv (text/csv) / 404 {error}"
    },
    "xlsx": {
      "method": "GET",
      "uri": "/sdi/dcat/xlsx/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "distribusi XLSX: sheet Data (bentuk lebar seperti CSV) + sheet Metadata (rekaman DCAT) untuk satu daftar data Terbuka",
      "download": true,
      "balasan": "berkas sdi-sumenep-{id}-{judul}.xlsx / 404 {error}"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/dcat/filterFields",
      "ringkas": "definisi elemen panel filter (json/dcat_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/dcat",
      "body": {
        "cmd": "filterApply",
        "data": {}
      },
      "wajib": [
        "data"
      ],
      "ringkas": "terapkan nilai filter ke sesi (M9)",
      "balasan": "success"
    },
    "filterReset": {
      "method": "POST",
      "uri": "/sdi/dcat",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/dcat",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/dcat/filterReferensi",
      "wajib": [],
      "ringkas": "opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama (tanpa login)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/dcat/filterUrusan",
      "wajib": [],
      "ringkas": "opsi dropdown Urusan panel filter: kategori ref_urusan (level_label='kategori') urut kode; memilih kategori ikut menyaring sub-urusannya (tanpa login)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/dcat/filterReferensiData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi",
      "balasan": "tidak andal: galat kueri / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/dcat/filterUrusanData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan",
      "balasan": "tidak andal: galat kueri / array kosong"
    }
  },
  "field": [],
  "alur": {
    "rincian": [
      "table",
      "detail"
    ],
    "filter": [
      "filterFields",
      "filterApply",
      "table",
      "filterReset"
    ]
  }
}
```
<!-- manifest:mvc:dcat end -->
