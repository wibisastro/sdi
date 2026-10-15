# Manifest API — sdi/walidata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "walidata",
  "judul": "Wali Data",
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

Dokumen MVC ini: `/sdi/walidata/artefak` (konteks) · `/sdi/walidata/artefak/manifes` (kontrak API) · `/sdi/walidata/artefak/rilis` (riwayat) · `/sdi/walidata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:walidata start -->
### walidata — Wali Data

Konteks: Meja telaah sektoral berjenjang: daftar data non-Spasial instansi konteks per wilayah (kabupaten/kecamatan/kelurahan) dan tahun aktif; Walidata Pendukung lalu Walidata Daerah memberi approved/rejected yang menentukan status_daftar_data. Agen: cmd approval* tidak memeriksa hak telaah di server — kirim sebagai `item` hanya baris persis dari `table` milik sesi admin penelaah yang sah. (narasi: `…/walidata/artefak`). Pola P5 + M1 + M2 + M3 + M4; tabel `daftar_data`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/walidata/count/{id} | wajib: id | {totalRecord} | jumlah daftar data non-Spasial instansi konteks (id diabaikan; tidak menyaring wilayah) |
| table | GET | /sdi/walidata/table/{scroll}/{id} | wajib: scroll, id | array baris {id, opd_id, nama, satuan, opd, portal, status, nilai, wilayah_id, wilayah_parent_id, wilayah_level, wilayah_nama, penelaah_id, penelaah, penelaah_nama, detail_telaah[]} / {data:'empty'} | satu halaman daftar data non-Spasial instansi konteks pada wilayah {id} dan tahun aktif + nilai, status, penelaah sesi, detail_telaah; id = wilayah_id (diingat di sesi); UI memakai alias instance_walidata_kab / kec / kel |
| detail | GET | /sdi/walidata/detail/{id} | wajib: id | objek detail | kartu detail satu daftar data (id = daftar_data.id): kode indikator, jadwal rilis, periode, type/formula, urusan, satuan rekap, sifat, pembuat, definisi standar, referensi |
| history | GET | /sdi/walidata/history/{id} | wajib: id | {fields:[timestamp,penelaah,member,review,note], data:[…]} | riwayat telaah (aktif + terarsip) satu daftar data (id = daftar_data.id) pada wilayah terakhir yang dibuka di tabel (dari sesi) dan tahun aktif |
| approvalKabupaten | POST | `{cmd:'approvalKabupaten', data}` → /sdi/walidata | wajib: data | {class:'success', callback:'infoSnackbar', notification:'<nama> berhasil di (<review>)'} | simpan telaah level kabupaten: tulis baris telaah untuk SELURUH wilayah portal (kabupaten+kecamatan+kelurahan), arsipkan telaah lama penelaah itu, hitung ulang status; menulis ribuan baris; tanpa cek role di server (cukup login member) (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama) |
| approvalKecamatan | POST | `{cmd:'approvalKecamatan', data}` → /sdi/walidata | wajib: data | {class:'success', callback:'infoSnackbar', notification} | simpan telaah kecamatan item.wilayah_id + semua kelurahannya, hapus lalu tulis ulang status (klausa OR tanpa kurung ikut menghapus/mengarsipkan baris tahun/data lain di wilayah anak), lalu naik otomatis ke kabupaten bila semua kecamatan sudah ditelaah penelaah yang sama; tanpa cek role di server (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama) |
| approvalKelurahan | POST | `{cmd:'approvalKelurahan', data}` → /sdi/walidata | wajib: data | {class:'success' / 'danger', callback:'infoSnackbar', notification} | simpan telaah satu kelurahan (item.wilayah_id, butuh item.wilayah_parent_id & wilayah_level); bila semua kelurahan di kecamatan induk sudah ditelaah penelaah yang sama, telaah kecamatan induk ikut ditulis; tanpa cek role di server (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama) |
| saveApproval | GET | /sdi/walidata/saveApproval | — | galat 500 | helper internal (simpan satu telaah + arsip telaah lama + status), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500) |
| resaveStatus | GET | /sdi/walidata/resaveStatus | — | galat 500 | helper internal (hitung ulang & upsert status satu wilayah), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500) |
| getApproval | POST | `{cmd:'getApproval', data}` → /sdi/walidata | wajib: data | {id, nama, approval: review / null, pendukung: 'Walidata Pendukung' / null} | isi modal Approval: review aktif penelaah sesi pada wilayah+level item dan apakah Walidata Pendukung sudah menelaah (modal Walidata Daerah menahan form bila belum) (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama) |

Alur: **rincian** table → detail.

```json manifest
{
  "mvc": "walidata",
  "judul": "Wali Data",
  "pola": [
    "P5",
    "M1",
    "M2",
    "M3",
    "M4"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Meja telaah sektoral berjenjang: daftar data non-Spasial instansi konteks per wilayah (kabupaten/kecamatan/kelurahan) dan tahun aktif; Walidata Pendukung lalu Walidata Daerah memberi approved/rejected yang menentukan status_daftar_data. Agen: cmd approval* tidak memeriksa hak telaah di server — kirim sebagai `item` hanya baris persis dari `table` milik sesi admin penelaah yang sah.",
  "menu": "Pemeriksaan > Sektoral (menu_all.xml; menu_karo.xml: Sectoral); Kelembagaan SDI > Walidata (menu_admin, menu_admin_bps_bappeda, menu_member, menu_guest)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/walidata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data non-Spasial instansi konteks (id diabaikan; tidak menyaring wilayah)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/walidata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data non-Spasial instansi konteks pada wilayah {id} dan tahun aktif + nilai, status, penelaah sesi, detail_telaah; id = wilayah_id (diingat di sesi); UI memakai alias instance_walidata_kab / kec / kel",
      "balasan": "array baris {id, opd_id, nama, satuan, opd, portal, status, nilai, wilayah_id, wilayah_parent_id, wilayah_level, wilayah_nama, penelaah_id, penelaah, penelaah_nama, detail_telaah[]} / {data:'empty'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/walidata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu detail satu daftar data (id = daftar_data.id): kode indikator, jadwal rilis, periode, type/formula, urusan, satuan rekap, sifat, pembuat, definisi standar, referensi",
      "balasan": "objek detail"
    },
    "history": {
      "method": "GET",
      "uri": "/sdi/walidata/history/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "riwayat telaah (aktif + terarsip) satu daftar data (id = daftar_data.id) pada wilayah terakhir yang dibuka di tabel (dari sesi) dan tahun aktif",
      "balasan": "{fields:[timestamp,penelaah,member,review,note], data:[…]}"
    },
    "approvalKabupaten": {
      "method": "POST",
      "uri": "/sdi/walidata",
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
      "ringkas": "simpan telaah level kabupaten: tulis baris telaah untuk SELURUH wilayah portal (kabupaten+kecamatan+kelurahan), arsipkan telaah lama penelaah itu, hitung ulang status; menulis ribuan baris; tanpa cek role di server (cukup login member) (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama)",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'<nama> berhasil di (<review>)'}"
    },
    "approvalKecamatan": {
      "method": "POST",
      "uri": "/sdi/walidata",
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
      "ringkas": "simpan telaah kecamatan item.wilayah_id + semua kelurahannya, hapus lalu tulis ulang status (klausa OR tanpa kurung ikut menghapus/mengarsipkan baris tahun/data lain di wilayah anak), lalu naik otomatis ke kabupaten bila semua kecamatan sudah ditelaah penelaah yang sama; tanpa cek role di server (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama)",
      "balasan": "{class:'success', callback:'infoSnackbar', notification}"
    },
    "approvalKelurahan": {
      "method": "POST",
      "uri": "/sdi/walidata",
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
      "ringkas": "simpan telaah satu kelurahan (item.wilayah_id, butuh item.wilayah_parent_id & wilayah_level); bila semua kelurahan di kecamatan induk sudah ditelaah penelaah yang sama, telaah kecamatan induk ikut ditulis; tanpa cek role di server (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama)",
      "balasan": "{class:'success' / 'danger', callback:'infoSnackbar', notification}"
    },
    "saveApproval": {
      "method": "GET",
      "uri": "/sdi/walidata/saveApproval",
      "wajib": [],
      "ringkas": "helper internal (simpan satu telaah + arsip telaah lama + status), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500)",
      "balasan": "galat 500"
    },
    "resaveStatus": {
      "method": "GET",
      "uri": "/sdi/walidata/resaveStatus",
      "wajib": [],
      "ringkas": "helper internal (hitung ulang & upsert status satu wilayah), bukan cmd: dipanggil lewat HTTP gagal ArgumentCountError (HTTP 500)",
      "balasan": "galat 500"
    },
    "getApproval": {
      "method": "POST",
      "uri": "/sdi/walidata",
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
      "ringkas": "isi modal Approval: review aktif penelaah sesi pada wilayah+level item dan apakah Walidata Pendukung sudah menelaah (modal Walidata Daerah menahan form bila belum) (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama)",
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
<!-- manifest:mvc:walidata end -->
