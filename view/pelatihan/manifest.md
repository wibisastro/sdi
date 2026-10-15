# Manifest API — sdi/pelatihan v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "pelatihan",
  "judul": "Pelatihan",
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

Dokumen MVC ini: `/sdi/pelatihan/artefak` (konteks) · `/sdi/pelatihan/artefak/manifes` (kontrak API) · `/sdi/pelatihan/artefak/rilis` (riwayat) · `/sdi/pelatihan/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:pelatihan start -->
### pelatihan — Pelatihan

Konteks: Catatan peserta pelatihan (nama peserta, jabatan, unit kerja, tanggal) — CRUD datar sederhana, tidak terkait langsung dengan alur data SDI. Semua cmd menuntut login member; tidak ada pembatasan pemilik baris, jadi member mana pun dapat mengubah/menghapus catatan siapa pun. (narasi: `…/pelatihan/artefak`). Pola P1; tabel `pelatihan`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/pelatihan/fields | — | array field | definisi field form (json/pelatihan.json); field pertama cmd |
| count | GET | /sdi/pelatihan/count/{id} | wajib: id | {totalRecord} | jumlah seluruh peserta; kirim id 0 (tabel datar tanpa parent_id, id lain memicu galat SQL) |
| table | GET | /sdi/pelatihan/table/{scroll}/{id} | wajib: scroll, id | array baris / {data:'empty', level:'1'} | satu halaman peserta (LIMIT per scroll); id diabaikan |
| add | POST | `{cmd:'add', nama_peserta, jabatan, unit_kerja, tanggal}` → /sdi/pelatihan | wajib: nama_peserta, jabatan, unit_kerja, tanggal | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah baris |
| edit | GET | /sdi/pelatihan/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, nama_peserta, jabatan, unit_kerja, tanggal}` → /sdi/pelatihan | wajib: id, nama_peserta, jabatan, unit_kerja, tanggal | class is-info / is-danger | ubah peserta (panggil edit/{id} dulu) — validasi kolom wajib tidak berjalan; member mana pun dapat mengubah baris siapa pun |
| del | POST | `{cmd:'del', id}` → /sdi/pelatihan | wajib: id | class is-primary (confirmClose) / 422 {id:'No ID number'} | hapus peserta (destruktif) — member mana pun bisa menghapus baris siapa pun; edit/{id} dulu dan minta konfirmasi pengguna; panggil `edit` dulu, minta konfirmasi pengguna |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del.

Field form (* = wajib): nama_peserta* text · jabatan* text · unit_kerja* text · tanggal* date

```json manifest
{
  "mvc": "pelatihan",
  "judul": "Pelatihan",
  "pola": [
    "P1"
  ],
  "tabel": "pelatihan",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Catatan peserta pelatihan (nama peserta, jabatan, unit kerja, tanggal) — CRUD datar sederhana, tidak terkait langsung dengan alur data SDI. Semua cmd menuntut login member; tidak ada pembatasan pemilik baris, jadi member mana pun dapat mengubah/menghapus catatan siapa pun.",
  "menu": "Sekretariat > Pelatihan (hanya menu_all.xml)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/pelatihan/fields",
      "ringkas": "definisi field form (json/pelatihan.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/pelatihan/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh peserta; kirim id 0 (tabel datar tanpa parent_id, id lain memicu galat SQL)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/pelatihan/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman peserta (LIMIT per scroll); id diabaikan",
      "balasan": "array baris / {data:'empty', level:'1'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/pelatihan",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "nama_peserta",
        "jabatan",
        "unit_kerja",
        "tanggal"
      ],
      "opsional": [],
      "ringkas": "tambah baris",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/pelatihan/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/pelatihan",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "nama_peserta",
        "jabatan",
        "unit_kerja",
        "tanggal"
      ],
      "opsional": [],
      "ringkas": "ubah peserta (panggil edit/{id} dulu) — validasi kolom wajib tidak berjalan; member mana pun dapat mengubah baris siapa pun",
      "balasan": "class is-info / is-danger"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/pelatihan",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus peserta (destruktif) — member mana pun bisa menghapus baris siapa pun; edit/{id} dulu dan minta konfirmasi pengguna",
      "balasan": "class is-primary (confirmClose) / 422 {id:'No ID number'}",
      "konfirmasi": "edit"
    }
  },
  "field": [
    {
      "name": "nama_peserta",
      "type": "text",
      "label": "Nama Peserta",
      "required": true
    },
    {
      "name": "jabatan",
      "type": "text",
      "label": "Jabatan",
      "required": true
    },
    {
      "name": "unit_kerja",
      "type": "text",
      "label": "Unit Kerja",
      "required": true
    },
    {
      "name": "tanggal",
      "type": "date",
      "label": "Tanggal Pelatihan",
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
<!-- manifest:mvc:pelatihan end -->
