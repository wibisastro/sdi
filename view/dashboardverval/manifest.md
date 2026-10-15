# Manifest API — sdi/dashboardverval v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "dashboardverval",
  "judul": "Dashboard Pemeriksaan",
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

Dokumen MVC ini: `/sdi/dashboardverval/artefak` (konteks) · `/sdi/dashboardverval/artefak/manifes` (kontrak API) · `/sdi/dashboardverval/artefak/rilis` (riwayat) · `/sdi/dashboardverval/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:dashboardverval start -->
### dashboardverval — Dashboard Pemeriksaan

Konteks: Dashboard tahap Pemeriksaan (verifikasi & validasi): sebaran status telaah kabupaten (pending/approved/rejected) dan daftar data per hasil telaah Walidata Pendukung, Walidata, dan Pembina Data; semua cmd hanya-baca, digerbang member di konstruktor, disaring ke OPD konteks (sesi opd_id) bila akun ter-tag. Dua endpoint donatnya juga dipanggil dari halaman Dashboard Admin (/sdi/dashboard). (narasi: `…/dashboardverval/artefak`). Pola P8 + M1 + M2; tabel `?`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| jumlahDaftarDataStatusChart | GET | /sdi/dashboardverval/jumlahDaftarDataStatusChart | — | JSON {approved, pending, rejected} | donat Status: jumlah daftar data non-spasial berstatus approved/rejected tingkat kabupaten, sisanya dihitung pending (tanpa filter tahun), disaring OPD konteks |
| jumlahDaftarDataStatusKecChart | GET | /sdi/dashboardverval/jumlahDaftarDataStatusKecChart | — | JSON {pending, approved, rejected} | donat Status kecamatan untuk data berreferensi kecamatan — BUG: angka rejected sebenarnya menghitung status 'pending'; kartunya dikomentari di halaman ini, dipakai halaman /sdi/dashboard |
| table | GET | /sdi/dashboardverval/table/{scroll}/{id} | wajib: scroll; opsional: id | JSON array [{title, type, value, label?}] | daftar statis 10 kartu tabel OPD (status kabupaten pending/approved/rejected + telaah Walidata Pendukung, Walidata, Pembina Data); scroll dan id diabaikan |
| table2 | GET | /sdi/dashboardverval/table2/{scroll}/{id} | wajib: scroll; opsional: id | JSON array [{title, type, value}] | daftar statis 4 kartu status data kecamatan (kec_status); tabel Kecamatan yang memakainya dikomentari di view sehingga tidak dipanggil UI |
| getDataDetail | POST | `{cmd:'getDataDetail', data}` → /sdi/dashboardverval | wajib: data | JSON array [{id, nama, opd}] | isi modal detail satu kartu sesuai data.type (status, status_walidata + data.label, kec_status, kec_data_opd) dan data.value; kec_status+pending selalu galat SQL |

```json manifest
{
  "mvc": "dashboardverval",
  "judul": "Dashboard Pemeriksaan",
  "pola": [
    "P8",
    "M1",
    "M2"
  ],
  "tabel": "",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Dashboard tahap Pemeriksaan (verifikasi & validasi): sebaran status telaah kabupaten (pending/approved/rejected) dan daftar data per hasil telaah Walidata Pendukung, Walidata, dan Pembina Data; semua cmd hanya-baca, digerbang member di konstruktor, disaring ke OPD konteks (sesi opd_id) bila akun ter-tag. Dua endpoint donatnya juga dipanggil dari halaman Dashboard Admin (/sdi/dashboard).",
  "menu": "Pemeriksaan > Dashboard (menu_all.xml; juga menu_karo.xml untuk portal karo)",
  "cmd": {
    "jumlahDaftarDataStatusChart": {
      "method": "GET",
      "uri": "/sdi/dashboardverval/jumlahDaftarDataStatusChart",
      "wajib": [],
      "ringkas": "donat Status: jumlah daftar data non-spasial berstatus approved/rejected tingkat kabupaten, sisanya dihitung pending (tanpa filter tahun), disaring OPD konteks",
      "balasan": "JSON {approved, pending, rejected}"
    },
    "jumlahDaftarDataStatusKecChart": {
      "method": "GET",
      "uri": "/sdi/dashboardverval/jumlahDaftarDataStatusKecChart",
      "wajib": [],
      "ringkas": "donat Status kecamatan untuk data berreferensi kecamatan — BUG: angka rejected sebenarnya menghitung status 'pending'; kartunya dikomentari di halaman ini, dipakai halaman /sdi/dashboard",
      "balasan": "JSON {pending, approved, rejected}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/dashboardverval/table/{scroll}/{id}",
      "wajib": [
        "scroll"
      ],
      "ringkas": "daftar statis 10 kartu tabel OPD (status kabupaten pending/approved/rejected + telaah Walidata Pendukung, Walidata, Pembina Data); scroll dan id diabaikan",
      "balasan": "JSON array [{title, type, value, label?}]",
      "opsional": [
        "id"
      ]
    },
    "table2": {
      "method": "GET",
      "uri": "/sdi/dashboardverval/table2/{scroll}/{id}",
      "wajib": [
        "scroll"
      ],
      "opsional": [
        "id"
      ],
      "ringkas": "daftar statis 4 kartu status data kecamatan (kec_status); tabel Kecamatan yang memakainya dikomentari di view sehingga tidak dipanggil UI",
      "balasan": "JSON array [{title, type, value}]"
    },
    "getDataDetail": {
      "method": "POST",
      "uri": "/sdi/dashboardverval",
      "body": {
        "cmd": "getDataDetail",
        "data": {
          "type": "status_walidata",
          "value": "approved",
          "label": "Walidata Pendukung"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "isi modal detail satu kartu sesuai data.type (status, status_walidata + data.label, kec_status, kec_data_opd) dan data.value; kec_status+pending selalu galat SQL",
      "balasan": "JSON array [{id, nama, opd}]"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:dashboardverval end -->
