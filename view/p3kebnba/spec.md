<!-- spec phpVB: app=sdi mvc=p3kebnba diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `p3kebnba` — P3KE BNBA.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Data disimpan di tabel `p3ke_bnba`.

Isian tiap baris:
- ID Individu (`individu_id`) — angka; wajib
- Kode Kemdagri (`kode_dagri`) — angka; wajib
- Desil Kesejahteraan (`desil_kesejahteraan`) — angka; wajib
- Persentil — angka; wajib
- Prioritas Verval (`prioritas_verval`) — pilihan: Normal, NIK Duplikat; wajib
- Tahun Pemutakhiran (`pemutakhiran`) — angka; wajib
- Padan Dukcapil (`padan_dukcapil`) — pilihan: Padan, Tidak; wajib
- NIK — teks; wajib
- Nama — teks; wajib
- Tanggal Lahir (`tgl_lahir`) — tanggal; wajib
- Jenis Kelamin (`jenis_kelamin`) — pilihan: Laki - Laki, Perempuan; wajib
- Alamat — teks panjang; wajib
- Hubungan KK (`hubungan_kk`) — pilihan: Anak, Kepala Keluarga, Istri/Suami; wajib
- Status Kawin (`status_kawin`) — pilihan: Kawin, Belum Kawin, Cerai Mati; wajib
- Pekerjaan — pilihan: Tidak/Belum Bekerja, Wiraswasta, Pekerja Lepas, Pegawai Swasta, Petani, Pedagang, Pensiunan, Nelayan, PNS/TNI/Polri; wajib
- Status Pekerjaan (`status_pekerjaan`) — pilihan: Kosong, Pekerja Bebas, Buruh/Karyawan/Pegawai, Berusaha Sendiri, Berusaha dibantu Buruh Tetap/Dibayar, Pekerja Keluarga/Tidak Dibayar; wajib
- Pendidikan — pilihan: Tidak/Belum Sekolah, Masih SD/Sederajat, Tamat SD/Sederajat, Masih SLTP/Sederajat, Tamat SLTP/Sederajat, Masih SLTA/Sederajat, Tamat SLTA/Sederajat; wajib
- Usia — angka; wajib
- Kelompok Usia (`kelompok_usia`) — teks panjang; wajib
- Penerima BPNT (`bpnt`) — pilihan: Ya, Tidak; wajib
- Penerima BPUM (`bpum`) — pilihan: Ya, Tidak; wajib
- Penerima BST (`bst`) — pilihan: Ya, Tidak; wajib
- Penerima PKH (`pkh`) — pilihan: Ya, Tidak; wajib
- Penerima Sembako (`sembako`) — pilihan: Ya, Tidak; wajib
- Penerima Prakerja (`prakerja`) — pilihan: Ya, Tidak; wajib
- Penerima KUR (`kur`) — pilihan: Ya, Tidak; wajib

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: Panduan SDI 03-pengumpulan bagian Data tematik (stunting, P3KE) dan persona Produsen Data Tematik (Panduan 01).
- Halaman data P3KE per individu dengan rekap yang mengikuti wilayah pilihan di topbar: tingkat kabupaten per kecamatan, tingkat kecamatan per kelurahan (judul kolom bertingkat PENERIMA → program → Ya/Tidak untuk BPNT, BPUM, BST, PKH, Sembako, Prakerja, KUR, dengan baris total), tingkat kelurahan daftar NIK dan nama yang bisa dibentangkan.
- Di tingkat kelurahan sediakan tab Input berupa lembar isian massal 31 kolom (ID keluarga, tahun pemutakhiran, wilayah, kode Kemdagri, desil, persentil, alamat, ID individu, prioritas verval, nama, NIK, tanggal lahir, padan Dukcapil, jenis kelamin, hubungan KK, status kawin, pekerjaan, status pekerjaan, pendidikan, usia, kelompok usia, tujuh program bansos); kecamatan/kelurahan di lembar hanya berisi wilayah konteks, dan provinsi sampai kelurahan yang tersimpan selalu diambil dari wilayah konteks. Simpan seluruh lembar sekaligus dan perbarui baris yang NIK-nya sudah ada; tambahkan pemeriksaan isi (NIK 16 digit, pilihan baku) sebelum menyimpan.
- Simpan konteks wilayah di sesi dengan kunci khusus halaman ini agar tidak bertabrakan dengan halaman P3KE lain.
- Hanya member yang ditugaskan ke instansi konteks (atau webmaster) yang boleh membuka halaman dan memanggil semua permintaan data/simpan — data berisi NIK dan status kesejahteraan; tidak ada entri menu (dibuka lewat tautan langsung).
- Selaraskan pilihan form dengan isian tabel: Padan Dukcapil memakai Padan/Tidak Padan, dan sembilan pilihan pekerjaan harus dapat disimpan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
