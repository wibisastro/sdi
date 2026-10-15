# Manifest API — sdi/datamember v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "datamember",
  "judul": "Penugasan Data",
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

Dokumen MVC ini: `/sdi/datamember/artefak` (konteks) · `/sdi/datamember/artefak/manifes` (kontrak API) · `/sdi/datamember/artefak/rilis` (riwayat) · `/sdi/datamember/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:datamember start -->
### datamember — Penugasan Data

Konteks: Penugasan akun ke daftar data tertentu (Produsen Data Tematik/UPTD): grid entri Produsen dibatasi ke daftar data itu; satu akun boleh banyak data. Semua cmd butuh admin ke atas (gerbang di konstruktor); daftar data dan daftar akun disaring instansi konteks bila admin ber-tagging OPD. `getTags` mengirim seluruh tabel tagging tanpa saring. (narasi: `…/datamember/artefak`). Pola P3 + M1 + M2; tabel `tagging_datamember`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/datamember/count/{id} | wajib: id | {totalRecord} | jumlah daftar data (disaring instansi konteks bila pemanggil ber-tagging/ganti portal); id diabaikan — kirim 0 |
| setTag | POST | `{cmd:'setTag', source_id, target_id}` → /sdi/datamember | wajib: source_id, target_id | class is-primary + id / 422 is-danger 'User <nama> sudah ada ditugaskan di <data>' / 422 is-warning 'Pasangan ID tidak lengkap' | tugaskan akun (target_id = member.id) ke daftar data (source_id = daftar_data.id); hanya pasangan yang sama yang ditolak |
| unSetTag | POST | `{cmd:'unSetTag', id}` → /sdi/datamember | wajib: id | class is-primary / 422 {id:'No ID number'} | lepas penugasan (id = id baris tagging_datamember dari getTags) — destruktif, tanpa cek instansi/pemilik selain role admin; panggil `getTags` dulu, minta konfirmasi pengguna |
| getTags | GET | /sdi/datamember/getTags/{id} | wajib: id | array {id, data_id, data_nama, member_id, member_fullname, account_id, source_id, target_id, target_fullname} / {data:'empty'} | SEMUA baris tagging_datamember tanpa filter (id diabaikan) — saring source_id = daftar_data.id di klien; **konfirmasi** sebelum ubah/hapus |
| table | GET | /sdi/datamember/table/{scroll}/{id} | wajib: scroll, id | array baris daftar_data + opd / {data:'empty', level:'1'} | boks kiri: daftar data (nama berformat '(id) nama' + kolom opd), disaring instansi konteks bila ada; id diabaikan |
| table2 | GET | /sdi/datamember/table2/{scroll}/{id} | wajib: scroll; opsional: id | array baris member / {data:'empty', level:'1'} | boks kanan/dropdown akun: admin ber-tagging OPD hanya akun role member yang ditugaskan di instansinya; selain itu SELURUH tabel member (SELECT *, termasuk email) tanpa LIMIT |

Alur: **tag** table → table2 → setTag · **lepas** getTags → unSetTag · **daftar_tag** getTags.

```json manifest
{
  "mvc": "datamember",
  "judul": "Penugasan Data",
  "pola": [
    "P3",
    "M1",
    "M2"
  ],
  "tabel": "tagging_datamember",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Penugasan akun ke daftar data tertentu (Produsen Data Tematik/UPTD): grid entri Produsen dibatasi ke daftar data itu; satu akun boleh banyak data. Semua cmd butuh admin ke atas (gerbang di konstruktor); daftar data dan daftar akun disaring instansi konteks bila admin ber-tagging OPD. `getTags` mengirim seluruh tabel tagging tanpa saring.",
  "menu": "Sekretariat > Data (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/datamember/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data (disaring instansi konteks bila pemanggil ber-tagging/ganti portal); id diabaikan — kirim 0",
      "balasan": "{totalRecord}"
    },
    "setTag": {
      "method": "POST",
      "uri": "/sdi/datamember",
      "body": {
        "cmd": "setTag",
        "source_id": 0,
        "target_id": 0
      },
      "wajib": [
        "source_id",
        "target_id"
      ],
      "ringkas": "tugaskan akun (target_id = member.id) ke daftar data (source_id = daftar_data.id); hanya pasangan yang sama yang ditolak",
      "balasan": "class is-primary + id / 422 is-danger 'User <nama> sudah ada ditugaskan di <data>' / 422 is-warning 'Pasangan ID tidak lengkap'"
    },
    "unSetTag": {
      "method": "POST",
      "uri": "/sdi/datamember",
      "body": {
        "cmd": "unSetTag",
        "id": 0
      },
      "wajib": [
        "id"
      ],
      "ringkas": "lepas penugasan (id = id baris tagging_datamember dari getTags) — destruktif, tanpa cek instansi/pemilik selain role admin",
      "balasan": "class is-primary / 422 {id:'No ID number'}",
      "konfirmasi": "getTags"
    },
    "getTags": {
      "method": "GET",
      "uri": "/sdi/datamember/getTags/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "SEMUA baris tagging_datamember tanpa filter (id diabaikan) — saring source_id = daftar_data.id di klien",
      "balasan": "array {id, data_id, data_nama, member_id, member_fullname, account_id, source_id, target_id, target_fullname} / {data:'empty'}",
      "peran": "konfirmasi"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/datamember/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "boks kiri: daftar data (nama berformat '(id) nama' + kolom opd), disaring instansi konteks bila ada; id diabaikan",
      "balasan": "array baris daftar_data + opd / {data:'empty', level:'1'}"
    },
    "table2": {
      "method": "GET",
      "uri": "/sdi/datamember/table2/{scroll}/{id}",
      "wajib": [
        "scroll"
      ],
      "opsional": [
        "id"
      ],
      "ringkas": "boks kanan/dropdown akun: admin ber-tagging OPD hanya akun role member yang ditugaskan di instansinya; selain itu SELURUH tabel member (SELECT *, termasuk email) tanpa LIMIT",
      "balasan": "array baris member / {data:'empty', level:'1'}"
    }
  },
  "field": [],
  "alur": {
    "tag": [
      "table",
      "table2",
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
<!-- manifest:mvc:datamember end -->
