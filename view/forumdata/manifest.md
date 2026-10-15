# Manifest API — sdi/forumdata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "forumdata",
  "judul": "Forum Data",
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

Dokumen MVC ini: `/sdi/forumdata/artefak` (konteks) · `/sdi/forumdata/artefak/manifes` (kontrak API) · `/sdi/forumdata/artefak/rilis` (riwayat) · `/sdi/forumdata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:forumdata start -->
### forumdata — Forum Data

Konteks: Halaman statis Kelembagaan/Sekretariat SDI yang menyematkan Google Calendar (iframe) sebagai kalender Forum SDI; tanpa cmd JSON, tanpa tabel. Saat ini sumber kalendernya kalender hari libur nasional Google, bukan kalender forum khusus portal. (narasi: `…/forumdata/artefak`). Pola M1; tabel `?`; auth `guest` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| index | GET | /sdi/forumdata | — | halaman HTML (bukan JSON) | halaman itu sendiri — MVC ini tidak punya cmd JSON; lihat readme untuk isinya |

```json manifest
{
  "mvc": "forumdata",
  "judul": "Forum Data",
  "pola": [
    "M1"
  ],
  "tabel": "",
  "auth": {
    "level": "guest",
    "scope": "ctor"
  },
  "konteks": "Halaman statis Kelembagaan/Sekretariat SDI yang menyematkan Google Calendar (iframe) sebagai kalender Forum SDI; tanpa cmd JSON, tanpa tabel. Saat ini sumber kalendernya kalender hari libur nasional Google, bukan kalender forum khusus portal.",
  "menu": "Sekretariat > Forum (menu_all.xml, menu_karo.xml); Kelembagaan SDI > Forum (menu_guest.xml)",
  "cmd": {
    "index": {
      "method": "GET",
      "uri": "/sdi/forumdata",
      "wajib": [],
      "balasan": "halaman HTML (bukan JSON)",
      "ringkas": "halaman itu sendiri — MVC ini tidak punya cmd JSON; lihat readme untuk isinya"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:forumdata end -->
