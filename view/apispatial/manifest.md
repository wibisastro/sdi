# Manifest API — sdi/apispatial v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "apispatial",
  "judul": "API Spasial (penyaji KML)",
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

Dokumen MVC ini: `/sdi/apispatial/artefak` (konteks) · `/sdi/apispatial/artefak/manifes` (kontrak API) · `/sdi/apispatial/artefak/rilis` (riwayat) · `/sdi/apispatial/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:apispatial start -->
### apispatial — API Spasial (penyaji KML)

Konteks: Endpoint headless tanpa login yang menyajikan berkas KML dari folder dokumen SDI untuk peta Google (vue/spatial-map.vue): batas wilayah apa adanya, lapisan berwarna, dan lingkaran radius puskesmas. Agen: masukan lewat query string (?filename=, ?nama=&color=, ?id=&filename=); folder KML memakai jalur server warisan yang belum dipastikan ada di server ini — hasil bisa kosong. (narasi: `…/apispatial/artefak`). Pola P9 + P7; tabel `daftar_data`; auth `public` (tanpa authenticate()).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| getMap | GET | /sdi/apispatial/getMap?filename={filename} | wajib: filename | isi berkas mentah (KML) lalu exit; berkas tidak ada → kosong + warning | kirim isi berkas KML batas wilayah (folder daftar data 'wilayah') apa adanya; tanpa login; tanpa Content-Type; balasan berkas |
| getLayerStunting | GET | /sdi/apispatial/getLayerStunting?nama={nama}&color={color} | wajib: nama, color | KML (application/vnd.google-earth.kml+xml, Content-Disposition) / tanpa isi bila berkas tidak ada | baca {nama}.kml di folder dataset 'wilayah', beri setiap Placemark warna garis/poligon = color (KML AABBGGRR) dan nama = NAMA wilayah, kirim ulang sebagai KML; tanpa login; balasan berkas |
| getLayerPuskesmas | GET | /sdi/apispatial/getLayerPuskesmas?id={id}&filename={filename} | wajib: id, filename | KML (application/vnd.google-earth.kml+xml) / tanpa isi bila berkas tidak ada | ambil titik koordinat Placemark dari {filename} di folder daftar data {id}, bangun poligon lingkaran dengan color & radius dari meta_data.interoperabilitas daftar data itu, kirim KML; tanpa login; balasan berkas |

```json manifest
{
  "mvc": "apispatial",
  "judul": "API Spasial (penyaji KML)",
  "pola": [
    "P9",
    "P7"
  ],
  "tabel": "daftar_data",
  "auth": {
    "level": "public",
    "scope": "none"
  },
  "konteks": "Endpoint headless tanpa login yang menyajikan berkas KML dari folder dokumen SDI untuk peta Google (vue/spatial-map.vue): batas wilayah apa adanya, lapisan berwarna, dan lingkaran radius puskesmas. Agen: masukan lewat query string (?filename=, ?nama=&color=, ?id=&filename=); folder KML memakai jalur server warisan yang belum dipastikan ada di server ini — hasil bisa kosong.",
  "menu": "",
  "cmd": {
    "getMap": {
      "method": "GET",
      "uri": "/sdi/apispatial/getMap?filename={filename}",
      "wajib": [
        "filename"
      ],
      "ringkas": "kirim isi berkas KML batas wilayah (folder daftar data 'wilayah') apa adanya; tanpa login; tanpa Content-Type",
      "download": true,
      "balasan": "isi berkas mentah (KML) lalu exit; berkas tidak ada → kosong + warning"
    },
    "getLayerStunting": {
      "method": "GET",
      "uri": "/sdi/apispatial/getLayerStunting?nama={nama}&color={color}",
      "wajib": [
        "nama",
        "color"
      ],
      "ringkas": "baca {nama}.kml di folder dataset 'wilayah', beri setiap Placemark warna garis/poligon = color (KML AABBGGRR) dan nama = NAMA wilayah, kirim ulang sebagai KML; tanpa login",
      "download": true,
      "balasan": "KML (application/vnd.google-earth.kml+xml, Content-Disposition) / tanpa isi bila berkas tidak ada"
    },
    "getLayerPuskesmas": {
      "method": "GET",
      "uri": "/sdi/apispatial/getLayerPuskesmas?id={id}&filename={filename}",
      "wajib": [
        "id",
        "filename"
      ],
      "ringkas": "ambil titik koordinat Placemark dari {filename} di folder daftar data {id}, bangun poligon lingkaran dengan color & radius dari meta_data.interoperabilitas daftar data itu, kirim KML; tanpa login",
      "download": true,
      "balasan": "KML (application/vnd.google-earth.kml+xml) / tanpa isi bila berkas tidak ada"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:apispatial end -->
