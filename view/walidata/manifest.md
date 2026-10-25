# Manifest API — sdi/walidata v1.1.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "walidata",
  "judul": "Wali Data",
  "versi": "1.1.0",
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

Konteks: Meja telaah sektoral berjenjang: daftar data non-Spasial instansi konteks per wilayah (kabupaten/kecamatan/kelurahan) dan tahun aktif; Walidata Pendukung lalu Walidata Daerah memberi approved/rejected. Sejak #11193 satu keputusan = satu baris di tabel telaah di level tempat diputuskan; wilayah di bawahnya mewarisi saat dibaca (desa ← kecamatan ← kabupaten); status gabungan dihitung (approved bila ≥2 dari Pendukung/Daerah approved, rejected bila ada rejected). Agen: cmd approval* memeriksa hak di server dan memakai penelaah sesi — item cukup {id, nama, wilayah_id}. (narasi: `…/walidata/artefak`). Pola P5 + M1 + M2 + M3 + M4; tabel `daftar_data`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/walidata/count/{id} | wajib: id | {totalRecord} | jumlah daftar data non-Spasial instansi konteks (id diabaikan; tidak menyaring wilayah) |
| table | GET | /sdi/walidata/table/{scroll}/{id} | wajib: scroll, id | array baris {id, opd_id, nama, satuan, opd, portal, status, nilai, wilayah_id, wilayah_parent_id, wilayah_level, wilayah_nama, penelaah_id, penelaah, penelaah_nama, detail_telaah[]} / {data:'empty'} | satu halaman daftar data non-Spasial instansi konteks pada wilayah {id} dan tahun aktif + nilai, status, penelaah sesi, detail_telaah; id = wilayah_id (diingat di sesi); UI memakai alias instance_walidata_kab / kec / kel |
| detail | GET | /sdi/walidata/detail/{id} | wajib: id | objek detail | kartu detail satu daftar data (id = daftar_data.id): kode indikator, jadwal rilis, periode, type/formula, urusan, satuan rekap, sifat, pembuat, definisi standar, referensi |
| history | GET | /sdi/walidata/history/{id} | wajib: id | {fields:[timestamp,penelaah,jenjang,tingkat,member,review,note], data:[…]} | riwayat keputusan telaah (telaah_log) yang berlaku di wilayah terakhir yang dibuka (keputusan di wilayah itu dan di induknya), tahun aktif, terbaru dulu; kolom jenjang = Walidata Pendukung/Daerah/Pembina, tingkat = level tempat keputusan dibuat, review 'dicabut (…)' bila ditimpa keputusan di atasnya |
| approvalKabupaten | POST | `{cmd:'approvalKabupaten', data}` → /sdi/walidata | wajib: data | {class:'success', callback:'infoSnackbar', notification:'<nama> berhasil di (<review>)'} | simpan SATU keputusan telaah (#11193, lib/TelaahTrait::simpanTelaah): penelaah & jenjang dari sesi (bukan dari item), level dari wilayah item.wilayah_id di server; hak dicek di server (getPermissionCrud approval, instansi pemilik data / kecamatan sesi); review rejected wajib notes. Kabupaten mencabut override jenjang yang sama di kecamatan & desa; kecamatan mencabut override desanya; promosi otomatis ke induk bila semua anak sudah diputus jenjang yang sama. Satu transaksi InnoDB, satu baris telaah + baris telaah_log. approvalKabupaten/Kecamatan/Kelurahan = handler sama (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel) |
| approvalKecamatan | POST | `{cmd:'approvalKecamatan', data}` → /sdi/walidata | wajib: data | {class:'success', callback:'infoSnackbar', notification} | simpan SATU keputusan telaah (#11193, lib/TelaahTrait::simpanTelaah): penelaah & jenjang dari sesi (bukan dari item), level dari wilayah item.wilayah_id di server; hak dicek di server (getPermissionCrud approval, instansi pemilik data / kecamatan sesi); review rejected wajib notes. Kabupaten mencabut override jenjang yang sama di kecamatan & desa; kecamatan mencabut override desanya; promosi otomatis ke induk bila semua anak sudah diputus jenjang yang sama. Satu transaksi InnoDB, satu baris telaah + baris telaah_log. approvalKabupaten/Kecamatan/Kelurahan = handler sama (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel) |
| approvalKelurahan | POST | `{cmd:'approvalKelurahan', data}` → /sdi/walidata | wajib: data | {class:'success' / 'danger', callback:'infoSnackbar', notification} | simpan SATU keputusan telaah (#11193, lib/TelaahTrait::simpanTelaah): penelaah & jenjang dari sesi (bukan dari item), level dari wilayah item.wilayah_id di server; hak dicek di server (getPermissionCrud approval, instansi pemilik data / kecamatan sesi); review rejected wajib notes. Kabupaten mencabut override jenjang yang sama di kecamatan & desa; kecamatan mencabut override desanya; promosi otomatis ke induk bila semua anak sudah diputus jenjang yang sama. Satu transaksi InnoDB, satu baris telaah + baris telaah_log. approvalKabupaten/Kecamatan/Kelurahan = handler sama (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel) |
| getApproval | POST | `{cmd:'getApproval', data}` → /sdi/walidata | wajib: data | {id, nama, approval: review / null, pendukung: 'Walidata Pendukung' / null, penelaah} | isi modal Approval: review jenjang sesi yang BERLAKU di wilayah item (termasuk warisan dari kecamatan/kabupaten), apakah Walidata Pendukung sudah menelaah, dan label penelaah sesi (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama) |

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
  "konteks": "Meja telaah sektoral berjenjang: daftar data non-Spasial instansi konteks per wilayah (kabupaten/kecamatan/kelurahan) dan tahun aktif; Walidata Pendukung lalu Walidata Daerah memberi approved/rejected. Sejak #11193 satu keputusan = satu baris di tabel telaah di level tempat diputuskan; wilayah di bawahnya mewarisi saat dibaca (desa ← kecamatan ← kabupaten); status gabungan dihitung (approved bila ≥2 dari Pendukung/Daerah approved, rejected bila ada rejected). Agen: cmd approval* memeriksa hak di server dan memakai penelaah sesi — item cukup {id, nama, wilayah_id}.",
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
      "ringkas": "riwayat keputusan telaah (telaah_log) yang berlaku di wilayah terakhir yang dibuka (keputusan di wilayah itu dan di induknya), tahun aktif, terbaru dulu; kolom jenjang = Walidata Pendukung/Daerah/Pembina, tingkat = level tempat keputusan dibuat, review 'dicabut (…)' bila ditimpa keputusan di atasnya",
      "balasan": "{fields:[timestamp,penelaah,jenjang,tingkat,member,review,note], data:[…]}"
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
      "ringkas": "simpan SATU keputusan telaah (#11193, lib/TelaahTrait::simpanTelaah): penelaah & jenjang dari sesi (bukan dari item), level dari wilayah item.wilayah_id di server; hak dicek di server (getPermissionCrud approval, instansi pemilik data / kecamatan sesi); review rejected wajib notes. Kabupaten mencabut override jenjang yang sama di kecamatan & desa; kecamatan mencabut override desanya; promosi otomatis ke induk bila semua anak sudah diputus jenjang yang sama. Satu transaksi InnoDB, satu baris telaah + baris telaah_log. approvalKabupaten/Kecamatan/Kelurahan = handler sama (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel)",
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
      "ringkas": "simpan SATU keputusan telaah (#11193, lib/TelaahTrait::simpanTelaah): penelaah & jenjang dari sesi (bukan dari item), level dari wilayah item.wilayah_id di server; hak dicek di server (getPermissionCrud approval, instansi pemilik data / kecamatan sesi); review rejected wajib notes. Kabupaten mencabut override jenjang yang sama di kecamatan & desa; kecamatan mencabut override desanya; promosi otomatis ke induk bila semua anak sudah diputus jenjang yang sama. Satu transaksi InnoDB, satu baris telaah + baris telaah_log. approvalKabupaten/Kecamatan/Kelurahan = handler sama (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel)",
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
      "ringkas": "simpan SATU keputusan telaah (#11193, lib/TelaahTrait::simpanTelaah): penelaah & jenjang dari sesi (bukan dari item), level dari wilayah item.wilayah_id di server; hak dicek di server (getPermissionCrud approval, instansi pemilik data / kecamatan sesi); review rejected wajib notes. Kabupaten mencabut override jenjang yang sama di kecamatan & desa; kecamatan mencabut override desanya; promosi otomatis ke induk bila semua anak sudah diputus jenjang yang sama. Satu transaksi InnoDB, satu baris telaah + baris telaah_log. approvalKabupaten/Kecamatan/Kelurahan = handler sama (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel)",
      "balasan": "{class:'success' / 'danger', callback:'infoSnackbar', notification}"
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
      "ringkas": "isi modal Approval: review jenjang sesi yang BERLAKU di wilayah item (termasuk warisan dari kecamatan/kabupaten), apakah Walidata Pendukung sudah menelaah, dan label penelaah sesi (UI mengirim ke alias /sdi/instance_walidata_kab / kec / kel — handler sama)",
      "balasan": "{id, nama, approval: review / null, pendukung: 'Walidata Pendukung' / null, penelaah}"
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
