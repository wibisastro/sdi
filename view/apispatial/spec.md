<!-- spec phpVB: app=sdi mvc=apispatial diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `apispatial` — API Spasial (penyaji KML).
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data untuk aplikasi lain — Alamat JSON yang bisa dipanggil situs web atau aplikasi lain.
Bentuk halaman: Peta lokasi — Titik/batas wilayah tampil di peta, unggah KML per wilayah.
Data disimpan di tabel `daftar_data`.

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; tidak ada narasi; dari kode (panduan SDI 03 Pengumpulan hanya menyebut unggah KML).
- Penyaji berkas peta (KML) tanpa halaman dan tanpa menu untuk lapisan Google Maps: berkas batas wilayah apa adanya, lapisan wilayah yang diwarnai ulang dengan warna pilihan, dan lingkaran radius di sekitar titik puskesmas memakai warna & radius dari metadata interoperabilitas daftar data.
- Boleh diakses tanpa login karena diambil server Google, nama berkas yang diterima hanya nama tanpa folder dan berekstensi .kml, warna hanya kode warna sah; berkas tidak ada → 404; selalu kirim tipe konten KML.
- Folder berkas mengikuti folder unggahan dokumen SDI di server ini (dikonfigurasi, bukan jalur tetap), dan tidak bergantung pada sesi pengguna untuk menentukan instansi.
- Komponen peta harus memanggil alamat portal ini sendiri, bukan host kabupaten lain.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
