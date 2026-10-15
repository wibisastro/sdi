<!-- spec phpVB: app=sdi mvc=opd diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `opd` — Organisasi Perangkat Daerah.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data bertingkat — Data berinduk-beranak yang ditelusuri per tingkat.
Data disimpan di tabel `kementerian`.

Isian tiap baris:
- Kode — teks; wajib
- Portal — teks; wajib
- Nama — teks; wajib
- Tahun — angka; wajib

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Pilihan dari daftar: Isian dipilih dari daftar referensi (dropdown); daftarnya bisa dipakai halaman lain

Hak akses: halaman hanya untuk webmaster (pemilik app).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00 (peta proses) dan 01 (penugasan OPD).
- Kelola daftar instansi dua tingkat: eselon 1 di akar, eselon 2 di bawahnya; klik nama eselon 1 untuk melihat eselon 2, dengan jejak navigasi di atas tabel.
- Induk dan tingkat instansi baru diambil dari posisi navigasi saat menambah — jangan memaku induk ke satu nomor tertentu; sediakan perintah tingkat anak agar drill-down berjalan.
- Isian portal adalah slug singkat instansi yang dipakai halaman lain untuk mengenali BPS, Bappeda, PUTR, dan Diskominfo.
- Hanya webmaster, dan pemeriksaan berlaku untuk semua aksi termasuk tambah, ubah, hapus, dan daftar — versi lama hanya menjaga halaman.
- Sediakan daftar instansi eselon 2 sebagai sumber pilihan isian instansi di halaman lain (mengikuti instansi konteks bila sudah dipilih); menu Sekretariat > OPD.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
