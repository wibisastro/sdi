<!-- spec phpVB: app=sdi mvc=dataset diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dataset` — Dataset.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Halaman publik baca-saja — Masyarakat melihat data tanpa login dan tanpa tombol ubah.
Data disimpan di tabel `daftar_data`.

Isian tiap baris:
- Organisasi Perangkat Daerah (`opd_id`) — isian khusus; diambil dari vue/field-opd_id.vue; wajib
- Nama Data (`daftar_data_id`) — isian khusus; diambil dari vue/field-daftar_data_id.vue; wajib
- Nilai — angka; wajib
- Periode — teks; wajib
- Jenis — pilihan: Statistik, Spasial; wajib
- Type — pilihan: Angka, Formula; wajib

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 05 Penyebarluasan dan Pemanfaatan (menu Dataset).
- Halaman baca-saja: satu tabel daftar data instansi yang sedang dipilih dengan kolom id, nama, satuan, lalu satu kolom nilai tingkat kabupaten untuk setiap tahun yang terdaftar di opsi Tahun portal; tidak ada tambah, ubah, atau hapus.
- Bentangkan baris untuk melihat nilai per kecamatan × tahun, lalu bentangkan satu kecamatan untuk nilai per desa/kelurahan × tahun; roda gigi baris berisi unduh XLS dan pop-up metadata (jadwal rilis, periode, referensi, type, formula, cara hitung, sifat, pembuat).
- Panel filter di samping: kata kunci nama, referensi (bisa banyak), dan type (angka/formula/pertumbuhan); jumlah baris ikut filter, dan filter tanpa hasil harus menampilkan tabel kosong, bukan galat.
- Hanya untuk akun yang sudah login (member ke atas); bila dibangun ulang, pastikan rincian dan unduhan hanya untuk daftar data instansi akun, masukan wilayah/id selalu lewat parameter kueri, dan unduhan CSV memuat baris TAHUN (bukan SATUAN dua kali).
- Pasang kembali di menu Pemanfaatan > Dataset bila halaman ini memang dipakai; sekarang hanya bisa dibuka lewat alamat langsung.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
