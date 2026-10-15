<!-- spec phpVB: app=sdi mvc=ref_referensi diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `ref_referensi` — Referensi Referensi.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Data disimpan di tabel `ref_referensi`.

Isian tiap baris:
- Nama — teks; wajib

Fitur:
- Pilihan dari daftar: Isian dipilih dari daftar referensi (dropdown); daftarnya bisa dipakai halaman lain

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Data dasar: Referensi = tema IKU, SDGs, RPJMD…).
- Daftar nama tema/referensi indikator; tambah, ubah, hapus dengan konfirmasi.
- Hanya admin dan webmaster. Pemeriksaan login harus berlaku untuk SEMUA permintaan data dan simpan/hapus, bukan hanya saat membuka halaman.
- Daftar ini menjadi pilihan Referensi di form Metadata dan penyaring tema di halaman Terbuka/Terbatas/Tertutup; sediakan sumber pilihan yang aman dibaca halaman lain (untuk halaman publik, lewat jalur publik yang hanya-baca).
- Sebelum menghapus, beri tahu bila referensi masih dipakai metadata.
- Menu Perencanaan > Data Dasar > Referensi.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
