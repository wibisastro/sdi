<!-- spec phpVB: app=sdi mvc=terbatas diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `terbatas` — Dataset Terbatas.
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

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 05 Penyebarluasan dan Pemanfaatan (menu Terbatas).
- Kembaran halaman Dataset Terbuka, tetapi hanya untuk akun login (member ke atas) dan hanya memuat daftar data bersifat Terbatas: tabel Kabupaten/Kecamatan/Kelurahan sesuai wilayah topbar, nilai per tahun, kartu metadata, panel filter, unduh XLS/CSV.
- Member yang ditugaskan ke satu instansi hanya melihat data instansinya; bila dibangun ulang, member tanpa penugasan instansi jangan melihat data Terbatas semua instansi.
- Bila fitur snapshot dipertahankan: jadikan aksi POST khusus admin, saring per sifat data, dan simpan semua tahun sekaligus per wilayah (bukan satu tahun yang saling menimpa).
- Menu Penyebarluasan > Terbatas.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
