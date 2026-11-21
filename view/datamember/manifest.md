# Manifest API — sdi/datamember v1.1.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "datamember",
  "judul": "Penugasan Data",
  "versi": "1.1.0",
  "dibangkitkan": "2026-11-21T03:48:18+00:00",
  "generator": "gov3phpvb 0.1.0",
  "framework_min": "5.1.8",
  "portal": "https://becik.kukarkab.go.id",
  "transport": {
    "json": "Endpoint JSON selalu membalas JSON (kirimJson exit). Halaman index() = HTML.",
    "get": "/{app}/{mvc}/{cmd} → controller::{cmd}($vars); argumen lewat query string.",
    "post": "/{app}/{mvc}/{cmd} body JSON {cmd, id, member_id|email}.",
    "sesi": "cookie Gov2Session (JWT HS256); cmd tulis wajib header X-Gov2-Csrf (csrf::guard).",
    "galat": {
      "401": "NotLogin — belum login",
      "403": "bukan webmaster (aksi tulis) / CSRF tidak valid",
      "404": "daftar data/penugasan tidak ditemukan",
      "422": "aturan bisnis menolak (ok=false, pesan=alasan)"
    }
  }
}
```
<!-- manifest:app end -->

Dokumen MVC ini: `/sdi/datamember/artefak` (konteks) · `/sdi/datamember/artefak/manifes` (kontrak API) · `/sdi/datamember/artefak/rilis` (riwayat) · `/sdi/datamember/artefak/spek` (prompt spesifikasi). Indeks app: `/sdi/artefak`.

## Konvensi transport

- v1.1.0: implementasi baru (port aisakip #11238). Kontrak JSON baru — klien lama **harus** pindah (`id` = daftar_data.id, `member_id` = member.id atau `email`).
<!-- manifest:mvc:datamember start -->
### datamember — Penugasan daftar data (Produsen Data Tematik/UPTD)

Konteks: (narasi: `…/datamember/artefak`). Pola P3 (tagging → daftar + panel akun); tabel `tagging_datamember` (+ kolom data_slug sejak v1.1.0), sumber `daftar_data`, target `member`; auth `admin` untuk halaman/baca, `webmaster` untuk tulis.

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| index | GET | /sdi/datamember | — | HTML halaman Penugasan Data | admin ke atas |
| table | GET | /sdi/datamember/table[?q=] | q cari nama daftar data (server-side, maks 200) | `{jenis, data:[{id, slug, nama, level:'data', opd, tags:[…]}]}` | slug = data-{id}; admin ber-OPD hanya melihat daftar data OPD-nya |
| getTags | GET | /sdi/datamember/getTags?slug= | slug (data-{id}) | `{jenis, slug, data:[{id, member_id, nama, email, dibuat_oleh, sejak}]}` | |
| pengguna | GET | /sdi/datamember/pengguna?q= | q cari nama/email | `{data:[{id, nama, email, role, penugasan}]}` | |
| setTag | POST | /sdi/datamember/setTag | `{cmd, id, member_id\|email}` — id = daftar_data.id | `{ok, pesan, sudah?, tag:{…}}` | webmaster + CSRF; satu akun boleh banyak daftar data |
| unSetTag | POST | /sdi/datamember/unSetTag | `{cmd, id}` — id baris tagging | `{ok, pesan}` | webmaster + CSRF |

```json manifest
{
  "mvc": "datamember",
  "judul": "Penugasan Data",
  "pola": ["P3"],
  "tabel": "tagging_datamember, sumber daftar_data, target member, log tagging_log",
  "auth": {"level": "admin", "scope": "tulis=webmaster"},
  "konteks": "Menugaskan akun ke daftar data tertentu (Produsen Data Tematik / UPTD) — membatasi daftar data yang bisa dientri akun.",
  "menu": "Sekretariat > Data",
  "cmd": {
    "index": {"method": "GET", "uri": "/sdi/datamember", "wajib": [], "ringkas": "halaman Penugasan Data"},
    "table": {"method": "GET", "uri": "/sdi/datamember/table[?q=]", "wajib": [], "ringkas": "daftar data (cari server-side) + tag per baris"},
    "getTags": {"method": "GET", "uri": "/sdi/datamember/getTags?slug=", "wajib": ["slug"], "ringkas": "akun yang ditugaskan di satu daftar data"},
    "pengguna": {"method": "GET", "uri": "/sdi/datamember/pengguna?q=", "wajib": [], "ringkas": "akun member/admin aktif yang bisa ditugaskan"},
    "setTag": {"method": "POST", "uri": "/sdi/datamember/setTag", "wajib": ["id", "member_id|email"], "ringkas": "tugaskan akun ke daftar data (webmaster, idempoten)"},
    "unSetTag": {"method": "POST", "uri": "/sdi/datamember/unSetTag", "wajib": ["id"], "ringkas": "lepas penugasan (webmaster) — baca getTags dulu"}
  },
  "field": [],
  "alur": {"tag": ["table", "pengguna", "setTag"], "lepas": ["getTags", "unSetTag"], "daftar_tag": ["table"]},
  "perlu_dilengkapi": []
}
```
<!-- manifest:mvc:datamember end -->
