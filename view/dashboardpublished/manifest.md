# Manifest API — sdi/dashboardpublished v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "dashboardpublished",
  "judul": "Dashboard Penyebarluasan",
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

Dokumen MVC ini: `/sdi/dashboardpublished/artefak` (konteks) · `/sdi/dashboardpublished/artefak/manifes` (kontrak API) · `/sdi/dashboardpublished/artefak/rilis` (riwayat) · `/sdi/dashboardpublished/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:dashboardpublished start -->
### dashboardpublished — Dashboard Penyebarluasan

Konteks: Dashboard tahap Penyebarluasan: halaman saat ini hanya menyematkan laporan Looker Studio (khusus portal Sumenep, id wilayah 50735); dua cmd agregat jumlah data disetujui (approved) per OPD per tahun tetap aktif untuk member meski kartu grafiknya dikomentari di view. Disaring ke OPD konteks (sesi opd_id) bila akun ter-tag. (narasi: `…/dashboardpublished/artefak`). Pola P8 + M1 + M2; tabel `view_status`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| dataPerTahun | GET | /sdi/dashboardpublished/dataPerTahun | — | JSON array [{opd, tahun (string tahun aktif), jumlah}] | 422 {class, notification} bila kueri gagal | jumlah daftar data berstatus approved per OPD untuk tahun aktif (VIEW view_status), satu baris per instansi (atau hanya OPD konteks); tidak dipanggil UI saat ini |
| dataSemuaTahun | GET | /sdi/dashboardpublished/dataSemuaTahun | — | JSON {label: [tahun…], data: [{name: nama OPD, data: [jumlah per tahun…]}]} | deret jumlah data approved per OPD untuk setiap tahun di opsi Tahun (tabel options), bahan grafik garis; tidak dipanggil UI saat ini |

```json manifest
{
  "mvc": "dashboardpublished",
  "judul": "Dashboard Penyebarluasan",
  "pola": [
    "P8",
    "M1",
    "M2"
  ],
  "tabel": "view_status",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Dashboard tahap Penyebarluasan: halaman saat ini hanya menyematkan laporan Looker Studio (khusus portal Sumenep, id wilayah 50735); dua cmd agregat jumlah data disetujui (approved) per OPD per tahun tetap aktif untuk member meski kartu grafiknya dikomentari di view. Disaring ke OPD konteks (sesi opd_id) bila akun ter-tag.",
  "menu": "Penyebarluasan > Dashboard (menu_all.xml saja; tidak ada di menu_karo.xml)",
  "cmd": {
    "dataPerTahun": {
      "method": "GET",
      "uri": "/sdi/dashboardpublished/dataPerTahun",
      "wajib": [],
      "ringkas": "jumlah daftar data berstatus approved per OPD untuk tahun aktif (VIEW view_status), satu baris per instansi (atau hanya OPD konteks); tidak dipanggil UI saat ini",
      "balasan": "JSON array [{opd, tahun (string tahun aktif), jumlah}] | 422 {class, notification} bila kueri gagal"
    },
    "dataSemuaTahun": {
      "method": "GET",
      "uri": "/sdi/dashboardpublished/dataSemuaTahun",
      "wajib": [],
      "ringkas": "deret jumlah data approved per OPD untuk setiap tahun di opsi Tahun (tabel options), bahan grafik garis; tidak dipanggil UI saat ini",
      "balasan": "JSON {label: [tahun…], data: [{name: nama OPD, data: [jumlah per tahun…]}]}"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:dashboardpublished end -->
