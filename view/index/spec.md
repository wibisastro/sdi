<!-- spec phpVB: app=sdi mvc=index diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `index` — Portal SDI.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Kerangka aplikasi baru — Aplikasi baru dari nol: halaman depan dan menu sesuai hak akses.
Data disimpan di tabel `daftar_data`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Pilihan dari daftar: Isian dipilih dari daftar referensi (dropdown); daftarnya bisa dipakai halaman lain
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00 (peta proses) dan 01 (akun, role, persona).
- Halaman depan publik bertema per domain (judul, logo, banner dari konfigurasi tema); laporan tersemat ditampilkan dari konfigurasi portal, bukan alamat yang ditulis di halaman.
- Sediakan layanan konteks untuk topbar: wilayah aktif (atau kabupaten portal) beserta jalur kabupaten–kecamatan–desa, instansi aktif, role, dan apakah pilihan terkunci (anonim dan member).
- Hitung nama persona pengguna dari role dan penugasan OPD, wilayah, dan daftar data mengikuti berkas peran; nomor instansi khusus dibaca dari konfigurasi, bukan ditulis di kode.
- Menu samping dipilih per role (guest, member/admin/webmaster, anonim, atau berkas khusus portal); unduhan dataset per kecamatan/desa (XLSX, CSV, zip KML) hanya untuk data yang sudah disetujui dan bersifat terbuka, dengan nomor data divalidasi.
- Jangan sertakan halaman info server atau halaman versi; aksi yang mengubah sesi atau data akun harus memeriksa login, dan tujuan pengalihan dibatasi ke portal sendiri.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
