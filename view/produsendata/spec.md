<!-- spec phpVB: app=sdi mvc=produsendata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `produsendata` — Input Data Realisasi (Per Wilayah).
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Bentuk halaman: Peta lokasi — Titik/batas wilayah tampil di peta, unggah KML per wilayah.
Data disimpan di tabel `dataset`.

Fitur:
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Rekap dan salinan beku: Tombol hitung rekap dan simpan salinan bertanggal

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: Panduan SDI 03 Pengumpulan (entri per wilayah, berkas/KML, hitung rekap).
- Halaman mengikuti wilayah yang dipilih di bilah konteks atas: kabupaten menampilkan rekap kabupaten, kecamatan menampilkan rekap kecamatan, kelurahan/desa menampilkan daftar nilai desa dengan tombol untuk membuka lembar isian massal (kolom angka) dan menyimpannya. Judul halaman menyebut tahun aktif.
- Hanya daftar data instansi yang sedang dipilih yang tampil, dibatasi lagi oleh penugasan data dan wilayah akun. Nilai yang sudah disetujui penelaah tidak boleh tertimpa; nilai bertipe formula dan pertumbuhan dihitung otomatis, bukan diketik; setiap perubahan menyimpan nilai lama sebagai riwayat yang bisa dilihat per baris.
- Per baris sediakan unggah berkas pendukung/KML (disimpan per daftar data dan diberi awalan kode wilayah), daftar & unduh & hapus berkas, serta pop-up peta yang menampilkan lapisan KML. Di kepala tabel sediakan Hitung Formula untuk desa/kelurahan dan Rekap Per Data untuk kecamatan/kabupaten, serta unduhan Excel nilai semua wilayah.
- Hanya member yang punya penugasan instansi (admin/webmaster boleh melihat); lembar isian dan tombol rekap hanya untuk akun berpenugasan instansi selain BPS. Menu Pengumpulan > Per Wilayah.
- Bila dibangun ulang: pemeriksaan login dan penugasan (instansi, wilayah, daftar data) berlaku untuk SEMUA permintaan termasuk simpan, rekap, unggah, unduh dan hapus berkas; berkas hanya dibaca/ditulis/dihapus di dalam folder dokumen daftar data itu; folder dokumen diambil dari konfigurasi.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
