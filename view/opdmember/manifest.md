# Manifest API — sdi/opdmember v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "opdmember",
  "judul": "Penugasan OPD",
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

Dokumen MVC ini: `/sdi/opdmember/artefak` (konteks) · `/sdi/opdmember/artefak/manifes` (kontrak API) · `/sdi/opdmember/artefak/rilis` (riwayat) · `/sdi/opdmember/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:opdmember start -->
### opdmember — Penugasan OPD

Konteks: Papan penugasan akun ke instansi (OPD): boks kiri pohon instansi eselon1→eselon2, boks kanan akun dari `/sdi/member`; satu akun hanya satu OPD. Penugasan ini yang menjadikan member Produsen Data OPD (sesi `opd_id/is_tagging_opd` diisi `autoFillTagging`). Semua cmd hanya menuntut login role member — `setTag/unSetTag` tidak memeriksa role target, instansi pemanggil, maupun pemilik baris. (narasi: `…/opdmember/artefak`). Pola P3 + M1 + M2; tabel `tagging_opdmember`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| setTag | POST | `{cmd:'setTag', source_id, target_id}` → /sdi/opdmember | wajib: source_id, target_id | class is-primary + id / 422 is-danger 'Member <nama> sudah ada ditugaskan di OPD <opd>' / 422 is-warning 'Pasangan ID tidak lengkap' | tugaskan akun (target_id = member.id) ke instansi eselon2 (source_id = kementerian.id); ditolak bila akun sudah punya OPD mana pun; tanpa cek role/instansi pemanggil |
| unSetTag | POST | `{cmd:'unSetTag', id}` → /sdi/opdmember | wajib: id | class is-primary / 422 {id:'No ID number'} | lepas penugasan (id = id baris tagging_opdmember dari getTags) — destruktif, tanpa cek role/pemilik selain login member; panggil `getTags` dulu, minta konfirmasi pengguna |
| getTags | GET | /sdi/opdmember/getTags/{id} | wajib: id | array {id, opd_id, opd_nama, opd_portal, member_id, member_fullname, account_id, source_id, target_id, target_fullname} / {data:'empty'} | penugasan untuk instansi ANAK dari induk id (WHERE opd_parent=id, mis. id eselon1) — cocokkan source_id per baris; efek samping menulis sesi opd_id=id (konteks instansi); **konfirmasi** sebelum ubah/hapus |
| table | GET | /sdi/opdmember/table/{scroll}/{id} | wajib: scroll, id | array baris kementerian / {data:'empty', level:'1'} | boks kiri: id 0 = instansi eselon1, id eselon1 = eselon2 anaknya (dibatasi instansi konteks bila pemanggil ber-tagging/ganti portal dan bukan webmaster) |

Alur: **tag** table → setTag · **lepas** getTags → unSetTag · **daftar_tag** getTags.

```json manifest
{
  "mvc": "opdmember",
  "judul": "Penugasan OPD",
  "pola": [
    "P3",
    "M1",
    "M2"
  ],
  "tabel": "tagging_opdmember",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Papan penugasan akun ke instansi (OPD): boks kiri pohon instansi eselon1→eselon2, boks kanan akun dari `/sdi/member`; satu akun hanya satu OPD. Penugasan ini yang menjadikan member Produsen Data OPD (sesi `opd_id/is_tagging_opd` diisi `autoFillTagging`). Semua cmd hanya menuntut login role member — `setTag/unSetTag` tidak memeriksa role target, instansi pemanggil, maupun pemilik baris.",
  "menu": "Sekretariat > OPD (menu_all.xml, menu_karo.xml — entri /sdi/opdmember; entri 'OPD' kedua adalah master /sdi/opd)",
  "cmd": {
    "setTag": {
      "method": "POST",
      "uri": "/sdi/opdmember",
      "body": {
        "cmd": "setTag",
        "source_id": 0,
        "target_id": 0
      },
      "wajib": [
        "source_id",
        "target_id"
      ],
      "ringkas": "tugaskan akun (target_id = member.id) ke instansi eselon2 (source_id = kementerian.id); ditolak bila akun sudah punya OPD mana pun; tanpa cek role/instansi pemanggil",
      "balasan": "class is-primary + id / 422 is-danger 'Member <nama> sudah ada ditugaskan di OPD <opd>' / 422 is-warning 'Pasangan ID tidak lengkap'"
    },
    "unSetTag": {
      "method": "POST",
      "uri": "/sdi/opdmember",
      "body": {
        "cmd": "unSetTag",
        "id": 0
      },
      "wajib": [
        "id"
      ],
      "ringkas": "lepas penugasan (id = id baris tagging_opdmember dari getTags) — destruktif, tanpa cek role/pemilik selain login member",
      "balasan": "class is-primary / 422 {id:'No ID number'}",
      "konfirmasi": "getTags"
    },
    "getTags": {
      "method": "GET",
      "uri": "/sdi/opdmember/getTags/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "penugasan untuk instansi ANAK dari induk id (WHERE opd_parent=id, mis. id eselon1) — cocokkan source_id per baris; efek samping menulis sesi opd_id=id (konteks instansi)",
      "balasan": "array {id, opd_id, opd_nama, opd_portal, member_id, member_fullname, account_id, source_id, target_id, target_fullname} / {data:'empty'}",
      "peran": "konfirmasi"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/opdmember/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "boks kiri: id 0 = instansi eselon1, id eselon1 = eselon2 anaknya (dibatasi instansi konteks bila pemanggil ber-tagging/ganti portal dan bukan webmaster)",
      "balasan": "array baris kementerian / {data:'empty', level:'1'}"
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
<!-- manifest:mvc:opdmember end -->
