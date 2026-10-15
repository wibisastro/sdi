<!-- spec phpVB: app=sdi mvc=tertutup diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `tertutup` — Dataset Tertutup.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Halaman publik baca-saja — Masyarakat melihat data tanpa login dan tanpa tombol ubah.
Data disimpan di tabel `dataset`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang
- Rekap dan salinan beku: Tombol hitung rekap dan simpan salinan bertanggal
- Panel penyaring: Saring data lewat panel samping (kolom penyaringnya disebut di catatan tambahan)
- Unduh Excel/CSV: Tombol unduh seluruh data atau halaman yang sedang tampil

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 05 Penyebarluasan dan Pemanfaatan (menu Tertutup) dan 01 Akun, role, penugasan.
- Kembaran halaman Dataset Terbuka yang hanya memuat daftar data bersifat Tertutup milik instansi akun: tabel Kabupaten/Kecamatan/Kelurahan sesuai wilayah topbar, nilai per tahun, kartu metadata, panel filter, unduh XLS/CSV.
- Hanya member yang punya penugasan instansi; selain itu tampilkan pesan bahwa halaman hanya untuk Member OPD.
- Bila dibangun ulang: terapkan syarat member ber-penugasan instansi pada SEMUA aksi (tabel, rincian, jumlah, unduhan), bukan hanya saat membuka halaman.
- Bila fitur snapshot dipertahankan: jadikan aksi POST khusus admin, saring per sifat, simpan semua tahun sekaligus per wilayah.
- Menu Penyebarluasan > Tertutup.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
