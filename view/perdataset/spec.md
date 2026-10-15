<!-- spec phpVB: app=sdi mvc=perdataset diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `perdataset` — Per Data Set.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Data disimpan di tabel `daftar_data`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Rekap dan salinan beku: Tombol hitung rekap dan simpan salinan bertanggal
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 03 Pengumpulan (Entri per dataset, Hitung rekap dan snapshot).
- Halaman untuk Produsen Data mengisi satu daftar data di banyak wilayah dan banyak tahun sekaligus: tabel daftar data instansi dengan nilai kabupaten per tahun, tombol Input Data untuk beralih ke lembar isian tingkat kabupaten dan tombol Browse untuk kembali.
- Bentangkan baris untuk melihat dan mengisi nilai per kecamatan × tahun; bentangkan satu kecamatan untuk mengisi nilai per desa/kelurahan × tahun. Tahun yang sudah disetujui (approved) tidak boleh tertimpa, dan setiap nilai yang berubah dicatat nilai lamanya sebagai riwayat.
- Roda gigi per baris: lihat metadata, Rekap Semua (kecamatan dari jumlah desa lalu kabupaten dari jumlah kecamatan), Rekap Kecamatan (kabupaten dari jumlah kecamatan), dan unduh XLSX berisi kecamatan/desa × semua tahun dengan baris TOTAL kabupaten.
- Hanya akun login; member tanpa penugasan OPD ditolak. Bila dibangun ulang: terapkan pemeriksaan penugasan instansi/wilayah/daftar data pada SEMUA aksi simpan dan rekap (bukan hanya saat membuka halaman), jadikan rekap kabupaten aksi POST, hormati aturan rekap satuan, dan beri tahu pengguna bila isian bukan angka.
- Menu Pengumpulan > Per Dataset; tautan unduh di komponen tabel bersama sebaiknya mengikuti alamat halaman masing-masing, bukan selalu menunjuk halaman ini.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
