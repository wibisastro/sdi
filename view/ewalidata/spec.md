<!-- spec phpVB: app=sdi mvc=ewalidata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `ewalidata` — E-Walidata.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Kirim ke sistem pusat — Tombol kirim/tarik data ke aplikasi lain, status kirim tercatat per baris.
Data disimpan di tabel `daftar_data`.

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 05-penyebarluasan-pemanfaatan (e-Walidata) dan dokumentasi API e-Walidata SIPD.
- Halaman kirim data ke e-Walidata SIPD Kemendagri untuk tahun yang diatur di Pengaturan: tampilkan daftar data dengan kode indikator, nilai dan status kabupaten tahun itu, serta kapan dan oleh siapa terakhir dikirim.
- Tiap baris punya aksi Push (kirim nilai; nonaktif bila kode indikator kosong) dan Disable (usulkan nonaktifkan indikator dengan catatan); setiap kiriman dicatat dalam riwayat. Pengaturan Nama Produsen Data, Email Produsen Data, API Key, Kode Pemda, dan Tahun E-Walidata wajib terisi; ada opsi menampilkan hanya data yang sudah approved.
- Hanya admin; admin instansi hanya melihat data instansinya. Bila dibangun ulang: kirim lewat POST dengan konfirmasi, tolak data yang belum approved atau tanpa kode indikator, periksa isi balasan e-Walidata sebelum mencatat sukses, dan bedakan catatan push dari disable di riwayat.
- Tidak ada di menu sidebar (dibuka lewat alamat langsung); halaman Referensi DSSD (ewalidata_ref_dssd) memakai koneksi e-Walidata yang sama.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
