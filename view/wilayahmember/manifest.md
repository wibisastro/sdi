# Manifest API — sdi/wilayahmember v1.1.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "wilayahmember",
  "judul": "Penugasan Wilayah",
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
      "404": "wilayah/penugasan tidak ditemukan",
      "422": "aturan bisnis menolak (ok=false, pesan=alasan)"
    }
  }
}
```
<!-- manifest:app end -->

Dokumen MVC ini: `/sdi/wilayahmember/artefak` (konteks) · `/sdi/wilayahmember/artefak/manifes` (kontrak API) · `/sdi/wilayahmember/artefak/rilis` (riwayat) · `/sdi/wilayahmember/artefak/spek` (prompt spesifikasi). Indeks app: `/sdi/artefak`.

## Konvensi transport

- v1.1.0: implementasi baru (port aisakip #11238). Kontrak JSON baru — klien lama (sdi-tablepack tag-url, gov3sdi `sdi_penugasan`) **harus** pindah (`id` = wilayah.id, `member_id` = member.id atau `email`).
<!-- manifest:mvc:wilayahmember start -->
### wilayahmember — Penugasan wilayah (kecamatan/kelurahan)

Konteks: (narasi: `…/wilayahmember/artefak`). Pola P3 (tagging → pohon + panel akun); tabel `tagging_wilayahmember` (+ kolom wilayah_slug sejak v1.1.0), sumber `wilayah`, target `member`; auth `admin` untuk halaman/baca, `webmaster` untuk tulis.

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| index | GET | /sdi/wilayahmember | — | HTML halaman Penugasan Wilayah | admin ke atas |
| table | GET | /sdi/wilayahmember/table[?parent=ID] | parent 0 = kecamatan di kabupaten portal (atribut domain `id`); parent id kecamatan = kelurahan | `{jenis, parent, data:[{id, parent_id, slug, nama, level, punya_anak, tags:[…]}]}` | slug = kode wilayah (kode_kec/kode_kel) atau wilayah-{id} |
| getTags | GET | /sdi/wilayahmember/getTags?slug= | slug simpul | `{jenis, slug, data:[{id, member_id, nama, email, dibuat_oleh, sejak}]}` | |
| pengguna | GET | /sdi/wilayahmember/pengguna?q= | q cari nama/email | `{data:[{id, nama, email, role, penugasan}]}` | |
| setTag | POST | /sdi/wilayahmember/setTag | `{cmd, id, member_id\|email}` — id = wilayah.id | `{ok, pesan, sudah?, tag:{…}}` | webmaster + CSRF; 422: satu akun satu wilayah; tag kecamatan tidak menurun ke kelurahan |
| unSetTag | POST | /sdi/wilayahmember/unSetTag | `{cmd, id}` — id baris tagging | `{ok, pesan}` | webmaster + CSRF |

```json manifest
{
  "mvc": "wilayahmember",
  "judul": "Penugasan Wilayah",
  "pola": ["P3"],
  "tabel": "tagging_wilayahmember, sumber wilayah, target member, log tagging_log",
  "auth": {"level": "admin", "scope": "tulis=webmaster"},
  "konteks": "Menugaskan akun ke kecamatan/kelurahan (Produsen Data Wilayah / UPTD Wilayah); sejak #11183 kecamatan ditugaskan lewat Penugasan OPD (instansi kecamatan), wilayah untuk desa/UPTD.",
  "menu": "Sekretariat > Wilayah",
  "cmd": {
    "index": {"method": "GET", "uri": "/sdi/wilayahmember", "wajib": [], "ringkas": "halaman Penugasan Wilayah"},
    "table": {"method": "GET", "uri": "/sdi/wilayahmember/table[?parent=ID]", "wajib": [], "ringkas": "kecamatan (parent 0) / kelurahan + tag per simpul"},
    "getTags": {"method": "GET", "uri": "/sdi/wilayahmember/getTags?slug=", "wajib": ["slug"], "ringkas": "akun yang ditugaskan di satu simpul"},
    "pengguna": {"method": "GET", "uri": "/sdi/wilayahmember/pengguna?q=", "wajib": [], "ringkas": "akun member/admin aktif yang bisa ditugaskan"},
    "setTag": {"method": "POST", "uri": "/sdi/wilayahmember/setTag", "wajib": ["id", "member_id|email"], "ringkas": "tugaskan akun ke wilayah (webmaster, idempoten)"},
    "unSetTag": {"method": "POST", "uri": "/sdi/wilayahmember/unSetTag", "wajib": ["id"], "ringkas": "lepas penugasan (webmaster) — baca getTags dulu"}
  },
  "field": [],
  "alur": {"tag": ["table", "pengguna", "setTag"], "lepas": ["getTags", "unSetTag"], "daftar_tag": ["table"]},
  "perlu_dilengkapi": []
}
```
<!-- manifest:mvc:wilayahmember end -->
