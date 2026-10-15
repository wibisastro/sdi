<!-- spec phpVB: app=sdi mvc=ref_urusan diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `ref_urusan` — Referensi Urusan.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Data bertingkat — Data berinduk-beranak yang ditelusuri per tingkat.
Data disimpan di tabel `ref_urusan`.

Isian tiap baris:
- Organisasi Perangkat Daerah (`opd_id`) — isian khusus; diambil dari vue/field-opd_id.vue
- Kode — teks; wajib
- Nama — teks; wajib

Fitur:
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Isian berantai: Pilihan bergantung pada pilihan lain, mis. pilih gedung lalu lantai lalu ruang

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Data dasar: Urusan = kategori → urusan, dengan OPD).
- Dua tingkat: daftar kategori di akar; klik kategori membuka tab Urusan berisi urusan di bawahnya beserta instansi pengampunya; jejak navigasi di atas tabel untuk kembali ke akar.
- Form kategori: kode dan nama. Form urusan: kode, nama, dan pilihan instansi pengampu. Induk urusan diambil dari kategori yang sedang dibuka.
- Hanya admin dan webmaster; pemeriksaan login harus berlaku untuk SEMUA permintaan data dan simpan/hapus (sekarang hanya saat membuka halaman).
- Sediakan daftar semua urusan (dengan instansi pengampu) untuk pilihan Urusan di form Metadata.
- Perbaiki bila dibangun ulang: jumlah baris harus dihitung per tingkat yang sedang dibuka, sediakan data anak untuk klik baris, dan cegah menghapus kategori yang masih punya urusan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
