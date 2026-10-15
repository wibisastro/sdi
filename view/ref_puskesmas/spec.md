<!-- spec phpVB: app=sdi mvc=ref_puskesmas diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `ref_puskesmas` — Referensi Puskesmas.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Data disimpan di tabel `ref_puskesmas`.

Isian tiap baris:
- Kode — teks; wajib
- Nama — teks; wajib
- Alamat — teks panjang; wajib

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi; dari kode (sisa modul stunting).
- Halaman daftar puskesmas sederhana: kode, nama, alamat; tambah, ubah, hapus dengan konfirmasi.
- Hanya admin dan webmaster; semua permintaan data ikut diperiksa login.
- Halaman ini tidak punya menu. Bila dibangun ulang, putuskan dulu apakah harus disatukan dengan tabel puskesmas yang dipakai halaman stunting dan impor Excel — sekarang keduanya terpisah dan tidak saling membaca.
- Lokasi puskesmas (kecamatan/kelurahan) sudah ada kolomnya di tabel tetapi belum bisa diisi dari form; tambahkan pilihan wilayah bila datanya diperlukan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
