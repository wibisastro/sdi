# Riwayat rilis — sdi/dcat

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/dcat/artefak/manifes` · konteks: `/sdi/dcat/artefak`.

## v1.1.0 — 2026-10-25
- **Statistik akses** (#11171, permintaan SDI Sumenep #11167; tabel `statistik_akses` #11173): landingPage `/sdi/dcat/index/{id}` dan buka baris (`detail`) dihitung *dilihat*; `csv`/`xlsx`/`data` dihitung *diunduh* (format). Agregat harian WIB tanpa data pribadi; satu hitungan per pengunjung per data per hari (cookie `sdi_akses`), bot/klien skrip tidak dihitung; gagal diam bila tabel tidak ada (`lib/StatistikAkses.php`, env `SDI_STATISTIK_AKSES=0` mematikan). `dataset/{id}` membawa ekstensi `sdi:statistik {dilihat, diunduh, sejak}` (tidak di `data.json`); kartu `dcat-dataset.vue` menampilkannya.

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
