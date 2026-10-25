# Manifest API — sdi/produsendata v1.3.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "produsendata",
  "judul": "Input Data Realisasi (Per Wilayah)",
  "versi": "1.3.0",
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

Dokumen MVC ini: `/sdi/produsendata/artefak` (konteks) · `/sdi/produsendata/artefak/manifes` (kontrak API) · `/sdi/produsendata/artefak/rilis` (riwayat) · `/sdi/produsendata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:produsendata start -->
### produsendata — Input Data Realisasi (Per Wilayah)

Konteks: Pengumpulan nilai (tabel `dataset`) per daftar data × wilayah × tahun aktif: rekap kabupaten/kecamatan/kelurahan lewat alias `instance_produsendata_kab|kec|kel` (id = wilayah), webgrid entri nilai di level kelurahan (atau kecamatan untuk operator kecamatan, #11183), unggah berkas/KML dan peta, hitung rekap & formula, riwayat nilai, unduh XLS. Gerbang login member + penugasan hanya di `index()` (J09) — cmd JSON tidak memeriksa login maupun penugasan; jangan dijadikan acuan izin. (narasi: `…/produsendata/artefak`). Pola P4 + P7 + P12 + M1 + M2 + M3 + M4 + M8; tabel `dataset`; auth `member` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| accessPage | GET | /sdi/produsendata/accessPage | — | null / galat 'AccessDenied:Akses Halaman ditolak.' | BUKAN endpoint data: gerbang halaman yang dipanggil index() — member tanpa penugasan instansi → AccessDenied; role lain lolos |
| count | GET | /sdi/produsendata/count/{id} | wajib: id | {totalRecord} | jumlah daftar data instansi konteks (disaring referensi 'kec' bila akun berpenugasan wilayah); id diabaikan |
| table | GET | /sdi/produsendata/table/{scroll}/{id} | wajib: scroll, id | array baris / {data:'empty'} | satu halaman daftar data instansi konteks + nilai tahun aktif di wilayah {id} (kabupaten/kecamatan/kelurahan) {id, nama, jenis, opd, satuan, rekap, nilai / 'Kosong' / 'Spasial', formula, type, cara_hitung, wilayah_*, referensi}; dipanggil lewat alias instance_produsendata_kab / kec / kel; dibatasi penugasan data & wilayah; id wilayah disimpan di sesi |
| save | POST | `{cmd:'save', data}` → /sdi/produsendata | wajib: data.id, data.data | {class:'success', notification:'Data Berhasil disimpan'} / {class:'danger', notification:'Invalid Wilayah Kelurahan…' / 'Nilai kecamatan hanya diisi operator kecamatan…'} / galat 'ERROR:Angka baris ke=N Numerik' | simpan nilai webgrid satu wilayah pada tahun aktif: level kelurahan (data tingkat_produsen kabupaten) atau level kecamatan (hanya operator kecamatan di kecamatan penugasannya, data tingkat_produsen kecamatan; #11183); baris di luar saringan produsen (instansi/penugasan data/wilayah) atau tingkat yang tidak cocok dilewati dan dihitung di notifikasi; nilai harus numerik (dibulatkan 2 desimal), baris berstatus approved dilewati, type formula/pertumbuhan dihitung server (angka disimpan dulu), nilai lama dicatat ke history_dataset; tidak memeriksa login |
| validate | GET | /sdi/produsendata/validate | — | tidak bermakna | BUKAN endpoint: helper validasi angka milik save yang ikut terbuka karena public; jangan dipanggil langsung |
| getDaftarData | GET | /sdi/produsendata/getDaftarData | — | [nama, …] | nama seluruh daftar data instansi konteks (tanpa saringan penugasan) |
| webgridData | GET | /sdi/produsendata/webgridData/{id} | wajib: id | [[id, nama, nilai, formula, type, cara_hitung], …] | isi webgrid entri untuk wilayah {id}: daftar data non-Spasial instansi konteks (dibatasi penugasan) dengan nilai tahun aktif |
| uploadHandler | POST | `{cmd:'uploadHandler', id, wilayah_id}` → /sdi/produsendata | wajib: id, wilayah_id | objek $_FILES (nama baru & path) | unggah berkas pendukung/KML (multipart: id = daftar_data_id, wilayah_id, file-N) ke folder dokumen {id}; nama dinormalisasi dan diberi prefiks {kec}_{kel}_ / {kec}_0_ / 0_0_ sesuai level wilayah, menimpa berkas bernama sama; tidak memeriksa login/penugasan; multipart (berkas) |
| downloadFile | POST | `{cmd:'downloadFile', data}` → /sdi/produsendata | wajib: data.id, data.filename | stream berkas (Content-Disposition) / 404 + galat FileNotFound/DirectoryNotFound | unduh satu berkas dari folder dokumen {id}; balasan berkas |
| getFiles | POST | `{cmd:'getFiles', data}` → /sdi/produsendata | wajib: data.id, data.wilayah_id | {data:[{label, filename}, …]} | daftar berkas terunggah milik daftar data {id} yang cocok dengan prefiks wilayah (kelurahan/kecamatan; kabupaten = semua) |
| getFilesTematik | GET | /sdi/produsendata/getFilesTematik | — | galat 500 | BUKAN endpoint: helper getListMap (butuh 2 argumen) untuk daftar KML tematik; dipanggil langsung gagal |
| getListMap | POST | `{cmd:'getListMap', data}` → /sdi/produsendata | wajib: data.id, data.wilayah_id | {data:[{id, key, label, detail:[{label, filename}]}, …]} | daftar lapisan KML untuk pop-up peta: berkas daftar data itu di wilayah terpilih, ditambah berkas data rujukan formula bila jenis_spasial kombinasi/tematik |
| uploaded_del | POST | `{cmd:'uploaded_del', data}` → /sdi/produsendata | wajib: data.id, data.filename | {class:'success', callback:'infoSnackbar', notification:'Berhasil menghapus file …'} | DESTRUKTIF: hapus satu berkas terunggah — minta konfirmasi |
| detail | GET | /sdi/produsendata/detail/{id} | wajib: id | objek detail | kartu metadata satu daftar data (id = daftar_data.id) + pembuat/pengubah nilai di wilayah yang tersimpan di sesi |
| xls | GET | /sdi/produsendata/xls | — | berkas Dataset_{waktu}.xlsx (Content-Disposition) | unduh XLSX satu sheet per daftar data instansi konteks: identitas (kode, nama, referensi, definisi, satuan, tahun aktif) + nilai kabupaten, per kecamatan, per kelurahan; tombol hanya tampil bila instansi konteks terpilih; balasan berkas |
| getKecamatan | GET | /sdi/produsendata/getKecamatan | — | [{id, nama}] | kecamatan dalam kabupaten domain |
| getKelurahan | GET | /sdi/produsendata/getKelurahan | — | [{id, kec_id, nama_kel, nama_kec}] | seluruh kelurahan/desa dalam kabupaten domain beserta kecamatannya (id di URL diabaikan) — pilihan wilayah untuk Hitung Formula |
| hitungRekapKecamatan | GET | /sdi/produsendata/hitungRekapKecamatan/{id} | wajib: id | {class:'success' / 'danger', notification} | MENULIS MASSAL: hitung nilai kecamatan {id} dari kelurahannya untuk semua daftar data angka/pertumbuhan instansi konteks (akumulasi/rata-rata sesuai satuan; approved dilewati) — minta konfirmasi; tanpa cek login |
| hitungRekapKabupaten | GET | /sdi/produsendata/hitungRekapKabupaten | — | {class:'success', notification:'Hitung Rekap Kabupaten Selesai !'} / {class:'danger', notification} | MENULIS MASSAL: hitung nilai kabupaten dari kecamatan untuk semua daftar data angka/pertumbuhan instansi konteks (approved dilewati) — minta konfirmasi; tanpa cek login |
| getDaftarDataAll | GET | /sdi/produsendata/getDaftarDataAll | — | [{id, referensi_id, kodeindikator, nama, type, portal, rekap, satuan, definisi}] | daftar data non-Spasial instansi konteks dengan satuan, rekap, definisi — pilihan modal Rekap Per Data |
| hitungRekapDataKabupaten | GET | /sdi/produsendata/hitungRekapDataKabupaten/{id} | wajib: id | {class:'success', notification:'Hitung Rekap Selesai !'} / {class:'danger', notification} | MENULIS: rekap satu daftar data {id} ke semua kecamatan lalu ke kabupaten (formula/pertumbuhan dihitung, approved dilewati, nilai lama ke history_dataset) — minta konfirmasi; tanpa cek login |
| hitungRekapDataKecamatan | GET | /sdi/produsendata/hitungRekapDataKecamatan/{id} | wajib: id | {class:'success' / 'danger', notification} | MENULIS: rekap satu daftar data {id} untuk kecamatan yang sedang dipilih (wilayah dari sesi table) — minta konfirmasi; tanpa cek login |
| getDaftarDataFormula | GET | /sdi/produsendata/getDaftarDataFormula | — | [{id, nama, type, portal, formula}] | daftar data type formula/pertumbuhan non-Spasial instansi konteks — pilihan modal Hitung Formula |
| hitungUlangFormula | POST | `{cmd:'hitungUlangFormula', data}` → /sdi/produsendata | wajib: data.list, data.wilayah_id | {class:'success', notification:'Hitung Formula Selesai !'} / {class:'danger', notification} | MENULIS: hitung ulang nilai formula/pertumbuhan terpilih di satu kelurahan (hanya memperbarui nilai yang sudah ada; formula approved dilewati) — tanpa cek login |
| getHistory | POST | `{cmd:'getHistory', data}` → /sdi/produsendata | wajib: data.id, data.wilayah_id, data.wilayah_level | [{nama, fullname, nilai, created_at}] | riwayat nilai lama satu daftar data di satu wilayah pada tahun aktif, terbaru dulu (hanya lihat — tidak ada pulihkan) |
| bulk | GET | /sdi/produsendata/bulk/{opd_id}/{tahun} | wajib: opd_id, tahun | [baris view_dataset] / {class:'danger', notification} | bukan dropdown: seluruh baris view_dataset untuk satu instansi dan tahun (rekap massal nilai); tanpa cek login |

Alur: **rincian** table → detail.

```json manifest
{
  "mvc": "produsendata",
  "judul": "Input Data Realisasi (Per Wilayah)",
  "pola": [
    "P4",
    "P7",
    "P12",
    "M1",
    "M2",
    "M3",
    "M4",
    "M8"
  ],
  "tabel": "dataset",
  "auth": {
    "level": "member",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Pengumpulan nilai (tabel `dataset`) per daftar data × wilayah × tahun aktif: rekap kabupaten/kecamatan/kelurahan lewat alias `instance_produsendata_kab|kec|kel` (id = wilayah), webgrid entri nilai di level kelurahan (atau kecamatan untuk operator kecamatan, #11183), unggah berkas/KML dan peta, hitung rekap & formula, riwayat nilai, unduh XLS. Gerbang login member + penugasan hanya di `index()` (J09) — cmd JSON tidak memeriksa login maupun penugasan; jangan dijadikan acuan izin.",
  "menu": "Pengumpulan > Per Wilayah (menu_all.xml — member/admin/webmaster); juga Kelembagaan SDI > Produsen di menu_guest.xml, tetapi halaman menolak guest",
  "cmd": {
    "accessPage": {
      "method": "GET",
      "uri": "/sdi/produsendata/accessPage",
      "wajib": [],
      "ringkas": "BUKAN endpoint data: gerbang halaman yang dipanggil index() — member tanpa penugasan instansi → AccessDenied; role lain lolos",
      "balasan": "null / galat 'AccessDenied:Akses Halaman ditolak.'"
    },
    "count": {
      "method": "GET",
      "uri": "/sdi/produsendata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data instansi konteks (disaring referensi 'kec' bila akun berpenugasan wilayah); id diabaikan",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/produsendata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data instansi konteks + nilai tahun aktif di wilayah {id} (kabupaten/kecamatan/kelurahan) {id, nama, jenis, opd, satuan, rekap, nilai / 'Kosong' / 'Spasial', formula, type, cara_hitung, wilayah_*, referensi}; dipanggil lewat alias instance_produsendata_kab / kec / kel; dibatasi penugasan data & wilayah; id wilayah disimpan di sesi",
      "balasan": "array baris / {data:'empty'}"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "save",
        "data": {
          "id": "<wilayah.id level kelurahan, atau kecamatan untuk operator kecamatan>",
          "data": "[[daftar_data_id, nama, nilai, formula, type, cara_hitung], …]"
        }
      },
      "wajib": [
        "data.id",
        "data.data"
      ],
      "ringkas": "simpan nilai webgrid satu wilayah pada tahun aktif: level kelurahan (data tingkat_produsen kabupaten) atau level kecamatan (hanya operator kecamatan di kecamatan penugasannya, data tingkat_produsen kecamatan; #11183); baris di luar saringan produsen (instansi/penugasan data/wilayah) atau tingkat yang tidak cocok dilewati dan dihitung di notifikasi; nilai harus numerik (dibulatkan 2 desimal), baris berstatus approved dilewati, type formula/pertumbuhan dihitung server (angka disimpan dulu), nilai lama dicatat ke history_dataset; tidak memeriksa login",
      "balasan": "{class:'success', notification:'Data Berhasil disimpan'} / {class:'danger', notification:'Invalid Wilayah Kelurahan…' / 'Nilai kecamatan hanya diisi operator kecamatan…'} / galat 'ERROR:Angka baris ke=N Numerik'",
      "baris": {
        "kolom": [
          "daftar_data_id",
          "nama",
          "nilai",
          "formula",
          "type",
          "cara_hitung"
        ],
        "wajib": [
          "daftar_data_id",
          "nilai",
          "type"
        ],
        "kelompok": "wilayah_id",
        "ubah_bila": {
          "type": "angka"
        },
        "sumber": "webgridData/{wilayah_id}",
        "catatan": "kirim baris webgridData/{wilayah_id} apa adanya; hanya `nilai` baris type=angka yang boleh diubah (numerik, dibulatkan 2 desimal); baris type formula/pertumbuhan dihitung server; baris approved dilewati tanpa pesan; tahun = tahun aktif sesi (index/setYear)"
      }
    },
    "validate": {
      "method": "GET",
      "uri": "/sdi/produsendata/validate",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper validasi angka milik save yang ikut terbuka karena public; jangan dipanggil langsung",
      "balasan": "tidak bermakna"
    },
    "getDaftarData": {
      "method": "GET",
      "uri": "/sdi/produsendata/getDaftarData",
      "wajib": [],
      "ringkas": "nama seluruh daftar data instansi konteks (tanpa saringan penugasan)",
      "balasan": "[nama, …]"
    },
    "webgridData": {
      "method": "GET",
      "uri": "/sdi/produsendata/webgridData/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "isi webgrid entri untuk wilayah {id}: daftar data non-Spasial instansi konteks (dibatasi penugasan) dengan nilai tahun aktif",
      "balasan": "[[id, nama, nilai, formula, type, cara_hitung], …]"
    },
    "uploadHandler": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "uploadHandler",
        "id": "",
        "wilayah_id": ""
      },
      "wajib": [
        "id",
        "wilayah_id"
      ],
      "ringkas": "unggah berkas pendukung/KML (multipart: id = daftar_data_id, wilayah_id, file-N) ke folder dokumen {id}; nama dinormalisasi dan diberi prefiks {kec}_{kel}_ / {kec}_0_ / 0_0_ sesuai level wilayah, menimpa berkas bernama sama; tidak memeriksa login/penugasan",
      "upload": true,
      "balasan": "objek $_FILES (nama baru & path)"
    },
    "downloadFile": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "downloadFile",
        "data": {
          "id": "<daftar_data_id>",
          "filename": "<nama berkas>"
        }
      },
      "wajib": [
        "data.id",
        "data.filename"
      ],
      "ringkas": "unduh satu berkas dari folder dokumen {id}",
      "balasan": "stream berkas (Content-Disposition) / 404 + galat FileNotFound/DirectoryNotFound",
      "download": true
    },
    "getFiles": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "getFiles",
        "data": {
          "id": "<daftar_data_id>",
          "wilayah_id": "<wilayah.id>"
        }
      },
      "wajib": [
        "data.id",
        "data.wilayah_id"
      ],
      "ringkas": "daftar berkas terunggah milik daftar data {id} yang cocok dengan prefiks wilayah (kelurahan/kecamatan; kabupaten = semua)",
      "balasan": "{data:[{label, filename}, …]}"
    },
    "getFilesTematik": {
      "method": "GET",
      "uri": "/sdi/produsendata/getFilesTematik",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper getListMap (butuh 2 argumen) untuk daftar KML tematik; dipanggil langsung gagal",
      "balasan": "galat 500"
    },
    "getListMap": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "getListMap",
        "data": {
          "id": "<daftar_data_id>",
          "wilayah_id": "<wilayah.id>"
        }
      },
      "wajib": [
        "data.id",
        "data.wilayah_id"
      ],
      "ringkas": "daftar lapisan KML untuk pop-up peta: berkas daftar data itu di wilayah terpilih, ditambah berkas data rujukan formula bila jenis_spasial kombinasi/tematik",
      "balasan": "{data:[{id, key, label, detail:[{label, filename}]}, …]}"
    },
    "uploaded_del": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "uploaded_del",
        "data": {
          "id": "<daftar_data_id>",
          "filename": "<nama berkas>"
        }
      },
      "wajib": [
        "data.id",
        "data.filename"
      ],
      "ringkas": "DESTRUKTIF: hapus satu berkas terunggah — minta konfirmasi",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Berhasil menghapus file …'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/produsendata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu metadata satu daftar data (id = daftar_data.id) + pembuat/pengubah nilai di wilayah yang tersimpan di sesi",
      "balasan": "objek detail"
    },
    "xls": {
      "method": "GET",
      "uri": "/sdi/produsendata/xls",
      "wajib": [],
      "ringkas": "unduh XLSX satu sheet per daftar data instansi konteks: identitas (kode, nama, referensi, definisi, satuan, tahun aktif) + nilai kabupaten, per kecamatan, per kelurahan; tombol hanya tampil bila instansi konteks terpilih",
      "download": true,
      "balasan": "berkas Dataset_{waktu}.xlsx (Content-Disposition)"
    },
    "getKecamatan": {
      "method": "GET",
      "uri": "/sdi/produsendata/getKecamatan",
      "wajib": [],
      "ringkas": "kecamatan dalam kabupaten domain",
      "balasan": "[{id, nama}]"
    },
    "getKelurahan": {
      "method": "GET",
      "uri": "/sdi/produsendata/getKelurahan",
      "wajib": [],
      "ringkas": "seluruh kelurahan/desa dalam kabupaten domain beserta kecamatannya (id di URL diabaikan) — pilihan wilayah untuk Hitung Formula",
      "balasan": "[{id, kec_id, nama_kel, nama_kec}]"
    },
    "hitungRekapKecamatan": {
      "method": "GET",
      "uri": "/sdi/produsendata/hitungRekapKecamatan/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "MENULIS MASSAL: hitung nilai kecamatan {id} dari kelurahannya untuk semua daftar data angka/pertumbuhan instansi konteks (akumulasi/rata-rata sesuai satuan; approved dilewati) — minta konfirmasi; tanpa cek login",
      "balasan": "{class:'success' / 'danger', notification}"
    },
    "hitungRekapKabupaten": {
      "method": "GET",
      "uri": "/sdi/produsendata/hitungRekapKabupaten",
      "wajib": [],
      "ringkas": "MENULIS MASSAL: hitung nilai kabupaten dari kecamatan untuk semua daftar data angka/pertumbuhan instansi konteks (approved dilewati) — minta konfirmasi; tanpa cek login",
      "balasan": "{class:'success', notification:'Hitung Rekap Kabupaten Selesai !'} / {class:'danger', notification}"
    },
    "getDaftarDataAll": {
      "method": "GET",
      "uri": "/sdi/produsendata/getDaftarDataAll",
      "wajib": [],
      "ringkas": "daftar data non-Spasial instansi konteks dengan satuan, rekap, definisi — pilihan modal Rekap Per Data",
      "balasan": "[{id, referensi_id, kodeindikator, nama, type, portal, rekap, satuan, definisi}]"
    },
    "hitungRekapDataKabupaten": {
      "method": "GET",
      "uri": "/sdi/produsendata/hitungRekapDataKabupaten/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "MENULIS: rekap satu daftar data {id} ke semua kecamatan lalu ke kabupaten (formula/pertumbuhan dihitung, approved dilewati, nilai lama ke history_dataset) — minta konfirmasi; tanpa cek login",
      "balasan": "{class:'success', notification:'Hitung Rekap Selesai !'} / {class:'danger', notification}"
    },
    "hitungRekapDataKecamatan": {
      "method": "GET",
      "uri": "/sdi/produsendata/hitungRekapDataKecamatan/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "MENULIS: rekap satu daftar data {id} untuk kecamatan yang sedang dipilih (wilayah dari sesi table) — minta konfirmasi; tanpa cek login",
      "balasan": "{class:'success' / 'danger', notification}"
    },
    "getDaftarDataFormula": {
      "method": "GET",
      "uri": "/sdi/produsendata/getDaftarDataFormula",
      "wajib": [],
      "ringkas": "daftar data type formula/pertumbuhan non-Spasial instansi konteks — pilihan modal Hitung Formula",
      "balasan": "[{id, nama, type, portal, formula}]"
    },
    "hitungUlangFormula": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "hitungUlangFormula",
        "data": {
          "list": "[{model:{id, type, formula}}, …]",
          "wilayah_id": "<kel_id>"
        }
      },
      "wajib": [
        "data.list",
        "data.wilayah_id"
      ],
      "ringkas": "MENULIS: hitung ulang nilai formula/pertumbuhan terpilih di satu kelurahan (hanya memperbarui nilai yang sudah ada; formula approved dilewati) — tanpa cek login",
      "balasan": "{class:'success', notification:'Hitung Formula Selesai !'} / {class:'danger', notification}"
    },
    "getHistory": {
      "method": "POST",
      "uri": "/sdi/produsendata",
      "body": {
        "cmd": "getHistory",
        "data": {
          "id": "<daftar_data_id>",
          "wilayah_id": "<wilayah.id>",
          "wilayah_level": "kabupaten|kecamatan|kelurahan"
        }
      },
      "wajib": [
        "data.id",
        "data.wilayah_id",
        "data.wilayah_level"
      ],
      "ringkas": "riwayat nilai lama satu daftar data di satu wilayah pada tahun aktif, terbaru dulu (hanya lihat — tidak ada pulihkan)",
      "balasan": "[{nama, fullname, nilai, created_at}]"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/produsendata/bulk/{opd_id}/{tahun}",
      "ringkas": "bukan dropdown: seluruh baris view_dataset untuk satu instansi dan tahun (rekap massal nilai); tanpa cek login",
      "balasan": "[baris view_dataset] / {class:'danger', notification}",
      "wajib": [
        "opd_id",
        "tahun"
      ]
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
<!-- manifest:mvc:produsendata end -->
