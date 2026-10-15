<!-- spec phpVB: app=sdi mvc=agen diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `agen` — Agen Sesi gov3sdi.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data untuk aplikasi lain — Alamat JSON yang bisa dipanggil situs web atau aplikasi lain.

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: rencana gov3sdi-mcp (identitas agen) dan panduan SDI 07 (tool gov3sdi).
- Tanpa halaman: hanya dua perintah — cek hidup yang melaporkan apakah kredensial agen sudah dikonfigurasi, dan penukaran email pemilik sesi agen menjadi sesi portal.
- Penukaran hanya bila kredensial bersama di header cocok; tanpa kredensial terkonfigurasi fitur mati; setiap penolakan mengembalikan kode galat yang jelas dan tidak pernah menerbitkan sesi.
- Hanya akun yang sudah pernah login ke portal, tepat satu baris per email, dan berstatus aktif; jangan pernah membuat akun baru.
- Masa berlaku sesi bawaan 8 jam, paling lama 24 jam; catat setiap permintaan (hasil, email, sesi agen, alamat IP) tanpa menyimpan token.
- Penukaran dibatasi lajunya per pemanggil, dan pertimbangkan beralih ke endpoint agen bawaan framework agar nama header dan perintahnya seragam antar-app.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
