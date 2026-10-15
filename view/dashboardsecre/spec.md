<!-- spec phpVB: app=sdi mvc=dashboardsecre diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dashboardsecre` — Dashboard Sekretariat.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Ringkasan dan grafik — Kartu angka dan grafik untuk pimpinan, klik untuk rincian.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi khusus (panduan SDI 00-peta-proses hanya menyebut Dashboard di grup Sekretariat); dari kode dan kontrak lama dashboardsecre.
- Halaman untuk anggota yang login yang hanya menampilkan laporan Looker Studio milik portal ini, selebar halaman dan tinggi sekitar 1400 piksel; tidak ada tabel, isian, atau grafik buatan aplikasi.
- Laporan dipilih berdasarkan wilayah kabupaten portal (saat ini Sumenep, Sintang, Selayar); simpan pasangan wilayah → alamat laporan sebagai pengaturan, bukan tertulis di halaman, dan tampilkan pesan bila portal belum punya laporan.
- Grafik jumlah data per tahun yang dulu disalin dari dashboard admin tidak dibawa (sudah dimatikan di versi lama).
- Menu Sekretariat > Dashboard, di atas Petugas dan halaman penugasan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
