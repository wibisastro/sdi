# Riwayat rilis — sdi/pembinadata

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/pembinadata/artefak/manifes` · konteks: `/sdi/pembinadata/artefak`.

## v1.1.0 — 2026-10-25
- keputusan Pembina ke tabel `telaah` (jenjang pembina, tingkat kabupaten) (#11193); cmd baru `getApproval` + `approvalKabupaten` (tombol Approval UI kini berfungsi), `approval` lama diteruskan ke jalur yang sama; `count` diperbaiki (#11194, f6acaf5); `table` + `detail_telaah`

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
