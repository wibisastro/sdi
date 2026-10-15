# Manifest API — sdi/document v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "document",
  "judul": "Dokumen",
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

Dokumen MVC ini: `/sdi/document/artefak` (konteks) · `/sdi/document/artefak/manifes` (kontrak API) · `/sdi/document/artefak/rilis` (riwayat) · `/sdi/document/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:document start -->
### document — Dokumen

Konteks: Halaman prototipe daftar dokumen: sembilan berkas Google Drive milik Kab. Bangli tertulis literal di controller, tanpa basis data dan tanpa aksi yang berfungsi. Agen: hanya cmd table; isinya tidak relevan untuk data SDI Sumenep. (narasi: `…/document/artefak`). Pola —; tabel `chatgpt`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| table | GET | /sdi/document/table/{scroll}/{id} | wajib: scroll, id | array {id, name} | daftar dokumen statis (9 entri, file id Google Drive + nama berkas Kab. Bangli); scroll & id diabaikan |

```json manifest
{
  "mvc": "document",
  "judul": "Dokumen",
  "pola": [],
  "tabel": "chatgpt",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Halaman prototipe daftar dokumen: sembilan berkas Google Drive milik Kab. Bangli tertulis literal di controller, tanpa basis data dan tanpa aksi yang berfungsi. Agen: hanya cmd table; isinya tidak relevan untuk data SDI Sumenep.",
  "menu": "",
  "cmd": {
    "table": {
      "method": "GET",
      "uri": "/sdi/document/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "daftar dokumen statis (9 entri, file id Google Drive + nama berkas Kab. Bangli); scroll & id diabaikan",
      "balasan": "array {id, name}"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:document end -->
