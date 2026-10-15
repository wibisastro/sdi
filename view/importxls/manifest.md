# Manifest API — sdi/importxls v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "importxls",
  "judul": "Import XLS",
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

Dokumen MVC ini: `/sdi/importxls/artefak` (konteks) · `/sdi/importxls/artefak/manifes` (kontrak API) · `/sdi/importxls/artefak/rilis` (riwayat) · `/sdi/importxls/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:importxls start -->
### importxls — Import XLS

Konteks: Utilitas impor XLSX tanpa menu: peramban membaca sheet (SheetJS) lalu mengirim baris ke cmd importData* yang menulis langsung ke `daftar_data`/`standar_data`/`ref_satuan`/`ref_referensi`/`kementerian` (importData) atau tabel tematik `puskesmas`/`desa`/`stunting`. tanpa `authenticate` — halaman dan cmd tidak memeriksa login; jangan dijadikan acuan izin; UI saat ini hanya memicu importData (sheet 'KESEPAKATAN GEOSPASIAL'). (narasi: `…/importxls/artefak`). Pola P4b; tabel `?`; auth `public` (tanpa authenticate()).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| importDataPuskesmas | POST | `{cmd:'importDataPuskesmas', data}` → /sdi/importxls | wajib: data | {class:'success', callback:'infoSnackbar'} selalu (galat DB hanya dicatat) | MENULIS: upsert rekap stunting per puskesmas (kunci nama) ke tabel puskesmas; tidak dipicu UI saat ini |
| importDataDesa | POST | `{cmd:'importDataDesa', data}` → /sdi/importxls | wajib: data | {class:'success', callback:'infoSnackbar'} selalu | MENULIS: sisipkan rekap gizi per desa (27 kolom, dibulatkan 3 desimal) ke tabel desa tanpa cek duplikat — impor ulang menggandakan baris; tidak dipicu UI saat ini |
| importDataStunting | POST | `{cmd:'importDataStunting', data}` → /sdi/importxls | wajib: data | {class:'success', callback:'infoSnackbar'} selalu | MENULIS data pribadi balita: upsert per NIK ke tabel stunting (bukan stunting2 yang dipakai halaman stunting); tidak dipicu UI saat ini |
| importData | POST | `{cmd:'importData', data}` → /sdi/importxls | wajib: data | {class:'success', callback:'infoSnackbar'} selalu | MENULIS: impor rencana daftar data Spasial hasil forum — buat daftar_data (jenis Spasial, type angka, periode tahunan, created_by=2) bila nama belum ada, lengkap dengan satuan/referensi/instansi baru (instansi baru diberi parent 35, kode 007, tahun 2026 tetap) dan standar_data definisi; baris ber-referensi 'becik' dilewati |

```json manifest
{
  "mvc": "importxls",
  "judul": "Import XLS",
  "pola": [
    "P4b"
  ],
  "tabel": "",
  "auth": {
    "level": "public",
    "scope": "none"
  },
  "konteks": "Utilitas impor XLSX tanpa menu: peramban membaca sheet (SheetJS) lalu mengirim baris ke cmd importData* yang menulis langsung ke `daftar_data`/`standar_data`/`ref_satuan`/`ref_referensi`/`kementerian` (importData) atau tabel tematik `puskesmas`/`desa`/`stunting`. tanpa `authenticate` — halaman dan cmd tidak memeriksa login; jangan dijadikan acuan izin; UI saat ini hanya memicu importData (sheet 'KESEPAKATAN GEOSPASIAL').",
  "menu": "",
  "cmd": {
    "importDataPuskesmas": {
      "method": "POST",
      "uri": "/sdi/importxls",
      "body": {
        "cmd": "importDataPuskesmas",
        "data": "[[nama puskesmas, ditimbang, diukur_tb, diukur_tb_bb, stunting, wasting, underweight, stunting_percent, wasting_percent, underweight_percent], …]"
      },
      "wajib": [
        "data"
      ],
      "ringkas": "MENULIS: upsert rekap stunting per puskesmas (kunci nama) ke tabel puskesmas; tidak dipicu UI saat ini",
      "balasan": "{class:'success', callback:'infoSnackbar'} selalu (galat DB hanya dicatat)"
    },
    "importDataDesa": {
      "method": "POST",
      "uri": "/sdi/importxls",
      "body": {
        "cmd": "importDataDesa",
        "data": "[[puskesmas, desa, 25 angka status gizi/stunting/wasting/underweight …], …]"
      },
      "wajib": [
        "data"
      ],
      "ringkas": "MENULIS: sisipkan rekap gizi per desa (27 kolom, dibulatkan 3 desimal) ke tabel desa tanpa cek duplikat — impor ulang menggandakan baris; tidak dipicu UI saat ini",
      "balasan": "{class:'success', callback:'infoSnackbar'} selalu"
    },
    "importDataStunting": {
      "method": "POST",
      "uri": "/sdi/importxls",
      "body": {
        "cmd": "importDataStunting",
        "data": "[[nik, nama, jk, tgl_lahir, bb_lahir, tb_lahir, nama_ortu, prov, kota, kec, puskesmas, desa, posyandu, rt, rw, alamat, usia_saat_ukur, tanggal_pengukuran, berat, tinggi, bb_u, tb_u, bb_tb, naik_bb], …]"
      },
      "wajib": [
        "data"
      ],
      "ringkas": "MENULIS data pribadi balita: upsert per NIK ke tabel stunting (bukan stunting2 yang dipakai halaman stunting); tidak dipicu UI saat ini",
      "balasan": "{class:'success', callback:'infoSnackbar'} selalu"
    },
    "importData": {
      "method": "POST",
      "uri": "/sdi/importxls",
      "body": {
        "cmd": "importData",
        "data": "[[17 sel], …] — baris pertama = judul kolom (ID DDP, Nama Data, Hasil Pembahasan Penetapan Instansi Produsen Data, definisi operasional, satuan, Sumber Referensi, Klasifikasi)"
      },
      "wajib": [
        "data"
      ],
      "ringkas": "MENULIS: impor rencana daftar data Spasial hasil forum — buat daftar_data (jenis Spasial, type angka, periode tahunan, created_by=2) bila nama belum ada, lengkap dengan satuan/referensi/instansi baru (instansi baru diberi parent 35, kode 007, tahun 2026 tetap) dan standar_data definisi; baris ber-referensi 'becik' dilewati",
      "balasan": "{class:'success', callback:'infoSnackbar'} selalu"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:importxls end -->
