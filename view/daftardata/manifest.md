# Manifest API — sdi/daftardata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "daftardata",
  "judul": "Daftar Data",
  "versi": "1.0.0",
  "dibangkitkan": "2026-10-15T22:16:05+00:00",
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

Dokumen MVC ini: `/sdi/daftardata/artefak` (konteks) · `/sdi/daftardata/artefak/manifes` (kontrak API) · `/sdi/daftardata/artefak/rilis` (riwayat) · `/sdi/daftardata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:daftardata start -->
### daftardata — Daftar Data

Konteks: Daftar nama data (tabel `daftar_data`) di tahap Perencanaan: tambah/ubah nama lewat form atau webgrid, hapus = arsip ke `history_daftar_data` (dipulihkan webmaster di `datadelete`), riwayat & pulihkan versi metadata, unduh XLS/CSV; kolom metadata lainnya diisi di `metadata` (tabel sama). Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/daftardata/artefak`). Pola P1 + P4 + P6 + P6b + P12 + M2 + M4 + M9; tabel `daftar_data`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/daftardata/fields | — | array field | definisi field form (json/daftardata.json); field pertama cmd |
| count | GET | /sdi/daftardata/count/{id} | wajib: id | {totalRecord} | jumlah daftar data dengan saringan instansi & panel filter yang sama dengan table; id tidak dipakai (kirim 0) |
| table | GET | /sdi/daftardata/table/{scroll}/{id} | wajib: scroll, id | array baris | {data:'empty'} | satu halaman {id, nama, opd, urusan, satuan}; login ber-instansi → hanya opd_id instansi konteks (portal bps melihat semua); nomor scroll disimpan di sesi untuk unduhan & webgrid Ubah |
| add | POST | `{cmd:'add', nama}` → /sdi/daftardata | wajib: nama | {class:'is-primary', id} | 422 is-warning bila nama kosong | tambah satu daftar data hanya dengan nama (periode_tahun = tahun aktif) dan catat versi awal ke history_metadata; tidak memeriksa role |
| edit | GET | /sdi/daftardata/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, nama}` → /sdi/daftardata | wajib: id, nama | {class:'is-info'} | ganti nama satu daftar data (panggil edit/{id} dulu) dan catat perubahan ke history_metadata; tidak memeriksa role |
| del | POST | `{cmd:'del', id}` → /sdi/daftardata | wajib: id | {class:'is-primary', callback:'confirmClose', id} | {class:'danger', notification:'Error Log History: …'} | DESTRUKTIF: salin baris ke history_daftar_data lalu hapus dari daftar_data (pulihkan lewat datadelete, webmaster); penugasan tagging_datamember tidak ikut dibersihkan; tidak memeriksa role — tampilkan edit/{id} dan minta konfirmasi; panggil `edit` dulu, minta konfirmasi pengguna |
| detail | GET | /sdi/daftardata/detail/{id} | wajib: id | objek detail | kartu metadata satu daftar data (id = daftar_data.id): instansi, jadwal rilis, periode, type/formula, cara hitung, DCAT, jenis, urusan, satuan+rekap, sifat, definisi standar, pembuat/pengubah; referensi sebagai daftar nama |
| save | POST | `{cmd:'save', data}` → /sdi/daftardata | wajib: data.type, data.data | {class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} | {class:'error', notification} | simpan massal webgrid: create menambah nama baru (nama yang sudah ada diperbarui, bukan diduplikasi), edit mengganti nama per id; tiap baris dicatat ke history_metadata; tanpa validasi server dan tanpa cek role |
| getListEditWebgrid | GET | /sdi/daftardata/getListEditWebgrid | — | {list:[[id, nama], …]} | isi awal webgrid Ubah: baris [id, nama] dari halaman tabel terakhir (scroll di sesi, filter aktif) |
| xlsAll | GET | /sdi/daftardata/xlsAll | — | berkas Daftar_Data_Semua_{waktu}.xlsx (Content-Disposition) | unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai XLSX; tidak memeriksa login; balasan berkas |
| xlsPerPage | GET | /sdi/daftardata/xlsPerPage | — | berkas Daftar_Data_Page_{scroll}_{waktu}.xlsx (Content-Disposition) | unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai XLSX; tidak memeriksa login; balasan berkas |
| csvAll | GET | /sdi/daftardata/csvAll | — | berkas Daftar_Data_Semua_{waktu}.csv (Content-Disposition) | unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai CSV; gagal (500) bila hasilnya kosong; tidak memeriksa login; balasan berkas |
| csvPerPage | GET | /sdi/daftardata/csvPerPage | — | berkas Daftar_Data_Page_{scroll}_{waktu}.csv (Content-Disposition) | unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai CSV; gagal (500) bila hasilnya kosong; tidak memeriksa login; balasan berkas |
| filterFields | GET | /sdi/daftardata/filterFields | — | array elemen | definisi elemen panel filter (json/daftardata_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/daftardata | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/daftardata | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/daftardata | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/daftardata/filterReferensi | — | [{id, nama}] | opsi elemen filter Referensi: seluruh ref_referensi (nama dibersihkan dari spasi/NBSP) |
| filterUrusan | GET | /sdi/daftardata/filterUrusan | — | [{id, nama}] | opsi urusan level kategori (ref_urusan); tersedia tetapi tidak dipakai json filter MVC ini |
| filterReferensiData | GET | /sdi/daftardata/filterReferensiData | — | galat / array kosong | BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterReferensi |
| filterUrusanData | GET | /sdi/daftardata/filterUrusanData | — | galat / array kosong | BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterUrusan |
| getHistory | POST | `{cmd:'getHistory', data}` → /sdi/daftardata | wajib: data.id | array riwayat | riwayat perubahan metadata satu daftar data (data.id = daftar_data.id), terbaru dulu |
| pulihkanHistory | POST | `{cmd:'pulihkanHistory', data}` → /sdi/daftardata | wajib: data.history_id; opsional: data.versi | notifikasi | pulihkan metadata ke versi riwayat (data.history_id = history_metadata.id; versi 'sesudah' atau 'sebelum'); wajib login tetapi tidak memeriksa role admin; pemulihan dicatat sebagai riwayat baru; panggil `getHistory` dulu, minta konfirmasi pengguna |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **riwayat** getHistory · **pulihkan** getHistory → pulihkanHistory · **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

Field form (* = wajib): nama* text

```json manifest
{
  "mvc": "daftardata",
  "judul": "Daftar Data",
  "pola": [
    "P1",
    "P4",
    "P6",
    "P6b",
    "P12",
    "M2",
    "M4",
    "M9"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Daftar nama data (tabel `daftar_data`) di tahap Perencanaan: tambah/ubah nama lewat form atau webgrid, hapus = arsip ke `history_daftar_data` (dipulihkan webmaster di `datadelete`), riwayat & pulihkan versi metadata, unduh XLS/CSV; kolom metadata lainnya diisi di `metadata` (tabel sama). Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "Perencanaan > Daftar (menu_all.xml — sidebar member/admin/webmaster; halaman hanya admin ke atas)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/daftardata/fields",
      "ringkas": "definisi field form (json/daftardata.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/daftardata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data dengan saringan instansi & panel filter yang sama dengan table; id tidak dipakai (kirim 0)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/daftardata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman {id, nama, opd, urusan, satuan}; login ber-instansi → hanya opd_id instansi konteks (portal bps melihat semua); nomor scroll disimpan di sesi untuk unduhan & webgrid Ubah",
      "balasan": "array baris | {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "nama"
      ],
      "opsional": [],
      "ringkas": "tambah satu daftar data hanya dengan nama (periode_tahun = tahun aktif) dan catat versi awal ke history_metadata; tidak memeriksa role",
      "balasan": "{class:'is-primary', id} | 422 is-warning bila nama kosong"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/daftardata/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "nama"
      ],
      "opsional": [],
      "ringkas": "ganti nama satu daftar data (panggil edit/{id} dulu) dan catat perubahan ke history_metadata; tidak memeriksa role",
      "balasan": "{class:'is-info'}"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "DESTRUKTIF: salin baris ke history_daftar_data lalu hapus dari daftar_data (pulihkan lewat datadelete, webmaster); penugasan tagging_datamember tidak ikut dibersihkan; tidak memeriksa role — tampilkan edit/{id} dan minta konfirmasi",
      "balasan": "{class:'is-primary', callback:'confirmClose', id} | {class:'danger', notification:'Error Log History: …'}",
      "konfirmasi": "edit"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/daftardata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu metadata satu daftar data (id = daftar_data.id): instansi, jadwal rilis, periode, type/formula, cara hitung, DCAT, jenis, urusan, satuan+rekap, sifat, definisi standar, pembuat/pengubah; referensi sebagai daftar nama",
      "balasan": "objek detail"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "save",
        "data": {
          "type": "create|edit",
          "data": "[[nama], …] untuk create | [[id, nama], …] untuk edit"
        }
      },
      "wajib": [
        "data.type",
        "data.data"
      ],
      "ringkas": "simpan massal webgrid: create menambah nama baru (nama yang sudah ada diperbarui, bukan diduplikasi), edit mengganti nama per id; tiap baris dicatat ke history_metadata; tanpa validasi server dan tanpa cek role",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} | {class:'error', notification}"
    },
    "getListEditWebgrid": {
      "method": "GET",
      "uri": "/sdi/daftardata/getListEditWebgrid",
      "wajib": [],
      "ringkas": "isi awal webgrid Ubah: baris [id, nama] dari halaman tabel terakhir (scroll di sesi, filter aktif)",
      "balasan": "{list:[[id, nama], …]}"
    },
    "xlsAll": {
      "method": "GET",
      "uri": "/sdi/daftardata/xlsAll",
      "wajib": [],
      "ringkas": "unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai XLSX; tidak memeriksa login",
      "download": true,
      "balasan": "berkas Daftar_Data_Semua_{waktu}.xlsx (Content-Disposition)"
    },
    "xlsPerPage": {
      "method": "GET",
      "uri": "/sdi/daftardata/xlsPerPage",
      "wajib": [],
      "ringkas": "unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai XLSX; tidak memeriksa login",
      "download": true,
      "balasan": "berkas Daftar_Data_Page_{scroll}_{waktu}.xlsx (Content-Disposition)"
    },
    "csvAll": {
      "method": "GET",
      "uri": "/sdi/daftardata/csvAll",
      "wajib": [],
      "ringkas": "unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai CSV; gagal (500) bila hasilnya kosong; tidak memeriksa login",
      "download": true,
      "balasan": "berkas Daftar_Data_Semua_{waktu}.csv (Content-Disposition)"
    },
    "csvPerPage": {
      "method": "GET",
      "uri": "/sdi/daftardata/csvPerPage",
      "wajib": [],
      "ringkas": "unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai CSV; gagal (500) bila hasilnya kosong; tidak memeriksa login",
      "download": true,
      "balasan": "berkas Daftar_Data_Page_{scroll}_{waktu}.csv (Content-Disposition)"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/daftardata/filterFields",
      "ringkas": "definisi elemen panel filter (json/daftardata_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/daftardata",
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
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/daftardata/filterReferensi",
      "wajib": [],
      "ringkas": "opsi elemen filter Referensi: seluruh ref_referensi (nama dibersihkan dari spasi/NBSP)",
      "balasan": "[{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/daftardata/filterUrusan",
      "wajib": [],
      "ringkas": "opsi urusan level kategori (ref_urusan); tersedia tetapi tidak dipakai json filter MVC ini",
      "balasan": "[{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/daftardata/filterReferensiData",
      "wajib": [],
      "ringkas": "BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterReferensi",
      "balasan": "galat / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/daftardata/filterUrusanData",
      "wajib": [],
      "ringkas": "BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterUrusan",
      "balasan": "galat / array kosong"
    },
    "getHistory": {
      "method": "POST",
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "getHistory",
        "data": {
          "id": 0
        }
      },
      "wajib": [
        "data.id"
      ],
      "ringkas": "riwayat perubahan metadata satu daftar data (data.id = daftar_data.id), terbaru dulu",
      "balasan": "array riwayat"
    },
    "pulihkanHistory": {
      "method": "POST",
      "uri": "/sdi/daftardata",
      "body": {
        "cmd": "pulihkanHistory",
        "data": {
          "history_id": 0,
          "versi": "sesudah"
        }
      },
      "wajib": [
        "data.history_id"
      ],
      "opsional": [
        "data.versi"
      ],
      "ringkas": "pulihkan metadata ke versi riwayat (data.history_id = history_metadata.id; versi 'sesudah' atau 'sebelum'); wajib login tetapi tidak memeriksa role admin; pemulihan dicatat sebagai riwayat baru",
      "balasan": "notifikasi",
      "konfirmasi": "getHistory"
    }
  },
  "field": [
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    }
  ],
  "alur": {
    "tambah": [
      "fields",
      "add"
    ],
    "ubah": [
      "table",
      "edit",
      "update"
    ],
    "hapus": [
      "table",
      "edit",
      "del"
    ],
    "riwayat": [
      "getHistory"
    ],
    "pulihkan": [
      "getHistory",
      "pulihkanHistory"
    ],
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
<!-- manifest:mvc:daftardata end -->
