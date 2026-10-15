# Forum Data — sdi/forumdata

- Untuk apa: tahap **Sekretariat** (kelembagaan SDI) — halaman informasi jadwal Forum Satu Data. Isinya hanya `<iframe>` Google Calendar (judul "Forum SDI", zona Asia/Jakarta); sumber kalender yang terpasang sekarang adalah kalender hari libur nasional Indonesia milik Google, bukan kalender forum portal.
- Pengguna & peran: menu **Sekretariat > Forum** (menu_all.xml, menu_karo.xml) dan **Kelembagaan SDI > Forum** (menu_guest.xml); `authenticate('guest')` di konstruktor — wajib login, semua role (guest, member, admin, webmaster). Konstruktor juga menjalankan `autoFillTagging()` (menyegarkan konteks instansi di sesi) untuk semua role. Tidak ada cmd selain halaman `index`.
- Tabel: tidak ada (model kosong).
- Relasi: tidak ada `{id}`; berdiri sendiri di grup Sekretariat bersama `sekretariat`, `opdmember`, `wilayahmember`, `datamember`, `opd`.
- Aturan bisnis: baca-saja; mengganti kalender = mengubah atribut `src` iframe di `view/forumdata.html` (ID kalender Google forum yang sebenarnya). Pembatasan webmaster di `index()` dikomentari.

Kontrak API: `/sdi/forumdata/artefak/manifes` · riwayat versi: `/sdi/forumdata/artefak/rilis` · prompt spesifikasi: `/sdi/forumdata/artefak/spek`.
