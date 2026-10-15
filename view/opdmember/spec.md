<!-- spec phpVB: app=sdi mvc=opdmember diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `opdmember` — Penugasan OPD.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Penugasan / pasangan — Memasangkan dua daftar dengan centang kiri-kanan.
Data disimpan di tabel `tagging_opdmember`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 01 (Penugasan OPD).
- Dua kotak berdampingan: kiri pohon instansi (eselon 1 → eselon 2, penugasan hanya di eselon 2), kanan daftar akun (account_id, nama, role) hanya-baca; tombol Tags pada baris instansi membuka pilihan akun dan chip nama akun bisa dihapus.
- Satu akun hanya boleh ditugaskan ke satu instansi; tolak dengan pesan yang menyebut instansi lamanya.
- Halaman untuk member ke atas; member yang belum punya instansi ditolak. Tegakkan aturan yang sama di setiap tambah/lepas: member hanya menugaskan akun guest ke instansinya sendiri, admin akun guest/member ke instansinya, webmaster bebas.
- Sediakan hitung jumlah dan tingkat anak untuk pohon instansi agar paging dan drill-down berjalan, dan jangan menimpa instansi konteks pengguna saat menelusuri.
- Menu Sekretariat > OPD; setelah penugasan, akun cukup memuat ulang halaman agar instansinya terkunci di topbar.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
