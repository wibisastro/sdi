<!-- spec phpVB: app=sdi mvc=walidata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `walidata` — Wali Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Persetujuan bertahap — Data diperiksa/diputus berurutan oleh beberapa pejabat.
Data disimpan di tabel `daftar_data`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 04-pemeriksaan (Sektoral) dan 00-peta-proses.
- Halaman meja telaah sektoral: wilayah dipilih di topbar; tampilkan tabel Kabupaten, Kecamatan, atau Kelurahan/Desa sesuai level wilayah, berisi daftar data non-spasial instansi konteks dengan nilai tahun aktif, status, dan badge siapa saja yang sudah menelaah.
- Tombol Approval per baris membuka dialog Approved/Rejected + catatan (wajib bila Rejected) dan riwayat telaah. Telaah di kabupaten berlaku ke semua kecamatan dan desa, telaah kecamatan ke semua desanya; bila semua wilayah anak sudah ditelaah penelaah yang sama, telaah naik otomatis ke induk.
- Status menjadi approved setelah dua penelaah (Walidata Pendukung lalu Walidata Daerah) menyetujui, rejected bila ada yang menolak, selain itu pending; telaah Pembina Data (BPS) hanya catatan dan tidak mengubah status. Walidata Daerah baru bisa menelaah setelah Walidata Pendukung.
- Semua pengguna login boleh melihat; hanya admin penelaah yang boleh menyimpan telaah. Bila dibangun ulang: periksa hak telaah di server pada setiap simpan, tentukan penelaah, instansi, dan wilayah dari sesi/basis data, parameterkan semua kueri, beri kurung pada syarat wilayah saat menghapus/mengarsipkan, dan jangan biarkan fungsi pembantu bisa dipanggil sebagai perintah.
- Menu Pemeriksaan > Sektoral. Status yang dihasilkan dipakai dasbor pemeriksaan dan halaman penyebarluasan (Terbuka/Terbatas/Tertutup); halaman Pembina Spasial memakai alur yang sama untuk data spasial.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
