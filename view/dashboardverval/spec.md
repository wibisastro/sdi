<!-- spec phpVB: app=sdi mvc=dashboardverval diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dashboardverval` — Dashboard Pemeriksaan.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Ringkasan dan grafik — Kartu angka dan grafik untuk pimpinan, klik untuk rincian.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00-peta-proses dan 04-pemeriksaan, kontrak lama dashboardverval.
- Halaman pemantauan baca-saja tahap Pemeriksaan: donat status telaah tingkat kabupaten (disetujui, tertunda, ditolak).
- Tabel kartu berisi sepuluh daftar: data tertunda/disetujui/ditolak tingkat kabupaten, data yang belum ditelaah/disetujui/ditolak oleh Walidata Pendukung dan oleh Walidata, serta data yang sudah diberi advis Pembina Data; tiap kartu membuka jendela rincian daftar data beserta OPD-nya.
- Untuk semua anggota yang login; akun yang terikat OPD hanya melihat data OPD-nya. Data spasial tidak dihitung.
- Rincian kartu hanya menerima jenis, status, dan peran penelaah dari daftar yang diizinkan, dikirim sebagai parameter kueri; bila bagian Kecamatan dihidupkan, perbaiki hitungan ditolak dan penyaring OPD-nya.
- Menu Pemeriksaan > Dashboard, sejajar dengan halaman telaah Sektoral, Metadata, dan Spasial.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
