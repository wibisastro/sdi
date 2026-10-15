<!-- spec phpVB: app=sdi mvc=standardata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `standardata` — Standar Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Data disimpan di tabel `standar_data`.

Isian tiap baris:
- Konsep Data (`konsep_data`) — teks
- Definisi — teks panjang; wajib
- Klasifikasi — teks panjang; wajib
- Ukuran — teks panjang; wajib
- Dasar Rujukan (`dasar_rujukan`) — teks panjang; wajib

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Standar data, klasifikasi) dan 04-pemeriksaan (Pembina hanya menelaah daftar data yang sudah punya standar).
- Halaman berisi daftar data milik instansi yang dipilih di topbar; tiap daftar data punya satu standar: definisi (wajib), klasifikasi, ukuran, dasar rujukan. Tidak ada tambah/hapus baris — daftar data dikelola di halaman Daftar/Metadata.
- Dua mode dengan tombol Browse/Input: tabel dengan baris yang bisa dibentangkan dan form Ubah per baris; serta grid entri massal untuk halaman yang sedang tampil, kolom klasifikasi berupa pilihan yang hanya berisi klasifikasi milik daftar data di baris itu.
- Klasifikasi harus benar-benar ditolak bila tidak terdaftar untuk daftar data itu, dan disimpan sebagai rujukan ke klasifikasi (bukan teks) baik dari form maupun dari grid.
- Hanya admin dan webmaster; admin instansi hanya boleh mengubah standar daftar data instansinya.
- Menu Perencanaan > Standar; isi Klasifikasi Data dulu sebelum standar.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
