<!-- spec phpVB: app=sdi mvc=ref_satuan diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `ref_satuan` — Referensi Satuan.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Data disimpan di tabel `ref_satuan`.

Isian tiap baris:
- Nama — teks; wajib
- Rekap — pilihan: Akumulasi, Rata - Rata, Formula; wajib

Fitur:
- Pilihan dari daftar: Isian dipilih dari daftar referensi (dropdown); daftarnya bisa dipakai halaman lain

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Satuan dan rekap) dan 03-pengumpulan (Hitung rekap).
- Daftar satuan dengan pilihan cara rekap: akumulasi, rata-rata, atau formula; jelaskan arti tiap pilihan di form karena salah pilih membuat angka kecamatan/kabupaten salah.
- Hanya admin dan webmaster. Pemeriksaan login harus berlaku untuk SEMUA permintaan data dan simpan/hapus, bukan hanya saat membuka halaman.
- Daftar ini menjadi pilihan Satuan di form Metadata dan dasar perhitungan rekap di halaman pengumpulan; beri peringatan sebelum menghapus satuan yang masih dipakai daftar data.
- Menu Perencanaan > Data Dasar > Satuan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
