# Manifest API — sdi/dataset v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "dataset",
  "judul": "Dataset",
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

Dokumen MVC ini: `/sdi/dataset/artefak` (konteks) · `/sdi/dataset/artefak/manifes` (kontrak API) · `/sdi/dataset/artefak/rilis` (riwayat) · `/sdi/dataset/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:dataset start -->
### dataset — Dataset

Konteks: Pemanfaatan: tabel baca-saja nilai tingkat kabupaten per tahun untuk setiap daftar data instansi konteks (member ke atas); baris dibentangkan menjadi matriks kecamatan × tahun, lalu kelurahan × tahun. Agen: di MVC ini `detail/{id}` = matriks wilayah, metadata ada di `getDetail/{id}`; id selalu daftar_data.id; tidak ada cmd tulis. (narasi: `…/dataset/artefak`). Pola P5b + M2 + M4 + M9 + P12; tabel `daftar_data`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/dataset/count/{id} | wajib: id | {totalRecord} | jumlah daftar data instansi konteks (opd_id sesi; akun ber-tagging OPD bps tanpa saring) yang lolos panel filter; id diabaikan |
| table | GET | /sdi/dataset/table/{scroll}/{id} | wajib: scroll, id | array baris {id, nama, jenis, opd, satuan, <tahun>: nilai…} / {data:'empty', level:'1'} | satu halaman daftar data instansi konteks: id, nama, jenis, opd, satuan + satu kolom nilai tingkat kabupaten per tahun opsi; id diabaikan — BUG: filter tanpa hasil memicu galat SQL `IN ()` (422) alih-alih {data:'empty'} |
| getDetail | GET | /sdi/dataset/getDetail/{id} | wajib: id | objek {jadwal_rilis, periode, referensi:[{nama}] / null, type, formula, cara_hitung, jenis, urusan, sifat, member, tanggal_buat, pertumbuhan?} | metadata satu daftar data untuk pop-up toolbox Metadata: jadwal rilis, periode, referensi (nama), type, formula, cara hitung, jenis, urusan, sifat, pembuat, tanggal buat (+ pertumbuhan bila type pertumbuhan); tidak memeriksa instansi pemilik |
| detail | GET | /sdi/dataset/detail/{id} | wajib: id | {id, data:[[nama_kecamatan, nilai_tahun…]], column:[tahun…], list_kecamatan:[{id, nama, level_label}]} | matriks nilai per kecamatan × tahun opsi untuk satu daftar data (baris dibentangkan, komponen detail_wilayah); id = daftar_data.id — BUG: data tanpa satu pun nilai kecamatan memicu galat PHP (array_filter atas null) |
| getDetailKelurahan | POST | `{cmd:'getDetailKelurahan', data}` → /sdi/dataset | wajib: data | array [[nama_kelurahan, nilai_tahun…]] | matriks nilai per desa/kelurahan × tahun dalam satu kecamatan untuk satu daftar data |
| downloadFileXls | GET | /sdi/dataset/downloadFileXls/{id} | wajib: id | berkas "Dataset {nama}.xlsx" (Content-Disposition) | unduh XLSX satu daftar data: kepala ID/NAMA/SATUAN/TAHUN lalu baris kecamatan & kelurahan dengan nilai tahun aktif; tanpa pemakai di UI (toolbox baris menautkan perdataset/downloadFileXls); balasan berkas |
| downloadFileCsv | GET | /sdi/dataset/downloadFileCsv/{id} | wajib: id | berkas "Dataset {nama}.csv" (text/csv) | unduh CSV satu daftar data (bentuk sama dengan XLSX) — BUG: baris SATUAN tercetak dua kali dan baris TAHUN hilang; tanpa pemakai di UI; balasan berkas |
| filterFields | GET | /sdi/dataset/filterFields | — | array elemen | definisi elemen panel filter (json/dataset_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/dataset | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/dataset | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/dataset | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/dataset/filterReferensi | — | JSON array [{id, nama}] | opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (gerbang member konstruktor) |
| filterUrusan | GET | /sdi/dataset/filterUrusan | — | JSON array [{id, nama}] | opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (gerbang member konstruktor) |
| filterReferensiData | GET | /sdi/dataset/filterReferensiData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi |
| filterUrusanData | GET | /sdi/dataset/filterUrusanData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan |

Alur: **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

Field form (* = wajib): opd_id* gov2component (sumber: vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · daftar_data_id* gov2component (sumber: vue/field-daftar_data_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · nilai* number · periode* text · jenis* select (statistik, spasial) · type* select (angka, formula)

```json manifest
{
  "mvc": "dataset",
  "judul": "Dataset",
  "pola": [
    "P5b",
    "M2",
    "M4",
    "M9",
    "P12"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Pemanfaatan: tabel baca-saja nilai tingkat kabupaten per tahun untuk setiap daftar data instansi konteks (member ke atas); baris dibentangkan menjadi matriks kecamatan × tahun, lalu kelurahan × tahun. Agen: di MVC ini `detail/{id}` = matriks wilayah, metadata ada di `getDetail/{id}`; id selalu daftar_data.id; tidak ada cmd tulis.",
  "menu": "Tanpa menu aktif: item akar 'Dataset' hanya di menu_member.xml, menu_admin.xml, menu_admin_bps_bappeda.xml (berkas yang tidak lagi dipilih getMenus di index.php) dan entri Pemanfaatan > Dataset di menu_all.xml dikomentari — dibuka lewat URL /sdi/dataset",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/dataset/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data instansi konteks (opd_id sesi; akun ber-tagging OPD bps tanpa saring) yang lolos panel filter; id diabaikan",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/dataset/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data instansi konteks: id, nama, jenis, opd, satuan + satu kolom nilai tingkat kabupaten per tahun opsi; id diabaikan — BUG: filter tanpa hasil memicu galat SQL `IN ()` (422) alih-alih {data:'empty'}",
      "balasan": "array baris {id, nama, jenis, opd, satuan, <tahun>: nilai…} / {data:'empty', level:'1'}"
    },
    "getDetail": {
      "method": "GET",
      "uri": "/sdi/dataset/getDetail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "metadata satu daftar data untuk pop-up toolbox Metadata: jadwal rilis, periode, referensi (nama), type, formula, cara hitung, jenis, urusan, sifat, pembuat, tanggal buat (+ pertumbuhan bila type pertumbuhan); tidak memeriksa instansi pemilik",
      "balasan": "objek {jadwal_rilis, periode, referensi:[{nama}] / null, type, formula, cara_hitung, jenis, urusan, sifat, member, tanggal_buat, pertumbuhan?}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/dataset/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "matriks nilai per kecamatan × tahun opsi untuk satu daftar data (baris dibentangkan, komponen detail_wilayah); id = daftar_data.id — BUG: data tanpa satu pun nilai kecamatan memicu galat PHP (array_filter atas null)",
      "balasan": "{id, data:[[nama_kecamatan, nilai_tahun…]], column:[tahun…], list_kecamatan:[{id, nama, level_label}]}"
    },
    "getDetailKelurahan": {
      "method": "POST",
      "uri": "/sdi/dataset",
      "body": {
        "cmd": "getDetailKelurahan",
        "data": {
          "id": 123,
          "wilayah_id": 456
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "matriks nilai per desa/kelurahan × tahun dalam satu kecamatan untuk satu daftar data",
      "balasan": "array [[nama_kelurahan, nilai_tahun…]]"
    },
    "downloadFileXls": {
      "method": "GET",
      "uri": "/sdi/dataset/downloadFileXls/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "unduh XLSX satu daftar data: kepala ID/NAMA/SATUAN/TAHUN lalu baris kecamatan & kelurahan dengan nilai tahun aktif; tanpa pemakai di UI (toolbox baris menautkan perdataset/downloadFileXls)",
      "download": true,
      "balasan": "berkas \"Dataset {nama}.xlsx\" (Content-Disposition)"
    },
    "downloadFileCsv": {
      "method": "GET",
      "uri": "/sdi/dataset/downloadFileCsv/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "unduh CSV satu daftar data (bentuk sama dengan XLSX) — BUG: baris SATUAN tercetak dua kali dan baris TAHUN hilang; tanpa pemakai di UI",
      "download": true,
      "balasan": "berkas \"Dataset {nama}.csv\" (text/csv)"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/dataset/filterFields",
      "ringkas": "definisi elemen panel filter (json/dataset_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/dataset",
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
      "uri": "/sdi/dataset",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/dataset",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/dataset/filterReferensi",
      "wajib": [],
      "ringkas": "opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (gerbang member konstruktor)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/dataset/filterUrusan",
      "wajib": [],
      "ringkas": "opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (gerbang member konstruktor)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/dataset/filterReferensiData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi",
      "balasan": "tidak andal: galat kueri / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/dataset/filterUrusanData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan",
      "balasan": "tidak andal: galat kueri / array kosong"
    }
  },
  "field": [
    {
      "name": "opd_id",
      "type": "gov2component",
      "label": "Organisasi Perangkat Daerah",
      "required": true,
      "sumber": "vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "daftar_data_id",
      "type": "gov2component",
      "label": "Nama Data",
      "required": true,
      "sumber": "vue/field-daftar_data_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "nilai",
      "type": "number",
      "label": "Nilai",
      "required": true
    },
    {
      "name": "periode",
      "type": "text",
      "label": "Periode",
      "required": true
    },
    {
      "name": "jenis",
      "type": "select",
      "label": "Jenis",
      "required": true,
      "options": {
        "statistik": "Statistik",
        "spasial": "Spasial"
      }
    },
    {
      "name": "type",
      "type": "select",
      "label": "Type",
      "required": true,
      "options": {
        "angka": "Angka",
        "formula": "Formula"
      }
    }
  ],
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
<!-- manifest:mvc:dataset end -->
