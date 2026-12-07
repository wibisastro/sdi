# Manifest API — sdi/perdataset v1.2.1

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "perdataset",
  "judul": "Per Data Set",
  "versi": "1.2.1",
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

Dokumen MVC ini: `/sdi/perdataset/artefak` (konteks) · `/sdi/perdataset/artefak/manifes` (kontrak API) · `/sdi/perdataset/artefak/rilis` (riwayat) · `/sdi/perdataset/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:perdataset start -->
### perdataset — Per Data Set

Konteks: Pengumpulan per dataset: satu daftar data diisi untuk banyak wilayah (kabupaten, kecamatan, desa) dan semua tahun sekaligus lewat webgrid, plus Hitung Rekap (kelurahan → kecamatan → kabupaten) dan unduh XLSX. Agen: cmd tulis (saveWebgrid*, hitungRekap*) hanya digerbang login member — penugasan OPD diperiksa di index() saja — dan melewati tahun yang sudah approved; hitungRekapKabupaten menulis lewat GET. (narasi: `…/perdataset/artefak`). Pola P4 + M1 + M2 + M4 + M8 + M9 + P12; tabel `daftar_data`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| accessPage | GET | /sdi/perdataset/accessPage | — | kosong bila lolos / AccessDenied: Akses Halaman ditolak. | gerbang halaman (member wajib punya penugasan OPD; admin/webmaster lolos) yang ikut terekspos sebagai cmd — dipanggil langsung hanya menguji gerbang |
| count | GET | /sdi/perdataset/count/{id} | wajib: id | {totalRecord} | jumlah daftar data instansi konteks (opd_id sesi) yang lolos panel filter; id diabaikan; dihitung atas FROM+JOIN+WHERE yang sama dengan `table` dan selalu `{totalRecord:int}` — `[]` saat query galat dulu menghapus slider Scroll (#11715) |
| table | GET | /sdi/perdataset/table/{scroll}/{id} | wajib: scroll, id | array baris {id, nama, jenis, opd, satuan, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'} | satu halaman daftar data instansi konteks + kolom nilai kabupaten per tahun; scroll disimpan ke sesi (perdataset_scroll) untuk getDataWebgrid; id diabaikan; baris diurutkan `parent.id` agar offset scroll stabil (#11715) dan `fetchDataset` tidak lagi mengirim `IN ()` saat tak ada baris (#11718) |
| getDetail | GET | /sdi/perdataset/getDetail/{id} | wajib: id | objek {jadwal_rilis, periode, referensi:[{nama}] / null, type, formula, cara_hitung, jenis, urusan, sifat, member, tanggal_buat, pertumbuhan?} | metadata satu daftar data untuk pop-up Metadata (jadwal rilis, periode, referensi, type, formula, cara hitung, jenis, urusan, sifat, pembuat); tidak memeriksa instansi pemilik |
| detail | GET | /sdi/perdataset/detail/{id} | wajib: id | {id, data, column, list_kecamatan, column_webgrid, data_webgrid, profile} | matriks nilai kecamatan × tahun satu daftar data, sekaligus bentuk webgrid (id, kecamatan, tahun…) untuk entri tingkat kecamatan; id = daftar_data.id; daftar data tanpa nilai kecamatan membalas sel `null`, bukan galat PHP (#11718) |
| getDetailKelurahan | POST | `{cmd:'getDetailKelurahan', data}` → /sdi/perdataset | wajib: data | {list:[[nama, nilai…]], list_webgrid:[[id, nama, nilai…]], column_webgrid:['id','desa/kelurahan', tahun…]} | matriks nilai desa/kelurahan × tahun dalam satu kecamatan + bentuk webgrid untuk entri tingkat desa |
| getDataWebgrid | GET | /sdi/perdataset/getDataWebgrid | — | JSON {list:[[id, nama, nilai…]], column:['id','nama', tahun…]} | isi webgrid tingkat kabupaten (mode Input Data) untuk scroll sesi terakhir (perdataset_scroll): id, nama, nilai kabupaten per tahun; sumber baris = `table` (menghormati opd_id sesi + panel filter + urutan scroll) — dulu memakai kueri terpisah tanpa filter sehingga bisa berbeda dari tabel yang tampil (#11718) |
| saveWebgrid | POST | `{cmd:'saveWebgrid', data}` → /sdi/perdataset | wajib: data | {class, callback:'infoSnackbar', notification:'Data Berhasil disimpan'} | TULIS: simpan nilai satu daftar data untuk banyak kecamatan/desa × tahun ke tabel dataset (+ riwayat history_dataset); tahun berstatus approved dilewati, teks non-angka jadi NULL — tidak memeriksa penugasan instansi/wilayah/data |
| saveWebgridKabupaten | POST | `{cmd:'saveWebgridKabupaten', data}` → /sdi/perdataset | wajib: data | {class, callback:'infoSnackbar', notification} | TULIS: simpan nilai tingkat kabupaten untuk banyak daftar data × tahun (baris = [daftar_data_id, nama, nilai…]); tahun approved dilewati — tidak memeriksa instansi pemilik daftar data |
| getKecamatan | GET | /sdi/perdataset/getKecamatan | — | JSON array [{id, nama, level_label}] | daftar kecamatan kabupaten domain (pilihan modal Rekap Semua) |
| hitungRekapKecamatan | POST | `{cmd:'hitungRekapKecamatan', data}` → /sdi/perdataset | wajib: data | {class, callback, notification:'Hitung Rekap Kecamatan {nama} Selesai !'} | TULIS: hitung rekap satu kecamatan = JUMLAH nilai desa/kelurahan per tahun untuk satu daftar data, simpan ke dataset level kecamatan (+ history); tahun approved dilewati; selalu SUM (tidak mengikuti rekap satuan) |
| hitungRekapKabupaten | GET | /sdi/perdataset/hitungRekapKabupaten/{id} | wajib: id | {class, callback, notification:'Hitung Rekap Kabupaten Selesai !'} | TULIS lewat GET: hitung rekap kabupaten = JUMLAH nilai kecamatan per tahun untuk satu daftar data, simpan ke dataset level kabupaten; tahun approved dilewati — BUG: variabel $nilaiKec tak terdefinisi sehingga tiap jalan menambah baris history_dataset |
| downloadFileXls | GET | /sdi/perdataset/downloadFileXls/{id} | wajib: id | berkas "Dataset {nama}_{waktu}.xlsx" (Content-Disposition) | unduh XLSX satu daftar data: kepala ID/NAMA/SATUAN, baris TOTAL (nilai kabupaten), lalu kecamatan & kelurahan × semua tahun opsi; juga dipakai toolbox baris halaman lain (sdi-tablepack menautkan perdataset/downloadFileXls); balasan berkas |
| filterFields | GET | /sdi/perdataset/filterFields | — | array elemen | definisi elemen panel filter (json/perdataset_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/perdataset | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/perdataset | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/perdataset | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/perdataset/filterReferensi | — | JSON array [{id, nama}] | opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (gerbang member konstruktor) |
| filterUrusan | GET | /sdi/perdataset/filterUrusan | — | JSON array [{id, nama}] | opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (gerbang member konstruktor) |
| filterReferensiData | GET | /sdi/perdataset/filterReferensiData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi |
| filterUrusanData | GET | /sdi/perdataset/filterUrusanData | — | tidak andal: galat kueri / array kosong | helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; dipanggil lewat URL kueri gagal karena controller tidak punya `tbl` — jangan dipakai, gunakan filterUrusan |

Alur: **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

```json manifest
{
  "mvc": "perdataset",
  "judul": "Per Data Set",
  "pola": [
    "P4",
    "M1",
    "M2",
    "M4",
    "M8",
    "M9",
    "P12"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Pengumpulan per dataset: satu daftar data diisi untuk banyak wilayah (kabupaten, kecamatan, desa) dan semua tahun sekaligus lewat webgrid, plus Hitung Rekap (kelurahan → kecamatan → kabupaten) dan unduh XLSX. Agen: cmd tulis (saveWebgrid*, hitungRekap*) hanya digerbang login member — penugasan OPD diperiksa di index() saja — dan melewati tahun yang sudah approved; hitungRekapKabupaten menulis lewat GET.",
  "menu": "Pengumpulan > Per Dataset (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "accessPage": {
      "method": "GET",
      "uri": "/sdi/perdataset/accessPage",
      "wajib": [],
      "ringkas": "gerbang halaman (member wajib punya penugasan OPD; admin/webmaster lolos) yang ikut terekspos sebagai cmd — dipanggil langsung hanya menguji gerbang",
      "balasan": "kosong bila lolos / AccessDenied: Akses Halaman ditolak."
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/perdataset/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data instansi konteks (opd_id sesi) yang lolos panel filter; id diabaikan; selalu {totalRecord:int} (#11715)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/perdataset/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data instansi konteks + kolom nilai kabupaten per tahun; scroll disimpan ke sesi (perdataset_scroll) untuk getDataWebgrid; id diabaikan; baris diurutkan parent.id (#11715) dan fetchDataset tidak lagi mengirim IN () saat tak ada baris (#11718)",
      "balasan": "array baris {id, nama, jenis, opd, satuan, wilayah_id, <tahun>: nilai…} / {data:'empty', level:'1'}"
    },
    "getDetail": {
      "method": "GET",
      "uri": "/sdi/perdataset/getDetail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "metadata satu daftar data untuk pop-up Metadata (jadwal rilis, periode, referensi, type, formula, cara hitung, jenis, urusan, sifat, pembuat); tidak memeriksa instansi pemilik",
      "balasan": "objek {jadwal_rilis, periode, referensi:[{nama}] / null, type, formula, cara_hitung, jenis, urusan, sifat, member, tanggal_buat, pertumbuhan?}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/perdataset/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "matriks nilai kecamatan × tahun satu daftar data, sekaligus bentuk webgrid (id, kecamatan, tahun…) untuk entri tingkat kecamatan; id = daftar_data.id; daftar data tanpa nilai kecamatan membalas sel null, bukan galat PHP (#11718)",
      "balasan": "{id, data, column, list_kecamatan, column_webgrid, data_webgrid, profile}"
    },
    "getDetailKelurahan": {
      "method": "POST",
      "uri": "/sdi/perdataset",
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
      "ringkas": "matriks nilai desa/kelurahan × tahun dalam satu kecamatan + bentuk webgrid untuk entri tingkat desa",
      "balasan": "{list:[[nama, nilai…]], list_webgrid:[[id, nama, nilai…]], column_webgrid:['id','desa/kelurahan', tahun…]}"
    },
    "getDataWebgrid": {
      "method": "GET",
      "uri": "/sdi/perdataset/getDataWebgrid",
      "wajib": [],
      "ringkas": "isi webgrid tingkat kabupaten (mode Input Data) untuk scroll sesi terakhir (perdataset_scroll): id, nama, nilai kabupaten per tahun; sumber baris = table (opd_id sesi + panel filter + urutan scroll) — dulu kueri terpisah tanpa filter (#11718)",
      "balasan": "JSON {list:[[id, nama, nilai…]], column:['id','nama', tahun…]}"
    },
    "saveWebgrid": {
      "method": "POST",
      "uri": "/sdi/perdataset",
      "body": {
        "cmd": "saveWebgrid",
        "data": {
          "id": 123,
          "data": [
            [
              456,
              "Nama Wilayah",
              "10",
              "12"
            ]
          ]
        }
      },
      "wajib": [
        "data.id",
        "data.data"
      ],
      "ringkas": "TULIS: simpan nilai satu daftar data untuk banyak kecamatan/desa × tahun ke tabel dataset (+ riwayat history_dataset); tahun berstatus approved dilewati, teks non-angka jadi NULL — tidak memeriksa penugasan instansi/wilayah/data",
      "balasan": "{class, callback:'infoSnackbar', notification:'Data Berhasil disimpan'}",
      "baris": {
        "kolom": [
          "wilayah_id",
          "nama",
          "nilai[tahun]"
        ],
        "wajib": [
          "wilayah_id",
          "nilai[tahun]"
        ],
        "kelompok": "daftar_data_id",
        "tahun": "detail/{id}.column",
        "catatan": "nilai[tahun] = satu kolom per tahun, urutan persis kolom tahun balasan detail/{id} (column) atau getDetailKelurahan (column_webgrid[2:]); SEMUA kolom tahun wajib — kolom yang tidak dikirim ditulis NULL ($value[$i] ?? null); tahun berstatus approved dilewati tanpa pesan; kirim nilai sebagai string seperti balasan detail agar nilai yang sama tidak dicatat ulang ke history_dataset"
      }
    },
    "saveWebgridKabupaten": {
      "method": "POST",
      "uri": "/sdi/perdataset",
      "body": {
        "cmd": "saveWebgridKabupaten",
        "data": {
          "data": [
            [
              123,
              "Nama Data",
              "10",
              "12"
            ]
          ]
        }
      },
      "wajib": [
        "data.data"
      ],
      "ringkas": "TULIS: simpan nilai tingkat kabupaten untuk banyak daftar data × tahun (baris = [daftar_data_id, nama, nilai…]); tahun approved dilewati — tidak memeriksa instansi pemilik daftar data",
      "balasan": "{class, callback:'infoSnackbar', notification}",
      "baris": {
        "kolom": [
          "daftar_data_id",
          "nama",
          "nilai[tahun]"
        ],
        "wajib": [
          "daftar_data_id",
          "nilai[tahun]"
        ],
        "kelompok": null,
        "tahun": "getDataWebgrid.column[2:]",
        "catatan": "SEMUA kolom tahun wajib (yang tidak dikirim ditulis NULL); tahun approved dilewati tanpa pesan; panggil table/{scroll}/0 dulu karena getDataWebgrid memakai scroll sesi"
      }
    },
    "getKecamatan": {
      "method": "GET",
      "uri": "/sdi/perdataset/getKecamatan",
      "wajib": [],
      "ringkas": "daftar kecamatan kabupaten domain (pilihan modal Rekap Semua)",
      "balasan": "JSON array [{id, nama, level_label}]"
    },
    "hitungRekapKecamatan": {
      "method": "POST",
      "uri": "/sdi/perdataset",
      "body": {
        "cmd": "hitungRekapKecamatan",
        "data": {
          "id": 123,
          "wilayah_id": 456
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "TULIS: hitung rekap satu kecamatan = JUMLAH nilai desa/kelurahan per tahun untuk satu daftar data, simpan ke dataset level kecamatan (+ history); tahun approved dilewati; selalu SUM (tidak mengikuti rekap satuan)",
      "balasan": "{class, callback, notification:'Hitung Rekap Kecamatan {nama} Selesai !'}"
    },
    "hitungRekapKabupaten": {
      "method": "GET",
      "uri": "/sdi/perdataset/hitungRekapKabupaten/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "TULIS lewat GET: hitung rekap kabupaten = JUMLAH nilai kecamatan per tahun untuk satu daftar data, simpan ke dataset level kabupaten; tahun approved dilewati — BUG: variabel $nilaiKec tak terdefinisi sehingga tiap jalan menambah baris history_dataset",
      "balasan": "{class, callback, notification:'Hitung Rekap Kabupaten Selesai !'}"
    },
    "downloadFileXls": {
      "method": "GET",
      "uri": "/sdi/perdataset/downloadFileXls/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "unduh XLSX satu daftar data: kepala ID/NAMA/SATUAN, baris TOTAL (nilai kabupaten), lalu kecamatan & kelurahan × semua tahun opsi; juga dipakai toolbox baris halaman lain (sdi-tablepack menautkan perdataset/downloadFileXls)",
      "download": true,
      "balasan": "berkas \"Dataset {nama}_{waktu}.xlsx\" (Content-Disposition)"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/perdataset/filterFields",
      "ringkas": "definisi elemen panel filter (json/perdataset_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/perdataset",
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
      "uri": "/sdi/perdataset",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/perdataset",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/perdataset/filterReferensi",
      "wajib": [],
      "ringkas": "opsi dropdown Referensi panel filter: seluruh ref_referensi urut nama, nama dibersihkan dari spasi/NBSP (gerbang member konstruktor)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/perdataset/filterUrusan",
      "wajib": [],
      "ringkas": "opsi kategori urusan (ref_urusan level_label='kategori', urut kode) untuk panel filter (gerbang member konstruktor)",
      "balasan": "JSON array [{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/perdataset/filterReferensiData",
      "wajib": [],
      "ringkas": "helper trait FilterReferensiOptions yang ikut terekspos sebagai cmd; bila dipanggil lewat URL ia berjalan di controller yang tidak punya `tbl` sehingga kueri gagal — jangan dipakai, gunakan filterReferensi",
      "balasan": "tidak andal: galat kueri / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/perdataset/filterUrusanData",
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
<!-- manifest:mvc:perdataset end -->
