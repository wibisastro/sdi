# Manifest API — sdi/ref_urusan v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "ref_urusan",
  "judul": "Referensi Urusan",
  "versi": "1.0.0",
  "dibangkitkan": "2026-10-15T22:16:05+00:00",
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

Dokumen MVC ini: `/sdi/ref_urusan/artefak` (konteks) · `/sdi/ref_urusan/artefak/manifes` (kontrak API) · `/sdi/ref_urusan/artefak/rilis` (riwayat) · `/sdi/ref_urusan/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:ref_urusan start -->
### ref_urusan — Referensi Urusan

Konteks: Data dasar urusan pemerintahan dua tingkat (kategori → urusan, urusan punya instansi pengampu `opd_id`) yang dipilih di field Urusan metadata. Navigasi berbasis sesi: breadcrumb/{kategori_id} menyetel induk aktif yang dipakai table instance_urusan dan add; pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/ref_urusan/artefak`). Pola P2 + M3 + M7; tabel `ref_urusan`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| breadcrumb | GET | /sdi/ref_urusan/breadcrumb/{id} | opsional: id | [{caption:'Utama', id:0, level:0}, {caption: nama kategori, id, level:1, level_label:'Kategori'}] | jejak Utama → kategori; id = id kategori (0 = akar) dan SEKALIGUS menyimpan kategori aktif di sesi (ref_urusan_id) yang dipakai table instance_urusan & add |
| fields | GET | /sdi/ref_urusan/fields/{id} | opsional: id | array field | definisi form: id='urusan' → form urusan (dengan instansi opd_id), selain itu form kategori (kode, nama) |
| count | GET | /sdi/ref_urusan/count/{id} | wajib: id | {totalRecord} | jumlah SELURUH baris ref_urusan (kategori + urusan) — id dan instance diabaikan (bug: total paginasi kedua boks salah) |
| table | GET | /sdi/ref_urusan/table/{scroll}/{id} | wajib: scroll, id | array baris {id, parent_id, level, level_label, kode, nama, opd_id[, opd]} | {data:'empty'} | satu halaman: lewat /sdi/instance_kategori/table/{scroll}/0 (atau /sdi/ref_urusan/table) = kategori level 1; lewat /sdi/instance_urusan/table/{scroll}/0 = urusan di bawah kategori aktif sesi + nama instansi (`opd`); id di URL diabaikan — tanpa cek login |
| add | POST | `{cmd:'add', kode, nama, opd_id}` → /sdi/ref_urusan | wajib: kode, nama; opsional: opd_id | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah: tanpa kategori aktif di sesi → kategori level 1; dengan kategori aktif (breadcrumb/{id} dulu) → urusan level 2 + opd_id — TIDAK memeriksa login/role |
| edit | GET | /sdi/ref_urusan/edit/{id} | wajib: id | objek baris {id, parent_id, level, level_label, kode, nama, opd_id, …} | satu baris (kategori/urusan) — tampilkan ke pengguna sebelum update/del; parent_id & level dari sini wajib dikirim balik saat update; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, parent_id, level, kode, nama, opd_id}` → /sdi/ref_urusan | wajib: id, parent_id, level, kode, nama; opsional: opd_id | class is-info | ubah baris; level=2 → urusan (menulis opd_id), selain itu dianggap kategori level 1; parent_id ditulis apa adanya dari body (kosong ⇒ hierarki rusak) — TIDAK memeriksa login/role |
| del | POST | `{cmd:'del', id}` → /sdi/ref_urusan | wajib: id | class is-primary (confirmClose) | is-danger | hapus permanen satu baris — destruktif, TIDAK memeriksa login/role dan tidak mencegah menghapus kategori yang masih punya urusan di server; panggil `edit` dulu, minta konfirmasi pengguna |
| getUrusanAll | GET | /sdi/ref_urusan/getUrusanAll | — | array {id, kode, nama, opd (slug portal instansi pengampu)} | semua urusan level 2 tanpa paginasi untuk dropdown Urusan di form metadata (field-ref-urusan.vue) — tanpa cek login |

Alur: **telusuri** breadcrumb → table · **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del.

Field form (* = wajib): opd_id gov2component (sumber: vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · kode* text · nama* text · level hidden (1, 2)

```json manifest
{
  "mvc": "ref_urusan",
  "judul": "Referensi Urusan",
  "pola": [
    "P2",
    "M3",
    "M7"
  ],
  "tabel": "ref_urusan",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Data dasar urusan pemerintahan dua tingkat (kategori → urusan, urusan punya instansi pengampu `opd_id`) yang dipilih di field Urusan metadata. Navigasi berbasis sesi: breadcrumb/{kategori_id} menyetel induk aktif yang dipakai table instance_urusan dan add; pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "Perencanaan > Data Dasar > Urusan (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "breadcrumb": {
      "method": "GET",
      "uri": "/sdi/ref_urusan/breadcrumb/{id}",
      "opsional": [
        "id"
      ],
      "ringkas": "jejak Utama → kategori; id = id kategori (0 = akar) dan SEKALIGUS menyimpan kategori aktif di sesi (ref_urusan_id) yang dipakai table instance_urusan & add",
      "balasan": "[{caption:'Utama', id:0, level:0}, {caption: nama kategori, id, level:1, level_label:'Kategori'}]"
    },
    "fields": {
      "method": "GET",
      "uri": "/sdi/ref_urusan/fields/{id}",
      "ringkas": "definisi form: id='urusan' → form urusan (dengan instansi opd_id), selain itu form kategori (kode, nama)",
      "balasan": "array field",
      "opsional": [
        "id"
      ]
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/ref_urusan/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah SELURUH baris ref_urusan (kategori + urusan) — id dan instance diabaikan (bug: total paginasi kedua boks salah)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/ref_urusan/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman: lewat /sdi/instance_kategori/table/{scroll}/0 (atau /sdi/ref_urusan/table) = kategori level 1; lewat /sdi/instance_urusan/table/{scroll}/0 = urusan di bawah kategori aktif sesi + nama instansi (`opd`); id di URL diabaikan — tanpa cek login",
      "balasan": "array baris {id, parent_id, level, level_label, kode, nama, opd_id[, opd]} | {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/ref_urusan",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "kode",
        "nama"
      ],
      "opsional": [
        "opd_id"
      ],
      "ringkas": "tambah: tanpa kategori aktif di sesi → kategori level 1; dengan kategori aktif (breadcrumb/{id} dulu) → urusan level 2 + opd_id — TIDAK memeriksa login/role",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/ref_urusan/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris (kategori/urusan) — tampilkan ke pengguna sebelum update/del; parent_id & level dari sini wajib dikirim balik saat update",
      "balasan": "objek baris {id, parent_id, level, level_label, kode, nama, opd_id, …}",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/ref_urusan",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "parent_id",
        "level",
        "kode",
        "nama"
      ],
      "opsional": [
        "opd_id"
      ],
      "ringkas": "ubah baris; level=2 → urusan (menulis opd_id), selain itu dianggap kategori level 1; parent_id ditulis apa adanya dari body (kosong ⇒ hierarki rusak) — TIDAK memeriksa login/role",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/ref_urusan",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen satu baris — destruktif, TIDAK memeriksa login/role dan tidak mencegah menghapus kategori yang masih punya urusan di server",
      "balasan": "class is-primary (confirmClose) | is-danger",
      "konfirmasi": "edit"
    },
    "getUrusanAll": {
      "method": "GET",
      "uri": "/sdi/ref_urusan/getUrusanAll",
      "wajib": [],
      "ringkas": "semua urusan level 2 tanpa paginasi untuk dropdown Urusan di form metadata (field-ref-urusan.vue) — tanpa cek login",
      "balasan": "array {id, kode, nama, opd (slug portal instansi pengampu)}"
    }
  },
  "field": [
    {
      "name": "opd_id",
      "type": "gov2component",
      "label": "Organisasi Perangkat Daerah",
      "required": false,
      "sumber": "vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "kode",
      "type": "text",
      "label": "Kode",
      "required": true
    },
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "level",
      "type": "hidden",
      "label": "Level",
      "required": false,
      "options": {
        "1": "kategori",
        "2": "urusan"
      }
    }
  ],
  "alur": {
    "telusuri": [
      "breadcrumb",
      "table"
    ],
    "tambah": [
      "fields",
      "add"
    ],
    "ubah": [
      "table",
      "edit",
      "update"
    ],
    "hapus": [
      "table",
      "edit",
      "del"
    ]
  }
}
```
<!-- manifest:mvc:ref_urusan end -->
