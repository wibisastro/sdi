# Wilayah — sdi/wilayah

- Untuk apa: halaman peta batas wilayah — peta penuh (`#maps`) dengan sidebar (`view/mapNav.html` → `sidebar-wilayah.vue`) berisi kecamatan dan kelurahannya; mencentang wilayah memuat KML batasnya sebagai KmlLayer (`map-wilayah.vue`). Tidak ada CRUD.
- Pengguna & peran: tidak ada di menu (buka lewat URL `/sdi/wilayah`). `authenticate('admin')` hanya di `index()` (J09) — `getMenuSidebar` tidak memeriksa login; jangan dijadikan acuan izin.
- Tabel: `wilayah` (baca id, parent_id, nama, level_label) dan `daftar_data` (mencari dataset bernama "Wilayah" — hasilnya tidak dipakai). Berkas KML di folder dokumen dataset 6484.
- Relasi: sidebar yang sama dipakai halaman `spatial`; KML diunggah lewat `produsendata` (uploadHandler); pengganti `getMap` ada di `apispatial`. `json/wilayah.json` ada tetapi tidak dimuat kode mana pun.
- Aturan bisnis: id dataset `6484`, id induk kecamatan `64248`, jalur folder dan tautan berbagi KML ditulis mati (warisan Kukar), sehingga di portal lain (mis. Sumenep) pohon kosong atau salah. Pencocokan nama berkas memakai `array_search` sehingga berkas pertama dianggap tidak ditemukan. `getMap` hanya ada sebagai komentar.

Kontrak API: `/sdi/wilayah/artefak/manifes` · riwayat versi: `/sdi/wilayah/artefak/rilis` · prompt spesifikasi: `/sdi/wilayah/artefak/spek`.
