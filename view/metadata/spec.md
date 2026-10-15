<!-- spec phpVB: app=sdi mvc=metadata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `metadata` — MetaData.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Bentuk halaman: Peta lokasi — Titik/batas wilayah tampil di peta, unggah KML per wilayah.
Data disimpan di tabel `daftar_data`.

Isian tiap baris:
- Produsen Data (`opd_id`) — isian khusus; diambil dari vue/field-opd_id.vue; wajib
- Kode Indikator (`kodeindikator`) — teks
- Nama — teks; wajib
- Jenis — isian khusus; diambil dari vue/field-jenis.vue; wajib
- jenis_spasial — isian khusus; diambil dari vue/field-jenis_spasial.vue
- Referensi (`referensi_id`) — isian khusus; diambil dari vue/field-referensi_id.vue
- Sifat Data (`sifat_data_id`) — isian khusus; diambil dari vue/field-sifat_data_id.vue; wajib
- Satuan (`satuan_id`) — isian khusus; diambil dari vue/field-satuan_id.vue
- Type — isian khusus; diambil dari vue/field-type.vue; wajib
- pertumbuhan_id — isian khusus; diambil dari vue/field-pertumbuhan_id.vue
- data_formula_id — isian khusus; diambil dari vue/field-data_formula_id.vue
- formula — isian khusus; diambil dari vue/field-formula.vue
- Prioritas — centang
- Cara Hitung (`cara_hitung`) — teks panjang
- Deskripsi (DCAT description) (`deskripsi`) — teks panjang
- Kata Kunci (DCAT keyword, pisahkan koma) (`kata_kunci`) — teks
- Lisensi (DCAT license) (`lisensi`) — pilihan: CC BY 4.0 - Creative Commons Attribution, CC BY-SA 4.0 - Creative Commons Attribution-ShareAlike, CC0 1.0 - domain publik, ODbL 1.0 - Open Database License
- Kontak (DCAT contactPoint: nama/unit) (`kontak_nama`) — teks
- Kontak (email) (`kontak_email`) — teks
- Tanggal Terbit (DCAT issued) (`tanggal_terbit`) — tanggal
- Urusan (`urusan_id`) — isian khusus; diambil dari vue/field-urusan_id.vue
- Periode — pilihan: 10 Tahunan, 5 Tahunan, 3 Tahunan, Tahunan, Semesteran, Caturwulanan, Triwulanan, Bulanan, Mingguan, Harian; wajib
- Jadwal Rilis (`jadwal_rilis`) — pilihan: Januari, Februari, Maret, April, Mei, Juni, Juli, Agustus, September, Oktober, November, Desember; wajib

Fitur:
- Riwayat perubahan: Tercatat siapa mengubah apa dan kapan; satu baris bisa dikembalikan ke versi sebelumnya
- Arsip data terhapus: Data yang dihapus masuk arsip (siapa, kapan) dan bisa dikembalikan
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Pilihan dari daftar: Isian dipilih dari daftar referensi (dropdown); daftarnya bisa dipakai halaman lain
- Isian berantai: Pilihan bergantung pada pilihan lain, mis. pilih gedung lalu lantai lalu ruang
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: Panduan SDI 02 Perencanaan (metadata, type data, jenis data, webgrid metadata).
- Halaman memakai tab Daftar · Tambah · Ubah · Terhapus. Daftar berisi tabel metadata dengan form lengkap; Tambah dan Ubah membuka lembar isian massal seperti spreadsheet (pilihan instansi, satuan, referensi, urusan dari data referensi); Terhapus menampilkan arsip data terhapus yang bisa dipulihkan, khusus webmaster.
- Isian Formula dan Data Formula hanya muncul untuk type formula, Pertumbuhan untuk type pertumbuhan, dan Jenis Spasial untuk jenis Spasial. Setiap tambah/ubah dicatat sebagai riwayat versi yang bisa dilihat dan dipulihkan dari menu baris History; menghapus memindahkan baris ke arsip, bukan menghapus permanen.
- Untuk baris jenis Spasial sediakan pembangkit peta turunan: Kombinasi (gabungan beberapa peta), Lingkaran (lingkaran berjari-jari tertentu di sekitar titik, dikaitkan data statistik) dan Tematik (warna wilayah kecamatan/kelurahan sesuai nilai data statistik); hasilnya disimpan sebagai berkas KML milik baris itu.
- Tabel hanya menampilkan daftar data instansi yang sedang dipilih (BPS melihat semua). Tab Tambah/Ubah dan tombol ubah hanya untuk akun tanpa penugasan instansi, akun BPS, dan webmaster; admin instansi lain hanya membaca. Menu Perencanaan > Metadata.
- Bila dibangun ulang: pemeriksaan login admin berlaku untuk SEMUA permintaan (termasuk unduhan metadata lengkap dan pembangkit peta), validasi baris webgrid dijalankan di server, kolom Urusan dicocokkan ke daftar urusan (bukan daftar instansi), dan folder berkas KML diambil dari konfigurasi, bukan ditulis tetap.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
