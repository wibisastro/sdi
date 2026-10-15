<!-- spec phpVB: app=sdi mvc=copy diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `copy` — Copy Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi; dari kode (utilitas migrasi riwayat nilai).
- Halaman hanya berisi tombol Copy to Local; menekannya menghitung jumlah nilai yang tersimpan lalu membuka jendela dengan tombol Copy dan bilah progres.
- Penyalinan berjalan bertahap per 500 baris: setiap nilai disalin menjadi satu catatan riwayat nilai untuk daftar data, wilayah, level dan tahun yang sama, kecuali catatan itu sudah ada; tiap tahap disimpan utuh atau dibatalkan utuh.
- Hanya admin ke atas; halaman tidak bermenu dan dipakai saat migrasi data. Bila dibangun ulang: validasi batas awal/akhir tahap, aktifkan indikator proses pada tombol, dan tampilkan ringkasan berapa catatan yang dibuat.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
