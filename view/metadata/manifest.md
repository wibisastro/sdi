# Manifest API — sdi/metadata v1.1.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "metadata",
  "judul": "MetaData",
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

Dokumen MVC ini: `/sdi/metadata/artefak` (konteks) · `/sdi/metadata/artefak/manifes` (kontrak API) · `/sdi/metadata/artefak/rilis` (riwayat) · `/sdi/metadata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:metadata start -->
### metadata — MetaData

Konteks: Kelengkapan metadata daftar data (tabel `daftar_data`): instansi produsen, jenis, sifat, satuan, type angka/formula/pertumbuhan, periode, jadwal rilis, DCAT — lewat form, webgrid Tambah/Ubah massal, tab Terhapus (webmaster, memakai `datadelete`), riwayat & pulihkan, dan pembangkit KML spasial kombinasi/lingkaran/tematik. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/metadata/artefak`). Pola P1 + P4 + P6 + P6b + P7 + M2 + M4 + M6 + M7 + M9; tabel `daftar_data`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| fields | GET | /sdi/metadata/fields | — | array field | definisi field form (json/metadata.json); field pertama cmd |
| count | GET | /sdi/metadata/count/{id} | wajib: id | {totalRecord} | jumlah daftar data dengan saringan instansi & panel filter yang sama dengan table; id tidak dipakai (kirim 0) |
| table | GET | /sdi/metadata/table/{scroll}/{id} | wajib: scroll, id | array baris / {data:'empty'} | satu halaman {id, referensi_id, kodeindikator, nama, jenis, jenis_spasial, cara_hitung, formula, type, deskripsi, kata_kunci, lisensi, urusan_lama, urusan, opd, satuan}; login ber-instansi → hanya instansi konteks (portal bps semua); scroll disimpan di sesi |
| add | POST | `{cmd:'add', opd_id, nama, jenis, sifat_data_id, type, periode, jadwal_rilis, referensi_id, data_formula_id, kodeindikator, jenis_spasial, satuan_id, pertumbuhan_id, formula, prioritas, cara_hitung, deskripsi, kata_kunci, lisensi, tingkat_produsen, kontak_nama, kontak_email, tanggal_terbit, urusan_id}` → /sdi/metadata | wajib: opd_id, nama, jenis, sifat_data_id, type, periode, jadwal_rilis, referensi_id, data_formula_id; opsional: kodeindikator, jenis_spasial, satuan_id, pertumbuhan_id, formula, prioritas, cara_hitung, deskripsi, kata_kunci, lisensi, tingkat_produsen, kontak_nama, kontak_email, tanggal_terbit, urusan_id | {class:'is-primary', id} / 422 is-warning bila kolom wajib kosong | tambah daftar data + metadata (periode_tahun = tahun aktif, jenis_spasial default polygon) dan catat ke history_metadata; referensi_id dan data_formula_id dikirim sebagai array id (boleh []) — bila tidak dikirim implode gagal (500); tidak memeriksa role |
| edit | GET | /sdi/metadata/edit/{id} | wajib: id | objek baris | satu baris daftar_data untuk form ubah; data_formula_id dikembalikan sebagai array — tampilkan ke pengguna sebelum update/del; **konfirmasi** sebelum ubah/hapus |
| update | POST | `{cmd:'update', id, opd_id, nama, jenis, sifat_data_id, type, periode, jadwal_rilis, referensi_id, data_formula_id, kodeindikator, jenis_spasial, satuan_id, pertumbuhan_id, formula, prioritas, cara_hitung, deskripsi, kata_kunci, lisensi, tingkat_produsen, kontak_nama, kontak_email, tanggal_terbit, urusan_id}` → /sdi/metadata | wajib: id, opd_id, nama, jenis, sifat_data_id, type, periode, jadwal_rilis, referensi_id, data_formula_id; opsional: kodeindikator, jenis_spasial, satuan_id, pertumbuhan_id, formula, prioritas, cara_hitung, deskripsi, kata_kunci, lisensi, tingkat_produsen, kontak_nama, kontak_email, tanggal_terbit, urusan_id | {class:'is-info'} | ubah seluruh metadata satu daftar data (panggil edit/{id} dulu); kolom yang tidak dikirim menjadi kosong; perubahan dicatat ke history_metadata; tidak memeriksa role |
| del | POST | `{cmd:'del', id}` → /sdi/metadata | wajib: id | {class:'is-primary', callback:'confirmClose', id} / {class:'danger', notification:'Error Log History: …'} | DESTRUKTIF: salin baris ke history_daftar_data lalu hapus dari daftar_data (pulihkan lewat datadelete, webmaster); tidak memeriksa role — tampilkan edit/{id} dan minta konfirmasi; panggil `edit` dulu, minta konfirmasi pengguna |
| getDaftarData | GET | /sdi/metadata/getDaftarData | — | [{id, nama, portal}] | sumber dropdown daftar data lintas instansi (type selain pertumbuhan) untuk field Daftar Data, Pertumbuhan dan Data Formula |
| detail | GET | /sdi/metadata/detail/{id} | wajib: id | objek detail | kartu metadata satu daftar data (id = daftar_data.id) termasuk DCAT, satuan+rekap, sifat, definisi standar, pembuat/pengubah; referensi sebagai daftar nama |
| getListCreateWebgrid | GET | /sdi/metadata/getListCreateWebgrid | — | {opd:[nama], satuan:[nama], referensi:[nama], urusan:[nama]} | opsi kolom webgrid Tambah: nama instansi (eselon2; hanya instansi konteks bila ada), satuan, referensi, urusan (level urusan) |
| getListEditWebgrid | GET | /sdi/metadata/getListEditWebgrid | — | {list:[[id, nama, null, formula, type, cara_hitung, opd, deskripsi, kata_kunci, lisensi], …], opd:[nama]} | isi awal webgrid Ubah dari halaman tabel terakhir (scroll di sesi) + opsi instansi |
| save | POST | `{cmd:'save', data}` → /sdi/metadata | wajib: data.type, data.data | {class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} / {class:'error', notification} | simpan massal webgrid; nama satuan/referensi/instansi dipetakan ke id (create: sifat Terbuka, type angka, periode tahunan; upsert per instansi+nama); validasi server dikomentari sehingga nilai tak dikenal tersimpan kosong, dan kolom urusan create dicari di tabel instansi (urusan_id salah); dicatat ke history_metadata; tanpa cek role |
| validate | GET | /sdi/metadata/validate | — | galat 500 | BUKAN endpoint: helper validasi baris webgrid (pemanggilannya di save dikomentari) yang ikut terbuka karena public; dipanggil langsung gagal (butuh 2 argumen) |
| getDataSpasialPoint | GET | /sdi/metadata/getDataSpasialPoint | — | [{id, nama, portal}] | daftar data Spasial jenis point instansi konteks yang sudah punya berkas KML di folder dokumen — pilihan titik pusat untuk spasial lingkaran |
| getDataSpasial | GET | /sdi/metadata/getDataSpasial | — | [{id, nama, portal}] | daftar data Spasial jenis polygon instansi konteks yang sudah punya berkas KML — pilihan untuk spasial kombinasi/tematik |
| getDataStatistik | GET | /sdi/metadata/getDataStatistik | — | [{id, nama, portal}] | daftar data non-Spasial instansi konteks yang sudah punya nilai di level kelurahan — pilihan data statistik untuk lingkaran/tematik |
| saveSpasialKombinasi | POST | `{cmd:'saveSpasialKombinasi', data}` → /sdi/metadata | wajib: data.id, data.row | {class:'success', notification:'Data Berhasil disimpan'} / {class:'error', notification} | set formula '#a+#b…' dan data_formula_id baris tujuan dari beberapa data spasial (peta gabungan); menulis daftar_data tanpa cek role dan tanpa catat riwayat |
| saveSpasialLingkaran | POST | `{cmd:'saveSpasialLingkaran', data}` → /sdi/metadata | wajib: data.id, data.statistikId, data.radius, data.row | array notifikasi [{class:'success' / 'warning' / 'danger', notification}] | set formula '#point+radius+(#stat…)' lalu bangkitkan KML lingkaran (32 titik) dari setiap titik KML sumber ke folder dokumen baris tujuan, menimpa berkas bernama sama; tanpa cek role |
| generateCircleCoordinates | GET | /sdi/metadata/generateCircleCoordinates | — | galat 500 | BUKAN endpoint: helper koordinat lingkaran untuk saveSpasialLingkaran yang ikut terbuka karena public; dipanggil langsung gagal (butuh 3 argumen) |
| generateColorOpacityGradation | GET | /sdi/metadata/generateColorOpacityGradation | — | galat 500 | BUKAN endpoint: helper gradasi opasitas warna untuk peta tematik; dipanggil langsung gagal (butuh 2 argumen) |
| searchFile | GET | /sdi/metadata/searchFile | — | galat 500 | BUKAN endpoint: helper pencocokan nama berkas KML; dipanggil langsung gagal (butuh 2 argumen) |
| saveSpasialTematikKelurahan | POST | `{cmd:'saveSpasialTematikKelurahan', data}` → /sdi/metadata | wajib: data.id, data.statistikId, data.row | array notifikasi [{class, notification:'Generate Spasial Kelurahan Berhasil' / galat}] | set formula tematik lalu bangkitkan KML per kelurahan berwarna (opasitas sesuai nilai statistik) ke folder dokumen baris tujuan, menimpa berkas lama; tanpa cek role |
| saveSpasialTematikKecamatan | POST | `{cmd:'saveSpasialTematikKecamatan', data}` → /sdi/metadata | wajib: data.id, data.statistikId, data.row | array notifikasi [{class, notification:'Generate Spasial Kecamatan Berhasil' / galat}] | bangkitkan KML tematik per kecamatan (opasitas sesuai nilai) + gabungan 0_0_kabupaten.kml ke folder dokumen baris tujuan, menimpa berkas lama; berbeda dari versi kelurahan, formula baris tujuan TIDAK diperbarui; tanpa cek role |
| bulk | GET | /sdi/metadata/bulk | — | [{id, nama, opd, jadwal_rilis, periode, type, formula, …, referensi:'nama,…'}] | seluruh metadata daftar data lintas instansi (tidak tersaring sifat/instansi — jangan dianggap data publik) diperkaya nama referensi, satuan, urusan, sifat, definisi, nama pembuat/pengubah; galat DB mencetak pesan lalu exit |
| getUrusanKategori | GET | /sdi/metadata/getUrusanKategori | — | [baris ref_urusan] | seluruh baris ref_urusan level kategori (dipakai opsi filter urusan) |
| getHistory | POST | `{cmd:'getHistory', data}` → /sdi/metadata | wajib: data.id | array riwayat | riwayat perubahan metadata satu daftar data (data.id = daftar_data.id), terbaru dulu |
| pulihkanHistory | POST | `{cmd:'pulihkanHistory', data}` → /sdi/metadata | wajib: data.history_id; opsional: data.versi | notifikasi | pulihkan metadata ke versi riwayat (data.history_id = history_metadata.id; versi 'sesudah' atau 'sebelum'); wajib login tetapi tidak memeriksa role admin; pemulihan dicatat sebagai riwayat baru; panggil `getHistory` dulu, minta konfirmasi pengguna |
| filterFields | GET | /sdi/metadata/filterFields | — | array elemen | definisi elemen panel filter (json/metadata_filter.json, M9) |
| filterApply | POST | `{cmd:'filterApply', data}` → /sdi/metadata | wajib: data | success | terapkan nilai filter ke sesi (M9) |
| filterReset | POST | `{cmd:'filterReset'}` → /sdi/metadata | — | success | hapus filter MVC ini (M9) |
| filterResetAll | POST | `{cmd:'filterResetAll'}` → /sdi/metadata | — | success | hapus semua filter global (M9) |
| filterReferensi | GET | /sdi/metadata/filterReferensi | — | [{id, nama}] | opsi elemen filter Referensi: seluruh ref_referensi (nama dibersihkan dari spasi/NBSP) |
| filterUrusan | GET | /sdi/metadata/filterUrusan | — | [{id, nama}] | opsi urusan level kategori (ref_urusan); tersedia tetapi tidak dipakai json filter MVC ini |
| filterReferensiData | GET | /sdi/metadata/filterReferensiData | — | galat / array kosong | BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterReferensi |
| filterUrusanData | GET | /sdi/metadata/filterUrusanData | — | galat / array kosong | BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterUrusan |

Alur: **tambah** fields → add · **ubah** table → edit → update · **hapus** table → edit → del · **riwayat** getHistory · **pulihkan** getHistory → pulihkanHistory · **rincian** table → detail · **pilihan** bulk · **filter** filterFields → filterApply → table → filterReset.

Field form (* = wajib): opd_id* gov2component (sumber: vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · tingkat_produsen* select (kabupaten|kecamatan; instansi kecamatan → selalu kecamatan) · kodeindikator text · nama* text · jenis* gov2component (sumber: vue/field-jenis.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · jenis_spasial gov2component (sumber: vue/field-jenis_spasial.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · referensi_id gov2component (sumber: vue/field-referensi_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · sifat_data_id* gov2component (sumber: vue/field-sifat_data_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · satuan_id gov2component (sumber: vue/field-satuan_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · type* gov2component (sumber: vue/field-type.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · pertumbuhan_id gov2component (sumber: vue/field-pertumbuhan_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · data_formula_id gov2component (sumber: vue/field-data_formula_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · formula gov2component (sumber: vue/field-formula.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · prioritas checkbox · cara_hitung textarea · deskripsi textarea · kata_kunci text · lisensi select (CC-BY-4.0, CC-BY-SA-4.0, CC0-1.0, ODbL-1.0) · kontak_nama text · kontak_email text · tanggal_terbit date · urusan_id gov2component (sumber: vue/field-urusan_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · periode* select (10 tahunan, 5 tahunan, 3 tahunan, tahunan, semesteran, caturwulanan, triwulanan,) · jadwal_rilis* select (Januari, Februari, Maret, April, Mei, Juni, Juli, Agustus, September, Oktober, N)

```json manifest
{
  "mvc": "metadata",
  "judul": "MetaData",
  "pola": [
    "P1",
    "P4",
    "P6",
    "P6b",
    "P7",
    "M2",
    "M4",
    "M6",
    "M7",
    "M9"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Kelengkapan metadata daftar data (tabel `daftar_data`): instansi produsen, jenis, sifat, satuan, type angka/formula/pertumbuhan, periode, jadwal rilis, DCAT — lewat form, webgrid Tambah/Ubah massal, tab Terhapus (webmaster, memakai `datadelete`), riwayat & pulihkan, dan pembangkit KML spasial kombinasi/lingkaran/tematik. Pemeriksaan login/role hanya di halaman `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "Perencanaan > Metadata (menu_all.xml — sidebar member/admin/webmaster; halaman hanya admin ke atas)",
  "cmd": {
    "fields": {
      "method": "GET",
      "uri": "/sdi/metadata/fields",
      "ringkas": "definisi field form (json/metadata.json); field pertama cmd",
      "balasan": "array field"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/metadata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data dengan saringan instansi & panel filter yang sama dengan table; id tidak dipakai (kirim 0)",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/metadata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman {id, referensi_id, kodeindikator, nama, jenis, jenis_spasial, cara_hitung, formula, type, deskripsi, kata_kunci, lisensi, urusan_lama, urusan, opd, satuan}; login ber-instansi → hanya instansi konteks (portal bps semua); scroll disimpan di sesi",
      "balasan": "array baris / {data:'empty'}"
    },
    "add": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "add"
      },
      "wajib": [
        "opd_id",
        "nama",
        "jenis",
        "sifat_data_id",
        "type",
        "periode",
        "jadwal_rilis",
        "referensi_id",
        "data_formula_id"
      ],
      "opsional": [
        "kodeindikator",
        "jenis_spasial",
        "satuan_id",
        "pertumbuhan_id",
        "formula",
        "prioritas",
        "cara_hitung",
        "deskripsi",
        "kata_kunci",
        "lisensi",
        "tingkat_produsen",
        "kontak_nama",
        "kontak_email",
        "tanggal_terbit",
        "urusan_id"
      ],
      "ringkas": "tambah daftar data + metadata (periode_tahun = tahun aktif, jenis_spasial default polygon) dan catat ke history_metadata; referensi_id dan data_formula_id dikirim sebagai array id (boleh []) — bila tidak dikirim implode gagal (500); tidak memeriksa role",
      "balasan": "{class:'is-primary', id} / 422 is-warning bila kolom wajib kosong"
    },
    "edit": {
      "method": "GET",
      "uri": "/sdi/metadata/edit/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "satu baris daftar_data untuk form ubah; data_formula_id dikembalikan sebagai array — tampilkan ke pengguna sebelum update/del",
      "balasan": "objek baris",
      "peran": "konfirmasi"
    },
    "update": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "update"
      },
      "wajib": [
        "id",
        "opd_id",
        "nama",
        "jenis",
        "sifat_data_id",
        "type",
        "periode",
        "jadwal_rilis",
        "referensi_id",
        "data_formula_id"
      ],
      "opsional": [
        "kodeindikator",
        "jenis_spasial",
        "satuan_id",
        "pertumbuhan_id",
        "formula",
        "prioritas",
        "cara_hitung",
        "deskripsi",
        "kata_kunci",
        "lisensi",
        "tingkat_produsen",
        "kontak_nama",
        "kontak_email",
        "tanggal_terbit",
        "urusan_id"
      ],
      "ringkas": "ubah seluruh metadata satu daftar data (panggil edit/{id} dulu); kolom yang tidak dikirim menjadi kosong; perubahan dicatat ke history_metadata; tidak memeriksa role",
      "balasan": "{class:'is-info'}"
    },
    "del": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "del"
      },
      "wajib": [
        "id"
      ],
      "ringkas": "DESTRUKTIF: salin baris ke history_daftar_data lalu hapus dari daftar_data (pulihkan lewat datadelete, webmaster); tidak memeriksa role — tampilkan edit/{id} dan minta konfirmasi",
      "balasan": "{class:'is-primary', callback:'confirmClose', id} / {class:'danger', notification:'Error Log History: …'}",
      "konfirmasi": "edit"
    },
    "getDaftarData": {
      "method": "GET",
      "uri": "/sdi/metadata/getDaftarData",
      "wajib": [],
      "ringkas": "sumber dropdown daftar data lintas instansi (type selain pertumbuhan) untuk field Daftar Data, Pertumbuhan dan Data Formula",
      "balasan": "[{id, nama, portal}]"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/metadata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu metadata satu daftar data (id = daftar_data.id) termasuk DCAT, satuan+rekap, sifat, definisi standar, pembuat/pengubah; referensi sebagai daftar nama",
      "balasan": "objek detail"
    },
    "getListCreateWebgrid": {
      "method": "GET",
      "uri": "/sdi/metadata/getListCreateWebgrid",
      "wajib": [],
      "ringkas": "opsi kolom webgrid Tambah: nama instansi (eselon2; hanya instansi konteks bila ada), satuan, referensi, urusan (level urusan)",
      "balasan": "{opd:[nama], satuan:[nama], referensi:[nama], urusan:[nama]}"
    },
    "getListEditWebgrid": {
      "method": "GET",
      "uri": "/sdi/metadata/getListEditWebgrid",
      "wajib": [],
      "ringkas": "isi awal webgrid Ubah dari halaman tabel terakhir (scroll di sesi) + opsi instansi",
      "balasan": "{list:[[id, nama, null, formula, type, cara_hitung, opd, deskripsi, kata_kunci, lisensi], …], opd:[nama]}"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "save",
        "data": {
          "type": "create|edit",
          "data": "create: [[jenis, urusan, nama, satuan, cara_hitung, referensi, opd, deskripsi, kata_kunci, lisensi], …] | edit: [[id, nama, -, formula, type, cara_hitung, opd, deskripsi, kata_kunci, lisensi], …]"
        }
      },
      "wajib": [
        "data.type",
        "data.data"
      ],
      "ringkas": "simpan massal webgrid; nama satuan/referensi/instansi dipetakan ke id (create: sifat Terbuka, type angka, periode tahunan; upsert per instansi+nama); validasi server dikomentari sehingga nilai tak dikenal tersimpan kosong, dan kolom urusan create dicari di tabel instansi (urusan_id salah); dicatat ke history_metadata; tanpa cek role",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} / {class:'error', notification}"
    },
    "validate": {
      "method": "GET",
      "uri": "/sdi/metadata/validate",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper validasi baris webgrid (pemanggilannya di save dikomentari) yang ikut terbuka karena public; dipanggil langsung gagal (butuh 2 argumen)",
      "balasan": "galat 500"
    },
    "getDataSpasialPoint": {
      "method": "GET",
      "uri": "/sdi/metadata/getDataSpasialPoint",
      "wajib": [],
      "ringkas": "daftar data Spasial jenis point instansi konteks yang sudah punya berkas KML di folder dokumen — pilihan titik pusat untuk spasial lingkaran",
      "balasan": "[{id, nama, portal}]"
    },
    "getDataSpasial": {
      "method": "GET",
      "uri": "/sdi/metadata/getDataSpasial",
      "wajib": [],
      "ringkas": "daftar data Spasial jenis polygon instansi konteks yang sudah punya berkas KML — pilihan untuk spasial kombinasi/tematik",
      "balasan": "[{id, nama, portal}]"
    },
    "getDataStatistik": {
      "method": "GET",
      "uri": "/sdi/metadata/getDataStatistik",
      "wajib": [],
      "ringkas": "daftar data non-Spasial instansi konteks yang sudah punya nilai di level kelurahan — pilihan data statistik untuk lingkaran/tematik",
      "balasan": "[{id, nama, portal}]"
    },
    "saveSpasialKombinasi": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "saveSpasialKombinasi",
        "data": {
          "id": "[id daftar data spasial, …]",
          "row": {
            "id": "<daftar_data.id tujuan>"
          }
        }
      },
      "wajib": [
        "data.id",
        "data.row"
      ],
      "ringkas": "set formula '#a+#b…' dan data_formula_id baris tujuan dari beberapa data spasial (peta gabungan); menulis daftar_data tanpa cek role dan tanpa catat riwayat",
      "balasan": "{class:'success', notification:'Data Berhasil disimpan'} / {class:'error', notification}"
    },
    "saveSpasialLingkaran": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "saveSpasialLingkaran",
        "data": {
          "id": "<id data spasial point>",
          "statistikId": "[id data statistik, …]",
          "radius": "<km>",
          "row": {
            "id": "<daftar_data.id tujuan>"
          }
        }
      },
      "wajib": [
        "data.id",
        "data.statistikId",
        "data.radius",
        "data.row"
      ],
      "ringkas": "set formula '#point+radius+(#stat…)' lalu bangkitkan KML lingkaran (32 titik) dari setiap titik KML sumber ke folder dokumen baris tujuan, menimpa berkas bernama sama; tanpa cek role",
      "balasan": "array notifikasi [{class:'success' / 'warning' / 'danger', notification}]"
    },
    "generateCircleCoordinates": {
      "method": "GET",
      "uri": "/sdi/metadata/generateCircleCoordinates",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper koordinat lingkaran untuk saveSpasialLingkaran yang ikut terbuka karena public; dipanggil langsung gagal (butuh 3 argumen)",
      "balasan": "galat 500"
    },
    "generateColorOpacityGradation": {
      "method": "GET",
      "uri": "/sdi/metadata/generateColorOpacityGradation",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper gradasi opasitas warna untuk peta tematik; dipanggil langsung gagal (butuh 2 argumen)",
      "balasan": "galat 500"
    },
    "searchFile": {
      "method": "GET",
      "uri": "/sdi/metadata/searchFile",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper pencocokan nama berkas KML; dipanggil langsung gagal (butuh 2 argumen)",
      "balasan": "galat 500"
    },
    "saveSpasialTematikKelurahan": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "saveSpasialTematikKelurahan",
        "data": {
          "id": "<id data spasial polygon>",
          "statistikId": "[id data statistik, …]",
          "row": {
            "id": "<daftar_data.id tujuan>"
          }
        }
      },
      "wajib": [
        "data.id",
        "data.statistikId",
        "data.row"
      ],
      "ringkas": "set formula tematik lalu bangkitkan KML per kelurahan berwarna (opasitas sesuai nilai statistik) ke folder dokumen baris tujuan, menimpa berkas lama; tanpa cek role",
      "balasan": "array notifikasi [{class, notification:'Generate Spasial Kelurahan Berhasil' / galat}]"
    },
    "saveSpasialTematikKecamatan": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "saveSpasialTematikKecamatan",
        "data": {
          "id": "<id data spasial polygon>",
          "statistikId": "[id data statistik, …]",
          "row": {
            "id": "<daftar_data.id tujuan>"
          }
        }
      },
      "wajib": [
        "data.id",
        "data.statistikId",
        "data.row"
      ],
      "ringkas": "bangkitkan KML tematik per kecamatan (opasitas sesuai nilai) + gabungan 0_0_kabupaten.kml ke folder dokumen baris tujuan, menimpa berkas lama; berbeda dari versi kelurahan, formula baris tujuan TIDAK diperbarui; tanpa cek role",
      "balasan": "array notifikasi [{class, notification:'Generate Spasial Kecamatan Berhasil' / galat}]"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/metadata/bulk",
      "ringkas": "seluruh metadata daftar data lintas instansi (tidak tersaring sifat/instansi — jangan dianggap data publik) diperkaya nama referensi, satuan, urusan, sifat, definisi, nama pembuat/pengubah; galat DB mencetak pesan lalu exit",
      "balasan": "[{id, nama, opd, jadwal_rilis, periode, type, formula, …, referensi:'nama,…'}]"
    },
    "getUrusanKategori": {
      "method": "GET",
      "uri": "/sdi/metadata/getUrusanKategori",
      "wajib": [],
      "ringkas": "seluruh baris ref_urusan level kategori (dipakai opsi filter urusan)",
      "balasan": "[baris ref_urusan]"
    },
    "getHistory": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "getHistory",
        "data": {
          "id": 0
        }
      },
      "wajib": [
        "data.id"
      ],
      "ringkas": "riwayat perubahan metadata satu daftar data (data.id = daftar_data.id), terbaru dulu",
      "balasan": "array riwayat"
    },
    "pulihkanHistory": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "pulihkanHistory",
        "data": {
          "history_id": 0,
          "versi": "sesudah"
        }
      },
      "wajib": [
        "data.history_id"
      ],
      "opsional": [
        "data.versi"
      ],
      "ringkas": "pulihkan metadata ke versi riwayat (data.history_id = history_metadata.id; versi 'sesudah' atau 'sebelum'); wajib login tetapi tidak memeriksa role admin; pemulihan dicatat sebagai riwayat baru",
      "balasan": "notifikasi",
      "konfirmasi": "getHistory"
    },
    "filterFields": {
      "method": "GET",
      "uri": "/sdi/metadata/filterFields",
      "ringkas": "definisi elemen panel filter (json/metadata_filter.json, M9)",
      "balasan": "array elemen"
    },
    "filterApply": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "filterApply",
        "data": {}
      },
      "wajib": [
        "data"
      ],
      "ringkas": "terapkan nilai filter ke sesi (M9)",
      "balasan": "success"
    },
    "filterReset": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "filterReset"
      },
      "ringkas": "hapus filter MVC ini (M9)",
      "balasan": "success"
    },
    "filterResetAll": {
      "method": "POST",
      "uri": "/sdi/metadata",
      "body": {
        "cmd": "filterResetAll"
      },
      "ringkas": "hapus semua filter global (M9)",
      "balasan": "success"
    },
    "filterReferensi": {
      "method": "GET",
      "uri": "/sdi/metadata/filterReferensi",
      "wajib": [],
      "ringkas": "opsi elemen filter Referensi: seluruh ref_referensi (nama dibersihkan dari spasi/NBSP)",
      "balasan": "[{id, nama}]"
    },
    "filterUrusan": {
      "method": "GET",
      "uri": "/sdi/metadata/filterUrusan",
      "wajib": [],
      "ringkas": "opsi urusan level kategori (ref_urusan); tersedia tetapi tidak dipakai json filter MVC ini",
      "balasan": "[{id, nama}]"
    },
    "filterReferensiData": {
      "method": "GET",
      "uri": "/sdi/metadata/filterReferensiData",
      "wajib": [],
      "ringkas": "BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterReferensi",
      "balasan": "galat / array kosong"
    },
    "filterUrusanData": {
      "method": "GET",
      "uri": "/sdi/metadata/filterUrusanData",
      "wajib": [],
      "ringkas": "BUKAN endpoint: metode data trait yang ikut terbuka sebagai cmd; di controller tidak ada peta tabel sehingga kueri gagal — pakai filterUrusan",
      "balasan": "galat / array kosong"
    }
  },
  "field": [
    {
      "name": "opd_id",
      "type": "gov2component",
      "label": "Produsen Data",
      "required": true,
      "sumber": "vue/field-opd_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "kodeindikator",
      "type": "text",
      "label": "Kode Indikator",
      "required": false
    },
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "jenis",
      "type": "gov2component",
      "label": "Jenis",
      "required": true,
      "sumber": "vue/field-jenis.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "jenis_spasial",
      "type": "gov2component",
      "label": "jenis_spasial",
      "required": false,
      "sumber": "vue/field-jenis_spasial.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "referensi_id",
      "type": "gov2component",
      "label": "Referensi",
      "required": false,
      "sumber": "vue/field-referensi_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "sifat_data_id",
      "type": "gov2component",
      "label": "Sifat Data",
      "required": true,
      "sumber": "vue/field-sifat_data_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "satuan_id",
      "type": "gov2component",
      "label": "Satuan",
      "required": false,
      "sumber": "vue/field-satuan_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "type",
      "type": "gov2component",
      "label": "Type",
      "required": true,
      "sumber": "vue/field-type.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "pertumbuhan_id",
      "type": "gov2component",
      "label": "pertumbuhan_id",
      "required": false,
      "sumber": "vue/field-pertumbuhan_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "data_formula_id",
      "type": "gov2component",
      "label": "data_formula_id",
      "required": false,
      "sumber": "vue/field-data_formula_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "formula",
      "type": "gov2component",
      "label": "formula",
      "required": false,
      "sumber": "vue/field-formula.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "prioritas",
      "type": "checkbox",
      "label": "Prioritas",
      "required": false
    },
    {
      "name": "cara_hitung",
      "type": "textarea",
      "label": "Cara Hitung",
      "required": false
    },
    {
      "name": "deskripsi",
      "type": "textarea",
      "label": "Deskripsi (DCAT description)",
      "required": false
    },
    {
      "name": "kata_kunci",
      "type": "text",
      "label": "Kata Kunci (DCAT keyword, pisahkan koma)",
      "required": false
    },
    {
      "name": "lisensi",
      "type": "select",
      "label": "Lisensi (DCAT license)",
      "required": false,
      "options": {
        "CC-BY-4.0": "CC BY 4.0 - Creative Commons Attribution",
        "CC-BY-SA-4.0": "CC BY-SA 4.0 - Creative Commons Attribution-ShareAlike",
        "CC0-1.0": "CC0 1.0 - domain publik",
        "ODbL-1.0": "ODbL 1.0 - Open Database License"
      }
    },
    {
      "name": "kontak_nama",
      "type": "text",
      "label": "Kontak (DCAT contactPoint: nama/unit)",
      "required": false
    },
    {
      "name": "kontak_email",
      "type": "text",
      "label": "Kontak (email)",
      "required": false
    },
    {
      "name": "tanggal_terbit",
      "type": "date",
      "label": "Tanggal Terbit (DCAT issued)",
      "required": false
    },
    {
      "name": "urusan_id",
      "type": "gov2component",
      "label": "Urusan",
      "required": false,
      "sumber": "vue/field-urusan_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "periode",
      "type": "select",
      "label": "Periode",
      "required": true,
      "options": {
        "10 tahunan": "10 Tahunan",
        "5 tahunan": "5 Tahunan",
        "3 tahunan": "3 Tahunan",
        "tahunan": "Tahunan",
        "semesteran": "Semesteran",
        "caturwulanan": "Caturwulanan",
        "triwulanan": "Triwulanan",
        "bulanan": "Bulanan",
        "mingguan": "Mingguan",
        "harian": "Harian"
      }
    },
    {
      "name": "jadwal_rilis",
      "type": "select",
      "label": "Jadwal Rilis",
      "required": true,
      "options": {
        "Januari": "Januari",
        "Februari": "Februari",
        "Maret": "Maret",
        "April": "April",
        "Mei": "Mei",
        "Juni": "Juni",
        "Juli": "Juli",
        "Agustus": "Agustus",
        "September": "September",
        "Oktober": "Oktober",
        "November": "November",
        "Desember": "Desember"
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
    "riwayat": [
      "getHistory"
    ],
    "pulihkan": [
      "getHistory",
      "pulihkanHistory"
    ],
    "rincian": [
      "table",
      "detail"
    ],
    "pilihan": [
      "bulk"
    ],
    "filter": [
      "filterFields",
      "filterApply",
      "table",
      "filterReset"
    ]
  }
}
```
<!-- manifest:mvc:metadata end -->
