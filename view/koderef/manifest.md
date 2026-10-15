# Manifest API — sdi/koderef v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "koderef",
  "judul": "Kode Referensi",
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

Dokumen MVC ini: `/sdi/koderef/artefak` (konteks) · `/sdi/koderef/artefak/manifes` (kontrak API) · `/sdi/koderef/artefak/rilis` (riwayat) · `/sdi/koderef/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:koderef start -->
### koderef — Kode Referensi

Konteks: Kode referensi tiga tingkat (arsitektur → referensi → taksonomi) di tabel `kode_referensi`. Saat ini halaman mandiri: entri menu dikomentari dan tidak ada MVC/field aktif yang membaca tabelnya. Semua cmd terkunci admin di konstruktor. (narasi: `…/koderef/artefak`). Pola P2; tabel `kode_referensi`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| breadcrumb | GET | /sdi/koderef/breadcrumb/{id} | opsional: id | array jejak {caption (referensi_arsitektur), id, level, level_label} | jejak Kode Referensi → arsitektur → referensi untuk induk id (0 = akar); sekaligus menyimpan induk aktif di sesi (koderef_id) yang dipakai add |
| fields | GET | /sdi/koderef/fields | — | array field | definisi field form (json/koderef.json); field pertama cmd |
| count | GET | /sdi/koderef/count/{id} | wajib: id | {totalRecord} | jumlah anak dari induk id (0 = seluruh baris) |
| table | GET | /sdi/koderef/table/{scroll}/{id} | wajib: scroll, id | array baris {id, parent_id, level, level_label, kode, referensi_arsitektur, deskripsi_referensi, children, …} | {data:'empty'} | anak dari induk id (0 = arsitektur level 1); id juga disimpan di sesi sebagai induk aktif |
| add | POST | `{cmd:'add', kode, referensi_arsitektur, deskripsi_referensi, level}` → /sdi/koderef | wajib: kode, referensi_arsitektur, deskripsi_referensi; opsional: level | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah di bawah induk aktif sesi: tanpa induk → arsitektur (1); induk arsitektur → referensi (2); induk referensi → taksonomi (3); induk taksonomi → diam-diam jadi arsitektur di akar |
| edit | GET | /sdi/koderef/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, parent_id, level, kode, referensi_arsitektur, deskripsi_referensi, level}` → /sdi/koderef | wajib: id, parent_id, level, kode, referensi_arsitektur, deskripsi_referensi; opsional: level | class is-info | ubah baris; level (1/2/3) dan parent_id ditulis apa adanya dari body — kirim balik nilai dari edit/{id} agar hierarki tidak rusak |
| del | POST | `{cmd:'del', id}` → /sdi/koderef | wajib: id | class is-primary (confirmClose) | is-danger | hapus permanen satu baris (anak tidak ikut dihapus) — edit/{id} dulu, minta konfirmasi pengguna; panggil `edit` dulu, minta konfirmasi pengguna |

Alur: **telusuri** breadcrumb → table · **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del.

Field form (* = wajib): kode* text · referensi_arsitektur* textarea · deskripsi_referensi* textarea · level hidden (1, 2, 3)

```json manifest
{
  "mvc": "koderef",
  "judul": "Kode Referensi",
  "pola": [
    "P2"
  ],
  "tabel": "kode_referensi",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Kode referensi tiga tingkat (arsitektur → referensi → taksonomi) di tabel `kode_referensi`. Saat ini halaman mandiri: entri menu dikomentari dan tidak ada MVC/field aktif yang membaca tabelnya. Semua cmd terkunci admin di konstruktor.",
  "menu": "",
  "cmd": {
    "breadcrumb": {
      "method": "GET",
      "uri": "/sdi/koderef/breadcrumb/{id}",
      "opsional": [
        "id"
      ],
      "ringkas": "jejak Kode Referensi → arsitektur → referensi untuk induk id (0 = akar); sekaligus menyimpan induk aktif di sesi (koderef_id) yang dipakai add",
      "balasan": "array jejak {caption (referensi_arsitektur), id, level, level_label}"
    },
    "fields": {
      "method": "GET",
      "uri": "/sdi/koderef/fields",
      "ringkas": "definisi field form (json/koderef.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/koderef/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah anak dari induk id (0 = seluruh baris)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/koderef/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "anak dari induk id (0 = arsitektur level 1); id juga disimpan di sesi sebagai induk aktif",
      "balasan": "array baris {id, parent_id, level, level_label, kode, referensi_arsitektur, deskripsi_referensi, children, …} | {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/koderef",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "kode",
        "referensi_arsitektur",
        "deskripsi_referensi"
      ],
      "opsional": [
        "level"
      ],
      "ringkas": "tambah di bawah induk aktif sesi: tanpa induk → arsitektur (1); induk arsitektur → referensi (2); induk referensi → taksonomi (3); induk taksonomi → diam-diam jadi arsitektur di akar",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/koderef/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/koderef",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "parent_id",
        "level",
        "kode",
        "referensi_arsitektur",
        "deskripsi_referensi"
      ],
      "opsional": [
        "level"
      ],
      "ringkas": "ubah baris; level (1/2/3) dan parent_id ditulis apa adanya dari body — kirim balik nilai dari edit/{id} agar hierarki tidak rusak",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/koderef",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen satu baris (anak tidak ikut dihapus) — edit/{id} dulu, minta konfirmasi pengguna",
      "balasan": "class is-primary (confirmClose) | is-danger",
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
      "name": "referensi_arsitektur",
      "type": "textarea",
      "label": "Referensi Arsitektur",
      "required": true
    },
    {
      "name": "deskripsi_referensi",
      "type": "textarea",
      "label": "Deskripsi Referensi",
      "required": true
    },
    {
      "name": "level",
      "type": "hidden",
      "label": "Level",
      "required": false,
      "options": {
        "1": "arsitektur",
        "2": "referensi",
        "3": "taksonomi"
      }
    }
  ],
  "alur": {
    "telusuri": [
      "breadcrumb",
      "table"
    ],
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
<!-- manifest:mvc:koderef end -->
