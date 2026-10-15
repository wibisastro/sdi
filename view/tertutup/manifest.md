# Manifest API — sdi/tertutup v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "tertutup",
  "judul": "Dataset Tertutup",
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

Dokumen MVC ini: `/sdi/tertutup/artefak` (konteks) · `/sdi/tertutup/artefak/manifes` (kontrak API) · `/sdi/tertutup/artefak/rilis` (riwayat) · `/sdi/tertutup/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:tertutup start -->
### tertutup — Dataset Tertutup

Konteks: Penyebarluasan: daftar data bersifat Tertutup milik instansi akun, hanya untuk member ber-penugasan OPD, dengan nilai per tahun untuk wilayah konteks dan unduh XLS/CSV. Agen: gerbang 'member ber-OPD' hanya di halaman index() (J09) — cmd JSON & unduhan cukup login member; jangan dijadikan acuan izin. (narasi: `…/tertutup/artefak`). Pola P5b + M1 + M2 + M3 + M4 + M8 + M9 + P12; tabel `dataset`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/tertutup/count/{id} | wajib: id | {totalRecord} | jumlah daftar data bersifat Tertutup milik instansi konteks (semua instansi bila sesi tanpa opd_id) — TIDAK mengikuti panel filter maupun wilayah, jadi bisa berbeda dari isi tabel; id diabaikan (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| table | GET | /sdi/tertutup/table/{scroll}/{id} | wajib: scroll, id | array baris {id, kodeindikator, jenis, urusan, nama, sifat, satuan, cara_hitung, referensi, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'} | satu halaman daftar data bersifat Tertutup (instansi konteks, panel filter) dengan nilai per tahun untuk wilayah {id} — id = wilayah (kabupaten/kecamatan/desa) dari konteks topbar, diingat di sesi tertutup_id untuk unduhan; dipanggil lewat alias instance_tertutup_{kab,kec,kel} (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| detail | GET | /sdi/tertutup/detail/{id} | wajib: id | objek detail (referensi:[{nama}] / null; pertumbuhan hanya bila type pertumbuhan) | kartu metadata satu daftar data (jadwal rilis, periode, referensi, opd, type, formula, cara hitung, rekap satuan, deskripsi, kata kunci, lisensi, kontak, tanggal terbit, jenis, urusan, sifat, pembuat); id = daftar_data.id — hasilnya tidak tersaring sifat (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| xlsAll | GET | /sdi/tertutup/xlsAll | — | berkas Dataset_{level}_{wilayah}_Semua_{waktu}.xlsx (Content-Disposition) | unduh XLSX SEMUA baris Tertutup (tanpa batas halaman) untuk wilayah terakhir yang dibuka (sesi tertutup_id) dan filter aktif (cukup login member — gerbang 'member ber-OPD' hanya di index()); balasan berkas |
| xlsPerPage | GET | /sdi/tertutup/xlsPerPage | — | berkas Dataset_{level}_{wilayah}_Page_{n}_{waktu}.xlsx | unduh XLSX halaman tabel terakhir (scroll sesi tertutup_scroll) untuk wilayah terakhir & filter aktif (cukup login member — gerbang 'member ber-OPD' hanya di index()); balasan berkas |
| csvAll | GET | /sdi/tertutup/csvAll | — | berkas Dataset_…_Semua_{waktu}.csv (text/csv) | unduh CSV semua baris Tertutup untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (cukup login member — gerbang 'member ber-OPD' hanya di index()); balasan berkas |
| csvPerPage | GET | /sdi/tertutup/csvPerPage | — | berkas Dataset_…_Page_{n}_{waktu}.csv (text/csv) | unduh CSV halaman tabel terakhir untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (cukup login member — gerbang 'member ber-OPD' hanya di index()); balasan berkas |
| snapshotKelurahan | GET | /sdi/tertutup/snapshotKelurahan | — | {class, callback, notification:'Snapshot kelurahan Selesai !'} | TULIS lewat GET: upsert dataset_snapshot level kelurahan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| snapshotKecamatan | GET | /sdi/tertutup/snapshotKecamatan | — | {class, callback, notification:'Snapshot kecamatan Selesai !'} | TULIS lewat GET: upsert dataset_snapshot level kecamatan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| snapshotKabupaten | GET | /sdi/tertutup/snapshotKabupaten | — | {class, callback, notification:'Snapshot kabupaten Selesai !'} | TULIS lewat GET: upsert dataset_snapshot level kabupaten untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| filterFields | GET | /sdi/tertutup/filterFields | — | array elemen | definisi elemen panel filter (json/tertutup_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/tertutup | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/tertutup | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/tertutup | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/tertutup/filterReferensi | — | JSON array [{id, nama}] | opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| filterUrusan | GET | /sdi/tertutup/filterUrusan | — | JSON array [{id, nama}] | opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (cukup login member — gerbang 'member ber-OPD' hanya di index()) |
| filterReferensiData | GET | /sdi/tertutup/filterReferensiData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi |
| filterUrusanData | GET | /sdi/tertutup/filterUrusanData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan |

Alur: **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

```json manifest
{
  "mvc": "tertutup",
  "judul": "Dataset Tertutup",
  "pola": [
    "P5b",
    "M1",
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
  "konteks": "Penyebarluasan: daftar data bersifat Tertutup milik instansi akun, hanya untuk member ber-penugasan OPD, dengan nilai per tahun untuk wilayah konteks dan unduh XLS/CSV. Agen: gerbang 'member ber-OPD' hanya di halaman index() (J09) — cmd JSON & unduhan cukup login member; jangan dijadikan acuan izin.",
  "menu": "Penyebarluasan > Tertutup (menu_all.xml, menu_karo.xml) — tampil untuk semua role login, tetapi halaman hanya terbuka bagi member ber-OPD",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/tertutup/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data bersifat Tertutup milik instansi konteks (semua instansi bila sesi tanpa opd_id) — TIDAK mengikuti panel filter maupun wilayah, jadi bisa berbeda dari isi tabel; id diabaikan (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/tertutup/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data bersifat Tertutup (instansi konteks, panel filter) dengan nilai per tahun untuk wilayah {id} — id = wilayah (kabupaten/kecamatan/desa) dari konteks topbar, diingat di sesi tertutup_id untuk unduhan; dipanggil lewat alias instance_tertutup_{kab,kec,kel} (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "array baris {id, kodeindikator, jenis, urusan, nama, sifat, satuan, cara_hitung, referensi, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/tertutup/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu metadata satu daftar data (jadwal rilis, periode, referensi, opd, type, formula, cara hitung, rekap satuan, deskripsi, kata kunci, lisensi, kontak, tanggal terbit, jenis, urusan, sifat, pembuat); id = daftar_data.id — hasilnya tidak tersaring sifat (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "objek detail (referensi:[{nama}] / null; pertumbuhan hanya bila type pertumbuhan)"
    },
    "xlsAll": {
      "method": "GET",
      "uri": "/sdi/tertutup/xlsAll",
      "wajib": [],
      "ringkas": "unduh XLSX SEMUA baris Tertutup (tanpa batas halaman) untuk wilayah terakhir yang dibuka (sesi tertutup_id) dan filter aktif (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "download": true,
      "balasan": "berkas Dataset_{level}_{wilayah}_Semua_{waktu}.xlsx (Content-Disposition)"
    },
    "xlsPerPage": {
      "method": "GET",
      "uri": "/sdi/tertutup/xlsPerPage",
      "wajib": [],
      "ringkas": "unduh XLSX halaman tabel terakhir (scroll sesi tertutup_scroll) untuk wilayah terakhir & filter aktif (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "download": true,
      "balasan": "berkas Dataset_{level}_{wilayah}_Page_{n}_{waktu}.xlsx"
    },
    "csvAll": {
      "method": "GET",
      "uri": "/sdi/tertutup/csvAll",
      "wajib": [],
      "ringkas": "unduh CSV semua baris Tertutup untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "download": true,
      "balasan": "berkas Dataset_…_Semua_{waktu}.csv (text/csv)"
    },
    "csvPerPage": {
      "method": "GET",
      "uri": "/sdi/tertutup/csvPerPage",
      "wajib": [],
      "ringkas": "unduh CSV halaman tabel terakhir untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "download": true,
      "balasan": "berkas Dataset_…_Page_{n}_{waktu}.csv (text/csv)"
    },
    "snapshotKelurahan": {
      "method": "GET",
      "uri": "/sdi/tertutup/snapshotKelurahan",
      "wajib": [],
      "ringkas": "TULIS lewat GET: upsert dataset_snapshot level kelurahan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "{class, callback, notification:'Snapshot kelurahan Selesai !'}"
    },
    "snapshotKecamatan": {
      "method": "GET",
      "uri": "/sdi/tertutup/snapshotKecamatan",
      "wajib": [],
      "ringkas": "TULIS lewat GET: upsert dataset_snapshot level kecamatan untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "{class, callback, notification:'Snapshot kecamatan Selesai !'}"
    },
    "snapshotKabupaten": {
      "method": "GET",
      "uri": "/sdi/tertutup/snapshotKabupaten",
      "wajib": [],
      "ringkas": "TULIS lewat GET: upsert dataset_snapshot level kabupaten untuk SEMUA daftar data instansi konteks (semua instansi bila tanpa opd_id) tanpa melihat sifat — BUG: tiap baris tahun menimpa snapshot wilayah yang sama sehingga hanya satu tahun tersisa; tanpa pemakai di UI (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "{class, callback, notification:'Snapshot kabupaten Selesai !'}"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/tertutup/filterFields",
      "ringkas": "definisi elemen panel filter (json/tertutup_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/tertutup",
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
      "uri": "/sdi/tertutup",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/tertutup",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/tertutup/filterReferensi",
      "wajib": [],
      "ringkas": "opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/tertutup/filterUrusan",
      "wajib": [],
      "ringkas": "opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (cukup login member — gerbang 'member ber-OPD' hanya di index())",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/tertutup/filterReferensiData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi",
      "balasan": "tidak andal: galat kueri / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/tertutup/filterUrusanData",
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
<!-- manifest:mvc:tertutup end -->
