# Manifest API — sdi/index v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "index",
  "judul": "Portal SDI",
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

Dokumen MVC ini: `/sdi/index/artefak` (konteks) · `/sdi/index/artefak/manifes` (kontrak API) · `/sdi/index/artefak/rilis` (riwayat) · `/sdi/index/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:index start -->
### index — Portal SDI

Konteks: Landing app (`GET /`, `GET /sdi`) sekaligus layanan sesi bersama semua MVC SDI: `syncRole` (role ke cookie), `autoFillTagging` (instansi konteks dari penugasan), `getPermissionCrud`, tahun, konteks topbar, persona, menu per role, dropdown daftar data per instansi, dan unduhan dataset. Gerbang hanya `authenticate('public')` di `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin; hasil unduhan XLS/CSV tidak tersaring status/sifat — jangan dianggap data publik. (narasi: `…/index/artefak`). Pola P11 + M1 + M2 + M6 + P12; tabel `daftar_data`; auth `public` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| version | GET | /sdi/index/version | — | galat 500 | RUSAK — merender view/version.html yang tidak ada (sisa kerangka phpVB); jangan dipakai |
| phpinfo | GET | /sdi/index/phpinfo | — | HTML diagnostik | diagnostik server — bukan untuk agen; jangan dipanggil |
| breadcrumb | GET | /sdi/index/breadcrumb | — | galat 500 | RUSAK — memanggil menubar()/breadcrumb() pada model (method tidak ada) → galat fatal; xml/pageID/className juga tidak tersedia dari rute |
| getHeaders | GET | /sdi/index/getHeaders | — | string JSON (perlu di-decode lagi) | isi xml/header.xml (contoh notifikasi bawaan template) sebagai string JSON |
| getMenus | GET | /sdi/index/getMenus | — | pohon menu (gov2nav::menubar) | pohon menu sesuai role: guest → menu_guest.xml, domain karo.kab.web.id + login → menu_karo.xml, member/admin/webmaster → menu_all.xml, anonim → menu.xml; dipanggil menu-custom.vue framework |
| getPageroles | GET | /sdi/index/getPageroles | — | string JSON / 0 | level role dari xml/pageroles.xml (guest 1, member 2, admin 3, webmaster 4) |
| changePortal | GET | /sdi/index/changePortal/{id}?next={url}[&action=reload] | wajib: id, next; opsional: action | 302 (kembali ke halaman asal) / galat 500 | ganti instansi konteks sesi (id = 'opd_id;portal;nama') lalu alihkan ke halaman asal — tidak memeriksa role; RUSAK di PHP 8 tanpa action ($_SERVER[REQUEST_URI] tanpa kutip = galat fatal sebelum sesi instansi tersimpan), hanya action=reload yang jalan |
| option_reset | GET | /sdi/index/option_reset?next={url}[&action=reload] | wajib: next; opsional: action | 302 (kembali ke halaman asal) / galat 500 | hapus instansi konteks dari sesi dan set lastvisited_unit=0 lalu alihkan ke halaman asal; untuk akun login tanpa action berakhir galat fatal PHP 8 sesudah sesi direset |
| portal | GET | /sdi/index/portal | — | array baris | semua instansi non-akar (kementerian parent_id ≠ 0: id, parent_id, nama, kode, level_label, portal) untuk pemilih portal warisan; tanpa login |
| konteks | GET | /sdi/index/konteks | — | {wilayah, wilayah_parent, wilayah_path, wilayah_kab, wilayah_sumber:'panel' / 'default', instansi:{id, nama, portal, tagging} / null, locked, role} | konteks topbar untuk sdi-konteks.vue/field-opd.vue: wilayah sesi (atau kabupaten portal) + jalur kab→kec→desa, instansi sesi, locked, role; juga menyinkronkan role ke cookie |
| getListConfig | GET | /sdi/index/getListConfig | — | {tagging_opd: baris / null, userRole} | baris tagging_opdmember milik akun sesi + userRole |
| downloadFileKml | GET | /sdi/index/downloadFileKml/{id} | wajib: id | application/zip (attachment) / kosong | zip semua berkas di folder dokumen daftar data id (jalur folder warisan produksi Kukar); folder tak ada → 200 kosong; balasan berkas |
| downloadFileXls | GET | /sdi/index/downloadFileXls/{id} | wajib: id | berkas xlsx (Content-Disposition) | XLSX nilai dataset tahun aktif per kecamatan/kelurahan untuk daftar_data id (judul ID/NAMA/SATUAN/TAHUN); hasilnya tidak tersaring status/sifat — jangan dianggap data publik; balasan berkas |
| downloadFileCsv | GET | /sdi/index/downloadFileCsv/{id} | wajib: id | berkas text/csv (Content-Disposition) | data sama dengan downloadFileXls dalam CSV (baris SATUAN tertulis dua kali, TAHUN hilang); tidak tersaring status/sifat; balasan berkas |
| getTemplate | GET | /sdi/index/getTemplate | — | objek entri <portal> | entri tema portal dari xml/theme.xml untuk domain sekarang (dev/prod, logo, banner, name, organization, …); dipakai index-banner.vue |
| loadConfig | GET | /sdi/index/loadConfig | — | {profile:{name, level, data, opd, wilayah[, opd_id]} / [], options_tahun:[{nama}], active_year} | hitung persona SDI dari role + penugasan OPD/wilayah/data (xml/userroles.xml; admin tanpa OPD = Walidata Daerah opd_id 14, OPD 7/42/28 khusus), simpan nama_profile ke sesi, plus daftar tahun dan tahun aktif |
| setYear | GET | /sdi/index/setYear/{id} | wajib: id | 302 Location / | simpan tahun aktif (id = tahun) ke member.attr akun sesi — menimpa seluruh attr, tanpa validasi, mengubah data lewat GET; lalu redirect ke / |
| bulk | GET | /sdi/index/bulk/{id} | wajib: id | array baris daftar_data + {<tahun>: nilai / null} | daftar_data milik instansi id beserta satu kolom per tahun berisi nilai dataset berstatus approved (view_dataset_status); sumber dropdown/webgrid; tanpa login |

Alur: **pilihan** bulk.

```json manifest
{
  "mvc": "index",
  "judul": "Portal SDI",
  "pola": [
    "P11",
    "M1",
    "M2",
    "M6",
    "P12"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "public",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Landing app (`GET /`, `GET /sdi`) sekaligus layanan sesi bersama semua MVC SDI: `syncRole` (role ke cookie), `autoFillTagging` (instansi konteks dari penugasan), `getPermissionCrud`, tahun, konteks topbar, persona, menu per role, dropdown daftar data per instansi, dan unduhan dataset. Gerbang hanya `authenticate('public')` di `index()` (J09) — cmd JSON tidak memeriksa login; jangan dijadikan acuan izin; hasil unduhan XLS/CSV tidak tersaring status/sifat — jangan dianggap data publik.",
  "menu": "",
  "cmd": {
    "version": {
      "method": "GET",
      "uri": "/sdi/index/version",
      "wajib": [],
      "ringkas": "RUSAK — merender view/version.html yang tidak ada (sisa kerangka phpVB); jangan dipakai",
      "balasan": "galat 500"
    },
    "phpinfo": {
      "method": "GET",
      "uri": "/sdi/index/phpinfo",
      "wajib": [],
      "ringkas": "diagnostik server — bukan untuk agen; jangan dipanggil",
      "balasan": "HTML diagnostik"
    },
    "breadcrumb": {
      "method": "GET",
      "uri": "/sdi/index/breadcrumb",
      "wajib": [],
      "ringkas": "RUSAK — memanggil menubar()/breadcrumb() pada model (method tidak ada) → galat fatal; xml/pageID/className juga tidak tersedia dari rute",
      "balasan": "galat 500"
    },
    "getHeaders": {
      "method": "GET",
      "uri": "/sdi/index/getHeaders",
      "wajib": [],
      "ringkas": "isi xml/header.xml (contoh notifikasi bawaan template) sebagai string JSON",
      "balasan": "string JSON (perlu di-decode lagi)"
    },
    "getMenus": {
      "method": "GET",
      "uri": "/sdi/index/getMenus",
      "wajib": [],
      "ringkas": "pohon menu sesuai role: guest → menu_guest.xml, domain karo.kab.web.id + login → menu_karo.xml, member/admin/webmaster → menu_all.xml, anonim → menu.xml; dipanggil menu-custom.vue framework",
      "balasan": "pohon menu (gov2nav::menubar)"
    },
    "getPageroles": {
      "method": "GET",
      "uri": "/sdi/index/getPageroles",
      "wajib": [],
      "ringkas": "level role dari xml/pageroles.xml (guest 1, member 2, admin 3, webmaster 4)",
      "balasan": "string JSON / 0"
    },
    "changePortal": {
      "method": "GET",
      "uri": "/sdi/index/changePortal/{id}?next={url}[&action=reload]",
      "wajib": [
        "id",
        "next"
      ],
      "ringkas": "ganti instansi konteks sesi (id = 'opd_id;portal;nama') lalu alihkan ke halaman asal — tidak memeriksa role; RUSAK di PHP 8 tanpa action ($_SERVER[REQUEST_URI] tanpa kutip = galat fatal sebelum sesi instansi tersimpan), hanya action=reload yang jalan",
      "opsional": [
        "action"
      ],
      "balasan": "302 (kembali ke halaman asal) / galat 500"
    },
    "option_reset": {
      "method": "GET",
      "uri": "/sdi/index/option_reset?next={url}[&action=reload]",
      "wajib": [
        "next"
      ],
      "ringkas": "hapus instansi konteks dari sesi dan set lastvisited_unit=0 lalu alihkan ke halaman asal; untuk akun login tanpa action berakhir galat fatal PHP 8 sesudah sesi direset",
      "opsional": [
        "action"
      ],
      "balasan": "302 (kembali ke halaman asal) / galat 500"
    },
    "portal": {
      "method": "GET",
      "uri": "/sdi/index/portal",
      "wajib": [],
      "ringkas": "semua instansi non-akar (kementerian parent_id ≠ 0: id, parent_id, nama, kode, level_label, portal) untuk pemilih portal warisan; tanpa login",
      "balasan": "array baris"
    },
    "konteks": {
      "method": "GET",
      "uri": "/sdi/index/konteks",
      "wajib": [],
      "ringkas": "konteks topbar untuk sdi-konteks.vue/field-opd.vue: wilayah sesi (atau kabupaten portal) + jalur kab→kec→desa, instansi sesi, locked, role; juga menyinkronkan role ke cookie",
      "balasan": "{wilayah, wilayah_parent, wilayah_path, wilayah_kab, wilayah_sumber:'panel' / 'default', instansi:{id, nama, portal, tagging} / null, locked, role}"
    },
    "getListConfig": {
      "method": "GET",
      "uri": "/sdi/index/getListConfig",
      "wajib": [],
      "ringkas": "baris tagging_opdmember milik akun sesi + userRole",
      "balasan": "{tagging_opd: baris / null, userRole}"
    },
    "downloadFileKml": {
      "method": "GET",
      "uri": "/sdi/index/downloadFileKml/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "zip semua berkas di folder dokumen daftar data id (jalur folder warisan produksi Kukar); folder tak ada → 200 kosong",
      "download": true,
      "balasan": "application/zip (attachment) / kosong"
    },
    "downloadFileXls": {
      "method": "GET",
      "uri": "/sdi/index/downloadFileXls/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "XLSX nilai dataset tahun aktif per kecamatan/kelurahan untuk daftar_data id (judul ID/NAMA/SATUAN/TAHUN); hasilnya tidak tersaring status/sifat — jangan dianggap data publik",
      "download": true,
      "balasan": "berkas xlsx (Content-Disposition)"
    },
    "downloadFileCsv": {
      "method": "GET",
      "uri": "/sdi/index/downloadFileCsv/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "data sama dengan downloadFileXls dalam CSV (baris SATUAN tertulis dua kali, TAHUN hilang); tidak tersaring status/sifat",
      "download": true,
      "balasan": "berkas text/csv (Content-Disposition)"
    },
    "getTemplate": {
      "method": "GET",
      "uri": "/sdi/index/getTemplate",
      "wajib": [],
      "ringkas": "entri tema portal dari xml/theme.xml untuk domain sekarang (dev/prod, logo, banner, name, organization, …); dipakai index-banner.vue",
      "balasan": "objek entri <portal>"
    },
    "loadConfig": {
      "method": "GET",
      "uri": "/sdi/index/loadConfig",
      "wajib": [],
      "ringkas": "hitung persona SDI dari role + penugasan OPD/wilayah/data (xml/userroles.xml; admin tanpa OPD = Walidata Daerah opd_id 14, OPD 7/42/28 khusus), simpan nama_profile ke sesi, plus daftar tahun dan tahun aktif",
      "balasan": "{profile:{name, level, data, opd, wilayah[, opd_id]} / [], options_tahun:[{nama}], active_year}"
    },
    "setYear": {
      "method": "GET",
      "uri": "/sdi/index/setYear/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "simpan tahun aktif (id = tahun) ke member.attr akun sesi — menimpa seluruh attr, tanpa validasi, mengubah data lewat GET; lalu redirect ke /",
      "balasan": "302 Location /"
    },
    "bulk": {
      "method": "GET",
      "uri": "/sdi/index/bulk/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "daftar_data milik instansi id beserta satu kolom per tahun berisi nilai dataset berstatus approved (view_dataset_status); sumber dropdown/webgrid; tanpa login",
      "balasan": "array baris daftar_data + {<tahun>: nilai / null}"
    }
  },
  "field": [],
  "alur": {
    "pilihan": [
      "bulk"
    ]
  }
}
```
<!-- manifest:mvc:index end -->
