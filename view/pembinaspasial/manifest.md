# Manifest API — sdi/pembinaspasial v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "pembinaspasial",
  "judul": "Pembina Spasial",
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

Dokumen MVC ini: `/sdi/pembinaspasial/artefak` (konteks) · `/sdi/pembinaspasial/artefak/manifes` (kontrak API) · `/sdi/pembinaspasial/artefak/rilis` (riwayat) · `/sdi/pembinaspasial/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:pembinaspasial start -->
### pembinaspasial — Pembina Spasial

Konteks: Telaah berjenjang data jenis Spasial (berkas KML) per wilayah: Admin Pendukung = admin ber-instansi putr (penelaah 18) lalu Admin Global = admin ber-instansi diskominfo (14); memakai tabel telaah/status dan rumus status yang sama dengan Sektoral (walidata). Agen: payload approval sama dengan walidata (item dari table) dan juga tanpa cek hak telaah di server selain login admin. (narasi: `…/pembinaspasial/artefak`). Pola P5 + P7 + M1 + M2 + M3 + M4; tabel `daftar_data`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/pembinaspasial/count/{id} | wajib: id | {totalRecord} | jumlah daftar data jenis Spasial (instansi konteks bila bukan putr/diskominfo); id diabaikan, tidak menyaring wilayah |
| table | GET | /sdi/pembinaspasial/table/{scroll}/{id} | wajib: scroll, id | array baris {id, opd_id, nama, jenis, satuan, rekap, opd, status, wilayah_id, wilayah_parent_id, wilayah_level, wilayah_nama, penelaah_id, penelaah, penelaah_nama:null, detail_telaah[]} / {data:'empty'} | satu halaman daftar data Spasial pada wilayah {id} dan tahun aktif + status, penelaah sesi, detail_telaah; id = wilayah_id (diingat di sesi); UI memakai alias instance_pembinaspasial_kab / kec / kel; penelaah_nama selalu kosong (variabel tak pernah diisi) |
| detail | GET | /sdi/pembinaspasial/detail/{id} | wajib: id | objek detail | kartu detail satu daftar data (id = daftar_data.id): jadwal rilis, periode, type/formula, urusan, sifat, pembuat, referensi |
| history | GET | /sdi/pembinaspasial/history/{id} | wajib: id | {fields:[timestamp,penelaah,member,review,note], data:[…]} | riwayat telaah (aktif + terarsip) satu daftar data (id = daftar_data.id) pada wilayah terakhir yang dibuka di tabel (dari sesi) dan tahun aktif |
| approvalKabupaten | POST | `{cmd:'approvalKabupaten', data}` → /sdi/pembinaspasial | wajib: data | {class:'success', callback:'infoSnackbar', notification} | simpan telaah spasial level kabupaten ke SELURUH wilayah portal, arsipkan telaah lama penelaah itu, hitung ulang status; tanpa cek role di server selain login admin (approvalSpasial hanya menyembunyikan tombol) (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama) |
| approvalKecamatan | POST | `{cmd:'approvalKecamatan', data}` → /sdi/pembinaspasial | wajib: data | {class:'success', callback:'infoSnackbar', notification} | simpan telaah spasial kecamatan + semua kelurahannya, hapus/tulis ulang status (klausa OR tanpa kurung menyentuh baris lain), naik ke kabupaten bila semua kecamatan selesai; tanpa cek role di server selain admin (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama) |
| approvalKelurahan | POST | `{cmd:'approvalKelurahan', data}` → /sdi/pembinaspasial | wajib: data | {class:'success' / 'danger', callback:'infoSnackbar', notification} | simpan telaah spasial satu kelurahan; bila semua kelurahan di kecamatan induk sudah ditelaah penelaah yang sama, telaah kecamatan ikut ditulis; tanpa cek role di server selain admin (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama) |
| saveApproval | GET | /sdi/pembinaspasial/saveApproval | — | galat 500 | helper internal (simpan satu telaah + arsip + status), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500) |
| resaveStatus | GET | /sdi/pembinaspasial/resaveStatus | — | galat 500 | helper internal (hitung ulang & upsert status satu wilayah), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500) |
| getApproval | POST | `{cmd:'getApproval', data}` → /sdi/pembinaspasial | wajib: data | {id, nama, approval: review / null, pendukung: 'Walidata Pendukung' / null} | isi modal Approval: review aktif penelaah sesi (Walidata Pendukung bila instansi putr, selain itu Walidata Daerah, id = instansi sesi) dan apakah Walidata Pendukung sudah menelaah; tidak menyaring opd_id (klausa dikomentari) (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama) |

Alur: **rincian** table → detail.

```json manifest
{
  "mvc": "pembinaspasial",
  "judul": "Pembina Spasial",
  "pola": [
    "P5",
    "P7",
    "M1",
    "M2",
    "M3",
    "M4"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Telaah berjenjang data jenis Spasial (berkas KML) per wilayah: Admin Pendukung = admin ber-instansi putr (penelaah 18) lalu Admin Global = admin ber-instansi diskominfo (14); memakai tabel telaah/status dan rumus status yang sama dengan Sektoral (walidata). Agen: payload approval sama dengan walidata (item dari table) dan juga tanpa cek hak telaah di server selain login admin.",
  "menu": "Pemeriksaan > Spasial (menu_all.xml, menu_karo.xml); Kelembagaan SDI > Spasial (menu_admin.xml)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/pembinaspasial/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data jenis Spasial (instansi konteks bila bukan putr/diskominfo); id diabaikan, tidak menyaring wilayah",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/pembinaspasial/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data Spasial pada wilayah {id} dan tahun aktif + status, penelaah sesi, detail_telaah; id = wilayah_id (diingat di sesi); UI memakai alias instance_pembinaspasial_kab / kec / kel; penelaah_nama selalu kosong (variabel tak pernah diisi)",
      "balasan": "array baris {id, opd_id, nama, jenis, satuan, rekap, opd, status, wilayah_id, wilayah_parent_id, wilayah_level, wilayah_nama, penelaah_id, penelaah, penelaah_nama:null, detail_telaah[]} / {data:'empty'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/pembinaspasial/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu detail satu daftar data (id = daftar_data.id): jadwal rilis, periode, type/formula, urusan, sifat, pembuat, referensi",
      "balasan": "objek detail"
    },
    "history": {
      "method": "GET",
      "uri": "/sdi/pembinaspasial/history/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "riwayat telaah (aktif + terarsip) satu daftar data (id = daftar_data.id) pada wilayah terakhir yang dibuka di tabel (dari sesi) dan tahun aktif",
      "balasan": "{fields:[timestamp,penelaah,member,review,note], data:[…]}"
    },
    "approvalKabupaten": {
      "method": "POST",
      "uri": "/sdi/pembinaspasial",
      "body": {
        "cmd": "approvalKabupaten",
        "data": {
          "item": "baris utuh dari table",
          "review": "approved|rejected (Pembina: approved|advise)",
          "notes": "teks"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan telaah spasial level kabupaten ke SELURUH wilayah portal, arsipkan telaah lama penelaah itu, hitung ulang status; tanpa cek role di server selain login admin (approvalSpasial hanya menyembunyikan tombol) (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama)",
      "balasan": "{class:'success', callback:'infoSnackbar', notification}"
    },
    "approvalKecamatan": {
      "method": "POST",
      "uri": "/sdi/pembinaspasial",
      "body": {
        "cmd": "approvalKecamatan",
        "data": {
          "item": "baris utuh dari table",
          "review": "approved|rejected (Pembina: approved|advise)",
          "notes": "teks"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan telaah spasial kecamatan + semua kelurahannya, hapus/tulis ulang status (klausa OR tanpa kurung menyentuh baris lain), naik ke kabupaten bila semua kecamatan selesai; tanpa cek role di server selain admin (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama)",
      "balasan": "{class:'success', callback:'infoSnackbar', notification}"
    },
    "approvalKelurahan": {
      "method": "POST",
      "uri": "/sdi/pembinaspasial",
      "body": {
        "cmd": "approvalKelurahan",
        "data": {
          "item": "baris utuh dari table",
          "review": "approved|rejected (Pembina: approved|advise)",
          "notes": "teks"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan telaah spasial satu kelurahan; bila semua kelurahan di kecamatan induk sudah ditelaah penelaah yang sama, telaah kecamatan ikut ditulis; tanpa cek role di server selain admin (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama)",
      "balasan": "{class:'success' / 'danger', callback:'infoSnackbar', notification}"
    },
    "saveApproval": {
      "method": "GET",
      "uri": "/sdi/pembinaspasial/saveApproval",
      "wajib": [],
      "ringkas": "helper internal (simpan satu telaah + arsip + status), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500)",
      "balasan": "galat 500"
    },
    "resaveStatus": {
      "method": "GET",
      "uri": "/sdi/pembinaspasial/resaveStatus",
      "wajib": [],
      "ringkas": "helper internal (hitung ulang & upsert status satu wilayah), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500)",
      "balasan": "galat 500"
    },
    "getApproval": {
      "method": "POST",
      "uri": "/sdi/pembinaspasial",
      "body": {
        "cmd": "getApproval",
        "data": {
          "item": {
            "id": "daftar_data.id",
            "wilayah_id": "id",
            "wilayah_level": "kabupaten|kecamatan|kelurahan"
          }
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "isi modal Approval: review aktif penelaah sesi (Walidata Pendukung bila instansi putr, selain itu Walidata Daerah, id = instansi sesi) dan apakah Walidata Pendukung sudah menelaah; tidak menyaring opd_id (klausa dikomentari) (UI mengirim ke alias /sdi/instance_pembinaspasial_kab / kec / kel — handler sama)",
      "balasan": "{id, nama, approval: review / null, pendukung: 'Walidata Pendukung' / null}"
    }
  },
  "field": [],
  "alur": {
    "rincian": [
      "table",
      "detail"
    ]
  }
}
```
<!-- manifest:mvc:pembinaspasial end -->
