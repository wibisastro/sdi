# Riwayat rilis — sdi/pantau

Kronologis versi MVC ini, terbaru di atas. Konteks: `/sdi/pantau/artefak`.

## v1.0.0 — 2026-10-25
- MVC baru (#11162): dashboard per grup menu dibaca live untuk pemantauan proses — controller `pantau.php`, model `model/pantau.php` (extends `kueri`, kebijakan pantau tanpa kolom nilai, 13 tabel virtual tambahan, tier A/B/C + cache berkas, ETag), registry `xml/pantau.{sekretariat,perencanaan,pengumpulan,pemeriksaan,penyebarluasan}.xml` (42 kartu), komponen `vue/pantau.vue`, `vue/sdi-widget.vue`, `vue/pantau-wilayah.vue`, 3 rute.
- Dihapus: MVC `dashboard`, `dashboardsecre`, `dashboardplanning`, `dashboardcollecting`, `dashboardverval`, `dashboardpublished` (3 iframe Looker Studio hard-code per portal, 2 donat Chart.js dengan bug tercatat, 1 dashboard admin tanpa menu), 24 rute, komponen `dashboard*.vue`, `chart-per-tahun`, `chart-semua-tahun`, `chart-pie`, `highchart-bar`, `line-chart`, `table-modal`; Highcharts 9.3.1 dilepas dari `view/body.html` (tidak ada pemakai lagi). Menu Dashboard di `menu_all`/`menu_karo`/`menu_admin*` → `/sdi/pantau…`.
- Indeks DB pendukung (#11160, #11163) dicatat di `sql/index.sql`.
