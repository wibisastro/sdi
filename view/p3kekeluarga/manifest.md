# Manifest API — sdi/p3kekeluarga v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "p3kekeluarga",
  "judul": "P3KE BNBA Keluarga",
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

Dokumen MVC ini: `/sdi/p3kekeluarga/artefak` (konteks) · `/sdi/p3kekeluarga/artefak/manifes` (kontrak API) · `/sdi/p3kekeluarga/artefak/rilis` (riwayat) · `/sdi/p3kekeluarga/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:p3kekeluarga start -->
### p3kekeluarga — P3KE BNBA Keluarga

Konteks: Data tematik P3KE (Pensasaran Percepatan Penghapusan Kemiskinan Ekstrem) BNBA per keluarga (kepala keluarga): rekap penerima bansos (BPNT, BPUM, BST, PKH, Sembako, Prakerja, KUR — Ya/Tidak) berjenjang kabupaten → kecamatan → kelurahan dari tabel `p3ke_keluarga` dan entri massal per kelurahan. `table` menyimpan id wilayah ke sesi; `add`, `save`, `getWilayahWebgrid` memakai wilayah sesi itu, jadi panggil `instance_p3kekeluarga_kel/table/{scroll}/{kel_id}` lebih dulu. Login member cukup — tidak ada gerbang penugasan. (narasi: `…/p3kekeluarga/artefak`). Pola P1 + M2 + M3 + M4 + P4; tabel `p3ke_keluarga`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/p3kekeluarga/fields | — | array field | definisi field form (json/p3kekeluarga.json); field pertama cmd |
| count | GET | /sdi/p3kekeluarga/count/{id} | wajib: id | {totalRecord} | jumlah seluruh baris `p3ke_keluarga` (tidak tersaring wilayah); id selalu 0 |
| table | GET | /sdi/p3kekeluarga/table/{scroll}/{id} | wajib: scroll, id | array baris (kab/kec: {program}_ya/{program}_tidak per program; kel: {id, nik, nama}) | {data:'empty', level:'1'} | rekap penerima bansos lewat alias: `/sdi/instance_p3kekeluarga_kab/table/{scroll}/0` (per kecamatan), `instance_p3kekeluarga_kec/table/{scroll}/{kec_id}` (per kelurahan), `instance_p3kekeluarga_kel/table/{scroll}/{kel_id}` (daftar id, nik, nama); sekaligus menyimpan id ke sesi sebagai konteks wilayah add/save |
| add | POST | `{cmd:'add', kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, nik, nama, nik_padan_kemdagri, tgl_lahir, jenis_kelamin, alamat, status_kawin, pekerjaan, status_pekerjaan, pendidikan, kepemilikan_rumah, memiliki_simpanan, jenis_atap, kualitas_atap, jenis_dinding, kualitas_dinding, jenis_lantai, kualitas_lantai, sumber_penerangan, daya_listrik, bahan_bakar, sumber_air_minum, fasilitas_bab, resiko_stunting, bpnt, bpum, bst, pkh, sembako, prakerja, kur}` → /sdi/p3kekeluarga | wajib: kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, nik, nama, nik_padan_kemdagri, tgl_lahir, jenis_kelamin, alamat, status_kawin, pekerjaan, status_pekerjaan, pendidikan, kepemilikan_rumah, memiliki_simpanan, jenis_atap, kualitas_atap, jenis_dinding, kualitas_dinding, jenis_lantai, kualitas_lantai, sumber_penerangan, daya_listrik, bahan_bakar, sumber_air_minum, fasilitas_bab, resiko_stunting, bpnt, bpum, bst, pkh, sembako, prakerja, kur | class is-primary + id (422 is-warning bila kolom wajib kosong) | tambah satu keluarga (kepala keluarga) lewat form; wilayah_id/kec_id/kel_id/provinsi/kabupaten/kecamatan/kelurahan diisi server dari wilayah sesi (buka daftar kelurahan dulu, bila tidak kolom wilayah kosong) |
| edit | GET | /sdi/p3kekeluarga/edit/{id} | wajib: id | objek baris | satu baris — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, nik, nama, nik_padan_kemdagri, tgl_lahir, jenis_kelamin, alamat, status_kawin, pekerjaan, status_pekerjaan, pendidikan, kepemilikan_rumah, memiliki_simpanan, jenis_atap, kualitas_atap, jenis_dinding, kualitas_dinding, jenis_lantai, kualitas_lantai, sumber_penerangan, daya_listrik, bahan_bakar, sumber_air_minum, fasilitas_bab, resiko_stunting, bpnt, bpum, bst, pkh, sembako, prakerja, kur}` → /sdi/p3kekeluarga | wajib: id, kode_dagri, desil_kesejahteraan, persentil, prioritas_verval, pemutakhiran, nik, nama, nik_padan_kemdagri, tgl_lahir, jenis_kelamin, alamat, status_kawin, pekerjaan, status_pekerjaan, pendidikan, kepemilikan_rumah, memiliki_simpanan, jenis_atap, kualitas_atap, jenis_dinding, kualitas_dinding, jenis_lantai, kualitas_lantai, sumber_penerangan, daya_listrik, bahan_bakar, sumber_air_minum, fasilitas_bab, resiko_stunting, bpnt, bpum, bst, pkh, sembako, prakerja, kur | class is-info | ubah baris (panggil edit/{id} dulu) |
| del | POST | `{cmd:'del', id}` → /sdi/p3kekeluarga | wajib: id | class is-primary (confirmClose) | is-danger | hapus baris — edit/{id} dulu, minta konfirmasi pengguna; panggil `edit` dulu, minta konfirmasi pengguna |
| detail | GET | /sdi/p3kekeluarga/detail/{id} | wajib: id | objek baris | satu baris (`p3ke_keluarga.id`) untuk baris yang dibentangkan di boks Kelurahan |
| save | POST | `{cmd:'save', data}` → /sdi/p3kekeluarga | wajib: data | {class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} | {class:'error', notification} | simpan massal baris webgrid (41 kolom) ke kelurahan pada sesi; kolom provinsi–kelurahan diambil dari wilayah sesi, bukan dari grid; upsert per NIK (kolom ke-13); tanpa validasi isi, tanpa trim, tanpa cek penugasan |
| getWilayahWebgrid | GET | /sdi/p3kekeluarga/getWilayahWebgrid | — | {kecamatan:[nama], kelurahan:[nama]} | nama kecamatan & kelurahan dari wilayah sesi (harus kelurahan) sebagai pilihan tunggal dropdown webgrid; tanpa argumen |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **rincian** table → detail.

Field form (* = wajib): kode_dagri* number · desil_kesejahteraan* number · persentil* number · prioritas_verval* select (Normal, NIK Duplikat) · pemutakhiran* number · nik* text · nama* text · nik_padan_kemdagri* select (Padan, Tidak Padan) · tgl_lahir* date · jenis_kelamin* select (Laki - Laki, Perempuan) · alamat* textarea · status_kawin* select (Kawin, Belum Kawin, Cerai Mati) · pekerjaan* select (Tidak/Belum Bekerja, Wiraswasta, Pekerja Lepas, Pegawai Swasta, Petani, Pedagang) · status_pekerjaan* select (Kosong, Pekerja Bebas, Buruh/Karyawan/Pegawai, Berusaha Sendiri, Berusaha dibant) · pendidikan* select (Tidak/Belum Sekolah, Masih SD/Sederajat, Tamat SD/Sederajat, Masih SLTP/Sederaja) · kepemilikan_rumah* select (Milik Sendiri, Bebas Sewa/Menumpang, Kontrak/Sewa, Dinas, Lainnya) · memiliki_simpanan* select (Ya, Tidak) · jenis_atap* select (Asbes/Seng, Kayu/Sirap, Genteng, Beton, Lainnya) · kualitas_atap* select (Kosong, Bagus/Kualitas Tinggi, Jelek/Kualitas Rendah) · jenis_dinding* select (Lainnya, Kayu/Papan, Seng, Tembok) · kualitas_dinding* select (Kosong, Bagus/Kualitas Tinggi, Jelek/Kualitas Rendah) · jenis_lantai* select (Kayu/Papan, Semen, Keramik/Granit/Marmer/Ubin/Tegel/Teraso) · kualitas_lantai* select (Kosong, Bagus/Kualitas Tinggi, Jelek/Kualitas Rendah) · sumber_penerangan* select (Listrik PLN meteran, Listrik PLN non meteran, Listrik non-PLN, Bukan listrik) · daya_listrik* select (Kosong, > 900 watt, =< 900 watt) · bahan_bakar* select (Arang/Kayu, Listrik/Gas) · sumber_air_minum* select (Air Permukaan (Sungai, Danau, dll), Sumur Terlindung, Sumur Tidak Terlindung, Su) · fasilitas_bab* select (Milik sendiri, Umum/Bersama, Lainnya) · resiko_stunting* select (Bukan Target Sasaran, Tidak Beresiko Stunting, Beresiko Stunting) · bpnt* select (Ya, Tidak) · bpum* select (Ya, Tidak) · bst* select (Ya, Tidak) · pkh* select (Ya, Tidak) · sembako* select (Ya, Tidak) · prakerja* select (Ya, Tidak) · kur* select (Ya, Tidak)

```json manifest
{
  "mvc": "p3kekeluarga",
  "judul": "P3KE BNBA Keluarga",
  "pola": [
    "P1",
    "M2",
    "M3",
    "M4",
    "P4"
  ],
  "tabel": "p3ke_keluarga",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Data tematik P3KE (Pensasaran Percepatan Penghapusan Kemiskinan Ekstrem) BNBA per keluarga (kepala keluarga): rekap penerima bansos (BPNT, BPUM, BST, PKH, Sembako, Prakerja, KUR — Ya/Tidak) berjenjang kabupaten → kecamatan → kelurahan dari tabel `p3ke_keluarga` dan entri massal per kelurahan. `table` menyimpan id wilayah ke sesi; `add`, `save`, `getWilayahWebgrid` memakai wilayah sesi itu, jadi panggil `instance_p3kekeluarga_kel/table/{scroll}/{kel_id}` lebih dulu. Login member cukup — tidak ada gerbang penugasan.",
  "menu": "",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/p3kekeluarga/fields",
      "ringkas": "definisi field form (json/p3kekeluarga.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/p3kekeluarga/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah seluruh baris `p3ke_keluarga` (tidak tersaring wilayah); id selalu 0",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/p3kekeluarga/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "rekap penerima bansos lewat alias: `/sdi/instance_p3kekeluarga_kab/table/{scroll}/0` (per kecamatan), `instance_p3kekeluarga_kec/table/{scroll}/{kec_id}` (per kelurahan), `instance_p3kekeluarga_kel/table/{scroll}/{kel_id}` (daftar id, nik, nama); sekaligus menyimpan id ke sesi sebagai konteks wilayah add/save",
      "balasan": "array baris (kab/kec: {program}_ya/{program}_tidak per program; kel: {id, nik, nama}) | {data:'empty', level:'1'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/p3kekeluarga",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "kode_dagri",
        "desil_kesejahteraan",
        "persentil",
        "prioritas_verval",
        "pemutakhiran",
        "nik",
        "nama",
        "nik_padan_kemdagri",
        "tgl_lahir",
        "jenis_kelamin",
        "alamat",
        "status_kawin",
        "pekerjaan",
        "status_pekerjaan",
        "pendidikan",
        "kepemilikan_rumah",
        "memiliki_simpanan",
        "jenis_atap",
        "kualitas_atap",
        "jenis_dinding",
        "kualitas_dinding",
        "jenis_lantai",
        "kualitas_lantai",
        "sumber_penerangan",
        "daya_listrik",
        "bahan_bakar",
        "sumber_air_minum",
        "fasilitas_bab",
        "resiko_stunting",
        "bpnt",
        "bpum",
        "bst",
        "pkh",
        "sembako",
        "prakerja",
        "kur"
      ],
      "opsional": [],
      "ringkas": "tambah satu keluarga (kepala keluarga) lewat form; wilayah_id/kec_id/kel_id/provinsi/kabupaten/kecamatan/kelurahan diisi server dari wilayah sesi (buka daftar kelurahan dulu, bila tidak kolom wilayah kosong)",
      "balasan": "class is-primary + id (422 is-warning bila kolom wajib kosong)"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/p3kekeluarga/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/p3kekeluarga",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "kode_dagri",
        "desil_kesejahteraan",
        "persentil",
        "prioritas_verval",
        "pemutakhiran",
        "nik",
        "nama",
        "nik_padan_kemdagri",
        "tgl_lahir",
        "jenis_kelamin",
        "alamat",
        "status_kawin",
        "pekerjaan",
        "status_pekerjaan",
        "pendidikan",
        "kepemilikan_rumah",
        "memiliki_simpanan",
        "jenis_atap",
        "kualitas_atap",
        "jenis_dinding",
        "kualitas_dinding",
        "jenis_lantai",
        "kualitas_lantai",
        "sumber_penerangan",
        "daya_listrik",
        "bahan_bakar",
        "sumber_air_minum",
        "fasilitas_bab",
        "resiko_stunting",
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
      "uri": "/sdi/p3kekeluarga",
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
      "uri": "/sdi/p3kekeluarga/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris (`p3ke_keluarga.id`) untuk baris yang dibentangkan di boks Kelurahan",
      "balasan": "objek baris"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/p3kekeluarga",
      "body": {
        "cmd": "save",
        "data": "[[41 sel urut kolom grid], …]"
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan massal baris webgrid (41 kolom) ke kelurahan pada sesi; kolom provinsi–kelurahan diambil dari wilayah sesi, bukan dari grid; upsert per NIK (kolom ke-13); tanpa validasi isi, tanpa trim, tanpa cek penugasan",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} | {class:'error', notification}"
    },
    "getWilayahWebgrid": {
      "method": "GET",
      "uri": "/sdi/p3kekeluarga/getWilayahWebgrid",
      "wajib": [],
      "ringkas": "nama kecamatan & kelurahan dari wilayah sesi (harus kelurahan) sebagai pilihan tunggal dropdown webgrid; tanpa argumen",
      "balasan": "{kecamatan:[nama], kelurahan:[nama]}"
    }
  },
  "field": [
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
      "name": "nik_padan_kemdagri",
      "type": "select",
      "label": "NIK KK Padan Kemdagri",
      "required": true,
      "options": {
        "Padan": "Padan",
        "Tidak Padan": "Tidak Padan"
      }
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
      "name": "kepemilikan_rumah",
      "type": "select",
      "label": "Kepemilikan Rumah",
      "required": true,
      "options": {
        "Milik Sendiri": "Milik Sendiri",
        "Bebas Sewa/Menumpang": "Bebas Sewa/Menumpang",
        "Kontrak/Sewa": "Kontrak/Sewa",
        "Dinas": "Dinas",
        "Lainnya": "Lainnya"
      }
    },
    {
      "name": "memiliki_simpanan",
      "type": "select",
      "label": "Memiliki Simpanan Uang/Perhiasan/Ternak/Lainnya",
      "required": true,
      "options": {
        "Ya": "Ya",
        "Tidak": "Tidak"
      }
    },
    {
      "name": "jenis_atap",
      "type": "select",
      "label": "Jenis Atap",
      "required": true,
      "options": {
        "Asbes/Seng": "Asbes/Seng",
        "Kayu/Sirap": "Kayu/Sirap",
        "Genteng": "Genteng",
        "Beton": "Beton",
        "Lainnya": "Lainnya"
      }
    },
    {
      "name": "kualitas_atap",
      "type": "select",
      "label": "Kualitas Atap",
      "required": true,
      "options": {
        "Kosong": "Kosong",
        "Bagus/Kualitas Tinggi": "Bagus/Kualitas Tinggi",
        "Jelek/Kualitas Rendah": "Jelek/Kualitas Rendah"
      }
    },
    {
      "name": "jenis_dinding",
      "type": "select",
      "label": "Jenis Dinding",
      "required": true,
      "options": {
        "Lainnya": "Lainnya",
        "Kayu/Papan": "Kayu/Papan",
        "Seng": "Seng",
        "Tembok": "Tembok"
      }
    },
    {
      "name": "kualitas_dinding",
      "type": "select",
      "label": "Kualitas Dinding",
      "required": true,
      "options": {
        "Kosong": "Kosong",
        "Bagus/Kualitas Tinggi": "Bagus/Kualitas Tinggi",
        "Jelek/Kualitas Rendah": "Jelek/Kualitas Rendah"
      }
    },
    {
      "name": "jenis_lantai",
      "type": "select",
      "label": "Jenis Lantai",
      "required": true,
      "options": {
        "Kayu/Papan": "Kayu/Papan",
        "Semen": "Semen",
        "Keramik/Granit/Marmer/Ubin/Tegel/Teraso": "Keramik/Granit/Marmer/Ubin/Tegel/Teraso"
      }
    },
    {
      "name": "kualitas_lantai",
      "type": "select",
      "label": "Kualitas Lantai",
      "required": true,
      "options": {
        "Kosong": "Kosong",
        "Bagus/Kualitas Tinggi": "Bagus/Kualitas Tinggi",
        "Jelek/Kualitas Rendah": "Jelek/Kualitas Rendah"
      }
    },
    {
      "name": "sumber_penerangan",
      "type": "select",
      "label": "Sumber Penerangan",
      "required": true,
      "options": {
        "Listrik PLN meteran": "Listrik PLN meteran",
        "Listrik PLN non meteran": "Listrik PLN non meteran",
        "Listrik non-PLN": "Listrik non-PLN",
        "Bukan listrik": "Bukan listrik"
      }
    },
    {
      "name": "daya_listrik",
      "type": "select",
      "label": "Daya Listrik Terpasang",
      "required": true,
      "options": {
        "Kosong": "Kosong",
        "> 900 watt": "> 900 watt",
        "=< 900 watt": "=< 900 watt"
      }
    },
    {
      "name": "bahan_bakar",
      "type": "select",
      "label": "Bahan Bakar Memasak",
      "required": true,
      "options": {
        "Arang/Kayu": "Arang/Kayu",
        "Listrik/Gas": "Listrik/Gas"
      }
    },
    {
      "name": "sumber_air_minum",
      "type": "select",
      "label": "Sumber Air Minum",
      "required": true,
      "options": {
        "Air Permukaan (Sungai, Danau, dll)": "Air Permukaan (Sungai, Danau, dll)",
        "Sumur Terlindung": "Sumur Terlindung",
        "Sumur Tidak Terlindung": "Sumur Tidak Terlindung",
        "Sumur Bor": "Sumur Bor",
        "Air Kemasan/Isi Ulang": "Air Kemasan/Isi Ulang",
        "Lainnya": "Lainnya"
      }
    },
    {
      "name": "fasilitas_bab",
      "type": "select",
      "label": "Memiliki Fasilitas BAB",
      "required": true,
      "options": {
        "Milik sendiri": "Milik sendiri",
        "Umum/Bersama": "Umum/Bersama",
        "Lainnya": "Lainnya"
      }
    },
    {
      "name": "resiko_stunting",
      "type": "select",
      "label": "Resiko Stunting",
      "required": true,
      "options": {
        "Bukan Target Sasaran": "Bukan Target Sasaran",
        "Tidak Beresiko Stunting": "Tidak Beresiko Stunting",
        "Beresiko Stunting": "Beresiko Stunting"
      }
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
<!-- manifest:mvc:p3kekeluarga end -->
