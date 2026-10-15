<!-- spec phpVB: app=sdi mvc=ewalidata_ref_dssd diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `ewalidata_ref_dssd` — E-Wali Data Reference.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Kirim ke sistem pusat — Tombol kirim/tarik data ke aplikasi lain, status kirim tercatat per baris.
Data disimpan di tabel `dssd_ref`.

Fitur:
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 05-penyebarluasan-pemanfaatan (Referensi DSSD) dan dokumentasi API e-Walidata SIPD.
- Halaman referensi indikator e-Walidata SIPD: tabel baca-saja daftar indikator (kode, uraian, satuan, tag, bidang urusan, status, tanggal pembaruan dan sinkron terakhir) dengan baris yang bisa dibentangkan untuk rinciannya.
- Tombol Sync Now menarik seluruh referensi terbaru dari e-Walidata dan memperbarui salinan lokal; tombol Copy to Local menyalin referensi per potongan menjadi daftar data dan standar data lokal (beserta satuan dan urusan) dengan bilah kemajuan.
- Bila dibangun ulang: batasi Sync dan Copy untuk admin/webmaster, ambil kode pemda dan kunci API dari Pengaturan, jangan menimpa satuan dan urusan yang sudah ada, dan isi instansi produsen untuk daftar data hasil salinan.
- Tidak ada di menu (dibuka lewat alamat langsung); terkait halaman E-Walidata untuk pengiriman nilai.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
