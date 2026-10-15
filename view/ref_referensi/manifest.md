# Manifest API — sdi/ref_referensi v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "ref_referensi",
  "judul": "Referensi Referensi",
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

Dokumen MVC ini: `/sdi/ref_referensi/artefak` (konteks) · `/sdi/ref_referensi/artefak/manifes` (kontrak API) · `/sdi/ref_referensi/artefak/rilis` (riwayat) · `/sdi/ref_referensi/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:ref_referensi start -->
### ref_referensi — Referensi Referensi

Konteks: Data dasar tema/referensi indikator (IKU, SDGs, RPJMD, …) yang dipilih di field Referensi metadata dan menjadi filter tema halaman penyebarluasan. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/ref_referensi/artefak`). Pola P1 + M6; tabel `ref_referensi`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/ref_referensi/fields | — | array field | definisi field form (json/ref_referensi.json); field pertama cmd |
| edit | GET | /sdi/ref_referensi/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| count | GET | /sdi/ref_referensi/count/{id} | wajib: id | {totalRecord} | jumlah seluruh referensi; kirim id=0 (tabel datar) — tanpa cek login |
| table | GET | /sdi/ref_referensi/table/{scroll}/{id} | wajib: scroll, id | array baris {id, nama, …} / {data:'empty'} | satu halaman (300 baris per scroll), id diabaikan; dipakai juga sebagai sumber opsi dropdown Referensi di form metadata — tanpa cek login |
| add | POST | `{cmd:'add', nama}` → /sdi/ref_referensi | wajib: nama | class is-primary + id (422 is-warning bila nama kosong) | tambah referensi — TIDAK memeriksa login/role (J09) |
| update | POST | `{cmd:'update', id, nama}` → /sdi/ref_referensi | wajib: id, nama | class is-info | ubah nama referensi (edit/{id} dulu) — TIDAK memeriksa login/role (J09) |
| del | POST | `{cmd:'del', id}` → /sdi/ref_referensi | wajib: id | class is-primary (confirmClose) / is-danger | hapus permanen referensi — destruktif, TIDAK memeriksa login/role; metadata yang merujuk id ini kehilangan temanya; panggil `edit` dulu, minta konfirmasi pengguna |
| bulk | GET | /sdi/ref_referensi/bulk | — | array {id, nama} / {class:'danger', notification} | semua referensi {id, nama} tanpa paginasi; saat ini tidak dipakai komponen app (dropdown memakai table) — tanpa cek login |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **pilihan** bulk.

Field form (* = wajib): nama* text

```json manifest
{
  "mvc": "ref_referensi",
  "judul": "Referensi Referensi",
  "pola": [
    "P1",
    "M6"
  ],
  "tabel": "ref_referensi",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Data dasar tema/referensi indikator (IKU, SDGs, RPJMD, …) yang dipilih di field Referensi metadata dan menjadi filter tema halaman penyebarluasan. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "Perencanaan > Data Dasar > Referensi (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/ref_referensi/fields",
      "ringkas": "definisi field form (json/ref_referensi.json); field pertama cmd",
      "balasan": "array field"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/ref_referensi/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/ref_referensi/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh referensi; kirim id=0 (tabel datar) — tanpa cek login",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/ref_referensi/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman (300 baris per scroll), id diabaikan; dipakai juga sebagai sumber opsi dropdown Referensi di form metadata — tanpa cek login",
      "balasan": "array baris {id, nama, …} / {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/ref_referensi",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "nama"
      ],
      "opsional": [],
      "ringkas": "tambah referensi — TIDAK memeriksa login/role (J09)",
      "balasan": "class is-primary + id (422 is-warning bila nama kosong)"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/ref_referensi",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "nama"
      ],
      "opsional": [],
      "ringkas": "ubah nama referensi (edit/{id} dulu) — TIDAK memeriksa login/role (J09)",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/ref_referensi",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen referensi — destruktif, TIDAK memeriksa login/role; metadata yang merujuk id ini kehilangan temanya",
      "balasan": "class is-primary (confirmClose) / is-danger",
      "konfirmasi": "edit"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/ref_referensi/bulk",
      "ringkas": "semua referensi {id, nama} tanpa paginasi; saat ini tidak dipakai komponen app (dropdown memakai table) — tanpa cek login",
      "balasan": "array {id, nama} / {class:'danger', notification}"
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
    "pilihan": [
      "bulk"
    ]
  }
}
```
<!-- manifest:mvc:ref_referensi end -->
