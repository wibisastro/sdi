# Manifest API — sdi/ref_satuan v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "ref_satuan",
  "judul": "Referensi Satuan",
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

Dokumen MVC ini: `/sdi/ref_satuan/artefak` (konteks) · `/sdi/ref_satuan/artefak/manifes` (kontrak API) · `/sdi/ref_satuan/artefak/rilis` (riwayat) · `/sdi/ref_satuan/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:ref_satuan start -->
### ref_satuan — Referensi Satuan

Konteks: Data dasar satuan indikator beserta cara rekapnya (akumulasi / rata-rata / formula) — menentukan bagaimana nilai desa direkap ke kecamatan & kabupaten saat Hitung Rekap. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/ref_satuan/artefak`). Pola P1 + M6; tabel `ref_satuan`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/ref_satuan/fields | — | array field | definisi field form (json/ref_satuan.json); field pertama cmd |
| edit | GET | /sdi/ref_satuan/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| count | GET | /sdi/ref_satuan/count/{id} | wajib: id | {totalRecord} | jumlah seluruh satuan; kirim id=0 (tabel datar) — tanpa cek login |
| table | GET | /sdi/ref_satuan/table/{scroll}/{id} | wajib: scroll, id | array baris {id, nama, rekap, …} | {data:'empty'} | satu halaman (300 baris per scroll), id diabaikan; dipakai juga sebagai sumber opsi dropdown Satuan di form metadata — tanpa cek login |
| add | POST | `{cmd:'add', nama, rekap}` → /sdi/ref_satuan | wajib: nama, rekap | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah satuan dengan cara rekap — TIDAK memeriksa login/role (J09) |
| update | POST | `{cmd:'update', id, nama, rekap}` → /sdi/ref_satuan | wajib: id, nama, rekap | class is-info | ubah nama/rekap satuan (edit/{id} dulu) — TIDAK memeriksa login/role; mengubah rekap memengaruhi hasil Hitung Rekap berikutnya |
| del | POST | `{cmd:'del', id}` → /sdi/ref_satuan | wajib: id | class is-primary (confirmClose) | is-danger | hapus permanen satuan — destruktif, TIDAK memeriksa login/role; daftar data yang merujuk id ini kehilangan satuan; panggil `edit` dulu, minta konfirmasi pengguna |
| bulk | GET | /sdi/ref_satuan/bulk | — | array {id, nama, rekap} | {class:'danger', notification} | semua satuan {id, nama, rekap} tanpa paginasi; saat ini tidak dipakai komponen app — tanpa cek login |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **pilihan** bulk.

Field form (* = wajib): nama* text · rekap* select (akumulasi, rata-rata, formula)

```json manifest
{
  "mvc": "ref_satuan",
  "judul": "Referensi Satuan",
  "pola": [
    "P1",
    "M6"
  ],
  "tabel": "ref_satuan",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Data dasar satuan indikator beserta cara rekapnya (akumulasi / rata-rata / formula) — menentukan bagaimana nilai desa direkap ke kecamatan & kabupaten saat Hitung Rekap. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "Perencanaan > Data Dasar > Satuan (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/ref_satuan/fields",
      "ringkas": "definisi field form (json/ref_satuan.json); field pertama cmd",
      "balasan": "array field"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/ref_satuan/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/ref_satuan/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh satuan; kirim id=0 (tabel datar) — tanpa cek login",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/ref_satuan/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman (300 baris per scroll), id diabaikan; dipakai juga sebagai sumber opsi dropdown Satuan di form metadata — tanpa cek login",
      "balasan": "array baris {id, nama, rekap, …} | {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/ref_satuan",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "nama",
        "rekap"
      ],
      "opsional": [],
      "ringkas": "tambah satuan dengan cara rekap — TIDAK memeriksa login/role (J09)",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/ref_satuan",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "nama",
        "rekap"
      ],
      "opsional": [],
      "ringkas": "ubah nama/rekap satuan (edit/{id} dulu) — TIDAK memeriksa login/role; mengubah rekap memengaruhi hasil Hitung Rekap berikutnya",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/ref_satuan",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen satuan — destruktif, TIDAK memeriksa login/role; daftar data yang merujuk id ini kehilangan satuan",
      "balasan": "class is-primary (confirmClose) | is-danger",
      "konfirmasi": "edit"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/ref_satuan/bulk",
      "ringkas": "semua satuan {id, nama, rekap} tanpa paginasi; saat ini tidak dipakai komponen app — tanpa cek login",
      "balasan": "array {id, nama, rekap} | {class:'danger', notification}"
    }
  },
  "field": [
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "rekap",
      "type": "select",
      "label": "Rekap",
      "required": true,
      "options": {
        "akumulasi": "Akumulasi",
        "rata-rata": "Rata - Rata",
        "formula": "Formula"
      }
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
    "pilihan": [
      "bulk"
    ]
  }
}
```
<!-- manifest:mvc:ref_satuan end -->
