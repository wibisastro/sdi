# Penugasan Wilayah — sdi/wilayahmember

- Untuk apa: menugaskan akun portal ke satu kecamatan atau kelurahan (Produsen Data Wilayah / UPTD Wilayah). Seret akun dari panel kanan ke simpul wilayah, atau pilih akun lalu klik "+". Efek: model pengumpulan membatasi wilayah entri akun ke wilayah penugasannya.
- Pengguna & peran: menu **Sekretariat > Wilayah** (`menu_all.xml`). Halaman dan cmd baca butuh `authenticate('admin')`; **tulis (setTag/unSetTag) hanya webmaster** (K3, port aisakip #11238) + CSRF. Sejak v1.1.0 member tidak lagi membuka halaman ini.
- Tabel: `tagging_wilayahmember` (id, account_id, wilayah_id, wilayah_parent, wilayah_nama, wilayah_slug, wilayah_level, member_id, member_fullname, member_email, dibuat_oleh, created_at, updated_at); sumber `wilayah`, target `member`; riwayat `tagging_log`.
- Relasi: `wilayah_id` = `wilayah.id`, `wilayah_slug` = kode wilayah (kode_kec / kode_kel, fallback `wilayah-{id}`), `member_id` = `member.id`.
- Aturan bisnis: tag di kecamatan = wilayah itu SAJA, tidak menurun ke kelurahan di bawahnya. Satu akun = satu penugasan wilayah (lepas dulu sebelum pindah). Sejak #11183, penugasan **kecamatan** dilakukan lewat Penugasan OPD (instansi kecamatan, slug `kec-<nama>`) — halaman ini terutama untuk desa/UPTD.

Kontrak API: `/sdi/wilayahmember/artefak/manifes` · riwayat versi: `/sdi/wilayahmember/artefak/rilis` · prompt spesifikasi: `/sdi/wilayahmember/artefak/spek`.
