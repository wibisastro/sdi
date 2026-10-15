# Manifest API — sdi/terbuka v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "terbuka",
  "judul": "Dataset Terbuka",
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

Dokumen MVC ini: `/sdi/terbuka/artefak` (konteks) · `/sdi/terbuka/artefak/manifes` (kontrak API) · `/sdi/terbuka/artefak/rilis` (riwayat) · `/sdi/terbuka/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:terbuka start -->
### terbuka — Dataset Terbuka

Konteks: Penyebarluasan: halaman publik (tanpa login) berisi daftar data bersifat Terbuka beserta nilainya per tahun untuk wilayah yang dipilih di topbar (kabupaten → kecamatan → desa), dengan unduh XLS/CSV. Agen: `table/{scroll}/{id}` memakai id = wilayah (bukan induk); count tidak ikut filter; nilai tidak disaring status telaah; cmd snapshotData tidak dipakai UI — jangan dipanggil. (narasi: `…/terbuka/artefak`). Pola P5b + M2 + M3 + M4 + M8 + M9 + P12; tabel `dataset`; auth `public` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/terbuka/count/{id} | wajib: id | {totalRecord} | jumlah daftar data bersifat Terbuka milik instansi konteks (semua instansi bila sesi tanpa opd_id) — TIDAK mengikuti panel filter maupun wilayah, jadi bisa berbeda dari isi tabel; id diabaikan (tanpa login) |
| table | GET | /sdi/terbuka/table/{scroll}/{id} | wajib: scroll, id | array baris {id, kodeindikator, jenis, urusan, nama, sifat, satuan, cara_hitung, referensi, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'} | satu halaman daftar data bersifat Terbuka (instansi konteks, panel filter) dengan nilai per tahun untuk wilayah {id} — id = wilayah (kabupaten/kecamatan/desa) dari konteks topbar, diingat di sesi terbuka_id untuk unduhan; dipanggil lewat alias instance_terbuka_{kab,kec,kel} (tanpa login) |
| detail | GET | /sdi/terbuka/detail/{id} | wajib: id | objek detail (referensi:[{nama}] / null; pertumbuhan hanya bila type pertumbuhan) | kartu metadata satu daftar data (jadwal rilis, periode, referensi, opd, type, formula, cara hitung, rekap satuan, deskripsi, kata kunci, lisensi, kontak, tanggal terbit, jenis, urusan, sifat, pembuat); id = daftar_data.id — hasilnya tidak tersaring sifat — jangan dianggap data publik (tanpa login) |
| xlsAll | GET | /sdi/terbuka/xlsAll | — | berkas Dataset_{level}_{wilayah}_Semua_{waktu}.xlsx (Content-Disposition) | unduh XLSX SEMUA baris Terbuka (tanpa batas halaman) untuk wilayah terakhir yang dibuka (sesi terbuka_id) dan filter aktif (tanpa login); balasan berkas |
| xlsPerPage | GET | /sdi/terbuka/xlsPerPage | — | berkas Dataset_{level}_{wilayah}_Page_{n}_{waktu}.xlsx | unduh XLSX halaman tabel terakhir (scroll sesi terbuka_scroll) untuk wilayah terakhir & filter aktif (tanpa login); balasan berkas |
| csvAll | GET | /sdi/terbuka/csvAll | — | berkas Dataset_…_Semua_{waktu}.csv (text/csv) | unduh CSV semua baris Terbuka untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (tanpa login); balasan berkas |
| csvPerPage | GET | /sdi/terbuka/csvPerPage | — | berkas Dataset_…_Page_{n}_{waktu}.csv (text/csv) | unduh CSV halaman tabel terakhir untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (tanpa login); balasan berkas |
| dataAll | GET | /sdi/terbuka/dataAll | — | JSON array [{id, nama}] | daftar (id, nama) daftar data non-spasial milik instansi konteks — sisa fitur snapshot, tanpa pemakai di UI; tamu tanpa opd_id mendapat array kosong |
| snapshotData | POST | `{cmd:'snapshotData', data}` → /sdi/terbuka | wajib: data | {class, callback, notification:'Snapshot {nama} Selesai !'} | TULIS: salin nilai terbaru satu daftar data untuk setiap wilayah kabupaten domain ke tabel dataset_snapshot (upsert) — tidak memeriksa role; komponen pemanggilnya di view dikomentari — jangan dipanggil |
| filterFields | GET | /sdi/terbuka/filterFields | — | array elemen | definisi elemen panel filter (json/terbuka_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/terbuka | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/terbuka | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/terbuka | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/terbuka/filterReferensi | — | JSON array [{id, nama}] | opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (tanpa login) |
| filterUrusan | GET | /sdi/terbuka/filterUrusan | — | JSON array [{id, nama}] | opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (tanpa login) |
| filterReferensiData | GET | /sdi/terbuka/filterReferensiData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi |
| filterUrusanData | GET | /sdi/terbuka/filterUrusanData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan |

Alur: **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

```json manifest
{
  "mvc": "terbuka",
  "judul": "Dataset Terbuka",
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
    "level": "public",
    "scope": "ctor"
  },
  "konteks": "Penyebarluasan: halaman publik (tanpa login) berisi daftar data bersifat Terbuka beserta nilainya per tahun untuk wilayah yang dipilih di topbar (kabupaten → kecamatan → desa), dengan unduh XLS/CSV. Agen: `table/{scroll}/{id}` memakai id = wilayah (bukan induk); count tidak ikut filter; nilai tidak disaring status telaah; cmd snapshotData tidak dipakai UI — jangan dipanggil.",
  "menu": "Penyebarluasan > Terbuka (menu_all.xml, menu_karo.xml); item akar 'Dataset' untuk pengunjung tanpa login (menu.xml) dan role guest (menu_guest.xml)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/terbuka/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data bersifat Terbuka milik instansi konteks (semua instansi bila sesi tanpa opd_id) — TIDAK mengikuti panel filter maupun wilayah, jadi bisa berbeda dari isi tabel; id diabaikan (tanpa login)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/terbuka/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data bersifat Terbuka (instansi konteks, panel filter) dengan nilai per tahun untuk wilayah {id} — id = wilayah (kabupaten/kecamatan/desa) dari konteks topbar, diingat di sesi terbuka_id untuk unduhan; dipanggil lewat alias instance_terbuka_{kab,kec,kel} (tanpa login)",
      "balasan": "array baris {id, kodeindikator, jenis, urusan, nama, sifat, satuan, cara_hitung, referensi, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/terbuka/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu metadata satu daftar data (jadwal rilis, periode, referensi, opd, type, formula, cara hitung, rekap satuan, deskripsi, kata kunci, lisensi, kontak, tanggal terbit, jenis, urusan, sifat, pembuat); id = daftar_data.id — hasilnya tidak tersaring sifat — jangan dianggap data publik (tanpa login)",
      "balasan": "objek detail (referensi:[{nama}] / null; pertumbuhan hanya bila type pertumbuhan)"
    },
    "xlsAll": {
      "method": "GET",
      "uri": "/sdi/terbuka/xlsAll",
      "wajib": [],
      "ringkas": "unduh XLSX SEMUA baris Terbuka (tanpa batas halaman) untuk wilayah terakhir yang dibuka (sesi terbuka_id) dan filter aktif (tanpa login)",
      "download": true,
      "balasan": "berkas Dataset_{level}_{wilayah}_Semua_{waktu}.xlsx (Content-Disposition)"
    },
    "xlsPerPage": {
      "method": "GET",
      "uri": "/sdi/terbuka/xlsPerPage",
      "wajib": [],
      "ringkas": "unduh XLSX halaman tabel terakhir (scroll sesi terbuka_scroll) untuk wilayah terakhir & filter aktif (tanpa login)",
      "download": true,
      "balasan": "berkas Dataset_{level}_{wilayah}_Page_{n}_{waktu}.xlsx"
    },
    "csvAll": {
      "method": "GET",
      "uri": "/sdi/terbuka/csvAll",
      "wajib": [],
      "ringkas": "unduh CSV semua baris Terbuka untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (tanpa login)",
      "download": true,
      "balasan": "berkas Dataset_…_Semua_{waktu}.csv (text/csv)"
    },
    "csvPerPage": {
      "method": "GET",
      "uri": "/sdi/terbuka/csvPerPage",
      "wajib": [],
      "ringkas": "unduh CSV halaman tabel terakhir untuk wilayah terakhir & filter aktif — BUG: hasil kosong membuat array_keys(null) gagal sehingga berkas rusak (tanpa login)",
      "download": true,
      "balasan": "berkas Dataset_…_Page_{n}_{waktu}.csv (text/csv)"
    },
    "dataAll": {
      "method": "GET",
      "uri": "/sdi/terbuka/dataAll",
      "wajib": [],
      "ringkas": "daftar (id, nama) daftar data non-spasial milik instansi konteks — sisa fitur snapshot, tanpa pemakai di UI; tamu tanpa opd_id mendapat array kosong",
      "balasan": "JSON array [{id, nama}]"
    },
    "snapshotData": {
      "method": "POST",
      "uri": "/sdi/terbuka",
      "body": {
        "cmd": "snapshotData",
        "data": {
          "item": {
            "id": 123,
            "nama": "Nama Data"
          }
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "TULIS: salin nilai terbaru satu daftar data untuk setiap wilayah kabupaten domain ke tabel dataset_snapshot (upsert) — tidak memeriksa role; komponen pemanggilnya di view dikomentari — jangan dipanggil",
      "balasan": "{class, callback, notification:'Snapshot {nama} Selesai !'}"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/terbuka/filterFields",
      "ringkas": "definisi elemen panel filter (json/terbuka_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/terbuka",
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
      "uri": "/sdi/terbuka",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/terbuka",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/terbuka/filterReferensi",
      "wajib": [],
      "ringkas": "opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (tanpa login)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/terbuka/filterUrusan",
      "wajib": [],
      "ringkas": "opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (tanpa login)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/terbuka/filterReferensiData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi",
      "balasan": "tidak andal: galat kueri / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/terbuka/filterUrusanData",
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
<!-- manifest:mvc:terbuka end -->
