# Manifest API — sdi/ref_puskesmas v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "ref_puskesmas",
  "judul": "Referensi Puskesmas",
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

Dokumen MVC ini: `/sdi/ref_puskesmas/artefak` (konteks) · `/sdi/ref_puskesmas/artefak/manifes` (kontrak API) · `/sdi/ref_puskesmas/artefak/rilis` (riwayat) · `/sdi/ref_puskesmas/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:ref_puskesmas start -->
### ref_puskesmas — Referensi Puskesmas

Konteks: Master puskesmas (kode, nama, alamat) di tabel `ref_puskesmas` — halaman yatim: tidak bermenu dan tidak dibaca MVC lain (dropdown/impor/API stunting memakai tabel lain, `puskesmas`). Semua cmd terkunci admin di konstruktor. (narasi: `…/ref_puskesmas/artefak`). Pola P1; tabel `ref_puskesmas`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/ref_puskesmas/fields | — | array field | definisi field form (json/ref_puskesmas.json); field pertama cmd |
| count | GET | /sdi/ref_puskesmas/count/{id} | wajib: id | {totalRecord} | jumlah seluruh baris; kirim id=0 (tabel datar tanpa parent_id — id≠0 membuat kueri gagal) |
| table | GET | /sdi/ref_puskesmas/table/{scroll}/{id} | wajib: scroll, id | array baris {id, kec_id, kel_id, kode, nama, alamat, …} / {data:'empty'} | satu halaman (100 baris per scroll) tanpa filter/cari server; id diabaikan |
| add | POST | `{cmd:'add', kode, nama, alamat}` → /sdi/ref_puskesmas | wajib: kode, nama, alamat | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah baris |
| edit | GET | /sdi/ref_puskesmas/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, kode, nama, alamat}` → /sdi/ref_puskesmas | wajib: id, kode, nama, alamat | class is-info | ubah baris (panggil edit/{id} dulu) |
| del | POST | `{cmd:'del', id}` → /sdi/ref_puskesmas | wajib: id | class is-primary (confirmClose) / is-danger | hapus permanen satu puskesmas (tanpa arsip) — edit/{id} dulu dan minta konfirmasi pengguna; panggil `edit` dulu, minta konfirmasi pengguna |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del.

Field form (* = wajib): kode* text · nama* text · alamat* textarea

```json manifest
{
  "mvc": "ref_puskesmas",
  "judul": "Referensi Puskesmas",
  "pola": [
    "P1"
  ],
  "tabel": "ref_puskesmas",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Master puskesmas (kode, nama, alamat) di tabel `ref_puskesmas` — halaman yatim: tidak bermenu dan tidak dibaca MVC lain (dropdown/impor/API stunting memakai tabel lain, `puskesmas`). Semua cmd terkunci admin di konstruktor.",
  "menu": "",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/ref_puskesmas/fields",
      "ringkas": "definisi field form (json/ref_puskesmas.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/ref_puskesmas/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh baris; kirim id=0 (tabel datar tanpa parent_id — id≠0 membuat kueri gagal)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/ref_puskesmas/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman (100 baris per scroll) tanpa filter/cari server; id diabaikan",
      "balasan": "array baris {id, kec_id, kel_id, kode, nama, alamat, …} / {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/ref_puskesmas",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "kode",
        "nama",
        "alamat"
      ],
      "opsional": [],
      "ringkas": "tambah baris",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/ref_puskesmas/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/ref_puskesmas",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "kode",
        "nama",
        "alamat"
      ],
      "opsional": [],
      "ringkas": "ubah baris (panggil edit/{id} dulu)",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/ref_puskesmas",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen satu puskesmas (tanpa arsip) — edit/{id} dulu dan minta konfirmasi pengguna",
      "balasan": "class is-primary (confirmClose) / is-danger",
      "konfirmasi": "edit"
    }
  },
  "field": [
    {
      "name": "kode",
      "type": "text",
      "label": "Kode",
      "required": true
    },
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "alamat",
      "type": "textarea",
      "label": "Alamat",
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
    ]
  }
}
```
<!-- manifest:mvc:ref_puskesmas end -->
