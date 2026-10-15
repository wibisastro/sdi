<!-- spec phpVB: app=sdi mvc=member diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `member` — Member.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Data disimpan di tabel `member`.

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 01 (akun, role, dan penugasan).
- Halaman daftar akun portal yang hanya bisa dibaca: kolom id, nama lengkap, dan role; tanpa tombol tambah, ubah, atau hapus dan tanpa formulir.
- Isi daftar mengikuti role yang membuka: webmaster melihat admin, member, dan guest; admin melihat member dan guest; selain itu hanya guest.
- Wajib login untuk halaman dan semua pemanggilan data, dan jangan kirim email atau account_id bila tidak diperlukan.
- Jumlah baris harus dihitung dengan saringan role yang sama dengan daftarnya; tidak ada drill-down anak.
- Tidak muncul di menu; daftar ini dipakai sebagai sumber pilihan akun di halaman Penugasan OPD dan Penugasan Wilayah.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
