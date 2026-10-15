# Manifest API — sdi/chatgpt v1.0.0

<!-- manifest:app start -->
```json manifest-app
{
  "skema": 1,
  "app": "sdi",
  "mvc": "chatgpt",
  "judul": "Chatgpt",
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

Dokumen MVC ini: `/sdi/chatgpt/artefak` (konteks) · `/sdi/chatgpt/artefak/manifes` (kontrak API) · `/sdi/chatgpt/artefak/rilis` (riwayat) · `/sdi/chatgpt/artefak/spek` (prompt spesifikasi) · tambah `/berkas` untuk markdown mentah. Indeks app: `/sdi/artefak`.

## Konvensi transport

- JSON hanya bila `Accept: application/json`; GET `/{app}/{mvc}/{cmd}/{id}` (tabel `/table/{scroll}/{id}`, `count/0`); POST `/{app}/{mvc}` body `{cmd, …}`.
- Sesi: cookie `Gov2Session`; 401 `NotLogin`, 403 `Unauthorized`, 422 validasi. 200 ≠ sukses — baca `class`/`notification` (J18).
- Hapus/ubah: panggil `edit/{id}` (atau `getTags/{id}`) dulu dan tunjukkan barisnya ke pengguna sebelum `del`/`update`/`unSetTag`.
<!-- manifest:mvc:chatgpt start -->
### chatgpt — Chatgpt

Konteks: Halaman teknis/eksperimen (bukan bagian proses SDI): member mengirim prompt ke OpenAI Responses API (`gpt-4o-mini`, kunci dari pengaturan server) dan pasangan prompt–jawaban diarsipkan ke tabel `chatgpt`. Setiap `chat` menimbulkan biaya pada kunci organisasi; arsip dapat dibaca semua member. (narasi: `…/chatgpt/artefak`). Pola P10; tabel `chatgpt`; auth `member` (konstruktor → semua cmd).

| cmd | method | URL / body | argumen | balasan | catatan |
|---|---|---|---|---|---|
| table | GET | /sdi/chatgpt/table/{scroll}/{id} | wajib: scroll, id | array baris {id, prompt, response, created_at, created_by(nama)} | {data:'empty', level:'1'} | arsip seluruh prompt semua pengguna, terbaru dulu, dengan nama penanya (JOIN member); tidak disaring per pemilik |
| chat | POST | `{cmd:'chat', data}` → /sdi/chatgpt | wajib: data | {class:'success', callback:'infoSnackbar', notification:'Prompt Selesai !'} | {class:'danger', notification} | string mentah 'HTTP <kode> -> …' / 'Request error: …' bila OpenAI gagal | kirim prompt ke OpenAI (gpt-4o-mini) lalu simpan prompt + jawaban ke arsip; memakan biaya API, cukup login member, tanpa batas waktu permintaan |
| loadChat | GET | /sdi/chatgpt/loadChat/{id} | wajib: id | {prompt, response(HTML)} | baca satu arsip (`chatgpt.id`) dengan jawaban diubah dari markdown ke HTML; tidak memeriksa pemilik arsip; komponen pemanggilnya (pop-up-chat-gpt) tidak ada |
| formatResponse | GET | /sdi/chatgpt/formatResponse | — | galat 500 | helper internal — bukan endpoint (markdown→HTML milik loadChat); bila dipanggil langsung gagal (galat 500) — jangan dipanggil |

```json manifest
{
  "mvc": "chatgpt",
  "judul": "Chatgpt",
  "pola": [
    "P10"
  ],
  "tabel": "chatgpt",
  "auth": {
    "level": "member",
    "scope": "ctor"
  },
  "konteks": "Halaman teknis/eksperimen (bukan bagian proses SDI): member mengirim prompt ke OpenAI Responses API (`gpt-4o-mini`, kunci dari pengaturan server) dan pasangan prompt–jawaban diarsipkan ke tabel `chatgpt`. Setiap `chat` menimbulkan biaya pada kunci organisasi; arsip dapat dibaca semua member.",
  "menu": "",
  "cmd": {
    "table": {
      "method": "GET",
      "uri": "/sdi/chatgpt/table/{scroll}/{id}",
      "wajib": [
        "scroll",
        "id"
      ],
      "ringkas": "arsip seluruh prompt semua pengguna, terbaru dulu, dengan nama penanya (JOIN member); tidak disaring per pemilik",
      "balasan": "array baris {id, prompt, response, created_at, created_by(nama)} | {data:'empty', level:'1'}"
    },
    "chat": {
      "method": "POST",
      "uri": "/sdi/chatgpt",
      "body": {
        "cmd": "chat",
        "data": {
          "prompt": "<teks>"
        }
      },
      "wajib": [
        "data"
      ],
      "ringkas": "kirim prompt ke OpenAI (gpt-4o-mini) lalu simpan prompt + jawaban ke arsip; memakan biaya API, cukup login member, tanpa batas waktu permintaan",
      "balasan": "{class:'success', callback:'infoSnackbar', notification:'Prompt Selesai !'} | {class:'danger', notification} | string mentah 'HTTP <kode> -> …' / 'Request error: …' bila OpenAI gagal"
    },
    "loadChat": {
      "method": "GET",
      "uri": "/sdi/chatgpt/loadChat/{id}",
      "wajib": [
        "id"
      ],
      "ringkas": "baca satu arsip (`chatgpt.id`) dengan jawaban diubah dari markdown ke HTML; tidak memeriksa pemilik arsip; komponen pemanggilnya (pop-up-chat-gpt) tidak ada",
      "balasan": "{prompt, response(HTML)}"
    },
    "formatResponse": {
      "method": "GET",
      "uri": "/sdi/chatgpt/formatResponse",
      "wajib": [],
      "ringkas": "helper internal — bukan endpoint (markdown→HTML milik loadChat); bila dipanggil langsung gagal (galat 500) — jangan dipanggil",
      "balasan": "galat 500"
    }
  },
  "field": [],
  "alur": {}
}
```
<!-- manifest:mvc:chatgpt end -->
