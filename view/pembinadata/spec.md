<!-- spec phpVB: app=sdi mvc=pembinadata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `pembinadata` — Pembina Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Persetujuan bertahap — Data diperiksa/diputus berurutan oleh beberapa pejabat.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 04-pemeriksaan (Metadata) dan 01-akun-role-penugasan.
- Halaman telaah metadata untuk Pembina Data: admin BPS menelaah daftar data Statistik, admin Bappeda menelaah daftar data Spasial; yang tampil hanya daftar data yang sudah punya standar data.
- Tiap baris punya tombol Approval: pilih Approved atau Rejected dan tulis catatan, lalu riwayat telaah bisa dilihat; status metadata per tahun mengikuti telaah terakhir dan tidak memengaruhi status pemeriksaan sektoral.
- Hanya admin dengan penugasan instansi BPS atau Bappeda yang boleh membuka dan menelaah; webmaster boleh melihat tanpa tombol. Bila dibangun ulang: terapkan gerbang itu di server untuk semua perintah, bukan hanya saat membuka halaman.
- Bila dibangun ulang, samakan perintah simpan dengan dialog Approval yang dipakai halaman telaah lain (baca review dan catatan, sediakan pembacaan status telaah untuk dialog), hitung jumlah baris dari tabel yang benar, dan isi kolom badge telaah per baris.
- Menu Pemeriksaan > Metadata.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
