# Manifest API — sdi/dashboard v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "dashboard",
  "judul": "Dashboard Admin",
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

Dokumen MVC ini: `/sdi/dashboard/artefak` (konteks) · `/sdi/dashboard/artefak/manifes` (kontrak API) · `/sdi/dashboard/artefak/rilis` (riwayat) · `/sdi/dashboard/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:dashboard start -->
### dashboard — Dashboard Admin

Konteks: Dashboard admin gabungan seluruh tahap SDI: progres pengisian data (OPD & kecamatan), status telaah kabupaten, telaah per peran (Walidata Pendukung/Walidata/Pembina Data), dan panel nilai per wilayah, untuk tahun aktif; semua cmd hanya-baca, digerbang admin di konstruktor, dan disaring ke instansi konteks (sesi opd_id) bila akun ter-tag OPD. Agen: kartu donat di halaman ini sebenarnya memanggil endpoint dashboardcollecting/dashboardverval, bukan cmd jumlah*Chart milik MVC ini. (narasi: `…/dashboard/artefak`). Pola P8 + M1 + M2; tabel `?`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| dataPerTahun | GET | /sdi/dashboard/dataPerTahun | — | JSON array [{opd, tahun, jumlah}] / 422 {class, notification} bila kueri gagal | jumlah daftar data yang sudah terisi per OPD untuk tahun aktif (VIEW chart_dashboard), disaring ke OPD konteks bila ada |
| dataSemuaTahun | GET | /sdi/dashboard/dataSemuaTahun | — | JSON {label: [tahun…], data: [{name: nama OPD, data: [jumlah per tahun…]}]} | deret jumlah data terisi per OPD untuk semua tahun yang ada di daftar_data (non-spasial), bahan grafik garis |
| jumlahDaftarDataChart | GET | /sdi/dashboard/jumlahDaftarDataChart | — | JSON {terisi, belum} | donat Data: jumlah daftar data non-spasial yang sudah terisi pada tahun aktif vs belum (total tidak dibatasi tahun); tidak dipanggil UI halaman ini |
| jumlahDaftarDataOpdChart | GET | /sdi/dashboard/jumlahDaftarDataOpdChart | — | JSON {terisi, belum} | donat OPD: jumlah OPD yang punya dataset tahun aktif vs sisa instansi (mengabaikan konteks OPD); tidak dipanggil UI halaman ini |
| jumlahDaftarDataStatusChart | GET | /sdi/dashboard/jumlahDaftarDataStatusChart | — | JSON {approved, pending, rejected} | donat Status: jumlah daftar data non-spasial berstatus approved/rejected tingkat kabupaten, sisanya pending (tanpa filter tahun); tidak dipanggil UI halaman ini |
| jumlahDaftarDataKecChart | GET | /sdi/dashboard/jumlahDaftarDataKecChart | — | JSON {terisi, belum} | donat Data kecamatan: daftar data berreferensi kecamatan yang punya nilai desa/kelurahan tahun aktif vs belum; tidak dipanggil UI halaman ini |
| jumlahDaftarDataStatusKecChart | GET | /sdi/dashboard/jumlahDaftarDataStatusKecChart | — | JSON {pending, approved, rejected} | donat Status kecamatan: approved/pending/rejected untuk data berreferensi kecamatan — BUG: angka rejected sebenarnya menghitung status 'pending'; tidak dipanggil UI halaman ini |
| table | GET | /sdi/dashboard/table/{scroll}/{id} | wajib: scroll; opsional: id | JSON array [{title, type, value, label?}] | daftar statis 14 kartu tabel OPD (judul + type/value[/label] untuk modal detail); scroll dan id diabaikan |
| table2 | GET | /sdi/dashboard/table2/{scroll}/{id} | wajib: scroll; opsional: id | JSON array [{title, type, value}] | daftar statis 8 kartu tabel Kecamatan (type kec_data_opd/kec/kec_status); scroll dan id diabaikan |
| getDataDetail | POST | `{cmd:'getDataDetail', data}` → /sdi/dashboard | wajib: data | JSON array [{id, nama, opd}] (type opd: nama '-'; type kec: [{id, nama}] atau [{nama}]) | isi modal detail satu kartu: daftar data/OPD/kecamatan sesuai data.type (data_opd, opd, status, kec_data_opd, kec, kec_status, status_walidata) dan data.value (+ data.label untuk status_walidata: Walidata Pendukung/Walidata/Pembina Data); kec_status+pending selalu galat SQL |
| getDaftarData | GET | /sdi/dashboard/getDaftarData | — | JSON array [{id, nama, opd (portal), satuan, rekap}] | pilihan daftar data untuk panel Wilayah: data yang punya nilai desa/kelurahan pada tahun aktif (disaring OPD konteks) |
| getDatasetKecamatan | GET | /sdi/dashboard/getDatasetKecamatan/{id} | wajib: id | JSON {total: {nilai} / null, list: [{id, nama, level_label, nilai}]} | nilai satu daftar data per kecamatan tahun aktif + total nilai kabupaten; id = daftar_data.id |
| getDatasetKelurahan | POST | `{cmd:'getDatasetKelurahan', data}` → /sdi/dashboard | wajib: data | JSON array [{id, nama, level_label, nilai}] | nilai satu daftar data per desa/kelurahan dalam satu kecamatan, tahun aktif |

```json manifest
{
  "mvc": "dashboard",
  "judul": "Dashboard Admin",
  "pola": [
    "P8",
    "M1",
    "M2"
  ],
  "tabel": "",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Dashboard admin gabungan seluruh tahap SDI: progres pengisian data (OPD & kecamatan), status telaah kabupaten, telaah per peran (Walidata Pendukung/Walidata/Pembina Data), dan panel nilai per wilayah, untuk tahun aktif; semua cmd hanya-baca, digerbang admin di konstruktor, dan disaring ke instansi konteks (sesi opd_id) bila akun ter-tag OPD. Agen: kartu donat di halaman ini sebenarnya memanggil endpoint dashboardcollecting/dashboardverval, bukan cmd jumlah*Chart milik MVC ini.",
  "menu": "Dashboard (item akar) — hanya di menu_admin.xml & menu_admin_bps_bappeda.xml, dua berkas yang tidak lagi dipilih getMenus (index.php), jadi praktis tanpa menu aktif; dibuka lewat URL /sdi/dashboard",
  "cmd": {
    "dataPerTahun": {
      "method": "GET",
      "uri": "/sdi/dashboard/dataPerTahun",
      "wajib": [],
      "ringkas": "jumlah daftar data yang sudah terisi per OPD untuk tahun aktif (VIEW chart_dashboard), disaring ke OPD konteks bila ada",
      "balasan": "JSON array [{opd, tahun, jumlah}] / 422 {class, notification} bila kueri gagal"
    },
    "dataSemuaTahun": {
      "method": "GET",
      "uri": "/sdi/dashboard/dataSemuaTahun",
      "wajib": [],
      "ringkas": "deret jumlah data terisi per OPD untuk semua tahun yang ada di daftar_data (non-spasial), bahan grafik garis",
      "balasan": "JSON {label: [tahun…], data: [{name: nama OPD, data: [jumlah per tahun…]}]}"
    },
    "jumlahDaftarDataChart": {
      "method": "GET",
      "uri": "/sdi/dashboard/jumlahDaftarDataChart",
      "wajib": [],
      "ringkas": "donat Data: jumlah daftar data non-spasial yang sudah terisi pada tahun aktif vs belum (total tidak dibatasi tahun); tidak dipanggil UI halaman ini",
      "balasan": "JSON {terisi, belum}"
    },
    "jumlahDaftarDataOpdChart": {
      "method": "GET",
      "uri": "/sdi/dashboard/jumlahDaftarDataOpdChart",
      "wajib": [],
      "ringkas": "donat OPD: jumlah OPD yang punya dataset tahun aktif vs sisa instansi (mengabaikan konteks OPD); tidak dipanggil UI halaman ini",
      "balasan": "JSON {terisi, belum}"
    },
    "jumlahDaftarDataStatusChart": {
      "method": "GET",
      "uri": "/sdi/dashboard/jumlahDaftarDataStatusChart",
      "wajib": [],
      "ringkas": "donat Status: jumlah daftar data non-spasial berstatus approved/rejected tingkat kabupaten, sisanya pending (tanpa filter tahun); tidak dipanggil UI halaman ini",
      "balasan": "JSON {approved, pending, rejected}"
    },
    "jumlahDaftarDataKecChart": {
      "method": "GET",
      "uri": "/sdi/dashboard/jumlahDaftarDataKecChart",
      "wajib": [],
      "ringkas": "donat Data kecamatan: daftar data berreferensi kecamatan yang punya nilai desa/kelurahan tahun aktif vs belum; tidak dipanggil UI halaman ini",
      "balasan": "JSON {terisi, belum}"
    },
    "jumlahDaftarDataStatusKecChart": {
      "method": "GET",
      "uri": "/sdi/dashboard/jumlahDaftarDataStatusKecChart",
      "wajib": [],
      "ringkas": "donat Status kecamatan: approved/pending/rejected untuk data berreferensi kecamatan — BUG: angka rejected sebenarnya menghitung status 'pending'; tidak dipanggil UI halaman ini",
      "balasan": "JSON {pending, approved, rejected}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/dashboard/table/{scroll}/{id}",
      "wajib": [
        "scroll"
      ],
      "ringkas": "daftar statis 14 kartu tabel OPD (judul + type/value[/label] untuk modal detail); scroll dan id diabaikan",
      "balasan": "JSON array [{title, type, value, label?}]",
      "opsional": [
        "id"
      ]
    },
    "table2": {
      "method": "GET",
      "uri": "/sdi/dashboard/table2/{scroll}/{id}",
      "wajib": [
        "scroll"
      ],
      "opsional": [
        "id"
      ],
      "ringkas": "daftar statis 8 kartu tabel Kecamatan (type kec_data_opd/kec/kec_status); scroll dan id diabaikan",
      "balasan": "JSON array [{title, type, value}]"
    },
    "getDataDetail": {
      "method": "POST",
      "uri": "/sdi/dashboard",
      "body": {
        "cmd": "getDataDetail",
        "data": {
          "type": "status_walidata",
          "value": "pending",
          "label": "Walidata"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "isi modal detail satu kartu: daftar data/OPD/kecamatan sesuai data.type (data_opd, opd, status, kec_data_opd, kec, kec_status, status_walidata) dan data.value (+ data.label untuk status_walidata: Walidata Pendukung/Walidata/Pembina Data); kec_status+pending selalu galat SQL",
      "balasan": "JSON array [{id, nama, opd}] (type opd: nama '-'; type kec: [{id, nama}] atau [{nama}])"
    },
    "getDaftarData": {
      "method": "GET",
      "uri": "/sdi/dashboard/getDaftarData",
      "wajib": [],
      "ringkas": "pilihan daftar data untuk panel Wilayah: data yang punya nilai desa/kelurahan pada tahun aktif (disaring OPD konteks)",
      "balasan": "JSON array [{id, nama, opd (portal), satuan, rekap}]"
    },
    "getDatasetKecamatan": {
      "method": "GET",
      "uri": "/sdi/dashboard/getDatasetKecamatan/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "nilai satu daftar data per kecamatan tahun aktif + total nilai kabupaten; id = daftar_data.id",
      "balasan": "JSON {total: {nilai} / null, list: [{id, nama, level_label, nilai}]}"
    },
    "getDatasetKelurahan": {
      "method": "POST",
      "uri": "/sdi/dashboard",
      "body": {
        "cmd": "getDatasetKelurahan",
        "data": {
          "id": "<daftar_data.id>",
          "kec_id": "<id wilayah kecamatan>"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "nilai satu daftar data per desa/kelurahan dalam satu kecamatan, tahun aktif",
      "balasan": "JSON array [{id, nama, level_label, nilai}]"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:dashboard end -->
