<!-- spec phpVB: app=sdi mvc=p3kekeluarga diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `p3kekeluarga` — P3KE BNBA Keluarga.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Bentuk halaman: Isian massal seperti Excel — Banyak baris diisi sekaligus di tabel mirip spreadsheet, bisa tempel dari Excel, simpan sekali jalan.
Data disimpan di tabel `p3ke_keluarga`.

Isian tiap baris:
- Kode Kemdagri (`kode_dagri`) — angka; wajib
- Desil Kesejahteraan (`desil_kesejahteraan`) — angka; wajib
- Persentil — angka; wajib
- Prioritas Verval (`prioritas_verval`) — pilihan: Normal, NIK Duplikat; wajib
- Tahun Pemutakhiran (`pemutakhiran`) — angka; wajib
- NIK — teks; wajib
- Nama — teks; wajib
- NIK KK Padan Kemdagri (`nik_padan_kemdagri`) — pilihan: Padan, Tidak Padan; wajib
- Tanggal Lahir (`tgl_lahir`) — tanggal; wajib
- Jenis Kelamin (`jenis_kelamin`) — pilihan: Laki - Laki, Perempuan; wajib
- Alamat — teks panjang; wajib
- Status Kawin (`status_kawin`) — pilihan: Kawin, Belum Kawin, Cerai Mati; wajib
- Pekerjaan — pilihan: Tidak/Belum Bekerja, Wiraswasta, Pekerja Lepas, Pegawai Swasta, Petani, Pedagang, Pensiunan, Nelayan, PNS/TNI/Polri; wajib
- Status Pekerjaan (`status_pekerjaan`) — pilihan: Kosong, Pekerja Bebas, Buruh/Karyawan/Pegawai, Berusaha Sendiri, Berusaha dibantu Buruh Tetap/Dibayar, Pekerja Keluarga/Tidak Dibayar; wajib
- Pendidikan — pilihan: Tidak/Belum Sekolah, Masih SD/Sederajat, Tamat SD/Sederajat, Masih SLTP/Sederajat, Tamat SLTP/Sederajat, Masih SLTA/Sederajat, Tamat SLTA/Sederajat; wajib
- Kepemilikan Rumah (`kepemilikan_rumah`) — pilihan: Milik Sendiri, Bebas Sewa/Menumpang, Kontrak/Sewa, Dinas, Lainnya; wajib
- Memiliki Simpanan Uang/Perhiasan/Ternak/Lainnya (`memiliki_simpanan`) — pilihan: Ya, Tidak; wajib
- Jenis Atap (`jenis_atap`) — pilihan: Asbes/Seng, Kayu/Sirap, Genteng, Beton, Lainnya; wajib
- Kualitas Atap (`kualitas_atap`) — pilihan: Kosong, Bagus/Kualitas Tinggi, Jelek/Kualitas Rendah; wajib
- Jenis Dinding (`jenis_dinding`) — pilihan: Lainnya, Kayu/Papan, Seng, Tembok; wajib
- Kualitas Dinding (`kualitas_dinding`) — pilihan: Kosong, Bagus/Kualitas Tinggi, Jelek/Kualitas Rendah; wajib
- Jenis Lantai (`jenis_lantai`) — pilihan: Kayu/Papan, Semen, Keramik/Granit/Marmer/Ubin/Tegel/Teraso; wajib
- Kualitas Lantai (`kualitas_lantai`) — pilihan: Kosong, Bagus/Kualitas Tinggi, Jelek/Kualitas Rendah; wajib
- Sumber Penerangan (`sumber_penerangan`) — pilihan: Listrik PLN meteran, Listrik PLN non meteran, Listrik non-PLN, Bukan listrik; wajib
- Daya Listrik Terpasang (`daya_listrik`) — pilihan: Kosong, > 900 watt, =< 900 watt; wajib
- Bahan Bakar Memasak (`bahan_bakar`) — pilihan: Arang/Kayu, Listrik/Gas; wajib
- Sumber Air Minum (`sumber_air_minum`) — pilihan: Air Permukaan (Sungai, Danau, dll), Sumur Terlindung, Sumur Tidak Terlindung, Sumur Bor, Air Kemasan/Isi Ulang, Lainnya; wajib
- Memiliki Fasilitas BAB (`fasilitas_bab`) — pilihan: Milik sendiri, Umum/Bersama, Lainnya; wajib
- Resiko Stunting (`resiko_stunting`) — pilihan: Bukan Target Sasaran, Tidak Beresiko Stunting, Beresiko Stunting; wajib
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
- Halaman data P3KE per keluarga (kepala keluarga) dengan rekap yang mengikuti wilayah pilihan di topbar: tingkat kabupaten per kecamatan, tingkat kecamatan per kelurahan (judul kolom bertingkat PENERIMA → program → Ya/Tidak untuk BPNT, BPUM, BST, PKH, Sembako, Prakerja, KUR, dengan baris total), tingkat kelurahan daftar NIK dan nama yang bisa dibentangkan.
- Di tingkat kelurahan sediakan tab Input berupa lembar isian massal 41 kolom (ID keluarga, tahun pemutakhiran, wilayah, kode Kemdagri, desil, persentil, alamat, prioritas verval, nama KK, NIK KK, padan Kemdagri, jenis kelamin, tanggal lahir, pekerjaan, status pekerjaan, pendidikan, status kawin, kepemilikan rumah, simpanan, jenis/kualitas atap-dinding-lantai, sumber penerangan, daya listrik, bahan bakar, sumber air minum, fasilitas BAB, risiko stunting, tujuh program bansos); kecamatan/kelurahan di lembar hanya berisi wilayah konteks, dan provinsi sampai kelurahan yang tersimpan selalu diambil dari wilayah konteks. Simpan seluruh lembar sekaligus dan perbarui baris yang NIK-nya sudah ada; tambahkan pemeriksaan isi (NIK 16 digit, pilihan baku) sebelum menyimpan.
- Simpan konteks wilayah di sesi dengan kunci khusus halaman ini agar tidak bertabrakan dengan halaman P3KE lain.
- Hanya member yang ditugaskan ke instansi konteks (atau webmaster) yang boleh membuka halaman dan memanggil semua permintaan data/simpan — data berisi NIK dan status kesejahteraan; tidak ada entri menu (dibuka lewat tautan langsung).
- Satuan data adalah keluarga: NIK dan nama adalah milik kepala keluarga, disertai kondisi rumah (atap, dinding, lantai, penerangan, daya listrik, bahan bakar, air minum, fasilitas BAB) dan status risiko stunting.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
