# API Spasial (penyaji KML) — sdi/apispatial

- Untuk apa: penyaji KML headless untuk peta Google (KmlLayer) di `vue/spatial-map.vue`: `getMap` mengirim berkas KML batas wilayah apa adanya, `getLayerStunting` mewarnai ulang KML wilayah per lapisan, `getLayerPuskesmas` membuat lingkaran radius di sekitar titik puskesmas. Berkas berasal dari unggahan KML di Pengumpulan (`uploadHandler`).
- Pengguna & peran: tanpa menu dan **tanpa `authenticate()`** — publik (Google mengambil KML tanpa sesi). Catatan keamanan internal: tiket #11001.
- Tabel: baca `daftar_data` (`getDaftarDataByName('wilayah')`: `nama LIKE '%wilayah%' AND level_label='dataset'`) untuk folder KML wilayah, dan `meta_data.interoperabilitas` (JSON `color`, `radius` km) untuk lapisan puskesmas. Berkas di folder dokumen SDI per portal & daftar data (`{dsn}/{daftar_data_id}/`).
- Relasi: `?id=` = **daftar_data.id** (folder berkas & kunci `meta_data.daftar_data_id`); `{dsn}` = kode portal instansi dari cookie sesi — permintaan tanpa sesi (mis. dari Google) tidak membawa dsn sehingga jalurnya tidak lengkap. `vue/spatial-map.vue` sendiri menunjuk host lain (`https://sdi.kukarkab.go.id/sdi/apispatial/`), jadi di portal ini belum ada pemakai aktif yang terkonfirmasi; unggah KML di `produsendata`, telaah di `pembinaspasial`.
- Aturan bisnis: baca-saja; bila berkas tidak ada `getLayer*` tidak mengirim apa-apa dan `getMap` mengirim kosong. Jalur folder yang tertulis di kode adalah warisan server lama dan belum dipastikan ada di server ini.

Kontrak API: `/sdi/apispatial/artefak/manifes` · riwayat versi: `/sdi/apispatial/artefak/rilis` · prompt spesifikasi: `/sdi/apispatial/artefak/spek`.
