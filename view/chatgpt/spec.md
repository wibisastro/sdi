<!-- spec phpVB: app=sdi mvc=chatgpt diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `chatgpt` — Chatgpt.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Kirim ke sistem pusat — Tombol kirim/tarik data ke aplikasi lain, status kirim tercatat per baris.
Data disimpan di tabel `chatgpt`.

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; tidak ada narasi SDI; dari kode.
- Halaman tanya-jawab ke OpenAI: tombol Chat membuka kotak isian prompt; setelah dikirim, jawaban disimpan bersama prompt-nya dan daftar arsip di bawahnya segar kembali. Arsip menampilkan nomor, prompt, waktu, dan nama penanya, terbaru di atas.
- Dari tiap baris arsip pengguna bisa membuka jendela yang menampilkan prompt dan jawaban; jawaban markdown (judul, blok kode, kode sebaris, daftar) ditampilkan sebagai HTML yang aman (teks dinetralkan dulu sebelum diformat).
- Kunci OpenAI, alamat layanan, dan nama model diambil dari pengaturan server, tidak pernah ditulis di kode; batasi waktu tunggu permintaan dan tampilkan galat layanan sebagai notifikasi yang rapi.
- Karena tiap prompt memakan biaya, batasi halaman ke peran yang diputuskan pemilik (mis. admin) dan tampilkan arsip hanya milik penanya sendiri kecuali webmaster; tidak ada entri menu.
- Daftar arsip harus bisa menghitung jumlah baris untuk paginasi.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
