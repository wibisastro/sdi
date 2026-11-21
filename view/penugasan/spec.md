<!-- spec phpVB: app=sdi mvc=penugasan diperbarui=2026-11-21 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat MVC `penugasan` — endpoint akses & kelola role.

Kebutuhan awal (kata-kata pengguna):

> Port penugasan baru dari sakipai (aisakip penugasan.php + model/penugasan.php, Lebah #11237–#11239) ke SDI: endpoint /sdi/penugasan/akses (ekspor akses efektif bentuk kancil_akses v0, rahasia env SDI_PENUGASAN_SECRET) + pengguna + ubahRole + riwayat; deploy ke sumenep dan kukar.

<!-- spec:rincian start -->

Hak akses: akses tanpa rahasia = akun sendiri (login guest ke atas); akses akun lain & ubahRole hanya webmaster; pengguna/riwayat admin ke atas; jalur rahasia layanan = header X-Penugasan-Secret (env SDI_PENUGASAN_SECRET, fail-closed).
<!-- spec:rincian end -->

Catatan tambahan:
- Aturan: satu akun = satu penugasan instansi dan satu wilayah; penugasan data boleh banyak; admin tanpa penugasan = Walidata Daerah (akses semua).
- Pembaca lama tetap membaca view kompatibilitas tagging_opdmember (sql/penugasan.sql) — jangan ubah kode pembaca sebelum cutover penuh.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
