# Manifest API — sdi/member v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "member",
  "judul": "Member",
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

Dokumen MVC ini: `/sdi/member/artefak` (konteks) · `/sdi/member/artefak/manifes` (kontrak API) · `/sdi/member/artefak/rilis` (riwayat) · `/sdi/member/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:member start -->
### member — Member

Konteks: Daftar akun portal (tabel framework `member`) baca-saja, disaring menurut role pemanggil; juga sumber boks kanan dan dropdown Tags di Penugasan OPD/Wilayah (`member/table/1/-1`). Controller tidak memanggil `authenticate` — cmd tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/member/artefak`). Pola —; tabel `member`; auth `public` (tanpa authenticate()).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/member/count/{id} | wajib: id | {totalRecord} | jumlah SELURUH baris member tanpa saring role (tidak sama dengan isi table); kirim id 0 — id lain memicu galat SQL karena member tidak punya parent_id; tanpa cek login |
| table | GET | /sdi/member/table/{scroll}/{id} | wajib: scroll, id | array baris member (SELECT *: id, account_id, fullname, email, role, status, lastlogin_at, …) / {data:'empty', level:'1'} | semua akun yang boleh dilihat role pemanggil (webmaster: admin+member+guest, admin: member+guest, lainnya: guest) tanpa LIMIT — scroll dan id diabaikan; tanpa cek login |
| children | GET | /sdi/member/children/{id} | wajib: id | galat 500 (Call to undefined method) | RUSAK — memanggil method model readLevel yang tidak ada (galat fatal); jangan dipakai |

```json manifest
{
  "mvc": "member",
  "judul": "Member",
  "pola": [],
  "tabel": "member",
  "auth": {
    "level": "public",
    "scope": "none"
  },
  "konteks": "Daftar akun portal (tabel framework `member`) baca-saja, disaring menurut role pemanggil; juga sumber boks kanan dan dropdown Tags di Penugasan OPD/Wilayah (`member/table/1/-1`). Controller tidak memanggil `authenticate` — cmd tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/member/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah SELURUH baris member tanpa saring role (tidak sama dengan isi table); kirim id 0 — id lain memicu galat SQL karena member tidak punya parent_id; tanpa cek login",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/member/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "semua akun yang boleh dilihat role pemanggil (webmaster: admin+member+guest, admin: member+guest, lainnya: guest) tanpa LIMIT — scroll dan id diabaikan; tanpa cek login",
      "balasan": "array baris member (SELECT *: id, account_id, fullname, email, role, status, lastlogin_at, …) / {data:'empty', level:'1'}"
    },
    "children": {
      "method": "GET",
      "uri": "/sdi/member/children/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "RUSAK — memanggil method model readLevel yang tidak ada (galat fatal); jangan dipakai",
      "balasan": "galat 500 (Call to undefined method)"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:member end -->
