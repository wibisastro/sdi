<!-- spec phpVB: app=sdi mvc=daftardata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `daftardata` — Daftar Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Data disimpan di tabel `daftar_data`.

Isian tiap baris:
- Nama — teks; wajib

Fitur:
- Riwayat perubahan: Tercatat siapa mengubah apa dan kapan; satu baris bisa dikembalikan ke versi sebelumnya
- Arsip data terhapus: Data yang dihapus masuk arsip (siapa, kapan) dan bisa dikembalikan
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: Panduan SDI 02 Perencanaan (Daftar data vs Metadata).
- Halaman memakai tab Daftar · Tambah · Ubah: Daftar berisi tabel nama data dan instansi produsennya; Tambah dan Ubah membuka lembar isian massal seperti spreadsheet untuk menambah nama baru atau mengganti nama baris yang sedang tampil di tabel; ingatkan pengguna bila isian lembar belum disimpan saat pindah tab.
- Tabel hanya menampilkan daftar data milik instansi yang sedang dipilih; akun berpenugasan BPS melihat semua instansi. Tab Tambah/Ubah dan tombol ubah hanya untuk akun tanpa penugasan instansi (Walidata Daerah, webmaster) dan akun BPS; admin instansi lain hanya membaca.
- Menghapus tidak permanen: baris dipindahkan ke arsip data terhapus yang bisa dipulihkan webmaster. Setiap tambah/ubah dicatat sebagai riwayat versi yang bisa dilihat dan dipulihkan dari menu baris History.
- Sediakan panel filter (kata kunci, referensi, type, jenis), kartu rincian metadata saat baris dibentangkan, serta unduhan XLS/CSV untuk semua baris atau hanya halaman yang tampil.
- Menu Perencanaan > Daftar; kelengkapan metadata diisi di halaman Metadata atas tabel yang sama. Bila dibangun ulang: pemeriksaan login admin berlaku untuk SEMUA permintaan, bukan hanya halaman, dan pengunjung tanpa login tidak boleh melihat atau mengubah daftar data.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
