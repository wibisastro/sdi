# Manifest API — sdi/ewalidata_ref_dssd v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "ewalidata_ref_dssd",
  "judul": "E-Wali Data Reference",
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

Dokumen MVC ini: `/sdi/ewalidata_ref_dssd/artefak` (konteks) · `/sdi/ewalidata_ref_dssd/artefak/manifes` (kontrak API) · `/sdi/ewalidata_ref_dssd/artefak/rilis` (riwayat) · `/sdi/ewalidata_ref_dssd/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:ewalidata_ref_dssd start -->
### ewalidata_ref_dssd — E-Wali Data Reference

Konteks: Cache lokal referensi indikator DSSD e-Walidata SIPD (tabel dssd_ref): Sync Now menarik seluruh referensi dari sipd.go.id, Copy to Local menyalin potongan dssd_ref menjadi daftar_data + standar_data beserta ref_satuan/ref_urusan. Agen: kedua aksi menulis data dan hanya dijaga login member (tidak memeriksa role); kode pemda yang terpasang bukan Sumenep — jangan dijalankan tanpa persetujuan pemilik. (narasi: `…/ewalidata_ref_dssd/artefak`). Pola P10 + M4; tabel `dssd_ref`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| table | GET | /sdi/ewalidata_ref_dssd/table/{scroll}/{id} | wajib: scroll, id | array baris dssd_ref {kodeindikator, uraian_indikator, satuan, tag, bidangurusan, status, lastupdate, last_sync, …} / {data:'empty'} | satu halaman dssd_ref urut kodeindikator menurun; menyimpan scroll/total ke sesi dan mengirim header X-Row-Total; id diabaikan |
| count | GET | /sdi/ewalidata_ref_dssd/count/{id} | wajib: id | {totalRecord} | jumlah baris dssd_ref; panggil /count/0 — tanpa id (seperti dipanggil tombol Copy to Local) penghitung menerima null dan galat |
| detail | GET | /sdi/ewalidata_ref_dssd/detail/{id} | wajib: id | objek baris dssd_ref | satu baris dssd_ref lengkap (id = dssd_ref.id) |
| sync | GET | /sdi/ewalidata_ref_dssd/sync | — | string JSON {status:200, message:'Sync success in …', data:{new, updated, skipped, total}} / {status, message} | MENULIS: tarik seluruh referensi DSSD dari SIPD per halaman 10.000 baris, sisipkan/perbarui dssd_ref berdasarkan kodeindikator & lastupdate lalu set last_sync semua baris, dalam satu transaksi; hanya cek login member |
| copy | POST | `{cmd:'copy', data}` → /sdi/ewalidata_ref_dssd | wajib: data | {class:'success' / 'danger', callback:'infoSnackbar', notification:'Copy Data Selesai !' / pesan galat} | MENULIS DATA INDUK: salin baris dssd_ref [start, end) menjadi daftar_data (jenis Statistik, type angka, tanpa instansi) + standar_data (kode, definisi), dan upsert ref_satuan (rekap dipaksa akumulasi) serta ref_urusan (kategori, kode dipaksa 1) yang sudah ada; hanya cek login member |

Alur: **rincian** table → detail.

```json manifest
{
  "mvc": "ewalidata_ref_dssd",
  "judul": "E-Wali Data Reference",
  "pola": [
    "P10",
    "M4"
  ],
  "tabel": "dssd_ref",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Cache lokal referensi indikator DSSD e-Walidata SIPD (tabel dssd_ref): Sync Now menarik seluruh referensi dari sipd.go.id, Copy to Local menyalin potongan dssd_ref menjadi daftar_data + standar_data beserta ref_satuan/ref_urusan. Agen: kedua aksi menulis data dan hanya dijaga login member (tidak memeriksa role); kode pemda yang terpasang bukan Sumenep — jangan dijalankan tanpa persetujuan pemilik.",
  "menu": "",
  "cmd": {
    "table": {
      "method": "GET",
      "uri": "/sdi/ewalidata_ref_dssd/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman dssd_ref urut kodeindikator menurun; menyimpan scroll/total ke sesi dan mengirim header X-Row-Total; id diabaikan",
      "balasan": "array baris dssd_ref {kodeindikator, uraian_indikator, satuan, tag, bidangurusan, status, lastupdate, last_sync, …} / {data:'empty'}"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/ewalidata_ref_dssd/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah baris dssd_ref; panggil /count/0 — tanpa id (seperti dipanggil tombol Copy to Local) penghitung menerima null dan galat",
      "balasan": "{totalRecord}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/ewalidata_ref_dssd/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris dssd_ref lengkap (id = dssd_ref.id)",
      "balasan": "objek baris dssd_ref"
    },
    "sync": {
      "method": "GET",
      "uri": "/sdi/ewalidata_ref_dssd/sync",
      "wajib": [],
      "ringkas": "MENULIS: tarik seluruh referensi DSSD dari SIPD per halaman 10.000 baris, sisipkan/perbarui dssd_ref berdasarkan kodeindikator & lastupdate lalu set last_sync semua baris, dalam satu transaksi; hanya cek login member",
      "balasan": "string JSON {status:200, message:'Sync success in …', data:{new, updated, skipped, total}} / {status, message}"
    },
    "copy": {
      "method": "POST",
      "uri": "/sdi/ewalidata_ref_dssd",
      "body": {
        "cmd": "copy",
        "data": {
          "start": "offset (0, 500, …)",
          "end": "offset akhir"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "MENULIS DATA INDUK: salin baris dssd_ref [start, end) menjadi daftar_data (jenis Statistik, type angka, tanpa instansi) + standar_data (kode, definisi), dan upsert ref_satuan (rekap dipaksa akumulasi) serta ref_urusan (kategori, kode dipaksa 1) yang sudah ada; hanya cek login member",
      "balasan": "{class:'success' / 'danger', callback:'infoSnackbar', notification:'Copy Data Selesai !' / pesan galat}"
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
<!-- manifest:mvc:ewalidata_ref_dssd end -->
