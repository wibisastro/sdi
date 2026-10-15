# Manifest API — sdi/ewalidata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "ewalidata",
  "judul": "E-Walidata",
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

Dokumen MVC ini: `/sdi/ewalidata/artefak` (konteks) · `/sdi/ewalidata/artefak/manifes` (kontrak API) · `/sdi/ewalidata/artefak/rilis` (riwayat) · `/sdi/ewalidata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:ewalidata start -->
### ewalidata — E-Walidata

Konteks: Jembatan keluar ke e-Walidata SIPD Kemendagri (DSSD, sipd.go.id): daftar data dengan nilai & status kabupaten pada 'Tahun E-Walidata' dapat di-push atau di-disable per kode indikator; tiap kiriman dicatat di history_ewalidata. Agen: push memakai GET dan langsung mengirim ke sistem luar tanpa memeriksa status approved; prasyarat Pengaturan (Nama/Email Produsen Data, API Key, Kode Pemda, Tahun E-Walidata) harus terisi. (narasi: `…/ewalidata/artefak`). Pola P10 + M2; tabel `daftar_data`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/ewalidata/count/{id} | wajib: id | {totalRecord} | jumlah daftar data (instansi konteks bila ada); id diabaikan; tidak menerapkan filter 'Tampilkan yang approve saja' |
| table | GET | /sdi/ewalidata/table/{scroll}/{id} | wajib: scroll, id | array baris {id, kodeindikator, nama, opd, data, satuan, status, pushed_at, pushed_by} / {data:'empty'} | satu halaman daftar data dengan kode indikator, nilai & status kabupaten pada Tahun E-Walidata, serta push terakhir (pushed_at, pushed_by); opsi 'Tampilkan yang approve saja' = 1 hanya menampilkan status approved; id diabaikan |
| validate | GET | /sdi/ewalidata/validate | — | null / galat | helper pemeriksa Pengaturan (Nama Produsen Data, Email Produsen Data, API Key) yang dipakai push/disable; dipanggil langsung hanya mengembalikan null atau galat 'E-Walidata > … di Pengaturan wajib diisi' |
| push | GET | /sdi/ewalidata/push/{id} | wajib: id | {class:'success' / 'danger', callback:'infoSnackbar', notification:'Push Data Selesai !' / pesan galat} | BERDAMPAK KE SISTEM LUAR lewat GET: kirim nilai kabupaten satu daftar data (id = daftar_data.id) ke e-Walidata SIPD (push_dssd) lalu catat di history_ewalidata; tidak memeriksa status approved, kode indikator, maupun instansi; respons 2xx dianggap sukses walau isi balasan menolak |
| disable | POST | `{cmd:'disable', data}` → /sdi/ewalidata | wajib: data | {class:'success' / 'danger', callback:'infoSnackbar', notification:'Disable Data Selesai !' / pesan galat} | BERDAMPAK KE SISTEM LUAR: kirim usulan disable kode indikator satu daftar data ke e-Walidata SIPD dengan catatan, lalu catat di history_ewalidata (tercampur dengan push, tanpa penanda jenis) |

```json manifest
{
  "mvc": "ewalidata",
  "judul": "E-Walidata",
  "pola": [
    "P10",
    "M2"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Jembatan keluar ke e-Walidata SIPD Kemendagri (DSSD, sipd.go.id): daftar data dengan nilai & status kabupaten pada 'Tahun E-Walidata' dapat di-push atau di-disable per kode indikator; tiap kiriman dicatat di history_ewalidata. Agen: push memakai GET dan langsung mengirim ke sistem luar tanpa memeriksa status approved; prasyarat Pengaturan (Nama/Email Produsen Data, API Key, Kode Pemda, Tahun E-Walidata) harus terisi.",
  "menu": "",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/ewalidata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data (instansi konteks bila ada); id diabaikan; tidak menerapkan filter 'Tampilkan yang approve saja'",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/ewalidata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data dengan kode indikator, nilai & status kabupaten pada Tahun E-Walidata, serta push terakhir (pushed_at, pushed_by); opsi 'Tampilkan yang approve saja' = 1 hanya menampilkan status approved; id diabaikan",
      "balasan": "array baris {id, kodeindikator, nama, opd, data, satuan, status, pushed_at, pushed_by} / {data:'empty'}"
    },
    "validate": {
      "method": "GET",
      "uri": "/sdi/ewalidata/validate",
      "wajib": [],
      "ringkas": "helper pemeriksa Pengaturan (Nama Produsen Data, Email Produsen Data, API Key) yang dipakai push/disable; dipanggil langsung hanya mengembalikan null atau galat 'E-Walidata > … di Pengaturan wajib diisi'",
      "balasan": "null / galat"
    },
    "push": {
      "method": "GET",
      "uri": "/sdi/ewalidata/push/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "BERDAMPAK KE SISTEM LUAR lewat GET: kirim nilai kabupaten satu daftar data (id = daftar_data.id) ke e-Walidata SIPD (push_dssd) lalu catat di history_ewalidata; tidak memeriksa status approved, kode indikator, maupun instansi; respons 2xx dianggap sukses walau isi balasan menolak",
      "balasan": "{class:'success' / 'danger', callback:'infoSnackbar', notification:'Push Data Selesai !' / pesan galat}"
    },
    "disable": {
      "method": "POST",
      "uri": "/sdi/ewalidata",
      "body": {
        "cmd": "disable",
        "data": {
          "id": "daftar_data.id",
          "notes": "catatan"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "BERDAMPAK KE SISTEM LUAR: kirim usulan disable kode indikator satu daftar data ke e-Walidata SIPD dengan catatan, lalu catat di history_ewalidata (tercampur dengan push, tanpa penanda jenis)",
      "balasan": "{class:'success' / 'danger', callback:'infoSnackbar', notification:'Disable Data Selesai !' / pesan galat}"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:ewalidata end -->
