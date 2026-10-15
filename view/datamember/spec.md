<!-- spec phpVB: app=sdi mvc=datamember diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `datamember` — Penugasan Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Penugasan / pasangan — Memasangkan dua daftar dengan centang kiri-kanan.
Data disimpan di tabel `tagging_datamember`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 01 (Penugasan daftar data, persona Produsen Data Tematik/UPTD).
- Kiri daftar data (nama instansi + nama data dengan nomor id di depan), kanan daftar akun; tombol Tags pada baris data untuk memilih akun, chip bisa dihapus.
- Satu akun boleh ditugaskan ke banyak daftar data; hanya pasangan data dan akun yang sama yang ditolak.
- Hanya admin dan webmaster. Admin yang terikat ke satu instansi hanya melihat daftar data instansinya dan akun member yang sudah ditugaskan ke instansi itu.
- Daftar penugasan yang dimuat dibatasi pada data yang sedang tampil, daftar akun memakai paging server, dan email akun tidak perlu dikirim.
- Menu Sekretariat > Data.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
