<!-- spec phpVB: app=sdi mvc=ref_wilayah diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `ref_wilayah` — Ref Wilayah.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data bertingkat — Data berinduk-beranak yang ditelusuri per tingkat.
Data disimpan di tabel `wilayah`.

Isian tiap baris:
- Nama — teks; wajib

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Pilihan dari daftar: Isian dipilih dari daftar referensi (dropdown); daftarnya bisa dipakai halaman lain

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi khusus; dari kode (panduan SDI hanya menyebut wilayah sebagai konteks entri dan telaah).
- Halaman baca-saja pohon wilayah portal: mulai dari kecamatan di kabupaten portal, klik untuk turun ke kelurahan/desa, jejak navigasi INDONESIA → kabupaten → kecamatan.
- Hanya admin dan webmaster; pemeriksaan login harus berlaku untuk SEMUA permintaan, bukan hanya saat membuka halaman.
- Data wilayah adalah master bersama lintas portal — jangan sediakan tambah/ubah/hapus di sini; bila memang perlu, ubah hanya nama dan jangan pernah menyentuh induk/tingkat baris.
- Menu Sekretariat > Wilayah. Penugasan wilayah ke petugas tetap di halaman penugasan wilayah; pemilihan wilayah aktif tetap lewat panel Wilayah di topbar.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
