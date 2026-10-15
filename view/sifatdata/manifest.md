# Manifest API — sdi/sifatdata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "sifatdata",
  "judul": "Sifat Data",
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

Dokumen MVC ini: `/sdi/sifatdata/artefak` (konteks) · `/sdi/sifatdata/artefak/manifes` (kontrak API) · `/sdi/sifatdata/artefak/rilis` (riwayat) · `/sdi/sifatdata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:sifatdata start -->
### sifatdata — Sifat Data

Konteks: Master sifat data (Terbuka/Terbatas/Tertutup) + matriks hak akses per jabatan (kode v, A–E). Dipilih di field Sifat Data metadata; nama sifat menentukan halaman penyebarluasan (Terbuka → terbuka & DCAT publik) — jangan mengganti nilai sifat. Semua cmd terkunci admin di konstruktor. (narasi: `…/sifatdata/artefak`). Pola P1 + M4; tabel `sifat_data`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/sifatdata/fields | — | array field | definisi field form (json/sifatdata.json); field pertama cmd |
| edit | GET | /sdi/sifatdata/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| count | GET | /sdi/sifatdata/count/{id} | wajib: id | {totalRecord} | jumlah seluruh baris; kirim id=0 (tabel datar) |
| table | GET | /sdi/sifatdata/table/{scroll}/{id} | wajib: scroll, id | array baris {id, sifat, pengertian, hak_akses, kepala … penegak_hukum (kode v/A–E)} / {data:'empty'} | satu halaman (100 baris per scroll); dipakai juga field-sifat-data.vue (GET /sdi/sifatdata/table) sebagai opsi Sifat Data di form metadata |
| add | POST | `{cmd:'add', sifat, pengertian, hak_akses, kepala, deputi, direktur, kasubdit, kabag, pegawai, pengawas_internal, auditor_eksternal, penegak_hukum}` → /sdi/sifatdata | wajib: sifat, pengertian, hak_akses, kepala, deputi, direktur, kasubdit, kabag, pegawai, pengawas_internal, auditor_eksternal, penegak_hukum | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah baris |
| update | POST | `{cmd:'update', id, sifat, pengertian, hak_akses, kepala, deputi, direktur, kasubdit, kabag, pegawai, pengawas_internal, auditor_eksternal, penegak_hukum}` → /sdi/sifatdata | wajib: id, sifat, pengertian, hak_akses, kepala, deputi, direktur, kasubdit, kabag, pegawai, pengawas_internal, auditor_eksternal, penegak_hukum | class is-info | ubah baris (panggil edit/{id} dulu) |
| del | POST | `{cmd:'del', id}` → /sdi/sifatdata | wajib: id | class is-primary (confirmClose) / is-danger | hapus permanen sifat data — destruktif: metadata yang merujuk kehilangan sifat dan keluar dari halaman penyebarluasan; edit/{id} dulu, minta konfirmasi; panggil `edit` dulu, minta konfirmasi pengguna |
| detail | GET | /sdi/sifatdata/detail/{id} | wajib: id | objek baris dengan kepala…penegak_hukum berisi label '(A) Dengan Izin …' | kartu detail baris: kode hak akses tiap jabatan diterjemahkan ke label panjang (id tak ada → galat PHP, tanpa guard) |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **rincian** table → detail.

Field form (* = wajib): sifat* select (Tertutup, Terbatas, Terbuka) · pengertian* textarea · hak_akses* textarea · kepala* select (v, A, B, C, D, E) · deputi* select (v, A, B, C, D, E) · direktur* select (v, A, B, C, D, E) · kasubdit* select (v, A, B, C, D, E) · kabag* select (v, A, B, C, D, E) · pegawai* select (v, A, B, C, D, E) · pengawas_internal* select (v, A, B, C, D, E) · auditor_eksternal* select (v, A, B, C, D, E) · penegak_hukum* select (v, A, B, C, D, E)

```json manifest
{
  "mvc": "sifatdata",
  "judul": "Sifat Data",
  "pola": [
    "P1",
    "M4"
  ],
  "tabel": "sifat_data",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Master sifat data (Terbuka/Terbatas/Tertutup) + matriks hak akses per jabatan (kode v, A–E). Dipilih di field Sifat Data metadata; nama sifat menentukan halaman penyebarluasan (Terbuka → terbuka & DCAT publik) — jangan mengganti nilai sifat. Semua cmd terkunci admin di konstruktor.",
  "menu": "Perencanaan > Data Dasar > Sifatdata (menu_all.xml, menu_karo.xml)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/sifatdata/fields",
      "ringkas": "definisi field form (json/sifatdata.json); field pertama cmd",
      "balasan": "array field"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/sifatdata/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/sifatdata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh baris; kirim id=0 (tabel datar)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/sifatdata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman (100 baris per scroll); dipakai juga field-sifat-data.vue (GET /sdi/sifatdata/table) sebagai opsi Sifat Data di form metadata",
      "balasan": "array baris {id, sifat, pengertian, hak_akses, kepala … penegak_hukum (kode v/A–E)} / {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/sifatdata",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "sifat",
        "pengertian",
        "hak_akses",
        "kepala",
        "deputi",
        "direktur",
        "kasubdit",
        "kabag",
        "pegawai",
        "pengawas_internal",
        "auditor_eksternal",
        "penegak_hukum"
      ],
      "opsional": [],
      "ringkas": "tambah baris",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/sifatdata",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "sifat",
        "pengertian",
        "hak_akses",
        "kepala",
        "deputi",
        "direktur",
        "kasubdit",
        "kabag",
        "pegawai",
        "pengawas_internal",
        "auditor_eksternal",
        "penegak_hukum"
      ],
      "opsional": [],
      "ringkas": "ubah baris (panggil edit/{id} dulu)",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/sifatdata",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus permanen sifat data — destruktif: metadata yang merujuk kehilangan sifat dan keluar dari halaman penyebarluasan; edit/{id} dulu, minta konfirmasi",
      "balasan": "class is-primary (confirmClose) / is-danger",
      "konfirmasi": "edit"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/sifatdata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu detail baris: kode hak akses tiap jabatan diterjemahkan ke label panjang (id tak ada → galat PHP, tanpa guard)",
      "balasan": "objek baris dengan kepala…penegak_hukum berisi label '(A) Dengan Izin …'"
    }
  },
  "field": [
    {
      "name": "sifat",
      "type": "select",
      "label": "Klasifikasi",
      "required": true,
      "options": {
        "Tertutup": "Tertutup",
        "Terbatas": "Terbatas",
        "Terbuka": "Terbuka"
      }
    },
    {
      "name": "pengertian",
      "type": "textarea",
      "label": "Pengertian",
      "required": true
    },
    {
      "name": "hak_akses",
      "type": "textarea",
      "label": "Hak Akses",
      "required": true
    },
    {
      "name": "kepala",
      "type": "select",
      "label": "Kepala",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "deputi",
      "type": "select",
      "label": "Deputi",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "direktur",
      "type": "select",
      "label": "Direktur",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "kasubdit",
      "type": "select",
      "label": "Kasubdit",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "kabag",
      "type": "select",
      "label": "Kabag",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "pegawai",
      "type": "select",
      "label": "Pegawai",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "pengawas_internal",
      "type": "select",
      "label": "Pengawas Internal",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "auditor_eksternal",
      "type": "select",
      "label": "Auditor Eksternal",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    },
    {
      "name": "penegak_hukum",
      "type": "select",
      "label": "Penegak Hukum",
      "required": true,
      "options": {
        "v": "(v) Memiliki Hak Akses",
        "A": "(A) Dengan Izin dan, jika diperlukan, dengan batasan waktu",
        "B": "(B) Dengan Izin dan dengan batasan waktu",
        "C": "(C) Dengan Izin berdasarkan surat permintaan resmi",
        "D": "(D) Dengan Izin dan sesuai kewenangan",
        "E": "(E) Dengan Izin"
      }
    }
  ],
  "alur": {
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
    ],
    "rincian": [
      "table",
      "detail"
    ]
  }
}
```
<!-- manifest:mvc:sifatdata end -->
