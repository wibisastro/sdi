# Manifest API — sdi/payment v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "payment",
  "judul": "Payment",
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

Dokumen MVC ini: `/sdi/payment/artefak` (konteks) · `/sdi/payment/artefak/manifes` (kontrak API) · `/sdi/payment/artefak/rilis` (riwayat) · `/sdi/payment/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:payment start -->
### payment — Payment

Konteks: Halaman teknis/uji coba (bukan bagian proses SDI, warisan portal Kukar): member memasukkan nominal, `submit` meminta QRIS dinamis ke Xendit (nominal + biaya layanan 0,71 % dibulatkan ke atas) dan mengembalikan string QR + tautan gambar. Tidak ada tabel; transaksi tidak dicatat. (narasi: `…/payment/artefak`). Pola P10; tabel `chatgpt`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| calculator | GET | /sdi/payment/calculator | — | galat 500 | BUKAN endpoint: helper hitung biaya layanan ceil(0,71 % × nominal) yang ikut terbuka karena public; bila dipanggil langsung gagal (argumen array → TypeError) — jangan dipanggil |
| submit | POST | `{cmd:'submit', data}` → /sdi/payment | wajib: data | {qr_string, qr_link (gambar QR api.qrserver.com 400×400), amount} | galat 'Xendit API Error: {…}' | buat QRIS dinamis di Xendit (amount = total + ceil(0,71 % × total), kedaluwarsa 1 hari) — memicu tagihan pada akun merchant; cukup login member, nominal bebas, tidak dicatat di basis data |
| qrCode | GET | /sdi/payment/qrCode | — | galat 500 | BUKAN endpoint: helper pemanggil Xendit milik submit yang ikut terbuka karena public; dipanggil langsung gagal sebelum menghubungi Xendit (argumen array → TypeError) — jangan dipanggil |

```json manifest
{
  "mvc": "payment",
  "judul": "Payment",
  "pola": [
    "P10"
  ],
  "tabel": "chatgpt",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Halaman teknis/uji coba (bukan bagian proses SDI, warisan portal Kukar): member memasukkan nominal, `submit` meminta QRIS dinamis ke Xendit (nominal + biaya layanan 0,71 % dibulatkan ke atas) dan mengembalikan string QR + tautan gambar. Tidak ada tabel; transaksi tidak dicatat.",
  "menu": "",
  "cmd": {
    "calculator": {
      "method": "GET",
      "uri": "/sdi/payment/calculator",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper hitung biaya layanan ceil(0,71 % × nominal) yang ikut terbuka karena public; bila dipanggil langsung gagal (argumen array → TypeError) — jangan dipanggil",
      "balasan": "galat 500"
    },
    "submit": {
      "method": "POST",
      "uri": "/sdi/payment",
      "body": {
        "cmd": "submit",
        "data": {
          "total": "<nominal rupiah>"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "buat QRIS dinamis di Xendit (amount = total + ceil(0,71 % × total), kedaluwarsa 1 hari) — memicu tagihan pada akun merchant; cukup login member, nominal bebas, tidak dicatat di basis data",
      "balasan": "{qr_string, qr_link (gambar QR api.qrserver.com 400×400), amount} | galat 'Xendit API Error: {…}'"
    },
    "qrCode": {
      "method": "GET",
      "uri": "/sdi/payment/qrCode",
      "wajib": [],
      "ringkas": "BUKAN endpoint: helper pemanggil Xendit milik submit yang ikut terbuka karena public; dipanggil langsung gagal sebelum menghubungi Xendit (argumen array → TypeError) — jangan dipanggil",
      "balasan": "galat 500"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:payment end -->
