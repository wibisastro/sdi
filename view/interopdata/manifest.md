# Manifest API — sdi/interopdata v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "interopdata",
  "judul": "Interop Data",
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

Dokumen MVC ini: `/sdi/interopdata/artefak` (konteks) · `/sdi/interopdata/artefak/manifes` (kontrak API) · `/sdi/interopdata/artefak/rilis` (riwayat) · `/sdi/interopdata/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:interopdata start -->
### interopdata — Interop Data

Konteks: Perencanaan prinsip interoperabilitas SDI: per daftar data (konsep data) instansi konteks dicatat endpoint pertukaran — protokol http/ftp/soap, endpoint data, perlu autentikasi + endpoint autentikasi, format csv/json/xml, ukuran, keterangan — diisi lewat webgrid. Agen: simpan = POST save berisi baris array 11 kolom; interop_data dikunci daftar_data_id (bukan meta_data_id seperti di json/DDL lama). (narasi: `…/interopdata/artefak`). Pola P4 + M2 + M4; tabel `interop_data`; auth `admin` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| count | GET | /sdi/interopdata/count/{id} | wajib: id | {totalRecord} | jumlah daftar data instansi konteks; id diabaikan |
| table | GET | /sdi/interopdata/table/{scroll}/{id} | wajib: scroll, id | array baris {id, nama, daftar_data_id, konsep_data, interop_data_id, protocol, data_endpoint, authtentication, authorization_endpoint, format, size, satuan, keterangan} / {data:'empty'} | satu halaman daftar data instansi konteks LEFT JOIN interop_data (konsep tanpa interop tetap tampil); scroll diingat di sesi untuk webgrid; id diabaikan |
| detail | GET | /sdi/interopdata/detail/{id} | wajib: id | {konsep_data, protocol, data_endpoint, authtentication:'Ya' / 'Tidak', authorization_endpoint, format, size} | kartu interop satu daftar data (id = daftar_data.id) |
| getDataWebgrid | GET | /sdi/interopdata/getDataWebgrid | — | array of array | isi webgrid: halaman yang sama dengan pemanggilan table terakhir (scroll dari sesi) sebagai baris 11 kolom [interop_data_id, daftar_data_id, konsep_data, satuan, protocol, data_endpoint, auth Ya/Tidak, authorization_endpoint, format, size, keterangan] |
| save | POST | `{cmd:'save', data}` → /sdi/interopdata | wajib: data | {class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} / galat 'ERROR:… baris ke=N …' | simpan baris webgrid: validasi (protocol http / ftp / soap, auth Ya / Tidak, endpoint/format/size wajib; nilai format tidak benar-benar diperiksa) lalu upsert interop_data per baris berdasarkan kolom 0 (id interop); tidak memeriksa bahwa daftar data milik instansi konteks |
| validate | GET | /sdi/interopdata/validate | — | null | helper validasi internal untuk save, bukan cmd (dipanggil langsung tanpa daftar baris tidak bermakna) |

Alur: **rincian** table → detail.

Field form (* = wajib): meta_data_id* gov2component (sumber: vue/field-meta_data_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)) · protocol* select (http, ftp, soap) · data_endpoint* text · authtentication checkbox · authorization_endpoint* text · format* select (csv, json, xml) · size* text

```json manifest
{
  "mvc": "interopdata",
  "judul": "Interop Data",
  "pola": [
    "P4",
    "M2",
    "M4"
  ],
  "tabel": "interop_data",
  "auth": {
    "level": "admin",
    "scope": "ctor"
  },
  "konteks": "Perencanaan prinsip interoperabilitas SDI: per daftar data (konsep data) instansi konteks dicatat endpoint pertukaran — protokol http/ftp/soap, endpoint data, perlu autentikasi + endpoint autentikasi, format csv/json/xml, ukuran, keterangan — diisi lewat webgrid. Agen: simpan = POST save berisi baris array 11 kolom; interop_data dikunci daftar_data_id (bukan meta_data_id seperti di json/DDL lama).",
  "menu": "Perencanaan > Interop (menu_all.xml, menu_karo.xml); Prinsip SDI > Interop (menu_admin_bps_bappeda.xml)",
  "cmd": {
    "count": {
      "method": "GET",
      "uri": "/sdi/interopdata/count/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "jumlah daftar data instansi konteks; id diabaikan",
      "balasan": "{totalRecord}"
    },
    "table": {
      "method": "GET",
      "uri": "/sdi/interopdata/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "satu halaman daftar data instansi konteks LEFT JOIN interop_data (konsep tanpa interop tetap tampil); scroll diingat di sesi untuk webgrid; id diabaikan",
      "balasan": "array baris {id, nama, daftar_data_id, konsep_data, interop_data_id, protocol, data_endpoint, authtentication, authorization_endpoint, format, size, satuan, keterangan} / {data:'empty'}"
    },
    "detail": {
      "method": "GET",
      "uri": "/sdi/interopdata/detail/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "kartu interop satu daftar data (id = daftar_data.id)",
      "balasan": "{konsep_data, protocol, data_endpoint, authtentication:'Ya' / 'Tidak', authorization_endpoint, format, size}"
    },
    "getDataWebgrid": {
      "method": "GET",
      "uri": "/sdi/interopdata/getDataWebgrid",
      "wajib": [],
      "ringkas": "isi webgrid: halaman yang sama dengan pemanggilan table terakhir (scroll dari sesi) sebagai baris 11 kolom [interop_data_id, daftar_data_id, konsep_data, satuan, protocol, data_endpoint, auth Ya/Tidak, authorization_endpoint, format, size, keterangan]",
      "balasan": "array of array"
    },
    "save": {
      "method": "POST",
      "uri": "/sdi/interopdata",
      "body": {
        "cmd": "save",
        "data": {
          "data": [
            [
              "interop_data_id|null",
              "daftar_data_id",
              "konsep_data",
              "satuan",
              "http|ftp|soap",
              "data_endpoint",
              "Ya|Tidak",
              "authorization_endpoint",
              "csv|json|xml",
              "size",
              "keterangan"
            ]
          ]
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "simpan baris webgrid: validasi (protocol http / ftp / soap, auth Ya / Tidak, endpoint/format/size wajib; nilai format tidak benar-benar diperiksa) lalu upsert interop_data per baris berdasarkan kolom 0 (id interop); tidak memeriksa bahwa daftar data milik instansi konteks",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Data Berhasil disimpan'} / galat 'ERROR:… baris ke=N …'"
    },
    "validate": {
      "method": "GET",
      "uri": "/sdi/interopdata/validate",
      "wajib": [],
      "ringkas": "helper validasi internal untuk save, bukan cmd (dipanggil langsung tanpa daftar baris tidak bermakna)",
      "balasan": "null"
    }
  },
  "field": [
    {
      "name": "meta_data_id",
      "type": "gov2component",
      "label": "Meta Data",
      "required": true,
      "sumber": "vue/field-meta_data_id.vue (M7: komponen memuat opsi sendiri, biasanya GET bulk MVC sumber)"
    },
    {
      "name": "protocol",
      "type": "select",
      "label": "Protocol",
      "required": true,
      "options": {
        "http": "Http",
        "ftp": "Ftp",
        "soap": "Soap"
      }
    },
    {
      "name": "data_endpoint",
      "type": "text",
      "label": "Data Endpoint",
      "required": true
    },
    {
      "name": "authtentication",
      "type": "checkbox",
      "label": "Authtentication",
      "required": false
    },
    {
      "name": "authorization_endpoint",
      "type": "text",
      "label": "Authtentication Endpoint",
      "required": true
    },
    {
      "name": "format",
      "type": "select",
      "label": "Format",
      "required": true,
      "options": {
        "csv": "Csv",
        "json": "Json",
        "xml": "Xml"
      }
    },
    {
      "name": "size",
      "type": "text",
      "label": "Size",
      "required": true
    }
  ],
  "alur": {
    "rincian": [
      "table",
      "detail"
    ]
  }
}
```
<!-- manifest:mvc:interopdata end -->
