# Manifest API — sdi/agen v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "agen",
  "judul": "Agen Sesi gov3sdi",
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

Dokumen MVC ini: `/sdi/agen/artefak` (konteks) · `/sdi/agen/artefak/manifes` (kontrak API) · `/sdi/agen/artefak/rilis` (riwayat) · `/sdi/agen/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:agen start -->
### agen — Agen Sesi gov3sdi

Konteks: Endpoint headless untuk MCP gov3sdi: menukar email pengguna kancil menjadi JWT `Gov2Session` member portal (klaim seperti login SSO Beo) agar agen memanggil MVC lain atas nama pengguna itu. Gerbangnya kredensial bersama milik server MCP yang dikirim di header `X-Sdi-Agen-Secret`, bukan sesi; fail-closed dan tidak pernah membuat member. Controller app ini menimpa endpoint inti phpVB v5.1.6 `/{app}/agen` (header `X-Phpvb-Agen-Secret`, cmd `siapa`) — di `/sdi/agen` hanya `ping` dan `sesi` yang tersedia. (narasi: `…/agen/artefak`). Pola P9; tabel `?`; auth `public` (tanpa authenticate()).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| ping | GET | /sdi/agen/ping | — | {status:'ok', app:'sdi', agen:'gov3sdi', secret_configured:bool, server} | cek hidup + apakah kredensial agen sudah dikonfigurasi; tanpa login |
| sesi | POST | `{cmd:'sesi', email, session, ttl, klien}` → /sdi/agen | wajib: email, session; opsional: ttl, klien | {token, exp, csrf, member:{id, account_id, fullname, email, role, status}} / 503 AgenDisabled / 403 BadSecret/Suspended/Pending / 422 EmailInvalid/SessionRequired / 404 NoBecikAccount / 409 AmbiguousAccount | tukar email member portal → JWT Gov2Session (TTL bawaan 8 jam, maks 24 jam); wajib header X-Sdi-Agen-Secret; hanya member terdaftar, tunggal, dan aktif; GET tidak berguna karena email dibaca dari body |

```json manifest
{
  "mvc": "agen",
  "judul": "Agen Sesi gov3sdi",
  "pola": [
    "P9"
  ],
  "tabel": "",
  "auth": {
    "level": "public",
    "scope": "none"
  },
  "konteks": "Endpoint headless untuk MCP gov3sdi: menukar email pengguna kancil menjadi JWT `Gov2Session` member portal (klaim seperti login SSO Beo) agar agen memanggil MVC lain atas nama pengguna itu. Gerbangnya kredensial bersama milik server MCP yang dikirim di header `X-Sdi-Agen-Secret`, bukan sesi; fail-closed dan tidak pernah membuat member. Controller app ini menimpa endpoint inti phpVB v5.1.6 `/{app}/agen` (header `X-Phpvb-Agen-Secret`, cmd `siapa`) — di `/sdi/agen` hanya `ping` dan `sesi` yang tersedia.",
  "menu": "",
  "cmd": {
    "ping": {
      "method": "GET",
      "uri": "/sdi/agen/ping",
      "wajib": [],
      "ringkas": "cek hidup + apakah kredensial agen sudah dikonfigurasi; tanpa login",
      "balasan": "{status:'ok', app:'sdi', agen:'gov3sdi', secret_configured:bool, server}"
    },
    "sesi": {
      "method": "POST",
      "uri": "/sdi/agen",
      "wajib": [
        "email",
        "session"
      ],
      "ringkas": "tukar email member portal → JWT Gov2Session (TTL bawaan 8 jam, maks 24 jam); wajib header X-Sdi-Agen-Secret; hanya member terdaftar, tunggal, dan aktif; GET tidak berguna karena email dibaca dari body",
      "body": {
        "cmd": "sesi",
        "email": "",
        "session": ""
      },
      "opsional": [
        "ttl",
        "klien"
      ],
      "balasan": "{token, exp, csrf, member:{id, account_id, fullname, email, role, status}} / 503 AgenDisabled / 403 BadSecret/Suspended/Pending / 422 EmailInvalid/SessionRequired / 404 NoBecikAccount / 409 AmbiguousAccount"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:agen end -->
