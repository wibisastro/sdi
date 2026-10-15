# Manifest API — sdi/p3kebnba v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "p3kebnba",
  "judul": "P3KE BNBA",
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

Dokumen MVC ini: `/sdi/p3kebnba/artefak` (konteks) · `/sdi/p3kebnba/artefak/manifes` (kontrak API) · `/sdi/p3kebnba/artefak/rilis` (riwayat) · `/sdi/p3kebnba/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:p3kebnba start -->
### p3kebnba — P3KE BNBA

Konteks: Data tematik P3KE (Pensasaran Percepatan Penghapusan Kemiskinan Ekstrem) BNBA per individu: rekap penerima bansos (BPNT, BPUM, BST, PKH, Sembako, Prakerja, KUR — Ya/Tidak) berjenjang kabupaten → kecamatan → kelurahan dari tabel `p3ke_bnba` dan entri massal per kelurahan. `table` menyimpan id wilayah ke sesi; `add`, `save`, `getWilayahWebgrid` memakai wilayah sesi itu, jadi panggil `instance_p3kebnba_kel/table/{scroll}/{kel_id}` lebih dulu. Login member cukup — tidak ada gerbang penugasan. (narasi: `…/p3kebnba/artefak`). Pola P1 + M2 + M3 + M4 + P4; tabel `p3ke_bnba`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/p3kebnba/fields | — | array field | definisi field form (json/p3kebnba.json); field pertama cmd |
| count | GET | /sdi/p3kebnba/count/{id} | wajib: id | {totalRecord} | jumlah seluruh baris `p3ke_bnba` (tidak tersaring wilayah); id selalu 0 |
| table | GET | /sdi/p3kebnba/table/{scroll}/{id} | wajib: scroll, id | array baris (kab/kec: {program}_ya/{program}_tidak per program; kel: {id, nik, nama}) / {data:'empty', level:'1'} | rekap penerima bansos lewat alias: `/sdi/instance_p3kebnba_kab/table/{scroll}/0` (per kecamatan), `instance_p3kebnba_kec/table/{scroll}/{kec_id}` (per kelurahan), `instance_p3kebnba_kel/table/{scroll}/{kel_id}` (daftar id, nik, nama); sekaligus menyimpan id ke sesi sebagai konteks wilayah add/save |
| add | POST | `{cmd:'add', individu_id, kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, padan_dukcapil, nik, nama, tgl_lahir, jenis_kelamin, alamat, hubungan_kk, status_kawin, pekerjaan, status_pekerjaan, pendidikan, usia, kelompok_usia, bpnt, bpum, bst, pkh, sembako, prakerja, kur}` → /sdi/p3kebnba | wajib: individu_id, kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, padan_dukcapil, nik, nama, tgl_lahir, jenis_kelamin, alamat, hubungan_kk, status_kawin, pekerjaan, status_pekerjaan, pendidikan, usia, kelompok_usia, bpnt, bpum, bst, pkh, sembako, prakerja, kur | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah satu individu lewat form; wilayah_id/kec_id/kel_id/provinsi/kabupaten/kecamatan/kelurahan diisi server dari wilayah sesi (buka daftar kelurahan dulu, bila tidak kolom wilayah kosong) |
| edit | GET | /sdi/p3kebnba/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, individu_id, kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, padan_dukcapil, nik, nama, tgl_lahir, jenis_kelamin, alamat, hubungan_kk, status_kawin, pekerjaan, status_pekerjaan, pendidikan, usia, kelompok_usia, bpnt, bpum, bst, pkh, sembako, prakerja, kur}` → /sdi/p3kebnba | wajib: id, individu_id, kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, padan_dukcapil, nik, nama, tgl_lahir, jenis_kelamin, alamat, hubungan_kk, status_kawin, pekerjaan, status_pekerjaan, pendidikan, usia, kelompok_usia, bpnt, bpum, bst, pkh, sembako, prakerja, kur | class is-info | ubah baris (panggil edit/{id} dulu) |
| del | POST | `{cmd:'del', id}` → /sdi/p3kebnba | wajib: id | class is-primary (confirmClose) / is-danger | hapus baris — edit/{id} dulu, minta konfirmasi pengguna; panggil `edit` dulu, minta konfirmasi pengguna |
| detail | GET | /sdi/p3kebnba/detail/{id} | wajib: id | objek baris | satu baris (`p3ke_bnba.id`) untuk baris yang dibentangkan di boks Kelurahan |
| save | POST | `{cmd:'save', data}` → /sdi/p3kebnba | wajib: data | {class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} / {class:'error', notification} | simpan massal baris webgrid (31 kolom) ke kelurahan pada sesi; kolom provinsi–kelurahan diambil dari wilayah sesi, bukan dari grid; upsert per NIK (kolom ke-14); tanpa validasi isi, tanpa trim, tanpa cek penugasan |
| getWilayahWebgrid | GET | /sdi/p3kebnba/getWilayahWebgrid | — | {kecamatan:[nama], kelurahan:[nama]} | nama kecamatan & kelurahan dari wilayah sesi (harus kelurahan) sebagai pilihan tunggal dropdown webgrid; tanpa argumen |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **rincian** table → detail.

Field form (* = wajib): individu_id* number · kode_dagri* number · desil_kesejahteraan* number · persentil* number · prioritas_verval* select (Normal, NIK Duplikat) · pemutakhiran* number · padan_dukcapil* select (Padan, Tidak) · nik* text · nama* text · tgl_lahir* date · jenis_kelamin* select (Laki - Laki, Perempuan) · alamat* textarea · hubungan_kk* select (Anak, Kepala Keluarga, Istri/Suami) · status_kawin* select (Kawin, Belum Kawin, Cerai Mati) · pekerjaan* select (Tidak/Belum Bekerja, Wiraswasta, Pekerja Lepas, Pegawai Swasta, Petani, Pedagang) · status_pekerjaan* select (Kosong, Pekerja Bebas, Buruh/Karyawan/Pegawai, Berusaha Sendiri, Berusaha dibant) · pendidikan* select (Tidak/Belum Sekolah, Masih SD/Sederajat, Tamat SD/Sederajat, Masih SLTP/Sederaja) · usia* number · kelompok_usia* textarea · bpnt* select (Ya, Tidak) · bpum* select (Ya, Tidak) · bst* select (Ya, Tidak) · pkh* select (Ya, Tidak) · sembako* select (Ya, Tidak) · prakerja* select (Ya, Tidak) · kur* select (Ya, Tidak)

```json manifest
{
  "mvc": "p3kebnba",
  "judul": "P3KE BNBA",
  "pola": [
    "P1",
    "M2",
    "M3",
    "M4",
    "P4"
  ],
  "tabel": "p3ke_bnba",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Data tematik P3KE (Pensasaran Percepatan Penghapusan Kemiskinan Ekstrem) BNBA per individu: rekap penerima bansos (BPNT, BPUM, BST, PKH, Sembako, Prakerja, KUR — Ya/Tidak) berjenjang kabupaten → kecamatan → kelurahan dari tabel `p3ke_bnba` dan entri massal per kelurahan. `table` menyimpan id wilayah ke sesi; `add`, `save`, `getWilayahWebgrid` memakai wilayah sesi itu, jadi panggil `instance_p3kebnba_kel/table/{scroll}/{kel_id}` lebih dulu. Login member cukup — tidak ada gerbang penugasan.",
  "menu": "",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/p3kebnba/fields",
      "ringkas": "definisi field form (json/p3kebnba.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/p3kebnba/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh baris `p3ke_bnba` (tidak tersaring wilayah); id selalu 0",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/p3kebnba/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "rekap penerima bansos lewat alias: `/sdi/instance_p3kebnba_kab/table/{scroll}/0` (per kecamatan), `instance_p3kebnba_kec/table/{scroll}/{kec_id}` (per kelurahan), `instance_p3kebnba_kel/table/{scroll}/{kel_id}` (daftar id, nik, nama); sekaligus menyimpan id ke sesi sebagai konteks wilayah add/save",
      "balasan": "array baris (kab/kec: {program}_ya/{program}_tidak per program; kel: {id, nik, nama}) / {data:'empty', level:'1'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/p3kebnba",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "individu_id",
        "kode_dagri",
        "desil_kesejahteraan",
        "persentil",
        "prioritas_verval",
        "pemutakhiran",
        "padan_dukcapil",
        "nik",
        "nama",
        "tgl_lahir",
        "jenis_kelamin",
        "alamat",
        "hubungan_kk",
        "status_kawin",
        "pekerjaan",
        "status_pekerjaan",
        "pendidikan",
        "usia",
        "kelompok_usia",
        "bpnt",
        "bpum",
        "bst",
        "pkh",
        "sembako",
        "prakerja",
        "kur"
      ],
      "opsional": [],
      "ringkas": "tambah satu individu lewat form; wilayah_id/kec_id/kel_id/provinsi/kabupaten/kecamatan/kelurahan diisi server dari wilayah sesi (buka daftar kelurahan dulu, bila tidak kolom wilayah kosong)",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/p3kebnba/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/p3kebnba",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "individu_id",
        "kode_dagri",
        "desil_kesejahteraan",
        "persentil",
        "prioritas_verval",
        "pemutakhiran",
        "padan_dukcapil",
        "nik",
        "nama",
        "tgl_lahir",
        "jenis_kelamin",
        "alamat",
        "hubungan_kk",
        "status_kawin",
        "pekerjaan",
        "status_pekerjaan",
        "pendidikan",
        "usia",
        "kelompok_usia",
        "bpnt",
        "bpum",
        "bst",
        "pkh",
        "sembako",
        "prakerja",
        "kur"
      ],
      "opsional": [],
      "ringkas": "ubah baris (panggil edit/{id} dulu)",
      "balasan": "class is-info"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/p3kebnba",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "hapus baris — edit/{id} dulu, minta konfirmasi pengguna",
      "balasan": "class is-primary (confirmClose) / is-danger",
      "konfirmasi": "edit"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/p3kebnba/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris (`p3ke_bnba.id`) untuk baris yang dibentangkan di boks Kelurahan",
      "balasan": "objek baris"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/p3kebnba",
      "body": {
        "cmd": "save",
        "data": "[[31 sel urut kolom grid], …]"
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan massal baris webgrid (31 kolom) ke kelurahan pada sesi; kolom provinsi–kelurahan diambil dari wilayah sesi, bukan dari grid; upsert per NIK (kolom ke-14); tanpa validasi isi, tanpa trim, tanpa cek penugasan",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} / {class:'error', notification}"
    },
    "getWilayahWebgrid": {
      "method": "GET",
      "uri": "/sdi/p3kebnba/getWilayahWebgrid",
      "wajib": [],
      "ringkas": "nama kecamatan & kelurahan dari wilayah sesi (harus kelurahan) sebagai pilihan tunggal dropdown webgrid; tanpa argumen",
      "balasan": "{kecamatan:[nama], kelurahan:[nama]}"
    }
  },
  "field": [
    {
      "name": "individu_id",
      "type": "number",
      "label": "ID Individu",
      "required": true
    },
    {
      "name": "kode_dagri",
      "type": "number",
      "label": "Kode Kemdagri",
      "required": true
    },
    {
      "name": "desil_kesejahteraan",
      "type": "number",
      "label": "Desil Kesejahteraan",
      "required": true
    },
    {
      "name": "persentil",
      "type": "number",
      "label": "Persentil",
      "required": true
    },
    {
      "name": "prioritas_verval",
      "type": "select",
      "label": "Prioritas Verval",
      "required": true,
      "options": {
        "Normal": "Normal",
        "NIK Duplikat": "NIK Duplikat"
      }
    },
    {
      "name": "pemutakhiran",
      "type": "number",
      "label": "Tahun Pemutakhiran",
      "required": true
    },
    {
      "name": "padan_dukcapil",
      "type": "select",
      "label": "Padan Dukcapil",
      "required": true,
      "options": {
        "Padan": "Padan",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "nik",
      "type": "text",
      "label": "NIK",
      "required": true
    },
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "tgl_lahir",
      "type": "date",
      "label": "Tanggal Lahir",
      "required": true
    },
    {
      "name": "jenis_kelamin",
      "type": "select",
      "label": "Jenis Kelamin",
      "required": true,
      "options": {
        "Laki - Laki": "Laki - Laki",
        "Perempuan": "Perempuan"
      }
    },
    {
      "name": "alamat",
      "type": "textarea",
      "label": "Alamat",
      "required": true
    },
    {
      "name": "hubungan_kk",
      "type": "select",
      "label": "Hubungan KK",
      "required": true,
      "options": {
        "Anak": "Anak",
        "Kepala Keluarga": "Kepala Keluarga",
        "Istri/Suami": "Istri/Suami"
      }
    },
    {
      "name": "status_kawin",
      "type": "select",
      "label": "Status Kawin",
      "required": true,
      "options": {
        "Kawin": "Kawin",
        "Belum Kawin": "Belum Kawin",
        "Cerai Mati": "Cerai Mati"
      }
    },
    {
      "name": "pekerjaan",
      "type": "select",
      "label": "Pekerjaan",
      "required": true,
      "options": {
        "Tidak/Belum Bekerja": "Tidak/Belum Bekerja",
        "Wiraswasta": "Wiraswasta",
        "Pekerja Lepas": "Pekerja Lepas",
        "Pegawai Swasta": "Pegawai Swasta",
        "Petani": "Petani",
        "Pedagang": "Pedagang",
        "Pensiunan": "Pensiunan",
        "Nelayan": "Nelayan",
        "PNS/TNI/Polri": "PNS/TNI/Polri"
      }
    },
    {
      "name": "status_pekerjaan",
      "type": "select",
      "label": "Status Pekerjaan",
      "required": true,
      "options": {
        "Kosong": "Kosong",
        "Pekerja Bebas": "Pekerja Bebas",
        "Buruh/Karyawan/Pegawai": "Buruh/Karyawan/Pegawai",
        "Berusaha Sendiri": "Berusaha Sendiri",
        "Berusaha dibantu Buruh Tetap/Dibayar": "Berusaha dibantu Buruh Tetap/Dibayar",
        "Pekerja Keluarga/Tidak Dibayar": "Pekerja Keluarga/Tidak Dibayar"
      }
    },
    {
      "name": "pendidikan",
      "type": "select",
      "label": "Pendidikan",
      "required": true,
      "options": {
        "Tidak/Belum Sekolah": "Tidak/Belum Sekolah",
        "Masih SD/Sederajat": "Masih SD/Sederajat",
        "Tamat SD/Sederajat": "Tamat SD/Sederajat",
        "Masih SLTP/Sederajat": "Masih SLTP/Sederajat",
        "Tamat SLTP/Sederajat": "Tamat SLTP/Sederajat",
        "Masih SLTA/Sederajat": "Masih SLTA/Sederajat",
        "Tamat SLTA/Sederajat": "Tamat SLTA/Sederajat"
      }
    },
    {
      "name": "usia",
      "type": "number",
      "label": "Usia",
      "required": true
    },
    {
      "name": "kelompok_usia",
      "type": "textarea",
      "label": "Kelompok Usia",
      "required": true
    },
    {
      "name": "bpnt",
      "type": "select",
      "label": "Penerima BPNT",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "bpum",
      "type": "select",
      "label": "Penerima BPUM",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "bst",
      "type": "select",
      "label": "Penerima BST",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "pkh",
      "type": "select",
      "label": "Penerima PKH",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "sembako",
      "type": "select",
      "label": "Penerima Sembako",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "prakerja",
      "type": "select",
      "label": "Penerima Prakerja",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "kur",
      "type": "select",
      "label": "Penerima KUR",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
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
<!-- manifest:mvc:p3kebnba end -->
