# Manifest API — sdi/terbatas v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "terbatas",
  "judul": "Dataset Terbatas",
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

Dokumen MVC ini: `/sdi/terbatas/artefak` (konteks) · `/sdi/terbatas/artefak/manifes` (kontrak API) · `/sdi/terbatas/artefak/rilis` (riwayat) · `/sdi/terbatas/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:terbatas start -->
### terbatas — Dataset Terbatas

Konteks: Penyebarluasan: daftar data bersifat Terbatas beserta nilai per tahun untuk wilayah konteks, hanya untuk akun login (member ke atas), dengan unduh XLS/CSV. Agen: `table/{scroll}/{id}` memakai id = wilayah; member tanpa penugasan OPD melihat data Terbatas SEMUA instansi; cmd snapshot* menulis ke DB lewat GET. (narasi: `…/terbatas/artefak`). Pola P5b + M2 + M3 + M4 + M8 + M9 + P12; tabel `dataset`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/terbatas/count/{id} | wajib: id | {totalRecord} | jumlah daftar data bersifat Terbatas milik instansi konteks (semua instansi bila sesi tanpa opd_id) — TIDAK mengikuti panel filter maupun wilayah, jadi bisa berbeda dari isi tabel; id diabaikan (login member ke atas) |
| table | GET | /sdi/terbatas/table/{scroll}/{id} | wajib: scroll, id | array baris {id, kodeindikator, jenis, urusan, nama, sifat, satuan, cara_hitung, referensi, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'} | satu halaman daftar data bersifat Terbatas (instansi konteks, panel filter) dengan nilai per tahun untuk wilayah {id} — id = wilayah (kabupaten/kecamatan/desa) dari konteks topbar, diingat di sesi terbatas_id untuk unduhan; dipanggil lewat alias instance_terbatas_{kab,kec,kel} (login member ke atas) |
| detail | GET | /sdi/terbatas/detail/{id} | wajib: id | objek detail (referensi:[{nama}] / null; pertumbuhan hanya bila type pertumbuhan) | kartu metadata satu daftar data (jadwal rilis, periode, referensi, opd, type, formula, cara hitung, rekap satuan, deskripsi, kata kunci, lisensi, kontak, tanggal terbit, jenis, urusan, sifat, pembuat); id = daftar_data.id — hasilnya tidak tersaring sifat (login member ke atas) |
| xlsAll | GET | /sdi/terbatas/xlsAll | — | berkas Dataset_{level}_{wilayah}_Semua_{waktu}.xlsx (Content-Disposition) | unduh XLSX SEMUA baris Terbatas (tanpa batas halaman) untuk wilayah terakhir yang dibuka (sesi terbatas_id) dan filter aktif (login member ke atas); balasan berkas |
| xlsPerPage | GET | /sdi/terbatas/xlsPerPage | — | berkas Dataset_{level}_{wilayah}_Page_{n}_{waktu}.xlsx | unduh XLSX halaman tabel terakhir (scroll sesi terbatas_scroll) untuk wilayah terakhir & filter aktif (login member ke atas); balasan berkas |
| csvAll | GET | /sdi/terbatas/csvAll | — | berkas Dataset_…_Semua_{waktu}.csv (text/csv) | unduh CSV semua baris Terbatas untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (login member ke atas); balasan berkas |
| csvPerPage | GET | /sdi/terbatas/csvPerPage | — | berkas Dataset_…_Page_{n}_{waktu}.csv (text/csv) | unduh CSV halaman tabel terakhir untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (login member ke atas); balasan berkas |
| snapshotKelurahan | GET | /sdi/terbatas/snapshotKelurahan | — | {class, callback, notification:'Snapshot kelurahan Selesai !'} | TULIS lewat GET: upsert dataset_snapshot level kelurahan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (login member ke atas) |
| snapshotKecamatan | GET | /sdi/terbatas/snapshotKecamatan | — | {class, callback, notification:'Snapshot kecamatan Selesai !'} | TULIS lewat GET: upsert dataset_snapshot level kecamatan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (login member ke atas) |
| snapshotKabupaten | GET | /sdi/terbatas/snapshotKabupaten | — | {class, callback, notification:'Snapshot kabupaten Selesai !'} | TULIS lewat GET: upsert dataset_snapshot level kabupaten untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (login member ke atas) |
| filterFields | GET | /sdi/terbatas/filterFields | — | array elemen | definisi elemen panel filter (json/terbatas_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/terbatas | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/terbatas | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/terbatas | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/terbatas/filterReferensi | — | JSON array [{id, nama}] | opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (login member ke atas) |
| filterUrusan | GET | /sdi/terbatas/filterUrusan | — | JSON array [{id, nama}] | opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (login member ke atas) |
| filterReferensiData | GET | /sdi/terbatas/filterReferensiData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi |
| filterUrusanData | GET | /sdi/terbatas/filterUrusanData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan |

Alur: **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

```json manifest
{
  "mvc": "terbatas",
  "judul": "Dataset Terbatas",
  "pola": [
    "P5b",
    "M2",
    "M3",
    "M4",
    "M8",
    "M9",
    "P12"
  ],
  "tabel": "dataset",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Penyebarluasan: daftar data bersifat Terbatas beserta nilai per tahun untuk wilayah konteks, hanya untuk akun login (member ke atas), dengan unduh XLS/CSV. Agen: `table/{scroll}/{id}` memakai id = wilayah; member tanpa penugasan OPD melihat data Terbatas SEMUA instansi; cmd snapshot* menulis ke DB lewat GET.",
  "menu": "Penyebarluasan > Terbatas (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/terbatas/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data bersifat Terbatas milik instansi konteks (semua instansi bila sesi tanpa opd_id) — TIDAK mengikuti panel filter maupun wilayah, jadi bisa berbeda dari isi tabel; id diabaikan (login member ke atas)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/terbatas/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data bersifat Terbatas (instansi konteks, panel filter) dengan nilai per tahun untuk wilayah {id} — id = wilayah (kabupaten/kecamatan/desa) dari konteks topbar, diingat di sesi terbatas_id untuk unduhan; dipanggil lewat alias instance_terbatas_{kab,kec,kel} (login member ke atas)",
      "balasan": "array baris {id, kodeindikator, jenis, urusan, nama, sifat, satuan, cara_hitung, referensi, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/terbatas/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu metadata satu daftar data (jadwal rilis, periode, referensi, opd, type, formula, cara hitung, rekap satuan, deskripsi, kata kunci, lisensi, kontak, tanggal terbit, jenis, urusan, sifat, pembuat); id = daftar_data.id — hasilnya tidak tersaring sifat (login member ke atas)",
      "balasan": "objek detail (referensi:[{nama}] / null; pertumbuhan hanya bila type pertumbuhan)"
    },
    "xlsAll": {
      "method": "GET",
      "uri": "/sdi/terbatas/xlsAll",
      "wajib": [],
      "ringkas": "unduh XLSX SEMUA baris Terbatas (tanpa batas halaman) untuk wilayah terakhir yang dibuka (sesi terbatas_id) dan filter aktif (login member ke atas)",
      "download": true,
      "balasan": "berkas Dataset_{level}_{wilayah}_Semua_{waktu}.xlsx (Content-Disposition)"
    },
    "xlsPerPage": {
      "method": "GET",
      "uri": "/sdi/terbatas/xlsPerPage",
      "wajib": [],
      "ringkas": "unduh XLSX halaman tabel terakhir (scroll sesi terbatas_scroll) untuk wilayah terakhir & filter aktif (login member ke atas)",
      "download": true,
      "balasan": "berkas Dataset_{level}_{wilayah}_Page_{n}_{waktu}.xlsx"
    },
    "csvAll": {
      "method": "GET",
      "uri": "/sdi/terbatas/csvAll",
      "wajib": [],
      "ringkas": "unduh CSV semua baris Terbatas untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (login member ke atas)",
      "download": true,
      "balasan": "berkas Dataset_…_Semua_{waktu}.csv (text/csv)"
    },
    "csvPerPage": {
      "method": "GET",
      "uri": "/sdi/terbatas/csvPerPage",
      "wajib": [],
      "ringkas": "unduh CSV halaman tabel terakhir untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (login member ke atas)",
      "download": true,
      "balasan": "berkas Dataset_…_Page_{n}_{waktu}.csv (text/csv)"
    },
    "snapshotKelurahan": {
      "method": "GET",
      "uri": "/sdi/terbatas/snapshotKelurahan",
      "wajib": [],
      "ringkas": "TULIS lewat GET: upsert dataset_snapshot level kelurahan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (login member ke atas)",
      "balasan": "{class, callback, notification:'Snapshot kelurahan Selesai !'}"
    },
    "snapshotKecamatan": {
      "method": "GET",
      "uri": "/sdi/terbatas/snapshotKecamatan",
      "wajib": [],
      "ringkas": "TULIS lewat GET: upsert dataset_snapshot level kecamatan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (login member ke atas)",
      "balasan": "{class, callback, notification:'Snapshot kecamatan Selesai !'}"
    },
    "snapshotKabupaten": {
      "method": "GET",
      "uri": "/sdi/terbatas/snapshotKabupaten",
      "wajib": [],
      "ringkas": "TULIS lewat GET: upsert dataset_snapshot level kabupaten untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (login member ke atas)",
      "balasan": "{class, callback, notification:'Snapshot kabupaten Selesai !'}"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/terbatas/filterFields",
      "ringkas": "definisi elemen panel filter (json/terbatas_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/terbatas",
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
      "uri": "/sdi/terbatas",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/terbatas",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/terbatas/filterReferensi",
      "wajib": [],
      "ringkas": "opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (login member ke atas)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/terbatas/filterUrusan",
      "wajib": [],
      "ringkas": "opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (login member ke atas)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/terbatas/filterReferensiData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi",
      "balasan": "tidak andal: galat kueri / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/terbatas/filterUrusanData",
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
<!-- manifest:mvc:terbatas end -->
