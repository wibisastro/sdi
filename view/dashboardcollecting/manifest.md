# Manifest API — sdi/dashboardcollecting v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "dashboardcollecting",
  "judul": "Dashboard Pengumpulan",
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

Dokumen MVC ini: `/sdi/dashboardcollecting/artefak` (konteks) · `/sdi/dashboardcollecting/artefak/manifes` (kontrak API) · `/sdi/dashboardcollecting/artefak/rilis` (riwayat) · `/sdi/dashboardcollecting/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:dashboardcollecting start -->
### dashboardcollecting — Dashboard Pengumpulan

Konteks: Dashboard tahap Pengumpulan: seberapa banyak daftar data yang sudah diisi Produsen Data pada tahun aktif (per data dan per OPD), daftar data yang diisi angka nol, dan panel nilai per kecamatan/desa; semua cmd hanya-baca, digerbang member di konstruktor, disaring ke OPD konteks (sesi opd_id) bila akun ter-tag. Tiga endpoint donatnya juga dipanggil dari halaman Dashboard Admin (/sdi/dashboard). (narasi: `…/dashboardcollecting/artefak`). Pola P8 + M1 + M2; tabel `?`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| jumlahDaftarDataChart | GET | /sdi/dashboardcollecting/jumlahDaftarDataChart | — | JSON {terisi, belum} | donat Data: jumlah daftar data non-spasial yang sudah terisi pada tahun aktif (VIEW chart_dashboard) vs belum (total tidak dibatasi tahun), disaring OPD konteks |
| jumlahDaftarDataOpdChart | GET | /sdi/dashboardcollecting/jumlahDaftarDataOpdChart | — | JSON {terisi, belum} | donat OPD: jumlah OPD yang punya dataset tahun aktif vs sisa instansi di tabel kementerian (selalu se-kabupaten, mengabaikan OPD konteks) |
| jumlahDaftarDataKecChart | GET | /sdi/dashboardcollecting/jumlahDaftarDataKecChart | — | JSON {terisi, belum} | donat Data kecamatan: daftar data berreferensi kecamatan yang punya nilai desa/kelurahan tahun aktif vs belum; kartunya dikomentari di halaman ini, dipakai halaman /sdi/dashboard |
| table | GET | /sdi/dashboardcollecting/table/{scroll}/{id} | wajib: scroll; opsional: id | JSON array [{title, type, value?}] | daftar statis 5 kartu tabel OPD (data sudah/belum diisi, OPD sudah/belum mengisi, data diisi angka nol); scroll dan id diabaikan |
| getDataDetail | POST | `{cmd:'getDataDetail', data}` → /sdi/dashboardcollecting | wajib: data | JSON array [{id, nama, opd}] (type opd: nama '-'; type kec: [{id, nama}] atau [{nama}]) | isi modal detail satu kartu sesuai data.type (data_opd, opd, dataset_nol; juga status, kec_data_opd, kec yang tidak dipakai UI) dan data.value; type status tidak dipakai UI — jangan dipanggil |
| getDaftarData | GET | /sdi/dashboardcollecting/getDaftarData | — | JSON array [{id, nama, opd (portal), satuan, rekap}] | pilihan daftar data untuk panel Wilayah: data yang punya nilai desa/kelurahan pada tahun aktif (disaring OPD konteks) |
| getDatasetKecamatan | GET | /sdi/dashboardcollecting/getDatasetKecamatan/{id} | wajib: id | JSON {total: {nilai} / null, list: [{id, nama, level_label, nilai}]} | nilai satu daftar data per kecamatan tahun aktif + total nilai kabupaten; id = daftar_data.id |
| getDatasetKelurahan | POST | `{cmd:'getDatasetKelurahan', data}` → /sdi/dashboardcollecting | wajib: data | JSON array [{id, nama, level_label, nilai}] | nilai satu daftar data per desa/kelurahan dalam satu kecamatan, tahun aktif (data.id = daftar_data.id, data.kec_id = id wilayah kecamatan) |

```json manifest
{
  "mvc": "dashboardcollecting",
  "judul": "Dashboard Pengumpulan",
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
  "konteks": "Dashboard tahap Pengumpulan: seberapa banyak daftar data yang sudah diisi Produsen Data pada tahun aktif (per data dan per OPD), daftar data yang diisi angka nol, dan panel nilai per kecamatan/desa; semua cmd hanya-baca, digerbang member di konstruktor, disaring ke OPD konteks (sesi opd_id) bila akun ter-tag. Tiga endpoint donatnya juga dipanggil dari halaman Dashboard Admin (/sdi/dashboard).",
  "menu": "Pengumpulan > Dashboard (menu_all.xml; juga menu_karo.xml untuk portal karo)",
  "cmd": {
    "jumlahDaftarDataChart": {
      "method": "GET",
      "uri": "/sdi/dashboardcollecting/jumlahDaftarDataChart",
      "wajib": [],
      "ringkas": "donat Data: jumlah daftar data non-spasial yang sudah terisi pada tahun aktif (VIEW chart_dashboard) vs belum (total tidak dibatasi tahun), disaring OPD konteks",
      "balasan": "JSON {terisi, belum}"
    },
    "jumlahDaftarDataOpdChart": {
      "method": "GET",
      "uri": "/sdi/dashboardcollecting/jumlahDaftarDataOpdChart",
      "wajib": [],
      "ringkas": "donat OPD: jumlah OPD yang punya dataset tahun aktif vs sisa instansi di tabel kementerian (selalu se-kabupaten, mengabaikan OPD konteks)",
      "balasan": "JSON {terisi, belum}"
    },
    "jumlahDaftarDataKecChart": {
      "method": "GET",
      "uri": "/sdi/dashboardcollecting/jumlahDaftarDataKecChart",
      "wajib": [],
      "ringkas": "donat Data kecamatan: daftar data berreferensi kecamatan yang punya nilai desa/kelurahan tahun aktif vs belum; kartunya dikomentari di halaman ini, dipakai halaman /sdi/dashboard",
      "balasan": "JSON {terisi, belum}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/dashboardcollecting/table/{scroll}/{id}",
      "wajib": [
        "scroll"
      ],
      "ringkas": "daftar statis 5 kartu tabel OPD (data sudah/belum diisi, OPD sudah/belum mengisi, data diisi angka nol); scroll dan id diabaikan",
      "balasan": "JSON array [{title, type, value?}]",
      "opsional": [
        "id"
      ]
    },
    "getDataDetail": {
      "method": "POST",
      "uri": "/sdi/dashboardcollecting",
      "body": {
        "cmd": "getDataDetail",
        "data": {
          "type": "data_opd",
          "value": 1
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "isi modal detail satu kartu sesuai data.type (data_opd, opd, dataset_nol; juga status, kec_data_opd, kec yang tidak dipakai UI) dan data.value; type status tidak dipakai UI — jangan dipanggil",
      "balasan": "JSON array [{id, nama, opd}] (type opd: nama '-'; type kec: [{id, nama}] atau [{nama}])"
    },
    "getDaftarData": {
      "method": "GET",
      "uri": "/sdi/dashboardcollecting/getDaftarData",
      "wajib": [],
      "ringkas": "pilihan daftar data untuk panel Wilayah: data yang punya nilai desa/kelurahan pada tahun aktif (disaring OPD konteks)",
      "balasan": "JSON array [{id, nama, opd (portal), satuan, rekap}]"
    },
    "getDatasetKecamatan": {
      "method": "GET",
      "uri": "/sdi/dashboardcollecting/getDatasetKecamatan/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "nilai satu daftar data per kecamatan tahun aktif + total nilai kabupaten; id = daftar_data.id",
      "balasan": "JSON {total: {nilai} / null, list: [{id, nama, level_label, nilai}]}"
    },
    "getDatasetKelurahan": {
      "method": "POST",
      "uri": "/sdi/dashboardcollecting",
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
      "ringkas": "nilai satu daftar data per desa/kelurahan dalam satu kecamatan, tahun aktif (data.id = daftar_data.id, data.kec_id = id wilayah kecamatan)",
      "balasan": "JSON array [{id, nama, level_label, nilai}]"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:dashboardcollecting end -->
