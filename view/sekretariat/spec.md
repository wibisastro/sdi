<!-- spec phpVB: app=sdi mvc=sekretariat diperbarui=2026-10-08 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `sekretariat` — Petugas.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Data disimpan di tabel `sekretariat`.

Isian tiap baris:
- Personel — teks; wajib
- Organisasi Perangkat Daerah (`opd_id`) — isian khusus; diambil dari vue/field-opd_id.vue; wajib
- PIC — teks; wajib
- SDI Role (`sdi_role`) — pilihan: Sekretaris, Pembina Sektoral, Pembina Spasial, Walidata, Walidata Pendukung, Produsen; wajib

Fitur:
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Pilihan dari daftar: Isian dipilih dari daftar referensi (dropdown); daftarnya bisa dipakai halaman lain

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: Narasi SEKRETARIAT - MONITORING.
- Halaman baca-saja untuk memantau petugas portal: tidak ada tambah, ubah, atau hapus.
- Tampilkan member portal beserta role dan penugasan instansi/wilayahnya; bentangkan baris untuk rincian satu akun: login terakhir, berapa kali login, email, dan daftar data yang ditugaskan.
- Hanya admin dan webmaster; pemeriksaan login berlaku untuk SEMUA cmd, bukan hanya halaman index (perbaiki J09 bila dibangun ulang).
- Menu Sekretariat > Petugas. Mengubah role/penugasan tetap di halaman masing-masing (Pengaturan > Role, opdmember, wilayahmember, datamember).

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
