<!-- spec phpVB: app=sdi mvc=klasifikasidata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `klasifikasidata` — Klasifikasi Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data bertingkat — Data berinduk-beranak yang ditelusuri per tingkat.
Data disimpan di tabel `klasifikasi_data`.

Isian tiap baris:
- Nama (`nama_klasifikasi`) — teks; wajib
- Keterangan — teks panjang

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Standar data, klasifikasi).
- Halaman dua tingkat: tabel daftar data milik instansi yang dipilih di topbar (baca-saja); klik satu daftar data membuka tab Klasifikasi Data berisi klasifikasinya (nama + keterangan) yang bisa ditambah, diubah, dihapus.
- Jejak navigasi di atas tabel untuk kembali ke daftar data; tambah klasifikasi hanya boleh setelah memilih daftar data — tolak dengan pesan jelas bila belum.
- Hanya admin dan webmaster; pemeriksaan login berlaku untuk SEMUA permintaan, dan admin instansi hanya boleh mengubah klasifikasi daftar data instansinya.
- Klasifikasi menjadi pilihan di halaman Standar Data; beri peringatan sebelum menghapus klasifikasi yang sudah dipakai standar data.
- Perbaiki bila dibangun ulang: jumlah baris tab klasifikasi harus menghitung klasifikasi daftar data itu, bukan jumlah daftar data.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
