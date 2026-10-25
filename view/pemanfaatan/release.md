# Riwayat rilis — sdi/pemanfaatan

Kronologis versi MVC ini, terbaru di atas. Konteks: `/sdi/pemanfaatan/artefak`.

## v1.0.0 — 2026-10-25
- MVC baru (#11158): chart 8 tema dari kueri tetap atas skema virtual `v_*` — controller `pemanfaatan.php`, model `model/pemanfaatan.php` (extends model `kueri`: kebijakan, tokenizer, READ ONLY, audit), registry Sumenep `xml/pemanfaatan.50735.xml` (33 widget, 4 nonaktif menunggu #11159), komponen `vue/pemanfaatan-tema.vue` + `vue/apex-chart.vue` (ApexCharts vendor Cube), `view/pemanfaatanAssets.html`, 4 rute, menu Pemanfaatan diganti 8 tema (+ Analisis Looker dipertahankan). Rancangan: `rencana/sdi-pemanfaatan-kueri-chart.md` (repo sdi).
