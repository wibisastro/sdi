<!-- spec phpVB: app=sdi mvc=dashboardplanning diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dashboardplanning` — Dashboard Perencanaan.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Ringkasan dan grafik — Kartu angka dan grafik untuk pimpinan, klik untuk rincian.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi khusus (panduan SDI 00-peta-proses dan 02-perencanaan hanya menyebut grup Perencanaan); dari kode dan kontrak lama dashboardplanning.
- Halaman untuk anggota yang login yang hanya menampilkan laporan Looker Studio perencanaan milik portal ini, selebar halaman dan tinggi sekitar 1400 piksel; tidak ada tabel, isian, atau grafik buatan aplikasi.
- Laporan dipilih berdasarkan wilayah kabupaten portal (saat ini Sumenep, Sintang, Selayar); simpan pasangan wilayah → alamat laporan sebagai pengaturan, bukan tertulis di halaman, dan tampilkan pesan bila portal belum punya laporan.
- Menu Perencanaan > Dashboard, di atas Daftar, Klasifikasi, Standar, Metadata, dan Interop.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
