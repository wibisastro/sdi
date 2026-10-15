# Penugasan Data — sdi/datamember

- Untuk apa: menugaskan akun ke daftar data tertentu (panduan 01, *Penugasan daftar data*). Dipakai untuk Produsen Data Tematik (mis. stunting) dan UPTD — grid Produsen hanya menampilkan daftar data yang ditugaskan. Boks kiri daftar data, tombol **Tags** per baris, boks kanan daftar akun.
- Pengguna & peran: menu **Sekretariat > Data** (`menu_all.xml`, `menu_karo.xml`). `authenticate('admin')` di konstruktor → seluruh cmd butuh admin/webmaster. Gerbang tambahan di `index()` ditulis `$role != ('admin' || 'webmaster')` — ekspresinya tidak pernah menolak siapa pun (tanpa dampak karena gerbang konstruktor sudah berlaku).
- Tabel: `tagging_datamember` (id, data_id, data_nama, member_id, member_fullname, account_id, created_at); sumber `daftar_data` (JOIN `kementerian` untuk nama OPD), target `member`; `tagging_opdmember` untuk menyaring akun per instansi.
- Relasi: `source_id` = `daftar_data.id`, `target_id` = `member.id`; `account_id` dibaca `index::getTaggingData()` (persona Produsen Data UPTD/Tematik). Boks kanan memakai cmd `table2` milik MVC ini (bukan `/sdi/member`).
- Aturan bisnis: duplikat dicek per pasangan (data, akun) — satu akun boleh banyak data. Admin ber-tagging OPD (Walidata Pendukung) hanya melihat daftar data OPD-nya dan akun member OPD-nya; Walidata Daerah/webmaster melihat semua. `getTags` mengirim seluruh tabel tagging pada setiap permintaan, `count` mengabaikan id, `table2` tanpa paging server. Urutan: role member → login ulang → (penugasan OPD) → penugasan data → akun refresh.

Kontrak API: `/sdi/datamember/artefak/manifes` · riwayat versi: `/sdi/datamember/artefak/rilis` · prompt spesifikasi: `/sdi/datamember/artefak/spek`.
