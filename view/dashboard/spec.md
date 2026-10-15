<!-- spec phpVB: app=sdi mvc=dashboard diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dashboard` — Dashboard Admin.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Ringkasan dan grafik — Kartu angka dan grafik untuk pimpinan, klik untuk rincian.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00-peta-proses dan 05 (bagian Dashboard), kontrak lama dashboard.
- Halaman pemantauan baca-saja untuk admin dan webmaster: grafik jumlah data terisi per OPD (tahun aktif dan semua tahun), donat progres pengisian dan status telaah, dua tabel kartu (OPD dan Kecamatan) yang masing-masing membuka jendela rincian daftar data/OPD/kecamatan, serta panel Wilayah untuk melihat nilai satu daftar data per kecamatan lalu per desa/kelurahan.
- Semua angka untuk tahun aktif; bila akun terikat ke satu OPD, angka disaring ke OPD itu, selain itu se-kabupaten. Data spasial tidak dihitung.
- Setiap kartu memanggil endpoint milik halaman ini sendiri (jangan menumpang endpoint dashboard Pengumpulan/Pemeriksaan) dan grafik per tahun harus diberi alamat sumber datanya.
- Rincian kartu hanya menerima jenis dan nilai dari daftar yang diizinkan, dikirim sebagai parameter kueri; perbaiki hitungan status kecamatan (ditolak ≠ tertunda) dan penyaring OPD pada rincian status kecamatan.
- Pasang di menu yang benar-benar dipakai portal (mis. menu utama, khusus admin); saat ini halaman hanya bisa dibuka lewat URL.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
