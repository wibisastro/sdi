<!-- spec phpVB: app=sdi mvc=datadelete diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `datadelete` — Daftar Data Terhapus.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Arsip data terhapus — Data yang dihapus masuk arsip (siapa, kapan) dan bisa dikembalikan.
Data disimpan di tabel `history_daftar_data`.

Fitur:
- Arsip data terhapus: Data yang dihapus masuk arsip (siapa, kapan) dan bisa dikembalikan
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil

Hak akses: halaman hanya untuk webmaster (pemilik app).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: Panduan SDI 02 Perencanaan (hapus daftar data diarsipkan dan dapat dipulihkan webmaster).
- Halaman baca-saja berisi arsip daftar data yang telah dihapus: ID asli, nama, instansi, siapa yang menghapus dan kapan; baris dibentangkan untuk membaca metadata terakhirnya.
- Per baris sediakan tombol Pulihkan yang mengembalikan daftar data dengan ID aslinya lalu mengeluarkannya dari arsip; minta konfirmasi sebelum memulihkan.
- Sediakan panel filter (kata kunci, referensi, type, jenis) dan unduhan XLS/CSV untuk semua baris atau halaman yang tampil; bila webmaster memilih instansi, tampilkan arsip instansi itu saja.
- Hanya webmaster, untuk halaman dan semua permintaan data. Tidak bermenu sendiri: ditampilkan sebagai tab Terhapus di halaman Metadata. Bila dibangun ulang: pemulihan memakai permintaan POST, arsip tanpa instansi/penghapus tetap tampil, dan rincian membaca definisi standar memakai ID asli.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
