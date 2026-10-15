<!-- spec phpVB: app=sdi mvc=interopdata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `interopdata` — Interop Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Data disimpan di tabel `interop_data`.

Isian tiap baris:
- Meta Data (`meta_data_id`) — isian khusus; diambil dari vue/field-meta_data_id.vue; wajib
- Protocol — pilihan: Http, Ftp, Soap; wajib
- Data Endpoint (`data_endpoint`) — teks; wajib
- Authtentication — centang
- Authtentication Endpoint (`authorization_endpoint`) — teks; wajib
- Format — pilihan: Csv, Json, Xml; wajib
- Size — teks; wajib

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Interop) dan prinsip interoperabilitas Satu Data Indonesia.
- Halaman dengan dua mode: Browse menampilkan daftar konsep data instansi beserta satuannya (baris bisa dibentangkan untuk melihat rincian interoperabilitas), Input menampilkan lembar isian massal untuk semua konsep data pada halaman yang sama.
- Lembar isian per konsep data: protokol (http/ftp/soap), endpoint data, perlu autentikasi (Ya/Tidak), endpoint autentikasi, format (csv/json/xml), ukuran, dan keterangan; simpan dengan konfirmasi, baris yang protokolnya kosong dilewati, dan kesalahan disebutkan per nomor baris.
- Hanya admin; admin instansi hanya melihat dan mengisi konsep data instansinya. Bila dibangun ulang: periksa di server bahwa konsep data yang disimpan milik instansi konteks, validasi format dengan benar, dan selaraskan skema tabel serta isian dengan kunci daftar data.
- Menu Perencanaan > Interop; konsep data berasal dari Daftar Data/Metadata.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
