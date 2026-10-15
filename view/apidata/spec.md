<!-- spec phpVB: app=sdi mvc=apidata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `apidata` — API Data (referensi Puskesmas).
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data untuk aplikasi lain — Alamat JSON yang bisa dipanggil situs web atau aplikasi lain.

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; tidak ada narasi; dari kode.
- Endpoint JSON tanpa halaman dan tanpa menu di alamat /sdi/api/getPuskesmas yang mengembalikan daftar puskesmas sebagai sumber pilihan isian Puskesmas pada form data stunting.
- Baca-saja; bila tabel kosong kembalikan penanda kosong yang dikenali komponen tabel, bila tabel belum ada kembalikan galat yang jelas.
- Bila dibangun ulang: kembalikan hanya kolom yang perlu untuk dropdown (id, nama) dan pertimbangkan menyatukannya dengan referensi Puskesmas yang dikelola di Perencanaan > Data Dasar supaya tidak ada dua tabel puskesmas.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
