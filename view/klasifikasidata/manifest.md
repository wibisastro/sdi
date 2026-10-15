# Manifest API — sdi/klasifikasidata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "klasifikasidata",
  "judul": "Klasifikasi Data",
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

Dokumen MVC ini: `/sdi/klasifikasidata/artefak` (konteks) · `/sdi/klasifikasidata/artefak/manifes` (kontrak API) · `/sdi/klasifikasidata/artefak/rilis` (riwayat) · `/sdi/klasifikasidata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:klasifikasidata start -->
### klasifikasidata — Klasifikasi Data

Konteks: Klasifikasi per daftar data (master-detail daftar_data → klasifikasi_data lewat daftar_data_id): boks kiri daftar data instansi konteks, klik → tab klasifikasinya. Klasifikasi ini menjadi pilihan Klasifikasi di Standar Data. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/klasifikasidata/artefak`). Pola P2 + M2 + M3; tabel `klasifikasi_data`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| breadcrumb | GET | /sdi/klasifikasidata/breadcrumb/{id} | opsional: id | [{caption:'UTAMA', id:0, level:0}, {caption: nama daftar data, id, level:1, level_label:'Daftar Data'}] | jejak UTAMA → daftar data; id = id daftar_data (0 = akar) dan SEKALIGUS menyimpan daftar data aktif di sesi (klasifikasidata_id) yang dipakai table instance_klasifikasidata & add |
| fields | GET | /sdi/klasifikasidata/fields | — | array field | definisi field form (json/klasifikasidata.json); field pertama cmd |
| count | GET | /sdi/klasifikasidata/count/{id} | wajib: id | {totalRecord} | jumlah daftar_data milik instansi konteks (opd_id sesi; tanpa instansi = semua) — juga dipakai boks klasifikasi sehingga totalnya salah (bug); id diabaikan |
| table | GET | /sdi/klasifikasidata/table/{scroll}/{id} | wajib: scroll, id | array baris daftar_data | array {id, daftar_data_id, nama_klasifikasi, keterangan, …} | {data:'empty'} | lewat /sdi/instance_daftardata/table/{scroll}/0 (atau /sdi/klasifikasidata/table) = daftar data instansi konteks; lewat /sdi/instance_klasifikasidata/table/{scroll}/0 = klasifikasi milik daftar data aktif sesi; id di URL diabaikan — tanpa cek login |
| add | POST | `{cmd:'add', nama_klasifikasi, keterangan}` → /sdi/klasifikasidata | wajib: nama_klasifikasi; opsional: keterangan | class is-primary + id (422 is-warning bila kolom wajib kosong / belum memilih daftar data) | tambah klasifikasi untuk daftar data aktif sesi (breadcrumb/{daftar_data_id} dulu; tanpa itu data kosong → 422) — TIDAK memeriksa login/role maupun kepemilikan instansi |
| edit | GET | /sdi/klasifikasidata/edit/{id} | wajib: id | objek baris {id, daftar_data_id, nama_klasifikasi, keterangan, …} | satu baris klasifikasi_data (id klasifikasi, bukan id daftar data) — tampilkan sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, nama_klasifikasi, keterangan}` → /sdi/klasifikasidata | wajib: id, nama_klasifikasi; opsional: keterangan | class is-info | ubah nama/keterangan klasifikasi (daftar_data_id tidak berubah) — TIDAK memeriksa login/role |
| del | POST | `{cmd:'del', id}` → /sdi/klasifikasidata | wajib: id | class is-primary (confirmClose) | is-danger | hapus permanen klasifikasi — destruktif, TIDAK memeriksa login/role; standar_data.klasifikasi_data_id yang merujuk jadi yatim; panggil `edit` dulu, minta konfirmasi pengguna |

Alur: **telusuri** breadcrumb → table · **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del.

Field form (* = wajib): nama_klasifikasi* text · keterangan textarea

```json manifest
{
  "mvc": "klasifikasidata",
  "judul": "Klasifikasi Data",
  "pola": [
    "P2",
    "M2",
    "M3"
  ],
  "tabel": "klasifikasi_data",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Klasifikasi per daftar data (master-detail daftar_data → klasifikasi_data lewat daftar_data_id): boks kiri daftar data instansi konteks, klik → tab klasifikasinya. Klasifikasi ini menjadi pilihan Klasifikasi di Standar Data. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "Perencanaan > Klasifikasi (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "breadcrumb": {
      "method": "GET",
      "uri": "/sdi/klasifikasidata/breadcrumb/{id}",
      "opsional": [
        "id"
      ],
      "ringkas": "jejak UTAMA → daftar data; id = id daftar_data (0 = akar) dan SEKALIGUS menyimpan daftar data aktif di sesi (klasifikasidata_id) yang dipakai table instance_klasifikasidata & add",
      "balasan": "[{caption:'UTAMA', id:0, level:0}, {caption: nama daftar data, id, level:1, level_label:'Daftar Data'}]"
    },
    "fields": {
      "method": "GET",
      "uri": "/sdi/klasifikasidata/fields",
      "ringkas": "definisi field form (json/klasifikasidata.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/klasifikasidata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar_data milik instansi konteks (opd_id sesi; tanpa instansi = semua) — juga dipakai boks klasifikasi sehingga totalnya salah (bug); id diabaikan",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/klasifikasidata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "lewat /sdi/instance_daftardata/table/{scroll}/0 (atau /sdi/klasifikasidata/table) = daftar data instansi konteks; lewat /sdi/instance_klasifikasidata/table/{scroll}/0 = klasifikasi milik daftar data aktif sesi; id di URL diabaikan — tanpa cek login",
      "balasan": "array baris daftar_data | array {id, daftar_data_id, nama_klasifikasi, keterangan, …} | {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/klasifikasidata",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "nama_klasifikasi"
      ],
      "opsional": [
        "keterangan"
      ],
      "ringkas": "tambah klasifikasi untuk daftar data aktif sesi (breadcrumb/{daftar_data_id} dulu; tanpa itu data kosong → 422) — TIDAK memeriksa login/role maupun kepemilikan instansi",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong / belum memilih daftar data)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/klasifikasidata/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris klasifikasi_data (id klasifikasi, bukan id daftar data) — tampilkan sebelum update/del",
      "balasan": "objek baris {id, daftar_data_id, nama_klasifikasi, keterangan, …}",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/klasifikasidata",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "nama_klasifikasi"
      ],
      "opsional": [
        "keterangan"
      ],
      "ringkas": "ubah nama/keterangan klasifikasi (daftar_data_id tidak berubah) — TIDAK memeriksa login/role",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/klasifikasidata",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen klasifikasi — destruktif, TIDAK memeriksa login/role; standar_data.klasifikasi_data_id yang merujuk jadi yatim",
      "balasan": "class is-primary (confirmClose) | is-danger",
      "konfirmasi": "edit"
    }
  },
  "field": [
    {
      "name": "nama_klasifikasi",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "keterangan",
      "type": "textarea",
      "label": "Keterangan",
      "required": false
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
<!-- manifest:mvc:klasifikasidata end -->
