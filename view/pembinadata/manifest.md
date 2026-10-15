# Manifest API — sdi/pembinadata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "pembinadata",
  "judul": "Pembina Data",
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

Dokumen MVC ini: `/sdi/pembinadata/artefak` (konteks) · `/sdi/pembinadata/artefak/manifes` (kontrak API) · `/sdi/pembinadata/artefak/rilis` (riwayat) · `/sdi/pembinadata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:pembinadata start -->
### pembinadata — Pembina Data

Konteks: Telaah metadata satu jenjang oleh Pembina Data — admin ber-instansi bps menelaah daftar data Statistik, bappeda menelaah Spasial — hanya atas daftar data yang sudah punya standar data; status per tahun di status_pembina_data, terpisah dari status sektoral. Agen: tombol Approval di UI rusak (memanggil getApproval/approvalKabupaten yang tidak ada); jalur yang berfungsi hanya POST cmd approval dengan data.type dan data.note. (narasi: `…/pembinadata/artefak`). Pola P5 + M1 + M4; tabel `?`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/pembinadata/count/{id} | wajib: id | {totalRecord} / galat SQL | jumlah daftar data Statistik (sesi bps) atau Spasial (lainnya); RUSAK: tabel utama model tidak pernah diisi sehingga SQL galat; id diabaikan |
| table | GET | /sdi/pembinadata/table/{scroll}/{id} | wajib: scroll, id | array baris {id, opd_id, nama, jenis, opd, satuan, status, approval, approval_note, pendukung:1} / {data:'empty'} | satu halaman daftar data yang sudah punya standar_data, jenis Statistik (sesi bps) atau Spasial (selain bps), dengan status & telaah aktif tahun aktif; id diabaikan |
| detail | GET | /sdi/pembinadata/detail/{id} | wajib: id | objek detail | kartu detail satu daftar data (id = daftar_data.id): jadwal rilis, periode, type/formula, cara hitung, jenis, urusan (kolom teks), sifat, pembuat, referensi |
| history | GET | /sdi/pembinadata/history/{id} | wajib: id | {fields:[timestamp,penelaah,member,review,note], data:[…]} | riwayat telaah pembina (aktif + terarsip, semua penelaah) satu daftar data (id = daftar_data.id) pada tahun aktif |
| approval | POST | `{cmd:'approval', data}` → /sdi/pembinadata | wajib: data | {class:'success' / 'warning' / 'danger', callback:'infoSnackbar', notification} | simpan telaah metadata: penelaah = instansi sesi, opd_id & nama dari payload; catatan wajib untuk semua review; arsipkan telaah lama penelaah itu dan upsert status_pembina_data = review; gerbang bps/bappeda hanya di halaman — cmd ini terbuka untuk admin mana pun; tidak dipanggil UI |
| getColumnTelaah | POST | `{cmd:'getColumnTelaah', data}` → /sdi/pembinadata | wajib: data | {'i<id>': [{opd, walidata, review}]} | badge telaah aktif tahun aktif untuk daftar {id, opd_id}; tidak dipanggil UI (pemanggilnya di komponen tabel dikomentari) |

Alur: **rincian** table → detail.

```json manifest
{
  "mvc": "pembinadata",
  "judul": "Pembina Data",
  "pola": [
    "P5",
    "M1",
    "M4"
  ],
  "tabel": "",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Telaah metadata satu jenjang oleh Pembina Data — admin ber-instansi bps menelaah daftar data Statistik, bappeda menelaah Spasial — hanya atas daftar data yang sudah punya standar data; status per tahun di status_pembina_data, terpisah dari status sektoral. Agen: tombol Approval di UI rusak (memanggil getApproval/approvalKabupaten yang tidak ada); jalur yang berfungsi hanya POST cmd approval dengan data.type dan data.note.",
  "menu": "Pemeriksaan > Metadata (menu_all.xml, menu_karo.xml); Kelembagaan SDI > Pembina (menu_admin_bps_bappeda.xml)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/pembinadata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data Statistik (sesi bps) atau Spasial (lainnya); RUSAK: tabel utama model tidak pernah diisi sehingga SQL galat; id diabaikan",
      "balasan": "{totalRecord} / galat SQL"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/pembinadata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data yang sudah punya standar_data, jenis Statistik (sesi bps) atau Spasial (selain bps), dengan status & telaah aktif tahun aktif; id diabaikan",
      "balasan": "array baris {id, opd_id, nama, jenis, opd, satuan, status, approval, approval_note, pendukung:1} / {data:'empty'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/pembinadata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu detail satu daftar data (id = daftar_data.id): jadwal rilis, periode, type/formula, cara hitung, jenis, urusan (kolom teks), sifat, pembuat, referensi",
      "balasan": "objek detail"
    },
    "history": {
      "method": "GET",
      "uri": "/sdi/pembinadata/history/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "riwayat telaah pembina (aktif + terarsip, semua penelaah) satu daftar data (id = daftar_data.id) pada tahun aktif",
      "balasan": "{fields:[timestamp,penelaah,member,review,note], data:[…]}"
    },
    "approval": {
      "method": "POST",
      "uri": "/sdi/pembinadata",
      "body": {
        "cmd": "approval",
        "data": {
          "item": {
            "id": "daftar_data.id",
            "nama": "teks",
            "opd_id": "id instansi"
          },
          "type": "approved|rejected",
          "note": "teks wajib"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan telaah metadata: penelaah = instansi sesi, opd_id & nama dari payload; catatan wajib untuk semua review; arsipkan telaah lama penelaah itu dan upsert status_pembina_data = review; gerbang bps/bappeda hanya di halaman — cmd ini terbuka untuk admin mana pun; tidak dipanggil UI",
      "balasan": "{class:'success' / 'warning' / 'danger', callback:'infoSnackbar', notification}"
    },
    "getColumnTelaah": {
      "method": "POST",
      "uri": "/sdi/pembinadata",
      "body": {
        "cmd": "getColumnTelaah",
        "data": [
          {
            "id": "daftar_data.id",
            "opd_id": "id instansi"
          }
        ]
      },
      "wajib": [
        "data"
      ],
      "ringkas": "badge telaah aktif tahun aktif untuk daftar {id, opd_id}; tidak dipanggil UI (pemanggilnya di komponen tabel dikomentari)",
      "balasan": "{'i<id>': [{opd, walidata, review}]}"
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
<!-- manifest:mvc:pembinadata end -->
