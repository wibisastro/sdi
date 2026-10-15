# Manifest API — sdi/apidata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "apidata",
  "judul": "API Data (referensi Puskesmas)",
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

Dokumen MVC ini: `/sdi/api/artefak` (konteks) · `/sdi/api/artefak/manifes` (kontrak API) · `/sdi/api/artefak/rilis` (riwayat) · `/sdi/api/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:apidata start -->
### apidata — API Data (referensi Puskesmas)

Konteks: Endpoint JSON referensi tanpa halaman, diakses di URL /sdi/api/… (bukan /sdi/apidata): satu cmd `getPuskesmas` yang menjadi sumber opsi field kustom `puskesmas` (vue/field-puskesmas.vue) di form stunting. Tanpa login sama sekali. (narasi: `…/apidata/artefak`). Pola P9; tabel `?`; auth `public` (tanpa authenticate()).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| getPuskesmas | GET | /sdi/api/getPuskesmas | — | JSON array baris puskesmas / {data:'empty', level:'1'} bila kosong / 422 bila tabel belum ada | seluruh baris tabel puskesmas (SELECT *) sebagai opsi dropdown field Puskesmas; tanpa login dan tanpa saring instansi/wilayah |

```json manifest
{
  "mvc": "apidata",
  "judul": "API Data (referensi Puskesmas)",
  "pola": [
    "P9"
  ],
  "tabel": "",
  "auth": {
    "level": "public",
    "scope": "none"
  },
  "konteks": "Endpoint JSON referensi tanpa halaman, diakses di URL /sdi/api/… (bukan /sdi/apidata): satu cmd `getPuskesmas` yang menjadi sumber opsi field kustom `puskesmas` (vue/field-puskesmas.vue) di form stunting. Tanpa login sama sekali.",
  "menu": "",
  "cmd": {
    "getPuskesmas": {
      "method": "GET",
      "uri": "/sdi/api/getPuskesmas",
      "wajib": [],
      "ringkas": "seluruh baris tabel puskesmas (SELECT *) sebagai opsi dropdown field Puskesmas; tanpa login dan tanpa saring instansi/wilayah",
      "balasan": "JSON array baris puskesmas / {data:'empty', level:'1'} bila kosong / 422 bila tabel belum ada"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:apidata end -->
