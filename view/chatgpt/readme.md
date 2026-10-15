# Chatgpt — sdi/chatgpt

- Untuk apa: halaman eksperimen tanya-jawab ke OpenAI. Tombol **Chat** membuka modal *Prompt* → `chat` meneruskan prompt ke OpenAI Responses API (`gpt-4o-mini`) → jawaban disimpan bersama prompt; tabel di bawahnya menampilkan arsip (id, prompt, waktu, penanya). Tidak ada narasi SDI yang memintanya; bukan bagian alur pengumpulan/pemeriksaan data.
- Pengguna & peran: tidak bermenu (URL langsung `/sdi/chatgpt`; sidebar `menu_all.xml`). `authenticate('member')` di konstruktor: setiap akun login dapat mengirim prompt (berbiaya bagi organisasi) dan membaca arsip prompt semua orang (`table`, `loadChat/{id}` tidak memeriksa pemilik). Kunci layanan diambil dari pengaturan server. Catatan keamanan internal: tiket #11001.
- Tabel: `chatgpt` (prompt, response, created_at, created_by; DDL tidak ada di `sql/`); `member` (nama penanya). Tanpa `json/chatgpt.json`.
- Relasi: `chatgpt.created_by` → `member.account_id` (INNER JOIN: arsip tanpa pasangan member tidak tampil). `loadChat/{id}` = `chatgpt.id`. Layanan luar: `https://api.openai.com/v1/responses`.
- Aturan bisnis: satu prompt = satu panggilan OpenAI + satu baris arsip; jawaban diambil dari `output[0].content[0].text`. Kekurangan: controller tidak punya `count` sehingga `sdi-tablepack` gagal menghitung total (MethodNotExist); komponen `pop-up-chat-gpt` yang dirujuk view dan toolbox ⚙ ▸ Chat tidak ada berkasnya, jadi `loadChat` tidak punya pemanggil; galat OpenAI dikembalikan sebagai string, bukan objek notifikasi.

Kontrak API: `/sdi/chatgpt/artefak/manifes` · riwayat versi: `/sdi/chatgpt/artefak/rilis` · prompt spesifikasi: `/sdi/chatgpt/artefak/spek`.
