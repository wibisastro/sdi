# Manifest API — sdi/datadelete v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "datadelete",
  "judul": "Daftar Data Terhapus",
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

Dokumen MVC ini: `/sdi/datadelete/artefak` (konteks) · `/sdi/datadelete/artefak/manifes` (kontrak API) · `/sdi/datadelete/artefak/rilis` (riwayat) · `/sdi/datadelete/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:datadelete start -->
### datadelete — Daftar Data Terhapus

Konteks: Arsip daftar data yang dihapus dari `daftardata`/`metadata` (tabel `history_daftar_data`): tabel + panel filter + rincian, pulihkan (`rollbackData/{id}`, id = baris arsip) dan unduh XLS/CSV. Khusus webmaster — `authenticate('webmaster')` di konstruktor berlaku untuk semua cmd; tampil juga sebagai tab Terhapus di halaman Metadata. (narasi: `…/datadelete/artefak`). Pola P6b + M1 + M4 + M9 + P12; tabel `history_daftar_data`; auth `webmaster` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/datadelete/count/{id} | wajib: id | {totalRecord} | jumlah baris arsip (saringan instansi sesi & panel filter); id tidak dipakai (kirim 0); bisa lebih besar dari jumlah yang tampil di table (lihat table) |
| table | GET | /sdi/datadelete/table/{scroll}/{id} | wajib: scroll, id | array baris | {data:'empty'} | satu halaman arsip {id (arsip), data_id (daftar_data.id asli), referensi_id, nama, opd, satuan, deleted_at, deleted_by}; tersaring instansi sesi bila ada; arsip tanpa instansi atau tanpa penghapus tercatat tidak tampil (JOIN wajib ke instansi & member) |
| detail | GET | /sdi/datadelete/detail/{id} | wajib: id | objek detail | rincian metadata satu arsip (id = history_daftar_data.id); definisi standar dan nama pertumbuhan bisa salah karena di-JOIN memakai id arsip |
| rollbackData | GET | /sdi/datadelete/rollbackData/{id} | wajib: id | {class:'success', callback:'infoSnackbar', notification:'Data Berhasil dipulihkan'} | {class:'danger', notification:'Error Save Data: …'} | pulihkan satu arsip (id = history_daftar_data.id, bukan data_id): sisipkan kembali ke daftar_data dengan id aslinya lalu hapus baris arsip; mengubah data lewat GET — tampilkan rincian dan minta konfirmasi; gagal bila id asli sudah terpakai; panggil `detail` dulu, minta konfirmasi pengguna |
| xlsAll | GET | /sdi/datadelete/xlsAll | — | berkas Daftar_Data_Terhapus_Semua_{waktu}.xlsx (Content-Disposition) | unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai XLSX; balasan berkas |
| xlsPerPage | GET | /sdi/datadelete/xlsPerPage | — | berkas Daftar_Data_Terhapus_Page_{scroll}_{waktu}.xlsx (Content-Disposition) | unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai XLSX; balasan berkas |
| csvAll | GET | /sdi/datadelete/csvAll | — | berkas Daftar_Data_Terhapus_Semua_{waktu}.csv (Content-Disposition) | unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai CSV; gagal (500) bila hasilnya kosong; balasan berkas |
| csvPerPage | GET | /sdi/datadelete/csvPerPage | — | berkas Daftar_Data_Terhapus_Page_{scroll}_{waktu}.csv (Content-Disposition) | unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai CSV; gagal (500) bila hasilnya kosong; balasan berkas |
| filterFields | GET | /sdi/datadelete/filterFields | — | array elemen | definisi elemen panel filter (json/datadelete_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/datadelete | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/datadelete | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/datadelete | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/datadelete/filterReferensi | — | [{id, nama}] | opsi elemen filter Referensi: seluruh ref_referensi (nama dibersihkan dari spasi/NBSP) |
| filterUrusan | GET | /sdi/datadelete/filterUrusan | — | [{id, nama}] | opsi urusan level kategori (ref_urusan); tersedia tetapi tidak dipakai json filter MVC ini |
| filterReferensiData | GET | /sdi/datadelete/filterReferensiData | — | galat / array kosong | BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterReferensi |
| filterUrusanData | GET | /sdi/datadelete/filterUrusanData | — | galat / array kosong | BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterUrusan |

Alur: **rincian** table → detail · **filter** filterFields → filterApply → table → filterReset.

```json manifest
{
  "mvc": "datadelete",
  "judul": "Daftar Data Terhapus",
  "pola": [
    "P6b",
    "M1",
    "M4",
    "M9",
    "P12"
  ],
  "tabel": "history_daftar_data",
  "auth": {
    "level": "webmaster",
    "scope": "ctor"
  },
  "konteks": "Arsip daftar data yang dihapus dari `daftardata`/`metadata` (tabel `history_daftar_data`): tabel + panel filter + rincian, pulihkan (`rollbackData/{id}`, id = baris arsip) dan unduh XLS/CSV. Khusus webmaster — `authenticate('webmaster')` di konstruktor berlaku untuk semua cmd; tampil juga sebagai tab Terhapus di halaman Metadata.",
  "menu": "",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/datadelete/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah baris arsip (saringan instansi sesi & panel filter); id tidak dipakai (kirim 0); bisa lebih besar dari jumlah yang tampil di table (lihat table)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/datadelete/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman arsip {id (arsip), data_id (daftar_data.id asli), referensi_id, nama, opd, satuan, deleted_at, deleted_by}; tersaring instansi sesi bila ada; arsip tanpa instansi atau tanpa penghapus tercatat tidak tampil (JOIN wajib ke instansi & member)",
      "balasan": "array baris | {data:'empty'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/datadelete/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "rincian metadata satu arsip (id = history_daftar_data.id); definisi standar dan nama pertumbuhan bisa salah karena di-JOIN memakai id arsip",
      "balasan": "objek detail"
    },
    "rollbackData": {
      "method": "GET",
      "uri": "/sdi/datadelete/rollbackData/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "pulihkan satu arsip (id = history_daftar_data.id, bukan data_id): sisipkan kembali ke daftar_data dengan id aslinya lalu hapus baris arsip; mengubah data lewat GET — tampilkan rincian dan minta konfirmasi; gagal bila id asli sudah terpakai",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Data Berhasil dipulihkan'} | {class:'danger', notification:'Error Save Data: …'}",
      "konfirmasi": "detail"
    },
    "xlsAll": {
      "method": "GET",
      "uri": "/sdi/datadelete/xlsAll",
      "wajib": [],
      "ringkas": "unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai XLSX",
      "download": true,
      "balasan": "berkas Daftar_Data_Terhapus_Semua_{waktu}.xlsx (Content-Disposition)"
    },
    "xlsPerPage": {
      "method": "GET",
      "uri": "/sdi/datadelete/xlsPerPage",
      "wajib": [],
      "ringkas": "unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai XLSX",
      "download": true,
      "balasan": "berkas Daftar_Data_Terhapus_Page_{scroll}_{waktu}.xlsx (Content-Disposition)"
    },
    "csvAll": {
      "method": "GET",
      "uri": "/sdi/datadelete/csvAll",
      "wajib": [],
      "ringkas": "unduh seluruh baris (filter instansi & panel aktif, tanpa batas halaman) sebagai CSV; gagal (500) bila hasilnya kosong",
      "download": true,
      "balasan": "berkas Daftar_Data_Terhapus_Semua_{waktu}.csv (Content-Disposition)"
    },
    "csvPerPage": {
      "method": "GET",
      "uri": "/sdi/datadelete/csvPerPage",
      "wajib": [],
      "ringkas": "unduh halaman tabel terakhir (nomor scroll dari sesi) sebagai CSV; gagal (500) bila hasilnya kosong",
      "download": true,
      "balasan": "berkas Daftar_Data_Terhapus_Page_{scroll}_{waktu}.csv (Content-Disposition)"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/datadelete/filterFields",
      "ringkas": "definisi elemen panel filter (json/datadelete_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/datadelete",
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
      "uri": "/sdi/datadelete",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/datadelete",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/datadelete/filterReferensi",
      "wajib": [],
      "ringkas": "opsi elemen filter Referensi: seluruh ref_referensi (nama dibersihkan dari spasi/NBSP)",
      "balasan": "[{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/datadelete/filterUrusan",
      "wajib": [],
      "ringkas": "opsi urusan level kategori (ref_urusan); tersedia tetapi tidak dipakai json filter MVC ini",
      "balasan": "[{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/datadelete/filterReferensiData",
      "wajib": [],
      "ringkas": "BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterReferensi",
      "balasan": "galat / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/datadelete/filterUrusanData",
      "wajib": [],
      "ringkas": "BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterUrusan",
      "balasan": "galat / array kosong"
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
<!-- manifest:mvc:datadelete end -->
