# Riwayat rilis — sdi/pemanfaatan

Kronologis versi MVC ini, terbaru di atas. Konteks: `/sdi/pemanfaatan/artefak`.

## v1.1.1 — 2026-10-25
- MVC `analisis` (iframe Looker Studio: controller, model, view, dokumen, 4 rute, item menu *Analisis (Looker Studio)*) **dihapus** — keputusan Wibi 2026-10-25; Pemanfaatan sepenuhnya dari data SDI.
- Blok "Cara hitung (SQL atas skema virtual v_*)" di kaki widget dihapus dari tampilan (publik tidak membutuhkannya); SQL tetap di registry dan JSON.

## v1.1.0 — 2026-10-25
- Halaman pindah ke landing `/sdi` + `/sdi/index/tema/{tema}` (`index.php::landing()`, `view/index.html`); menu Pemanfaatan → `/sdi/index/tema/{slug}`; komponen `pemanfaatan-tema.vue` dapat prop `page-url` dan `diam`; `/sdi/pemanfaatan` jadi alias tanpa menu. Rencana §10.

## v1.0.0 — 2026-10-25
- MVC baru (#11158): chart 8 tema dari kueri tetap atas skema virtual `v_*` — controller `pemanfaatan.php`, model `model/pemanfaatan.php` (extends model `kueri`: kebijakan, tokenizer, READ ONLY, audit), registry Sumenep `xml/pemanfaatan.50735.xml` (33 widget, 4 nonaktif menunggu #11159), komponen `vue/pemanfaatan-tema.vue` + `vue/apex-chart.vue` (ApexCharts vendor Cube), `view/pemanfaatanAssets.html`, 4 rute, menu Pemanfaatan diganti 8 tema (+ Analisis Looker dipertahankan). Rancangan: `rencana/sdi-pemanfaatan-kueri-chart.md` (repo sdi).
