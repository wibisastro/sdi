# Manifest API — sdi/penugasan v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "penugasan",
  "judul": "Penugasan (akses & role)",
  "versi": "1.0.0",
  "dibangkitkan": "2026-11-21T03:48:18+00:00",
  "generator": "gov3phpvb 0.1.0",
  "framework_min": "5.1.8",
  "transport": {
    "json": "Endpoint ini SELALU membalas JSON (kirimJson exit) — tidak perlu header Accept; cookie Gov2Session atau header X-Penugasan-Secret.",
    "sesi": "cookie Gov2Session (JWT HS256) — diterbitkan ulang oleh portal, klien wajib menyerap Set-Cookie; agen: POST /{app}/agen cmd=sesi (v5.1.6).",
    "csrf": "cmd tulis (ubahRole) wajib header X-Gov2-Csrf (csrf::guard).",
    "galat": {
      "401": "belum login / rahasia layanan salah",
      "403": "bukan webmaster / CSRF tidak valid",
      "404": "akun atau penugasan tidak ditemukan",
      "422": "aturan bisnis menolak (ok=false, pesan=alasan)"
    }
  }
}
```
<!-- manifest:app end -->

Dokumen MVC ini: `/sdi/penugasan/artefak` (konteks) · `/sdi/penugasan/artefak/manifes` (kontrak API) · `/sdi/penugasan/artefak/rilis` (riwayat) · `/sdi/penugasan/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- Selalu JSON (bukan pola responseGet framework). Sesi: cookie `Gov2Session`; cmd tulis wajib `X-Gov2-Csrf`.
- Aksi penugasan OPD/wilayah/data ada di MVC masing-masing: `/sdi/opdmember|wilayahmember|datamember` (table/getTags/pengguna/setTag/unSetTag).
<!-- manifest:mvc:penugasan start -->
### penugasan — Ekspor akses, kelola role, riwayat penugasan

Konteks: (narasi: `…/penugasan/artefak`). Pola P9 (API headless, sebagian); tabel `member`, `tagging_instansimember`, `tagging_wilayahmember`, `tagging_datamember`, `tagging_log`; auth campuran per cmd.

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| akses | GET | /sdi/penugasan/akses[?email=] | header `X-Penugasan-Secret` (layanan) atau sesi login | `{versi, dibuat, sumber, akses:[{email, nama, role, peran, semua, slug[], dari:{instansi[], wilayah[], data[]}}]}`; tanpa rahasia = akses akun sendiri; ETag = versi (304 bila If-None-Match cocok) | rahasia = env `SDI_PENUGASAN_SECRET` (kosong = jalur layanan mati); peran: manager / walidata_daerah / walidata_pendukung / produsen / pengguna |
| pengguna | GET | /sdi/penugasan/pengguna?q= | `q` cari nama/email (maks 50) | `{data:[{id, nama, email, role, penugasan}]}` semua role | admin ke atas; dipakai panel Akun halaman Penugasan |
| ubahRole | POST | /sdi/penugasan/ubahRole | `{cmd:"ubahRole", email, role: guest\|member\|admin}` | `{ok, pesan, sudah?}` (422 bila aturan menolak: webmaster tak diubah, turun ke guest masih ber-penugasan) | webmaster + CSRF; tercatat di tagging_log |
| riwayat | GET | /sdi/penugasan/riwayat?batas= | `batas` maks 500 (bawaan 100) | `{data:[{aksi, jenis, member_email, target_slug, oleh_email, catatan, created_at, …}]}` | admin ke atas; tagging_log append-only |

```json manifest
{
  "mvc": "penugasan",
  "judul": "Penugasan (akses & role)",
  "pola": ["P9"],
  "tabel": "member, tagging_instansimember, tagging_wilayahmember, tagging_datamember, tagging_log",
  "auth": {
    "level": "mixed",
    "scope": "akses=secret|guest(self); pengguna/riwayat=admin ke atas; ubahRole=webmaster"
  },
  "konteks": "Penugasan akun ke OPD (instansi), wilayah (kecamatan/kelurahan), dan daftar data; port dari aisakip (Lebah #11237-#11239).",
  "menu": "",
  "cmd": {
    "akses": {"method": "GET", "uri": "/sdi/penugasan/akses", "wajib": [], "ringkas": "ekspor akses efektif (email → role + slug)"},
    "pengguna": {"method": "GET", "uri": "/sdi/penugasan/pengguna", "wajib": [], "ringkas": "cari akun semua role (admin ke atas)"},
    "ubahRole": {"method": "POST", "uri": "/sdi/penugasan/ubahRole", "wajib": ["email", "role"], "ringkas": "ubah role guest/member/admin (webmaster + CSRF)"},
    "riwayat": {"method": "GET", "uri": "/sdi/penugasan/riwayat", "wajib": [], "ringkas": "riwayat tagging_log terbaru (admin ke atas)"}
  },
  "field": [],
  "alur": {},
  "perlu_dilengkapi": []
}
```
<!-- manifest:mvc:penugasan end -->
