# Riwayat rilis — sdi/index

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/index/artefak/manifes` · konteks: `/sdi/index/artefak`.

## v1.2.0 — 2026-10-25
- Landing = dashboard beranda (`vue/pemanfaatan-beranda.vue`, snapshot tema `beranda`); cmd `tema/{slug}` dihapus (#11158, rencana §11).

## v1.1.0 — 2026-10-25
- Landing menampilkan chart Pemanfaatan (#11158): cmd `tema/{slug}`, `landing()` memakai model `pemanfaatan`, iframe Looker Sumenep dihapus dari `view/index.html`.

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
