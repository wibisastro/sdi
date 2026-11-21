# Penugasan Data — sdi/datamember

- Untuk apa: menugaskan akun portal ke daftar data tertentu (Produsen Data Tematik / UPTD) — membatasi daftar data yang bisa dientri akun di Pengumpulan. Seret akun dari panel kanan ke baris daftar data, atau pilih akun lalu klik "+".
- Pengguna & peran: menu **Sekretariat > Data** (`menu_all.xml`). Halaman dan cmd baca butuh `authenticate('admin')`; **tulis (setTag/unSetTag) hanya webmaster** (K3, port aisakip #11238) + CSRF.
- Tabel: `tagging_datamember` (id, account_id, data_id, data_nama, data_slug, member_id, member_fullname, member_email, dibuat_oleh, created_at); sumber `daftar_data`, target `member`; riwayat `tagging_log`.
- Relasi: `data_id` = `daftar_data.id`, `data_slug` = `data-{id}`, `member_id` = `member.id`.
- Aturan bisnis: satu akun boleh ditugaskan ke banyak daftar data. Admin ber-penugasan OPD (Walidata Pendukung) hanya melihat daftar data OPD-nya di daftar; webmaster melihat semua. Menghapus daftar data ikut menghapus penugasannya (`daftardata` menghapus baris tagging_datamember per data_id).

Kontrak API: `/sdi/datamember/artefak/manifes` · riwayat versi: `/sdi/datamember/artefak/rilis` · prompt spesifikasi: `/sdi/datamember/artefak/spek`.
