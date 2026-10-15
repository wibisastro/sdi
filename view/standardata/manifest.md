# Manifest API — sdi/standardata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "standardata",
  "judul": "Standar Data",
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

Dokumen MVC ini: `/sdi/standardata/artefak` (konteks) · `/sdi/standardata/artefak/manifes` (kontrak API) · `/sdi/standardata/artefak/rilis` (riwayat) · `/sdi/standardata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:standardata start -->
### standardata — Standar Data

Konteks: Standar data per daftar data instansi konteks (definisi, klasifikasi, ukuran, dasar rujukan) — satu baris standar_data per daftar_data, diisi lewat form Ubah (upsert) atau webgrid Input. Id baris tabel/edit/detail = id daftar_data, bukan id standar_data. Pembina metadata hanya melihat daftar data yang sudah punya standar. (narasi: `…/standardata/artefak`). Pola P1 + P4 + M2 + M4; tabel `standar_data`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/standardata/fields | — | array field | definisi field form (json/standardata.json); field pertama cmd |
| edit | GET | /sdi/standardata/edit/{id} | wajib: id | {id, daftar_data_id, konsep_data, standar_data_id, definisi, klasifikasi, ukuran, dasar_rujukan} | satu baris untuk form Ubah; id = daftar_data.id — membaca kolom standar_data.klasifikasi yang menurut kontrak lama tidak ada di DB (bisa galat SQL); **konfirmasi** sebelum ubah/hapus |
| count | GET | /sdi/standardata/count/{id} | wajib: id | {totalRecord} | jumlah daftar_data instansi konteks (opd_id sesi; tanpa instansi = semua); id diabaikan |
| table | GET | /sdi/standardata/table/{scroll}/{id} | wajib: scroll, id | array {id (=daftar_data_id), nama, konsep_data, standar_data_id / null, definisi, ukuran, dasar_rujukan, satuan, klasifikasi} / {data:'empty'} | satu halaman daftar data instansi konteks LEFT JOIN standar/satuan/klasifikasi; scroll disimpan di sesi dan menentukan baris yang dimuat webgrid; id diabaikan |
| update | POST | `{cmd:'update', daftar_data_id, definisi, klasifikasi, ukuran, dasar_rujukan, standar_data_id}` → /sdi/standardata | wajib: daftar_data_id, definisi, klasifikasi, ukuran, dasar_rujukan; opsional: standar_data_id | class is-info (ubah) / is-primary + id (tambah) / 422 | upsert standar satu daftar data: standar_data_id terisi → ubah, kosong → tambah; menulis teks `klasifikasi` (bukan klasifikasi_data_id) — kemungkinan gagal di skema server, gunakan save/webgrid |
| detail | GET | /sdi/standardata/detail/{id} | wajib: id | {konsep_data, definisi, ukuran, dasar_rujukan, klasifikasi (nama)} | kartu detail; id = daftar_data.id |
| permission | GET | /sdi/standardata/permission | opsional: id | {canAdd:false, canEdit:true, canDelete:false} | izin tombol tabel, statis untuk semua pengguna (query ?id diabaikan) |
| getDataWebgrid | GET | /sdi/standardata/getDataWebgrid | — | {list: [[standar_data_id, daftar_data_id, konsep_data, satuan, definisi, klasifikasi, ukuran, dasar_rujukan], …], klasifikasi: {indeks_baris: [nama_klasifikasi, …]}} | isi webgrid Input: baris halaman tabel terakhir (scroll dari sesi, panggil table dulu) + daftar klasifikasi sah per baris |
| save | POST | `{cmd:'save', data}` → /sdi/standardata | wajib: data | {class:'success', notification:'Data Berhasil disimpan'} / 422 'Definisi baris ke=N wajib diisi' | simpan massal webgrid: definisi wajib per baris; klasifikasi dicocokkan dengan NAMA ke klasifikasi_data (tanpa batas daftar data; aturan 'harus terdaftar' tidak pernah menyala — nama tak dikenal tersimpan NULL); upsert per standar_data_id |
| validate | GET | /sdi/standardata/validate | — | tidak bermakna (kosong) / 422 bila galat | helper internal validasi baris webgrid yang ikut terekspos sebagai cmd — jangan dipanggil langsung (dipakai save) |

Alur: **tambah** fields · **ubah** table → edit → update · **hapus** table → edit · **rincian** table → detail.

Field form (* = wajib): standar_data_id hidden · daftar_data_id hidden · konsep_data text · definisi* textarea · klasifikasi* textarea · ukuran* textarea · dasar_rujukan* textarea

```json manifest
{
  "mvc": "standardata",
  "judul": "Standar Data",
  "pola": [
    "P1",
    "P4",
    "M2",
    "M4"
  ],
  "tabel": "standar_data",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Standar data per daftar data instansi konteks (definisi, klasifikasi, ukuran, dasar rujukan) — satu baris standar_data per daftar_data, diisi lewat form Ubah (upsert) atau webgrid Input. Id baris tabel/edit/detail = id daftar_data, bukan id standar_data. Pembina metadata hanya melihat daftar data yang sudah punya standar.",
  "menu": "Perencanaan > Standar (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/standardata/fields",
      "ringkas": "definisi field form (json/standardata.json); field pertama cmd",
      "balasan": "array field"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/standardata/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris untuk form Ubah; id = daftar_data.id — membaca kolom standar_data.klasifikasi yang menurut kontrak lama tidak ada di DB (bisa galat SQL)",
      "balasan": "{id, daftar_data_id, konsep_data, standar_data_id, definisi, klasifikasi, ukuran, dasar_rujukan}",
      "peran": "konfirmasi"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/standardata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar_data instansi konteks (opd_id sesi; tanpa instansi = semua); id diabaikan",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/standardata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data instansi konteks LEFT JOIN standar/satuan/klasifikasi; scroll disimpan di sesi dan menentukan baris yang dimuat webgrid; id diabaikan",
      "balasan": "array {id (=daftar_data_id), nama, konsep_data, standar_data_id / null, definisi, ukuran, dasar_rujukan, satuan, klasifikasi} / {data:'empty'}"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/standardata",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "daftar_data_id",
        "definisi",
        "klasifikasi",
        "ukuran",
        "dasar_rujukan"
      ],
      "opsional": [
        "standar_data_id"
      ],
      "ringkas": "upsert standar satu daftar data: standar_data_id terisi → ubah, kosong → tambah; menulis teks `klasifikasi` (bukan klasifikasi_data_id) — kemungkinan gagal di skema server, gunakan save/webgrid",
      "balasan": "class is-info (ubah) / is-primary + id (tambah) / 422"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/standardata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu detail; id = daftar_data.id",
      "balasan": "{konsep_data, definisi, ukuran, dasar_rujukan, klasifikasi (nama)}"
    },
    "permission": {
      "method": "GET",
      "uri": "/sdi/standardata/permission",
      "wajib": [],
      "ringkas": "izin tombol tabel, statis untuk semua pengguna (query ?id diabaikan)",
      "opsional": [
        "id"
      ],
      "balasan": "{canAdd:false, canEdit:true, canDelete:false}"
    },
    "getDataWebgrid": {
      "method": "GET",
      "uri": "/sdi/standardata/getDataWebgrid",
      "wajib": [],
      "ringkas": "isi webgrid Input: baris halaman tabel terakhir (scroll dari sesi, panggil table dulu) + daftar klasifikasi sah per baris",
      "balasan": "{list: [[standar_data_id, daftar_data_id, konsep_data, satuan, definisi, klasifikasi, ukuran, dasar_rujukan], …], klasifikasi: {indeks_baris: [nama_klasifikasi, …]}}"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/standardata",
      "body": {
        "cmd": "save",
        "data": {
          "data": "[[standar_data_id, daftar_data_id, konsep_data, satuan, definisi, klasifikasi, ukuran, dasar_rujukan], …]"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan massal webgrid: definisi wajib per baris; klasifikasi dicocokkan dengan NAMA ke klasifikasi_data (tanpa batas daftar data; aturan 'harus terdaftar' tidak pernah menyala — nama tak dikenal tersimpan NULL); upsert per standar_data_id",
      "balasan": "{class:'success', notification:'Data Berhasil disimpan'} / 422 'Definisi baris ke=N wajib diisi'"
    },
    "validate": {
      "method": "GET",
      "uri": "/sdi/standardata/validate",
      "wajib": [],
      "ringkas": "helper internal validasi baris webgrid yang ikut terekspos sebagai cmd — jangan dipanggil langsung (dipakai save)",
      "balasan": "tidak bermakna (kosong) / 422 bila galat"
    }
  },
  "field": [
    {
      "name": "standar_data_id",
      "type": "hidden",
      "label": "Standar Data ID",
      "required": false
    },
    {
      "name": "daftar_data_id",
      "type": "hidden",
      "label": "Standar Data ID",
      "required": false
    },
    {
      "name": "konsep_data",
      "type": "text",
      "label": "Konsep Data",
      "required": false
    },
    {
      "name": "definisi",
      "type": "textarea",
      "label": "Definisi",
      "required": true
    },
    {
      "name": "klasifikasi",
      "type": "textarea",
      "label": "Klasifikasi",
      "required": true
    },
    {
      "name": "ukuran",
      "type": "textarea",
      "label": "Ukuran",
      "required": true
    },
    {
      "name": "dasar_rujukan",
      "type": "textarea",
      "label": "Dasar Rujukan",
      "required": true
    }
  ],
  "alur": {
    "tambah": [
      "fields"
    ],
    "ubah": [
      "table",
      "edit",
      "update"
    ],
    "hapus": [
      "table",
      "edit"
    ],
    "rincian": [
      "table",
      "detail"
    ]
  }
}
```
<!-- manifest:mvc:standardata end -->
