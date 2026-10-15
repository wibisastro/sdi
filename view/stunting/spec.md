<!-- spec phpVB: app=sdi mvc=stunting diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `stunting` — Stunting.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Data disimpan di tabel `stunting2`.

Isian tiap baris:
- NIK — teks; wajib
- Nama (`name`) — teks; wajib
- Jenis Kelamin (`jk`) — pilihan: Laki - Laki, Perempuan; wajib
- Tanggal Lahir (`tgl_lahir`) — tanggal; wajib
- BB Lahir (`bb_lahir`) — angka; wajib
- TB Lahir (`tb_lahir`) — angka; wajib
- Nama Ortu (`nama_ortu`) — teks; wajib
- Provinsi (`prov`) — teks; wajib
- Kota — teks; wajib
- Kecamatan (`kec`) — teks; wajib
- Puskesmas — teks; wajib
- Desa — teks; wajib
- Posyandu — teks; wajib
- RT — teks; wajib
- RW — teks; wajib
- Alamat — teks panjang; wajib
- Usia Saat Ukur (`usia_saat_ukur`) — teks; wajib
- Tanggal Pengukuran (`tanggal_pengukuran`) — tanggal; wajib
- Berat — angka; wajib
- Tinggi — angka; wajib
- BB/U (`bb_u`) — teks; wajib
- TB/U (`tb_u`) — teks; wajib
- BB/TB (`bb_tb`) — teks; wajib
- Naik BB (`naik_bb`) — teks; wajib

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: Panduan SDI 03-pengumpulan bagian Data tematik (stunting, P3KE) dan persona Produsen Data Tematik (Panduan 01).
- Halaman data stunting per balita (by name by address) dengan rekap yang mengikuti wilayah pilihan di topbar: tingkat kabupaten per kecamatan dan puskesmas, tingkat kecamatan per kelurahan dan puskesmas, tingkat kelurahan daftar balita. Rekap menghitung balita ditimbang/diukur, stunting (TB/U pendek + sangat pendek), wasting (BB/TB gizi buruk + gizi kurang), underweight (BB/U sangat kurang + kurang) beserta persentasenya; jaga agar pembagian nol menghasilkan 0 dan semua persen dikali 100.
- Di tingkat kecamatan sediakan tab Input berupa lembar isian massal 24 kolom (NIK sampai naik berat badan) dengan pilihan kecamatan/kelurahan dari wilayah itu dan pilihan baku untuk BB/U, TB/U, BB/TB. Simpan seluruh lembar sekaligus: periksa semua baris dulu (NIK 16 digit, pesan menyebut nomor baris), tolak semuanya bila satu baris salah, dan perbarui baris yang NIK-nya sudah ada. Provinsi dan kabupaten diambil dari wilayah portal, jangan dikunci ke nilai tetap.
- Di daftar balita per kelurahan, status verifikasi (pending/valid/invalid) bisa diklik untuk diubah dan waktu verifikasinya dicatat; baris bisa dibentangkan untuk melihat seluruh isian.
- Hanya member yang ditugaskan ke instansi konteks (atau webmaster) yang boleh membuka halaman; terapkan pemeriksaan penugasan yang sama untuk semua permintaan data, simpan, dan verifikasi (bukan hanya halaman), dan batasi ubah status ke peran yang berwenang — data berisi NIK dan alamat balita.
- Tidak ada entri menu (dibuka lewat tautan langsung). Satukan tabel dengan impor XLS dan peta stunting agar data yang sama terlihat di semua halaman, dan isi kecamatan/kelurahan untuk balita yang ditambah lewat form agar ikut terhitung di rekap.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
