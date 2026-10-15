<!-- spec phpVB: app=sdi mvc=wilayah diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `wilayah` — Wilayah.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Peta lokasi — Titik/batas wilayah tampil di peta, unggah KML per wilayah.
Data disimpan di tabel `wilayah`.

Isian tiap baris:
- Nama — teks; wajib

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi; dari kode (fitur spasial warisan portal Kukar).
- Halaman peta penuh dengan panel samping berisi daftar kecamatan yang bisa dibuka ke kelurahan/desa; mencentang wilayah menampilkan batasnya di peta, dan wilayah tanpa berkas memberi pemberitahuan.
- Akar kecamatan diambil dari kabupaten portal dan folder berkas batas dari konfigurasi server — jangan menulis nomor wilayah, nomor dataset, atau alamat folder di kode.
- Berkas batas wilayah dilayani dari endpoint portal sendiri, bukan tautan berbagi pribadi; kunci peta dibaca dari konfigurasi.
- Halaman dan daftar panel samping hanya untuk admin ke atas; tidak dimasukkan ke menu.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
