# Manifest API — sdi/ref_wilayah v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "ref_wilayah",
  "judul": "Ref Wilayah",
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

Dokumen MVC ini: `/sdi/ref_wilayah/artefak` (konteks) · `/sdi/ref_wilayah/artefak/manifes` (kontrak API) · `/sdi/ref_wilayah/artefak/rilis` (riwayat) · `/sdi/ref_wilayah/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:ref_wilayah start -->
### ref_wilayah — Ref Wilayah

Konteks: Pohon wilayah portal (kabupaten → kecamatan → kelurahan/desa) dari tabel/VIEW `wilayah`; tabel selalu dikunci ke kabupaten domain portal. UI baca-saja untuk semua role (readonly dari getPermissionCrud), tetapi pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin; update() rusak (menjadikan baris induk dirinya sendiri). (narasi: `…/ref_wilayah/artefak`). Pola P2 + M1 + M6; tabel `wilayah`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/ref_wilayah/fields | — | array field | definisi field form (json/ref_wilayah.json); field pertama cmd |
| edit | GET | /sdi/ref_wilayah/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| count | GET | /sdi/ref_wilayah/count/{id} | wajib: id | {totalRecord} | jumlah anak dari wilayah id (0 = semua baris) — tanpa cek login |
| listWilayah | GET | /sdi/ref_wilayah/listWilayah/{scroll}/{id} | wajib: scroll, id | array baris wilayah {id, parent_id, nama, level, level_label, …} / {data:'empty'} | anak wilayah id (id=-1 = wilayah terakhir di sesi) tanpa penguncian ke kabupaten portal; tidak ada pemanggil di app (sdi-konteks memakai /gov2wilayah/sidepanel) — tanpa cek login |
| children | GET | /sdi/ref_wilayah/children/{id} | wajib: id | {level} | level anak untuk drill-down (level induk + 1) — tanpa cek login |
| breadcrumb | GET | /sdi/ref_wilayah/breadcrumb/{id} | opsional: id | array jejak {caption, id, level, level_label} | jejak INDONESIA → … → wilayah id; bila id di atas kecamatan, jejak dipaksa ke kabupaten domain portal |
| table | GET | /sdi/ref_wilayah/table/{scroll}/{id} | wajib: scroll, id | array baris {id, parent_id, nama, level, level_label, …} / {data:'empty'} | anak dari wilayah id; id di atas tingkat kecamatan diganti kabupaten domain portal (jadi akar = daftar kecamatan) — tanpa cek login |
| add | POST | `{cmd:'add', nama, level}` → /sdi/ref_wilayah | wajib: nama; opsional: level | class is-primary + id (422 is-warning bila nama kosong) | tambah anak di bawah wilayah terakhir di sesi: induk kabupaten → kecamatan (level 3), selain itu → kelurahan (level 4, tanpa batas kedalaman) — TIDAK memeriksa login/role; menulis ke tabel wilayah bersama |
| update | POST | `{cmd:'update', id, nama, level}` → /sdi/ref_wilayah | wajib: id, nama; opsional: level | class is-info | RUSAK/destruktif: membaca baris itu sendiri sebagai induk → parent_id = id sendiri dan level digeser satu tingkat; jangan dipanggil — TIDAK memeriksa login/role |
| del | POST | `{cmd:'del', id}` → /sdi/ref_wilayah | wajib: id | class is-primary (confirmClose) / is-danger | hapus permanen wilayah — destruktif, TIDAK memeriksa login/role; menulis ke tabel wilayah bersama; panggil `edit` dulu, minta konfirmasi pengguna |
| bulk | GET | /sdi/ref_wilayah/bulk | — | array {id, parent_id, level_label, nama} / {class:'danger', notification} | semua wilayah kabupaten domain portal {id, parent_id, level_label, nama}; tidak dipakai komponen app — tanpa cek login |

Alur: **telusuri** breadcrumb → children → table · **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **pilihan** bulk.

Field form (* = wajib): nama* text · level hidden (1, 2, 3, 4)

```json manifest
{
  "mvc": "ref_wilayah",
  "judul": "Ref Wilayah",
  "pola": [
    "P2",
    "M1",
    "M6"
  ],
  "tabel": "wilayah",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Pohon wilayah portal (kabupaten → kecamatan → kelurahan/desa) dari tabel/VIEW `wilayah`; tabel selalu dikunci ke kabupaten domain portal. UI baca-saja untuk semua role (readonly dari getPermissionCrud), tetapi pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin; update() rusak (menjadikan baris induk dirinya sendiri).",
  "menu": "Sekretariat > Wilayah (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/fields",
      "ringkas": "definisi field form (json/ref_wilayah.json); field pertama cmd",
      "balasan": "array field"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah anak dari wilayah id (0 = semua baris) — tanpa cek login",
      "balasan": "{totalRecord}"
    },
    "listWilayah": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/listWilayah/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "anak wilayah id (id=-1 = wilayah terakhir di sesi) tanpa penguncian ke kabupaten portal; tidak ada pemanggil di app (sdi-konteks memakai /gov2wilayah/sidepanel) — tanpa cek login",
      "balasan": "array baris wilayah {id, parent_id, nama, level, level_label, …} / {data:'empty'}"
    },
    "children": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/children/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "level anak untuk drill-down (level induk + 1) — tanpa cek login",
      "balasan": "{level}"
    },
    "breadcrumb": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/breadcrumb/{id}",
      "opsional": [
        "id"
      ],
      "ringkas": "jejak INDONESIA → … → wilayah id; bila id di atas kecamatan, jejak dipaksa ke kabupaten domain portal",
      "balasan": "array jejak {caption, id, level, level_label}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "anak dari wilayah id; id di atas tingkat kecamatan diganti kabupaten domain portal (jadi akar = daftar kecamatan) — tanpa cek login",
      "balasan": "array baris {id, parent_id, nama, level, level_label, …} / {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/ref_wilayah",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "nama"
      ],
      "opsional": [
        "level"
      ],
      "ringkas": "tambah anak di bawah wilayah terakhir di sesi: induk kabupaten → kecamatan (level 3), selain itu → kelurahan (level 4, tanpa batas kedalaman) — TIDAK memeriksa login/role; menulis ke tabel wilayah bersama",
      "balasan": "class is-primary + id (422 is-warning bila nama kosong)"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/ref_wilayah",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "nama"
      ],
      "opsional": [
        "level"
      ],
      "ringkas": "RUSAK/destruktif: membaca baris itu sendiri sebagai induk → parent_id = id sendiri dan level digeser satu tingkat; jangan dipanggil — TIDAK memeriksa login/role",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/ref_wilayah",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen wilayah — destruktif, TIDAK memeriksa login/role; menulis ke tabel wilayah bersama",
      "balasan": "class is-primary (confirmClose) / is-danger",
      "konfirmasi": "edit"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/ref_wilayah/bulk",
      "ringkas": "semua wilayah kabupaten domain portal {id, parent_id, level_label, nama}; tidak dipakai komponen app — tanpa cek login",
      "balasan": "array {id, parent_id, level_label, nama} / {class:'danger', notification}"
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
      "name": "level",
      "type": "hidden",
      "label": "Level",
      "required": false,
      "options": {
        "1": "provinsi",
        "2": "kabupaten",
        "3": "kecamatan",
        "4": "kelurahan"
      }
    }
  ],
  "alur": {
    "telusuri": [
      "breadcrumb",
      "children",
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
    ],
    "pilihan": [
      "bulk"
    ]
  }
}
```
<!-- manifest:mvc:ref_wilayah end -->
