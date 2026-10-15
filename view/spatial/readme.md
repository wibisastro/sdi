# Spatial — sdi/spatial

- Untuk apa: halaman **peta spasial** — Google Maps penuh (`spatial-map.vue`) dengan sidebar `mapNav.html` (`sidebar-wilayah.vue`, data dari `wilayah/getMenuSidebar`). Mencentang layer memuat KML lewat penyaji `apispatial/getMap`; untuk layer tematik **stunting**, `getListStunting` menghitung kasus per wilayah dan memberi warna gradasi opasitas dari satu warna dasar.
- Pengguna & peran: **tidak ada di menu** — URL langsung `/sdi/spatial`. `authenticate('member')` di konstruktor (semua cmd perlu login). Catatan: `generateColorOpacityGradation` adalah helper internal — bukan endpoint. Catatan keamanan internal: tiket #11001.
- Tabel: `daftar_data` (dataset spasial, kueri memakai skema lama `level_label='dataset' AND jenis='spasial'`), `meta_data` (`interoperabilitas` JSON berisi `color`/`layer`), `wilayah`, `stunting` (kel_id, kec_id + kolom atribut); berkas KML di folder dokumen per instansi & daftar data.
- Relasi: penyaji KML `apispatial`; sidebar dari `wilayah`; data stunting dari `stunting`; telaah KML ada di `pembinaspasial`, unggahan di `produsendata`.
- Aturan bisnis: halaman baca-saja, tidak menulis data. Masih terikat portal Kukar dan tidak dapat dipastikan berfungsi di Sumenep: folder dokumen warisan dan id kabupaten `64248` di controller, `src` peta `https://sdi.kukarkab.go.id/sdi/apispatial/` di komponen; `getMenuSidebarWilayah` tidak dipanggil UI mana pun.

Kontrak API: `/sdi/spatial/artefak/manifes` · riwayat versi: `/sdi/spatial/artefak/rilis` · prompt spesifikasi: `/sdi/spatial/artefak/spek`.
