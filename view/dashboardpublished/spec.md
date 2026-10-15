<!-- spec phpVB: app=sdi mvc=dashboardpublished diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dashboardpublished` — Dashboard Penyebarluasan.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Ringkasan dan grafik — Kartu angka dan grafik untuk pimpinan, klik untuk rincian.
Data disimpan di tabel `view_status`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00-peta-proses dan 05-penyebarluasan-pemanfaatan, kontrak lama dashboardpublished.
- Halaman ringkasan tahap Penyebarluasan untuk anggota yang login: jumlah daftar data yang sudah disetujui per OPD untuk tahun aktif (grafik batang) dan untuk semua tahun yang terdaftar di opsi Tahun (grafik garis).
- Akun yang terikat ke satu OPD hanya melihat OPD-nya; selain itu semua OPD.
- Laporan Looker Studio yang saat ini tersemat untuk portal Sumenep dijadikan pengaturan per portal (bukan alamat tertulis di halaman), dengan pesan kosong bila portal belum punya laporan.
- Hidupkan kembali kartu grafik bila dibangun ulang, dan pastikan sumber status menghasilkan nilai disetujui yang benar (bukan selalu tertunda).
- Menu Penyebarluasan > Dashboard, sejajar dengan Terbuka, DCAT, Terbatas, Tertutup.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
