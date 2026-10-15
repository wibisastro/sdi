<!-- spec phpVB: app=sdi mvc=dcat diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dcat` — Katalog DCAT (Data Terbuka).
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data untuk aplikasi lain — Alamat JSON yang bisa dipanggil situs web atau aplikasi lain.
Bentuk halaman: Halaman publik baca-saja — Masyarakat melihat data tanpa login dan tanpa tombol ubah.
Data disimpan di tabel `daftar_data`.

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 05 Penyebarluasan dan Pemanfaatan (menu DCAT) dan kebutuhan pemanenan Portal Satu Data Provinsi Jawa Timur (format DCAT-US 1.1 data.json).
- Sediakan katalog data terbuka mesin-baca tanpa login: satu alamat data.json berisi seluruh daftar data bersifat Terbuka, satu alamat per dataset (identifier), dan unduhan nilai per wilayah per tahun dalam CSV, XLSX (dengan lembar Metadata), dan JSON bentuk panjang; semuanya boleh diambil dari situs lain (CORS) dan di-cache satu jam.
- Halaman katalog menampilkan alamat data.json yang bisa disalin, tabel berkolom nama field DCAT dengan panel filter (kata kunci, referensi, type, jenis, urusan beserta sub-urusan), rincian rekaman DCAT per baris, dan tautan ke halaman dataset, metadata JSON, CSV, XLSX, dan data JSON.
- Metadata DCAT diambil dari isian Metadata daftar data (deskripsi, kata kunci, lisensi, kontak, tanggal terbit) dengan cadangan dari definisi standar data dan berkas konfigurasi katalog; tema = urusan tanpa awalan "Urusan Pemerintahan Bidang"; penerbit = instansi produsen.
- Pertimbangkan hanya menerbitkan nilai yang sudah disetujui (approved) — sekarang semua nilai tersimpan ikut terbit.
- Menu Penyebarluasan > DCAT.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
