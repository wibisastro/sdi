# Riwayat rilis — sdi/terbuka

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/terbuka/artefak/manifes` · konteks: `/sdi/terbuka/artefak`.

## v1.1.0 — 2026-10-25
- **Statistik akses**: `detail/{id}` data Terbuka dihitung *dilihat* (#11171, `lib/StatistikAkses.php`) dan membawa `statistik_akses` ("dilihat N kali · diunduh M kali (sejak …)") bila tabel `statistik_akses` ada.

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
