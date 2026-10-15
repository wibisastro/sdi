<!-- spec phpVB: app=sdi mvc=koderef diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `koderef` — Kode Referensi.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data bertingkat — Data berinduk-beranak yang ditelusuri per tingkat.
Data disimpan di tabel `kode_referensi`.

Isian tiap baris:
- Kode — teks; wajib
- Referensi Arsitektur (`referensi_arsitektur`) — teks panjang; wajib
- Deskripsi Referensi (`deskripsi_referensi`) — teks panjang; wajib

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Data dasar: Kode referensi) — tanpa narasi rinci.
- Daftar kode referensi bertingkat: arsitektur → referensi → taksonomi; klik nama untuk membuka tingkat di bawahnya, jejak navigasi di atas tabel.
- Isian tiap tingkat sama: kode, nama referensi/arsitektur, deskripsi; tingkat ditentukan dari induk yang sedang dibuka. Tolak penambahan di bawah taksonomi (tingkat terakhir).
- Hanya admin dan webmaster; semua permintaan ikut diperiksa login.
- Halaman ini belum bermenu dan belum dipakai halaman lain; putuskan dulu apakah perlu menu Perencanaan > Data Dasar > Kode dan pilihan Kode Referensi di form Metadata sebelum membangun ulang.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
