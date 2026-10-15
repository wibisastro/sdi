# Manifest API — sdi/wilayahmember v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "wilayahmember",
  "judul": "Penugasan Wilayah",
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

Dokumen MVC ini: `/sdi/wilayahmember/artefak` (konteks) · `/sdi/wilayahmember/artefak/manifes` (kontrak API) · `/sdi/wilayahmember/artefak/rilis` (riwayat) · `/sdi/wilayahmember/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:wilayahmember start -->
### wilayahmember — Penugasan Wilayah

Konteks: Penugasan akun ke wilayah (kecamatan atau kelurahan/desa di kabupaten portal) — membatasi grid entri Produsen Data ke wilayah itu; satu akun satu wilayah. Semua cmd hanya menuntut login role member; `setTag/unSetTag` tidak memeriksa role, dan `getTags` menggeser konteks wilayah sesi (`wilayah_id`). (narasi: `…/wilayahmember/artefak`). Pola P3 + M1; tabel `tagging_wilayahmember`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| setTag | POST | `{cmd:'setTag', source_id, target_id}` → /sdi/wilayahmember | wajib: source_id, target_id | class is-primary + id / 422 is-danger ' AlreadyTagged <nama> source_id=<id>' / 422 is-warning 'Pasangan ID tidak lengkap' | tugaskan akun (target_id = member.id) ke kecamatan/kelurahan (source_id = wilayah.id); ditolak bila akun sudah punya wilayah mana pun; tanpa cek role/pemilik selain login member |
| unSetTag | POST | `{cmd:'unSetTag', id}` → /sdi/wilayahmember | wajib: id | class is-primary / 422 {id:'No ID number'} | lepas penugasan (id = id baris tagging_wilayahmember dari getTags) — destruktif, tanpa cek role/pemilik selain login member; panggil `getTags` dulu, minta konfirmasi pengguna |
| getTags | GET | /sdi/wilayahmember/getTags/{id} | wajib: id | array {id, wilayah_id, wilayah_nama, wilayah_level, member_id, member_fullname, account_id, source_id, target_id, target_fullname} / {data:'empty'} | penugasan untuk wilayah ANAK dari induk id (id kabupaten → tag kecamatan, id kecamatan → tag kelurahan; -2 = kabupaten portal); efek samping menulis sesi wilayah_id=id (konteks wilayah topbar); **konfirmasi** sebelum ubah/hapus |
| table | GET | /sdi/wilayahmember/table/{scroll}/{id} | wajib: scroll, id | array baris wilayah / {data:'empty', level:'1'} | boks kiri: id 0 = kecamatan di kabupaten portal (id domain konfigurasi), id kecamatan = kelurahan/desanya |

Alur: **tag** table → setTag · **lepas** getTags → unSetTag · **daftar_tag** getTags.

```json manifest
{
  "mvc": "wilayahmember",
  "judul": "Penugasan Wilayah",
  "pola": [
    "P3",
    "M1"
  ],
  "tabel": "tagging_wilayahmember",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Penugasan akun ke wilayah (kecamatan atau kelurahan/desa di kabupaten portal) — membatasi grid entri Produsen Data ke wilayah itu; satu akun satu wilayah. Semua cmd hanya menuntut login role member; `setTag/unSetTag` tidak memeriksa role, dan `getTags` menggeser konteks wilayah sesi (`wilayah_id`).",
  "menu": "Sekretariat > Wilayah (menu_all.xml, menu_karo.xml — entri /sdi/wilayahmember; entri 'Wilayah' kedua adalah /sdi/ref_wilayah)",
  "cmd": {
    "setTag": {
      "method": "POST",
      "uri": "/sdi/wilayahmember",
      "body": {
        "cmd": "setTag",
        "source_id": 0,
        "target_id": 0
      },
      "wajib": [
        "source_id",
        "target_id"
      ],
      "ringkas": "tugaskan akun (target_id = member.id) ke kecamatan/kelurahan (source_id = wilayah.id); ditolak bila akun sudah punya wilayah mana pun; tanpa cek role/pemilik selain login member",
      "balasan": "class is-primary + id / 422 is-danger ' AlreadyTagged <nama> source_id=<id>' / 422 is-warning 'Pasangan ID tidak lengkap'"
    },
    "unSetTag": {
      "method": "POST",
      "uri": "/sdi/wilayahmember",
      "body": {
        "cmd": "unSetTag",
        "id": 0
      },
      "wajib": [
        "id"
      ],
      "ringkas": "lepas penugasan (id = id baris tagging_wilayahmember dari getTags) — destruktif, tanpa cek role/pemilik selain login member",
      "balasan": "class is-primary / 422 {id:'No ID number'}",
      "konfirmasi": "getTags"
    },
    "getTags": {
      "method": "GET",
      "uri": "/sdi/wilayahmember/getTags/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "penugasan untuk wilayah ANAK dari induk id (id kabupaten → tag kecamatan, id kecamatan → tag kelurahan; -2 = kabupaten portal); efek samping menulis sesi wilayah_id=id (konteks wilayah topbar)",
      "balasan": "array {id, wilayah_id, wilayah_nama, wilayah_level, member_id, member_fullname, account_id, source_id, target_id, target_fullname} / {data:'empty'}",
      "peran": "konfirmasi"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/wilayahmember/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "boks kiri: id 0 = kecamatan di kabupaten portal (id domain konfigurasi), id kecamatan = kelurahan/desanya",
      "balasan": "array baris wilayah / {data:'empty', level:'1'}"
    }
  },
  "field": [],
  "alur": {
    "tag": [
      "table",
      "setTag"
    ],
    "lepas": [
      "getTags",
      "unSetTag"
    ],
    "daftar_tag": [
      "getTags"
    ]
  }
}
```
<!-- manifest:mvc:wilayahmember end -->
