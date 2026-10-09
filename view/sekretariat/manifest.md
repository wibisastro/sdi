# Manifest API — sdi/sekretariat v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "sekretariat",
  "judul": "Petugas",
  "versi": "1.0.0",
  "dibangkitkan": "2026-10-08T14:32:39+07:00",
  "generator": "gov3phpvb 0.1.0",
  "framework_min": "5.1.7",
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

Dokumen MVC ini: `/sdi/sekretariat/artefak` (konteks) · `/sdi/sekretariat/artefak/manifes` (kontrak API) · `/sdi/sekretariat/artefak/rilis` (riwayat) · `/sdi/sekretariat/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:sekretariat start -->
### sekretariat — Petugas

Konteks: Monitoring petugas (Narasi SEKRETARIAT - MONITORING): daftar member beserta role dan penugasan instansi/wilayah dari view `sekretariat`; baca-saja — tidak ada cmd tulis (ubah role di gov2login, penugasan di opdmember/wilayahmember/datamember). (narasi: `…/sekretariat/artefak`). Pola P1 + M4 + M6; tabel `sekretariat`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/sekretariat/count/{id} | wajib: id | {totalRecord} | jumlah baris view sekretariat; id=0 |
| table | GET | /sdi/sekretariat/table/{scroll}/{id} | wajib: scroll, id | array baris | {data:'empty'} | satu halaman petugas (scroll mulai 1, 300 baris per scroll; id diabaikan): kolom view sekretariat — akun, nama, role, penugasan |
| detail | GET | /sdi/sekretariat/detail/{id} | wajib: id | {terakhir_login, counter, email, data:[{nama}]} | rincian satu petugas — id = account_id (BUKAN id baris): login terakhir, jumlah login, email, daftar data yang ditugaskan |
| bulk | GET | /sdi/sekretariat/bulk | — | array baris | SEMUA baris view sekretariat tanpa paginasi (bisa besar) — sumber dropdown |

Alur: **daftar** count → table · **rincian** table → detail · **pilihan** bulk.

Field form (* = wajib): personel* text · level hidden (1, 2) · opd_id* gov2component (sumber: vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · pic* text · sdi_role* select (sekretaris, pembina_sektoral, pembina_spasial, walidata, walidata_pendukung, pro)

```json manifest
{
  "mvc": "sekretariat",
  "judul": "Petugas",
  "pola": [
    "P1",
    "M4",
    "M6"
  ],
  "tabel": "sekretariat",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: authenticate('admin') hanya di index() — cmd JSON di bawah tidak memeriksa login (temuan keamanan app, gov3sdi rencana §5)"
  },
  "konteks": "Monitoring petugas (Narasi SEKRETARIAT - MONITORING): daftar member beserta role dan penugasan instansi/wilayah dari view `sekretariat`; baca-saja — tidak ada cmd tulis (ubah role di gov2login, penugasan di opdmember/wilayahmember/datamember).",
  "menu": "Sekretariat > Petugas",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/sekretariat/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah baris view sekretariat; id=0",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/sekretariat/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman petugas (scroll mulai 1, 300 baris per scroll; id diabaikan): kolom view sekretariat — akun, nama, role, penugasan",
      "balasan": "array baris | {data:'empty'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/sekretariat/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "rincian satu petugas — id = account_id (BUKAN id baris): login terakhir, jumlah login, email, daftar data yang ditugaskan",
      "balasan": "{terakhir_login, counter, email, data:[{nama}]}"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/sekretariat/bulk",
      "ringkas": "SEMUA baris view sekretariat tanpa paginasi (bisa besar) — sumber dropdown",
      "balasan": "array baris"
    }
  },
  "field": [
    {
      "name": "personel",
      "type": "text",
      "label": "Personel",
      "required": true
    },
    {
      "name": "level",
      "type": "hidden",
      "label": "Level",
      "required": false,
      "options": {
        "1": "pic",
        "2": "personel"
      }
    },
    {
      "name": "opd_id",
      "type": "gov2component",
      "label": "Organisasi Perangkat Daerah",
      "required": true,
      "sumber": "vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "pic",
      "type": "text",
      "label": "PIC",
      "required": true
    },
    {
      "name": "sdi_role",
      "type": "select",
      "label": "SDI Role",
      "required": true,
      "options": {
        "sekretaris": "Sekretaris",
        "pembina_sektoral": "Pembina Sektoral",
        "pembina_spasial": "Pembina Spasial",
        "walidata": "Walidata",
        "walidata_pendukung": "Walidata Pendukung",
        "produsen": "Produsen"
      }
    }
  ],
  "alur": {
    "daftar": [
      "count",
      "table"
    ],
    "rincian": [
      "table",
      "detail"
    ],
    "pilihan": [
      "bulk"
    ]
  },
  "catatan": "Baca-saja. Untuk mencari petugas tertentu: table (scroll berurutan) lalu detail/{account_id}."
}
```
<!-- manifest:mvc:sekretariat end -->
