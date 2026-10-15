# Manifest API — sdi/spatial v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "spatial",
  "judul": "Spatial",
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

Dokumen MVC ini: `/sdi/spatial/artefak` (konteks) · `/sdi/spatial/artefak/manifes` (kontrak API) · `/sdi/spatial/artefak/rilis` (riwayat) · `/sdi/spatial/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:spatial start -->
### spatial — Spatial

Konteks: Peta Google Maps penuh dengan sidebar layer wilayah; cmd yang dipakai UI hanya getListStunting (warna gradasi tematik stunting per wilayah). Peninggalan portal Kukar: folder KML, id kabupaten 64248, dan URL apispatial sdi.kukarkab.go.id tertanam di kode/komponen. Agen: getListStunting hanya untuk filter yang dipakai UI — jangan dipanggil dengan masukan bebas. (narasi: `…/spatial/artefak`). Pola P7; tabel `daftar_data`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| getMenuSidebarWilayah | GET | /sdi/spatial/getMenuSidebarWilayah | — | array {id, nama, label, jenis, detail[] (+color, allLabel untuk stunting)} | pohon layer spasial: daftar_data spasial + berkas di folder server per instansi (cabang 'wilayah' memakai id kabupaten Kukar 64248, cabang 'stunting' dari meta_data.interoperabilitas); tidak dipakai UI (sidebar memanggil wilayah/getMenuSidebar) |
| generateColorOpacityGradation | GET | /sdi/spatial/generateColorOpacityGradation | — | galat | helper internal pewarnaan (warna #RRGGBB + nilai numerik → warna AARRGGBB opasitas 10–90%), bukan cmd: dipanggil lewat HTTP menghasilkan galat |
| getListStunting | POST | `{cmd:'getListStunting', data}` → /sdi/spatial | wajib: data | array {nama, color, total} | jumlah kasus stunting per kecamatan (kabupaten) atau per kelurahan (kecamatan/kelurahan) di bawah wilayah_id untuk filter detail.field IN detail.value, diberi warna gradasi dari color; hanya dijaga login member — jangan dipanggil agen dengan masukan bebas |

```json manifest
{
  "mvc": "spatial",
  "judul": "Spatial",
  "pola": [
    "P7"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Peta Google Maps penuh dengan sidebar layer wilayah; cmd yang dipakai UI hanya getListStunting (warna gradasi tematik stunting per wilayah). Peninggalan portal Kukar: folder KML, id kabupaten 64248, dan URL apispatial sdi.kukarkab.go.id tertanam di kode/komponen. Agen: getListStunting hanya untuk filter yang dipakai UI — jangan dipanggil dengan masukan bebas.",
  "menu": "",
  "cmd": {
    "getMenuSidebarWilayah": {
      "method": "GET",
      "uri": "/sdi/spatial/getMenuSidebarWilayah",
      "wajib": [],
      "ringkas": "pohon layer spasial: daftar_data spasial + berkas di folder server per instansi (cabang 'wilayah' memakai id kabupaten Kukar 64248, cabang 'stunting' dari meta_data.interoperabilitas); tidak dipakai UI (sidebar memanggil wilayah/getMenuSidebar)",
      "balasan": "array {id, nama, label, jenis, detail[] (+color, allLabel untuk stunting)}"
    },
    "generateColorOpacityGradation": {
      "method": "GET",
      "uri": "/sdi/spatial/generateColorOpacityGradation",
      "wajib": [],
      "ringkas": "helper internal pewarnaan (warna #RRGGBB + nilai numerik → warna AARRGGBB opasitas 10–90%), bukan cmd: dipanggil lewat HTTP menghasilkan galat",
      "balasan": "galat"
    },
    "getListStunting": {
      "method": "POST",
      "uri": "/sdi/spatial",
      "body": {
        "cmd": "getListStunting",
        "data": {
          "wilayah_id": "id wilayah",
          "detail": {
            "field": "nama kolom tabel stunting",
            "value": [
              "nilai"
            ]
          },
          "color": "#RRGGBB"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "jumlah kasus stunting per kecamatan (kabupaten) atau per kelurahan (kecamatan/kelurahan) di bawah wilayah_id untuk filter detail.field IN detail.value, diberi warna gradasi dari color; hanya dijaga login member — jangan dipanggil agen dengan masukan bebas",
      "balasan": "array {nama, color, total}"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:spatial end -->
