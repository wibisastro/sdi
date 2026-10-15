<!-- spec phpVB: app=sdi mvc=terbuka diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `terbuka` — Dataset Terbuka.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Halaman publik baca-saja — Masyarakat melihat data tanpa login dan tanpa tombol ubah.
Data disimpan di tabel `dataset`.

Fitur:
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Rekap dan salinan beku: Tombol hitung rekap dan simpan salinan bertanggal
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil

Hak akses: halaman terbuka untuk publik tanpa login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00 Peta proses (tahap Penyebarluasan) dan 05 Penyebarluasan dan Pemanfaatan (menu Terbuka).
- Halaman publik baca-saja tanpa login: daftar data bersifat Terbuka dengan satu kolom nilai per tahun, untuk wilayah yang dipilih di konteks Wilayah topbar — tabel Kabupaten, Kecamatan, atau Kelurahan/Desa tampil sesuai tingkat wilayah yang dipilih.
- Bentangkan baris untuk kartu metadata (deskripsi, kata kunci, lisensi, kontak, jadwal rilis, periode, referensi, satuan, sifat); panel filter: kata kunci, referensi, type, jenis.
- Tombol unduh XLS dan CSV, masing-masing Semua atau Per Halaman, mengikuti wilayah dan filter yang sedang aktif; unduhan kosong tetap harus menghasilkan berkas sah.
- Bila dibangun ulang: jangan sediakan aksi tulis (snapshot) di halaman publik — pindahkan ke halaman yang menuntut login admin; batasi rincian metadata ke data bersifat Terbuka; jumlah baris harus ikut filter dan wilayah.
- Menu Penyebarluasan > Terbuka untuk akun login, dan menu Dataset di beranda untuk pengunjung tanpa login serta role guest.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
