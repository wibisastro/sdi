# Riwayat rilis — sdi/pantau

Kronologis versi MVC ini, terbaru di atas. Konteks: `/sdi/pantau/artefak`.

## v1.1.0 — 2026-10-25
- Filter dari **topbar**: Instansi (`opd_id` sesi) AND Wilayah (`wilayah_id` sesi, divalidasi ke kabupaten portal). Listbox OPD di halaman dihapus; `?opd=` tidak lagi dibaca. Breadcrumb `sdi-konteks` dipasang di atas dashboard (juga pemilih kecamatan/desa untuk member) dan memicu muat ulang saat topbar berubah.
- Placeholder wilayah baru `{lokasi}`, `{dalam:kolom}`, `{lingkup}`, `{level}`, `{wilayah}`, `{induk}`; registry Pengumpulan, Pemeriksaan, Penyebarluasan memakai wilayah konteks (e-Walidata tetap tingkat kabupaten; Perencanaan & Sekretariat tidak bergantung wilayah). Di kecamatan/desa semesta = daftar data yang dikumpulkan di tingkat itu (mis. Kec. Ambunten: 542 daftar data, bukan 4.467). Kartu "Cakupan isian desa per wilayah" = per kecamatan, atau per desa bila kecamatan dipilih.
- Kartu yang tidak terpengaruh filter aktif diberi label "tanpa filter instansi/wilayah"; panel Wilayah langsung membuka kecamatan konteks; cache per (grup, OPD, wilayah, tahun).

## v1.0.0 — 2026-10-25
- MVC baru (#11162): dashboard per grup menu dibaca live untuk pemantauan proses — controller `pantau.php`, model `model/pantau.php` (extends `kueri`, kebijakan pantau tanpa kolom nilai, 13 tabel virtual tambahan, tier A/B/C + cache berkas, ETag), registry `xml/pantau.{sekretariat,perencanaan,pengumpulan,pemeriksaan,penyebarluasan}.xml` (42 kartu), komponen `vue/pantau.vue`, `vue/sdi-widget.vue`, `vue/pantau-wilayah.vue`, 3 rute.
- Dihapus: MVC `dashboard`, `dashboardsecre`, `dashboardplanning`, `dashboardcollecting`, `dashboardverval`, `dashboardpublished` (3 iframe Looker Studio hard-code per portal, 2 donat Chart.js dengan bug tercatat, 1 dashboard admin tanpa menu), 24 rute, komponen `dashboard*.vue`, `chart-per-tahun`, `chart-semua-tahun`, `chart-pie`, `highchart-bar`, `line-chart`, `table-modal`; Highcharts 9.3.1 dilepas dari `view/body.html` (tidak ada pemakai lagi). Menu Dashboard di `menu_all`/`menu_karo`/`menu_admin*` → `/sdi/pantau…`.
- Indeks DB pendukung (#11160, #11163) dicatat di `sql/index.sql`.
