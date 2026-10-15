# Manifest API — sdi/opd v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "opd",
  "judul": "Organisasi Perangkat Daerah",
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

Dokumen MVC ini: `/sdi/opd/artefak` (konteks) · `/sdi/opd/artefak/manifes` (kontrak API) · `/sdi/opd/artefak/rilis` (riwayat) · `/sdi/opd/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:opd start -->
### opd — Organisasi Perangkat Daerah

Konteks: Master instansi/OPD dua tingkat (tabel `kementerian`, eselon1 → eselon2) yang menjadi poros penugasan OPD, filter instansi semua halaman SDI, dan dropdown `field-opd.vue` (`getOpd`). Penting: `authenticate('webmaster')` hanya di `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. `add/update` selalu memaksa `parent_id=35`, level eselon2. (narasi: `…/opd/artefak`). Pola P2 + M1 + M6; tabel `kementerian`; auth `webmaster` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/opd/count/{id} | wajib: id | {totalRecord} | jumlah instansi anak dari induk id (0 = seluruh baris tabel); id ≠ 0 ikut ditulis ke sesi opd_id; tanpa cek login |
| breadcrumb | GET | /sdi/opd/breadcrumb/{id} | opsional: id | array [{caption, id, level, code, level_label}] | jejak dari akar 'Opd' sampai id (tanpa id: induk terakhir di sesi opd_id); tanpa cek login |
| fields | GET | /sdi/opd/fields | — | array field | definisi form json/opd.json (kode, portal, nama, tahun, level tersembunyi); field pertama cmd |
| edit | GET | /sdi/opd/edit/{id} | wajib: id | objek baris kementerian | {data:'empty', level:'1'} | satu baris instansi — tampilkan ke pengguna sebelum update/del; efek samping menulis sesi opd_id=id; tanpa cek login; **konfirmasi** sebelum ubah/hapus |
| table | GET | /sdi/opd/table/{scroll}/{id} | wajib: scroll, id | array baris | {data:'empty', level:'1'} | satu halaman instansi: id 0 = SEMUA baris semua level (bukan hanya eselon1), id induk = anaknya; tanpa cek login |
| add | POST | `{cmd:'add', kode, portal, nama, tahun}` → /sdi/opd | wajib: kode, portal, nama, tahun | class is-primary + id | 422 is-warning bila kolom wajib kosong | tambah instansi — selalu sebagai eselon2 di bawah parent_id 35 (hard-code), level/induk dari form diabaikan; tidak memeriksa login/role |
| update | POST | `{cmd:'update', id, kode, portal, nama, tahun}` → /sdi/opd | wajib: id, kode, portal, nama, tahun | class is-info | is-danger | ubah instansi (edit/{id} dulu) — memaksa parent_id 35/eselon2 sehingga eselon1 ikut dipindah; validasi kolom wajib tidak berjalan; TANPA cek login/role |
| del | POST | `{cmd:'del', id}` → /sdi/opd | wajib: id | class is-primary (confirmClose) | 422 {id:'No ID number'} | hapus instansi (destruktif; rujukan daftar_data/penugasan tidak dicek) — TANPA cek login/role; edit/{id} dulu dan minta konfirmasi pengguna; panggil `edit` dulu, minta konfirmasi pengguna |
| getOpd | GET | /sdi/opd/getOpd | — | array baris kementerian {id, parent_id, kode, portal, nama, tahun, level, level_label, …} | daftar instansi eselon2 (semua, atau hanya instansi konteks bila sesi opd_id terisi) dikembalikan mentah tanpa responseGet; sumber dropdown field-opd.vue; tanpa cek login |
| bulk | GET | /sdi/opd/bulk | — | array {id, portal, nama} | sumber dropdown semua instansi eselon2; tanpa cek login |

Alur: **telusuri** breadcrumb → table · **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **pilihan** bulk.

Field form (* = wajib): kode* text · portal* text · nama* text · tahun* number · level hidden (1, 2)

```json manifest
{
  "mvc": "opd",
  "judul": "Organisasi Perangkat Daerah",
  "pola": [
    "P2",
    "M1",
    "M6"
  ],
  "tabel": "kementerian",
  "auth": {
    "level": "webmaster",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Master instansi/OPD dua tingkat (tabel `kementerian`, eselon1 → eselon2) yang menjadi poros penugasan OPD, filter instansi semua halaman SDI, dan dropdown `field-opd.vue` (`getOpd`). Penting: `authenticate('webmaster')` hanya di `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. `add/update` selalu memaksa `parent_id=35`, level eselon2.",
  "menu": "Sekretariat > OPD (menu_all.xml, menu_karo.xml); juga Kelembagaan SDI > OPD di menu_guest.xml padahal halaman menuntut webmaster",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/opd/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah instansi anak dari induk id (0 = seluruh baris tabel); id ≠ 0 ikut ditulis ke sesi opd_id; tanpa cek login",
      "balasan": "{totalRecord}"
    },
    "breadcrumb": {
      "method": "GET",
      "uri": "/sdi/opd/breadcrumb/{id}",
      "opsional": [
        "id"
      ],
      "ringkas": "jejak dari akar 'Opd' sampai id (tanpa id: induk terakhir di sesi opd_id); tanpa cek login",
      "balasan": "array [{caption, id, level, code, level_label}]"
    },
    "fields": {
      "method": "GET",
      "uri": "/sdi/opd/fields",
      "ringkas": "definisi form json/opd.json (kode, portal, nama, tahun, level tersembunyi); field pertama cmd",
      "balasan": "array field"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/opd/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris instansi — tampilkan ke pengguna sebelum update/del; efek samping menulis sesi opd_id=id; tanpa cek login",
      "balasan": "objek baris kementerian | {data:'empty', level:'1'}",
      "peran": "konfirmasi"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/opd/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman instansi: id 0 = SEMUA baris semua level (bukan hanya eselon1), id induk = anaknya; tanpa cek login",
      "balasan": "array baris | {data:'empty', level:'1'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/opd",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "kode",
        "portal",
        "nama",
        "tahun"
      ],
      "opsional": [],
      "ringkas": "tambah instansi — selalu sebagai eselon2 di bawah parent_id 35 (hard-code), level/induk dari form diabaikan; tidak memeriksa login/role",
      "balasan": "class is-primary + id | 422 is-warning bila kolom wajib kosong"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/opd",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "kode",
        "portal",
        "nama",
        "tahun"
      ],
      "opsional": [],
      "ringkas": "ubah instansi (edit/{id} dulu) — memaksa parent_id 35/eselon2 sehingga eselon1 ikut dipindah; validasi kolom wajib tidak berjalan; TANPA cek login/role",
      "balasan": "class is-info | is-danger"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/opd",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus instansi (destruktif; rujukan daftar_data/penugasan tidak dicek) — TANPA cek login/role; edit/{id} dulu dan minta konfirmasi pengguna",
      "balasan": "class is-primary (confirmClose) | 422 {id:'No ID number'}",
      "konfirmasi": "edit"
    },
    "getOpd": {
      "method": "GET",
      "uri": "/sdi/opd/getOpd",
      "wajib": [],
      "ringkas": "daftar instansi eselon2 (semua, atau hanya instansi konteks bila sesi opd_id terisi) dikembalikan mentah tanpa responseGet; sumber dropdown field-opd.vue; tanpa cek login",
      "balasan": "array baris kementerian {id, parent_id, kode, portal, nama, tahun, level, level_label, …}"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/opd/bulk",
      "ringkas": "sumber dropdown semua instansi eselon2; tanpa cek login",
      "balasan": "array {id, portal, nama}"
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
      "name": "portal",
      "type": "text",
      "label": "Portal",
      "required": true
    },
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "tahun",
      "type": "number",
      "label": "Tahun",
      "required": true
    },
    {
      "name": "level",
      "type": "hidden",
      "label": "Level",
      "required": false,
      "options": {
        "1": "eselon1",
        "2": "eselon2"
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
    ],
    "pilihan": [
      "bulk"
    ]
  }
}
```
<!-- manifest:mvc:opd end -->
