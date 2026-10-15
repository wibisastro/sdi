# Manifest API — sdi/wilayah v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "wilayah",
  "judul": "Wilayah",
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

Dokumen MVC ini: `/sdi/wilayah/artefak` (konteks) · `/sdi/wilayah/artefak/manifes` (kontrak API) · `/sdi/wilayah/artefak/rilis` (riwayat) · `/sdi/wilayah/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:wilayah start -->
### wilayah — Wilayah

Konteks: Peta Google Maps batas wilayah dengan sidebar pohon kecamatan → kelurahan; KML diambil `map-wilayah.vue` dari tautan berbagi berkas eksternal. Warisan portal Kukar: id dataset 6484, id kabupaten 64248, dan folder berkas ditulis mati sehingga di portal lain sidebar kosong/tidak relevan. Hanya halaman yang menuntut admin (J09) — `getMenuSidebar` tidak memeriksa login; jangan dijadikan acuan izin. (narasi: `…/wilayah/artefak`). Pola P7; tabel `wilayah`; auth `admin` (hanya halaman index() — cmd JSON anonim (J09)).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| getMenuSidebar | GET | /sdi/wilayah/getMenuSidebar | — | array [{id, nama (slug), label, filename / null, level_label, detail:[kelurahan dengan kunci sama]}] | pohon kecamatan→kelurahan (anak wilayah id 64248, hard-code) + nama berkas KML yang cocok di folder dokumen dataset 6484; tanpa cek login; berkas di urutan pertama dianggap tidak ada |
| getMap | GET | /sdi/wilayah/getMap | — | galat MethodNotExist | TIDAK ADA — kode dikomentari; memanggilnya membalas MethodNotExist (KML kini dari tautan berbagi eksternal / apispatial) |

Field form (* = wajib): nama* text · level hidden (1, 2, 3, 4)

```json manifest
{
  "mvc": "wilayah",
  "judul": "Wilayah",
  "pola": [
    "P7"
  ],
  "tabel": "wilayah",
  "auth": {
    "level": "admin",
    "scope": "index",
    "catatan": "J09: cmd JSON tidak memeriksa login — hanya halaman index()"
  },
  "konteks": "Peta Google Maps batas wilayah dengan sidebar pohon kecamatan → kelurahan; KML diambil `map-wilayah.vue` dari tautan berbagi berkas eksternal. Warisan portal Kukar: id dataset 6484, id kabupaten 64248, dan folder berkas ditulis mati sehingga di portal lain sidebar kosong/tidak relevan. Hanya halaman yang menuntut admin (J09) — `getMenuSidebar` tidak memeriksa login; jangan dijadikan acuan izin.",
  "menu": "",
  "cmd": {
    "getMenuSidebar": {
      "method": "GET",
      "uri": "/sdi/wilayah/getMenuSidebar",
      "wajib": [],
      "ringkas": "pohon kecamatan→kelurahan (anak wilayah id 64248, hard-code) + nama berkas KML yang cocok di folder dokumen dataset 6484; tanpa cek login; berkas di urutan pertama dianggap tidak ada",
      "balasan": "array [{id, nama (slug), label, filename / null, level_label, detail:[kelurahan dengan kunci sama]}]"
    },
    "getMap": {
      "method": "GET",
      "uri": "/sdi/wilayah/getMap",
      "wajib": [],
      "ringkas": "TIDAK ADA — kode dikomentari; memanggilnya membalas MethodNotExist (KML kini dari tautan berbagi eksternal / apispatial)",
      "download": false,
      "balasan": "galat MethodNotExist"
    }
  },
  "field": [
    {
      "name": "nama",
      "type": "text",
      "label": "Nama",
      "required": true
    },
    {
      "name": "level",
      "type": "hidden",
      "label": "Level",
      "required": false,
      "options": {
        "1": "provinsi",
        "2": "kabupaten",
        "3": "kecamatan",
        "4": "kelurahan"
      }
    }
  ],
  "alur": {}
}
```
<!-- manifest:mvc:wilayah end -->
