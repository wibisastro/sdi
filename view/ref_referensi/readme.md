# Referensi — sdi/ref_referensi

- Untuk apa: data dasar **tema/referensi** indikator (mis. IKU, SDGs, RPJMD, IPM) — daftar nama datar. Dipakai saat perencanaan untuk menandai daftar data/metadata dengan tema, dan di penyebarluasan sebagai penyaring tema.
- Pengguna & peran: menu **Perencanaan > Data Dasar > Referensi** (`menu_all.xml`, `menu_karo.xml`; tampil juga untuk member, tetapi halaman `authenticate('admin')` sehingga member 403). Catatan keamanan: pemeriksaan hanya di `index()` (J09) — `table/count/edit/bulk` **dan** `add/update/del` tidak memeriksa login; jangan dijadikan acuan izin.
- Tabel: `ref_referensi` (`id`, `nama`, audit).
- Relasi: `metadata.referensi_id` (field `referensi_id` → `vue/field-referensi-daftar-data.vue` memuat opsi dari `GET /sdi/ref_referensi/table`); webgrid metadata menolak nama referensi yang tidak ada di sini (`Referensi baris ke=N tidak valid`). `edit/{id}` memakai `id` ref_referensi.
- Aturan bisnis: ubah nama = berlaku ke semua metadata yang merujuk id itu; hapus permanen tanpa cek pemakaian — periksa dulu metadata yang memakainya. Tidak ada validasi nama unik.

Kontrak API: `/sdi/ref_referensi/artefak/manifes` · riwayat versi: `/sdi/ref_referensi/artefak/rilis` · prompt spesifikasi: `/sdi/ref_referensi/artefak/spek`.
