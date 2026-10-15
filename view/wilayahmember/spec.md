<!-- spec phpVB: app=sdi mvc=wilayahmember diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `wilayahmember` — Penugasan Wilayah.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Penugasan / pasangan — Memasangkan dua daftar dengan centang kiri-kanan.
Data disimpan di tabel `tagging_wilayahmember`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 01 (Penugasan Wilayah).
- Kiri pohon wilayah kabupaten portal (kecamatan → kelurahan/desa) dengan penugasan di kedua tingkat; kanan daftar akun hanya-baca; tombol Tags membuka pilihan akun dan chip bisa dihapus.
- Satu akun hanya boleh satu wilayah; pesan penolakan menyebut nama akun dan wilayah lamanya.
- Halaman dan semua aksi tambah/lepas hanya untuk admin dan webmaster — versi lama hanya menuntut login member dan syarat halamannya terbalik.
- Sediakan hitung jumlah dan tingkat anak agar paging dan drill-down berjalan, dan jangan mengubah wilayah konteks pengguna saat menelusuri.
- Menu Sekretariat > Wilayah; efeknya membatasi isian Produsen Data ke wilayah penugasan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
