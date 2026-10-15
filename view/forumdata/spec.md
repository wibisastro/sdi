<!-- spec phpVB: app=sdi mvc=forumdata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `forumdata` — Forum Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Batasi hak akses — Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan).

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)

Hak akses: halaman untuk semua pengguna yang sudah login.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00 Peta proses (tahap Sekretariat, menu Forum).
- Halaman informasi tanpa tabel dan tanpa form yang menampilkan kalender jadwal Forum Satu Data (Google Calendar tersemat, zona waktu Asia/Jakarta, tinggi sekitar 600 piksel, lebar penuh).
- Hanya untuk akun yang sudah login (semua role, termasuk guest).
- Pasang ID kalender Forum SDI yang sebenarnya — sekarang yang tampil kalender hari libur nasional; sebaiknya ID kalender disimpan sebagai pengaturan portal, bukan ditulis di halaman.
- Menu Sekretariat > Forum untuk member/admin/webmaster dan Kelembagaan SDI > Forum untuk guest.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
