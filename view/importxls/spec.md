<!-- spec phpVB: app=sdi mvc=importxls diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `importxls` — Import XLS.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Impor dari Excel — Unggah berkas Excel lama lalu isinya masuk jadi data; baris gagal dilaporkan; templat kosong bisa diunduh.

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi khusus (Panduan SDI 03 hanya menyebut "Impor XLS lewat importxls"); dari kode.
- Halaman berisi pemilih berkas Excel dan tombol kirim; berkas dibaca di peramban dan baris-barisnya dikirim ke server untuk disimpan. Yang aktif saat ini: sheet KESEPAKATAN GEOSPASIAL berisi rencana daftar data hasil forum data, yang menjadi daftar data jenis Spasial beserta definisi standarnya.
- Saat impor, satuan, referensi (dipisah titik koma) dan instansi produsen dicocokkan dengan nama yang sudah ada dan dibuat baru bila belum ada; klasifikasi Tertutup/Terbatas/Terbuka dipetakan ke sifat data; nama data yang sudah ada dilewati.
- Sediakan juga impor data tematik stunting (rekap per puskesmas, rekap per desa, dan data balita per NIK) dari sheet masing-masing, dikirim bertahap per potongan baris.
- Halaman tidak bermenu. Bila dibangun ulang: wajib login admin/webmaster untuk halaman dan SEMUA pengiriman data, tampilkan ringkasan baris yang ditambah/dilewati/gagal, jangan menulis tetap kode/induk/tahun instansi baru, dan cegah baris ganda saat impor ulang.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
