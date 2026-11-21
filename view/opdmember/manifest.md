# Manifest API — sdi/opdmember v1.1.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "opdmember",
  "judul": "Penugasan OPD",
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
      "404": "instansi/penugasan tidak ditemukan",
      "422": "aturan bisnis menolak (ok=false, pesan=alasan)"
    }
  }
}
```
<!-- manifest:app end -->

Dokumen MVC ini: `/sdi/opdmember/artefak` (konteks) · `/sdi/opdmember/artefak/manifes` (kontrak API) · `/sdi/opdmember/artefak/rilis` (riwayat) · `/sdi/opdmember/artefak/spek` (prompt spesifikasi). Indeks app: `/sdi/artefak`.

## Konvensi transport

- v1.1.0: implementasi baru (port aisakip #11238). Halaman = satu pohon + panel akun seret-lepas; kontrak JSON baru — klien lama (sdi-tablepack tag-url, gov3sdi `sdi_penugasan` pola `source_id`/`target_id`) **harus** pindah ke kontrak baru (`id` = instansi.id, `member_id` = member.id atau `email`).
<!-- manifest:mvc:opdmember start -->
### opdmember — Penugasan OPD / instansi kecamatan

Konteks: (narasi: `…/opdmember/artefak`). Pola P3 (tagging dua boks → bentuk pohon + panel akun); tabel `tagging_instansimember` (view kompat `tagging_opdmember` untuk pembaca lama), sumber `instansi`, target `member`; auth `admin` untuk halaman/baca, `webmaster` untuk tulis.

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| index | GET | /sdi/opdmember | — | HTML halaman Penugasan OPD | admin ke atas |
| table | GET | /sdi/opdmember/table[?parent=ID] | parent 0 = akar eselon1 (Bupati, Kecamatan); parent id eselon1 = eselon2 anaknya | `{jenis, data:[{id, parent_id, slug, nama, level, punya_anak, kecamatan, tags:[{id, member_id, nama, email, role}]}]}` | slug = kolom portal instansi |
| getTags | GET | /sdi/opdmember/getTags?slug= | slug simpul | `{jenis, slug, data:[{id, member_id, nama, email, dibuat_oleh, sejak}]}` | |
| pengguna | GET | /sdi/opdmember/pengguna?q= | q cari nama/email | `{data:[{id, nama, email, role, penugasan}]}` (member/admin aktif, maks 50) | |
| setTag | POST | /sdi/opdmember/setTag | `{cmd, id, member_id\|email}` — id = instansi.id | `{ok, pesan, sudah?, tag:{id, jenis, slug, nama}}` | webmaster + CSRF; 422: satu akun satu OPD; tercatat di tagging_log |
| unSetTag | POST | /sdi/opdmember/unSetTag | `{cmd, id}` — id = id baris tagging (dari tags[]/getTags) | `{ok, pesan}` | webmaster + CSRF; idempoten baca dulu getTags |

```json manifest
{
  "mvc": "opdmember",
  "judul": "Penugasan OPD",
  "pola": ["P3"],
  "tabel": "tagging_instansimember (view: tagging_opdmember), sumber instansi, target member, log tagging_log",
  "auth": {"level": "admin", "scope": "tulis=webmaster"},
  "konteks": "Menugaskan akun ke satu OPD eselon2 atau instansi kecamatan (#11183); efek: autoFillTagging mengisi sesi opd_id/opd/is_tagging_opd.",
  "menu": "Sekretariat > OPD",
  "cmd": {
    "index": {"method": "GET", "uri": "/sdi/opdmember", "wajib": [], "ringkas": "halaman Penugasan OPD (pohon + panel akun)"},
    "table": {"method": "GET", "uri": "/sdi/opdmember/table[?parent=ID]", "wajib": [], "ringkas": "pohon instansi (akar eselon1 / anak eselon2) + tag per simpul"},
    "getTags": {"method": "GET", "uri": "/sdi/opdmember/getTags?slug=", "wajib": ["slug"], "ringkas": "akun yang ditugaskan di satu simpul"},
    "pengguna": {"method": "GET", "uri": "/sdi/opdmember/pengguna?q=", "wajib": [], "ringkas": "akun member/admin aktif yang bisa ditugaskan"},
    "setTag": {"method": "POST", "uri": "/sdi/opdmember/setTag", "wajib": ["id", "member_id|email"], "ringkas": "tugaskan akun ke instansi (webmaster, idempoten)"},
    "unSetTag": {"method": "POST", "uri": "/sdi/opdmember/unSetTag", "wajib": ["id"], "ringkas": "lepas penugasan (webmaster) — baca getTags dulu"}
  },
  "field": [],
  "alur": {"tag": ["table", "pengguna", "setTag"], "lepas": ["getTags", "unSetTag"], "daftar_tag": ["table"]},
  "perlu_dilengkapi": []
}
```
<!-- manifest:mvc:opdmember end -->
