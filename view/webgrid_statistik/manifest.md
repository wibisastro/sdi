# Manifest API — sdi/webgrid_statistik v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "webgrid_statistik",
  "judul": "Webgrid Statistik",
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

Dokumen MVC ini: `/sdi/webgrid_statistik/artefak` (konteks) · `/sdi/webgrid_statistik/artefak/manifes` (kontrak API) · `/sdi/webgrid_statistik/artefak/rilis` (riwayat) · `/sdi/webgrid_statistik/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:webgrid_statistik start -->
### webgrid_statistik — Webgrid Statistik

Konteks: Halaman stub tanpa menu dan tanpa cmd: hanya pemilih berkas .xlsx yang membaca semua sheet di peramban (SheetJS) dan mencetaknya ke console — tidak ada yang dikirim atau disimpan. Admin ke atas (authenticate di konstruktor). (narasi: `…/webgrid_statistik/artefak`). Pola —; tabel `ref_urusan`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| index | GET | /sdi/webgrid_statistik | — | halaman HTML (bukan JSON) | halaman itu sendiri — MVC ini tidak punya cmd JSON; lihat readme untuk isinya |

```json manifest
{
  "mvc": "webgrid_statistik",
  "judul": "Webgrid Statistik",
  "pola": [],
  "tabel": "ref_urusan",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Halaman stub tanpa menu dan tanpa cmd: hanya pemilih berkas .xlsx yang membaca semua sheet di peramban (SheetJS) dan mencetaknya ke console — tidak ada yang dikirim atau disimpan. Admin ke atas (authenticate di konstruktor).",
  "menu": "",
  "cmd": {
    "index": {
      "method": "GET",
      "uri": "/sdi/webgrid_statistik",
      "wajib": [],
      "balasan": "halaman HTML (bukan JSON)",
      "ringkas": "halaman itu sendiri — MVC ini tidak punya cmd JSON; lihat readme untuk isinya"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:webgrid_statistik end -->
