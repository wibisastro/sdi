# Manifest API — sdi/stunting v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "stunting",
  "judul": "Stunting",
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

Dokumen MVC ini: `/sdi/stunting/artefak` (konteks) · `/sdi/stunting/artefak/manifes` (kontrak API) · `/sdi/stunting/artefak/rilis` (riwayat) · `/sdi/stunting/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:stunting start -->
### stunting — Stunting

Konteks: Data tematik stunting by-name-by-address (BNBA) balita: rekap berjenjang kabupaten → kecamatan → kelurahan dari tabel `stunting2`, entri massal per kecamatan lewat webgrid, dan verifikasi status per balita. `table` dipanggil lewat alias `instance_rekapkab|instance_rekapkec|instance_rekapkel` dengan id = wilayah (0, kec_id, kel_id); semua cmd butuh login member, tetapi gerbang penugasan instansi hanya berlaku di halaman. (narasi: `…/stunting/artefak`). Pola P1 + M1 + M2 + M3 + M4 + P4; tabel `stunting2`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/stunting/fields | — | array field | definisi field form (json/stunting.json); field pertama cmd |
| count | GET | /sdi/stunting/count/{id} | wajib: id | {totalRecord} | jumlah seluruh baris `stunting2` (tidak tersaring wilayah); id selalu 0 |
| table | GET | /sdi/stunting/table/{scroll}/{id} | wajib: scroll, id | array baris (kab/kec: angka ditimbang, stunting, wasting, underweight + persen; kel: {id, nik, name, status}) | {data:'empty', level:'1'} | rekap per wilayah lewat alias: `/sdi/instance_rekapkab/table/{scroll}/0` (per kecamatan & puskesmas), `instance_rekapkec/table/{scroll}/{kec_id}` (per kelurahan & puskesmas), `instance_rekapkel/table/{scroll}/{kel_id}` (daftar balita); tanpa alias = rekap kabupaten tanpa persen |
| add | POST | `{cmd:'add', nik, name, jk, tgl_lahir, bb_lahir, tb_lahir, nama_ortu, prov, kota, kec, puskesmas, desa, posyandu, rt, rw, alamat, usia_saat_ukur, tanggal_pengukuran, berat, tinggi, bb_u, tb_u, bb_tb, naik_bb}` → /sdi/stunting | wajib: nik, name, jk, tgl_lahir, bb_lahir, tb_lahir, nama_ortu, prov, kota, kec, puskesmas, desa, posyandu, rt, rw, alamat, usia_saat_ukur, tanggal_pengukuran, berat, tinggi, bb_u, tb_u, bb_tb, naik_bb | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah satu balita lewat form; kec_id/kel_id tidak diisi sehingga baris tidak muncul di rekap maupun daftar kelurahan |
| edit | GET | /sdi/stunting/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, nik, name, jk, tgl_lahir, bb_lahir, tb_lahir, nama_ortu, prov, kota, kec, puskesmas, desa, posyandu, rt, rw, alamat, usia_saat_ukur, tanggal_pengukuran, berat, tinggi, bb_u, tb_u, bb_tb, naik_bb}` → /sdi/stunting | wajib: id, nik, name, jk, tgl_lahir, bb_lahir, tb_lahir, nama_ortu, prov, kota, kec, puskesmas, desa, posyandu, rt, rw, alamat, usia_saat_ukur, tanggal_pengukuran, berat, tinggi, bb_u, tb_u, bb_tb, naik_bb | class is-info | ubah baris (panggil edit/{id} dulu) |
| del | POST | `{cmd:'del', id}` → /sdi/stunting | wajib: id | class is-primary (confirmClose) | is-danger | hapus baris — edit/{id} dulu, minta konfirmasi pengguna; panggil `edit` dulu, minta konfirmasi pengguna |
| detail | GET | /sdi/stunting/detail/{id} | wajib: id | objek baris | satu baris balita (`stunting2.id`) untuk baris yang dibentangkan di boks Kelurahan |
| getWilayah | GET | /sdi/stunting/getWilayah/{id} | wajib: id | {kecamatan:[nama], kelurahan:[nama, …]} | nama kecamatan {id} dan daftar nama kelurahannya, sumber dropdown Kec dan Desa/Kel di webgrid |
| save | POST | `{cmd:'save', data}` → /sdi/stunting | wajib: data | {class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} | galat 'ERROR:<Kolom> baris ke=N …' | {class:'error', notification} | simpan massal baris webgrid ke kecamatan data.id, upsert per NIK setelah seluruh batch divalidasi (satu baris salah = semua batal); RUSAK saat ini: validasi mengunci provinsi 'KALIMANTAN TIMUR'/kabupaten 'KUTAI KARTANEGARA' dan `trim($row)[15]` melempar TypeError di PHP 8; tanpa cek penugasan |
| validate | GET | /sdi/stunting/validate | — | galat 500 | BUKAN endpoint: helper validasi milik save yang ikut terbuka sebagai cmd karena public; bila dipanggil langsung selalu gagal (ArgumentCountError) — jangan dipanggil |
| saveStatus | POST | `{cmd:'saveStatus', data}` → /sdi/instance_rekapkel | wajib: data | {class:'success', callback:'infoSnackbar', notification:'Status berhasil disimpan.'} | {class:'error', notification} | ubah status verifikasi satu balita dan isi verify_at (dipakai badge status boks Kelurahan); tidak memeriksa role maupun penugasan |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **rincian** table → detail.

Field form (* = wajib): nik* text · name* text · jk* select (L, P) · tgl_lahir* date · bb_lahir* number · tb_lahir* number · nama_ortu* text · prov* text · kota* text · kec* text · puskesmas* text · desa* text · posyandu* text · rt* text · rw* text · alamat* textarea · usia_saat_ukur* text · tanggal_pengukuran* date · berat* number · tinggi* number · bb_u* text · tb_u* text · bb_tb* text · naik_bb* text

```json manifest
{
  "mvc": "stunting",
  "judul": "Stunting",
  "pola": [
    "P1",
    "M1",
    "M2",
    "M3",
    "M4",
    "P4"
  ],
  "tabel": "stunting2",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Data tematik stunting by-name-by-address (BNBA) balita: rekap berjenjang kabupaten → kecamatan → kelurahan dari tabel `stunting2`, entri massal per kecamatan lewat webgrid, dan verifikasi status per balita. `table` dipanggil lewat alias `instance_rekapkab|instance_rekapkec|instance_rekapkel` dengan id = wilayah (0, kec_id, kel_id); semua cmd butuh login member, tetapi gerbang penugasan instansi hanya berlaku di halaman.",
  "menu": "",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/stunting/fields",
      "ringkas": "definisi field form (json/stunting.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/stunting/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh baris `stunting2` (tidak tersaring wilayah); id selalu 0",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/stunting/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "rekap per wilayah lewat alias: `/sdi/instance_rekapkab/table/{scroll}/0` (per kecamatan & puskesmas), `instance_rekapkec/table/{scroll}/{kec_id}` (per kelurahan & puskesmas), `instance_rekapkel/table/{scroll}/{kel_id}` (daftar balita); tanpa alias = rekap kabupaten tanpa persen",
      "balasan": "array baris (kab/kec: angka ditimbang, stunting, wasting, underweight + persen; kel: {id, nik, name, status}) | {data:'empty', level:'1'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/stunting",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "nik",
        "name",
        "jk",
        "tgl_lahir",
        "bb_lahir",
        "tb_lahir",
        "nama_ortu",
        "prov",
        "kota",
        "kec",
        "puskesmas",
        "desa",
        "posyandu",
        "rt",
        "rw",
        "alamat",
        "usia_saat_ukur",
        "tanggal_pengukuran",
        "berat",
        "tinggi",
        "bb_u",
        "tb_u",
        "bb_tb",
        "naik_bb"
      ],
      "opsional": [],
      "ringkas": "tambah satu balita lewat form; kec_id/kel_id tidak diisi sehingga baris tidak muncul di rekap maupun daftar kelurahan",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/stunting/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/stunting",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "nik",
        "name",
        "jk",
        "tgl_lahir",
        "bb_lahir",
        "tb_lahir",
        "nama_ortu",
        "prov",
        "kota",
        "kec",
        "puskesmas",
        "desa",
        "posyandu",
        "rt",
        "rw",
        "alamat",
        "usia_saat_ukur",
        "tanggal_pengukuran",
        "berat",
        "tinggi",
        "bb_u",
        "tb_u",
        "bb_tb",
        "naik_bb"
      ],
      "opsional": [],
      "ringkas": "ubah baris (panggil edit/{id} dulu)",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/stunting",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus baris — edit/{id} dulu, minta konfirmasi pengguna",
      "balasan": "class is-primary (confirmClose) | is-danger",
      "konfirmasi": "edit"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/stunting/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris balita (`stunting2.id`) untuk baris yang dibentangkan di boks Kelurahan",
      "balasan": "objek baris"
    },
    "getWilayah": {
      "method": "GET",
      "uri": "/sdi/stunting/getWilayah/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "nama kecamatan {id} dan daftar nama kelurahannya, sumber dropdown Kec dan Desa/Kel di webgrid",
      "balasan": "{kecamatan:[nama], kelurahan:[nama, …]}"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/stunting",
      "body": {
        "cmd": "save",
        "data": {
          "id": "<kec_id>",
          "data": "[[24 sel urut kolom grid: nik, nama, jk, tgl_lahir, …, naik_bb], …]"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan massal baris webgrid ke kecamatan data.id, upsert per NIK setelah seluruh batch divalidasi (satu baris salah = semua batal); RUSAK saat ini: validasi mengunci provinsi 'KALIMANTAN TIMUR'/kabupaten 'KUTAI KARTANEGARA' dan `trim($row)[15]` melempar TypeError di PHP 8; tanpa cek penugasan",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} | galat 'ERROR:<Kolom> baris ke=N …' | {class:'error', notification}"
    },
    "validate": {
      "method": "GET",
      "uri": "/sdi/stunting/validate",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper validasi milik save yang ikut terbuka sebagai cmd karena public; bila dipanggil langsung selalu gagal (ArgumentCountError) — jangan dipanggil",
      "balasan": "galat 500"
    },
    "saveStatus": {
      "method": "POST",
      "uri": "/sdi/instance_rekapkel",
      "body": {
        "cmd": "saveStatus",
        "data": {
          "id": "<stunting2.id>",
          "status": "pending|valid|invalid"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "ubah status verifikasi satu balita dan isi verify_at (dipakai badge status boks Kelurahan); tidak memeriksa role maupun penugasan",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Status berhasil disimpan.'} | {class:'error', notification}"
    }
  },
  "field": [
    {
      "name": "nik",
      "type": "text",
      "label": "NIK",
      "required": true
    },
    {
      "name": "name",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "jk",
      "type": "select",
      "label": "Jenis Kelamin",
      "required": true,
      "options": {
        "L": "Laki - Laki",
        "P": "Perempuan"
      }
    },
    {
      "name": "tgl_lahir",
      "type": "date",
      "label": "Tanggal Lahir",
      "required": true
    },
    {
      "name": "bb_lahir",
      "type": "number",
      "label": "BB Lahir",
      "required": true
    },
    {
      "name": "tb_lahir",
      "type": "number",
      "label": "TB Lahir",
      "required": true
    },
    {
      "name": "nama_ortu",
      "type": "text",
      "label": "Nama Ortu",
      "required": true
    },
    {
      "name": "prov",
      "type": "text",
      "label": "Provinsi",
      "required": true
    },
    {
      "name": "kota",
      "type": "text",
      "label": "Kota",
      "required": true
    },
    {
      "name": "kec",
      "type": "text",
      "label": "Kecamatan",
      "required": true
    },
    {
      "name": "puskesmas",
      "type": "text",
      "label": "Puskesmas",
      "required": true
    },
    {
      "name": "desa",
      "type": "text",
      "label": "Desa",
      "required": true
    },
    {
      "name": "posyandu",
      "type": "text",
      "label": "Posyandu",
      "required": true
    },
    {
      "name": "rt",
      "type": "text",
      "label": "RT",
      "required": true
    },
    {
      "name": "rw",
      "type": "text",
      "label": "RW",
      "required": true
    },
    {
      "name": "alamat",
      "type": "textarea",
      "label": "Alamat",
      "required": true
    },
    {
      "name": "usia_saat_ukur",
      "type": "text",
      "label": "Usia Saat Ukur",
      "required": true
    },
    {
      "name": "tanggal_pengukuran",
      "type": "date",
      "label": "Tanggal Pengukuran",
      "required": true
    },
    {
      "name": "berat",
      "type": "number",
      "label": "Berat",
      "required": true
    },
    {
      "name": "tinggi",
      "type": "number",
      "label": "Tinggi",
      "required": true
    },
    {
      "name": "bb_u",
      "type": "text",
      "label": "BB/U",
      "required": true
    },
    {
      "name": "tb_u",
      "type": "text",
      "label": "TB/U",
      "required": true
    },
    {
      "name": "bb_tb",
      "type": "text",
      "label": "BB/TB",
      "required": true
    },
    {
      "name": "naik_bb",
      "type": "text",
      "label": "Naik BB",
      "required": true
    }
  ],
  "alur": {
    "tambah": [
      "fields",
      "add"
    ],
    "ubah": [
      "table",
      "edit",
      "update"
    ],
    "hapus": [
      "table",
      "edit",
      "del"
    ],
    "rincian": [
      "table",
      "detail"
    ]
  }
}
```
<!-- manifest:mvc:stunting end -->
