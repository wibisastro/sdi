# Manifest API — sdi/copy v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "copy",
  "judul": "Copy Data",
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

Dokumen MVC ini: `/sdi/copy/artefak` (konteks) · `/sdi/copy/artefak/manifes` (kontrak API) · `/sdi/copy/artefak/rilis` (riwayat) · `/sdi/copy/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:copy start -->
### copy — Copy Data

Konteks: Utilitas migrasi sekali-jalan tanpa menu: menyalin nilai `dataset` ke `history_dataset` per potongan 500 baris (satu baris riwayat per daftar data × wilayah × level × tahun bila belum ada) sebagai titik awal riwayat nilai. Admin ke atas (authenticate di konstruktor, berlaku untuk semua cmd). (narasi: `…/copy/artefak`). Pola —; tabel `?`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/copy/count | — | {total} | jumlah seluruh baris dataset (tanpa saringan) untuk menghitung potongan; id tidak dipakai |
| copy | POST | `{cmd:'copy', data}` → /sdi/copy | wajib: data.start, data.end | {class:'success', callback:'infoSnackbar', notification:'Copy Data Selesai !'} | {class:'danger', notification} | MENULIS MASSAL: salin baris dataset OFFSET start LIMIT (end-start) ke history_dataset dalam satu transaksi, melewati sel yang sudah punya riwayat — minta konfirmasi; start/end tidak divalidasi |

```json manifest
{
  "mvc": "copy",
  "judul": "Copy Data",
  "pola": [],
  "tabel": "",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Utilitas migrasi sekali-jalan tanpa menu: menyalin nilai `dataset` ke `history_dataset` per potongan 500 baris (satu baris riwayat per daftar data × wilayah × level × tahun bila belum ada) sebagai titik awal riwayat nilai. Admin ke atas (authenticate di konstruktor, berlaku untuk semua cmd).",
  "menu": "",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/copy/count",
      "wajib": [],
      "ringkas": "jumlah seluruh baris dataset (tanpa saringan) untuk menghitung potongan; id tidak dipakai",
      "balasan": "{total}"
    },
    "copy": {
      "method": "POST",
      "uri": "/sdi/copy",
      "body": {
        "cmd": "copy",
        "data": {
          "start": 0,
          "end": 500
        }
      },
      "wajib": [
        "data.start",
        "data.end"
      ],
      "ringkas": "MENULIS MASSAL: salin baris dataset OFFSET start LIMIT (end-start) ke history_dataset dalam satu transaksi, melewati sel yang sudah punya riwayat — minta konfirmasi; start/end tidak divalidasi",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Copy Data Selesai !'} | {class:'danger', notification}"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:copy end -->
