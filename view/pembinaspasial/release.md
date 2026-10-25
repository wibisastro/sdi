# Riwayat rilis — sdi/pembinaspasial

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/pembinaspasial/artefak/manifes` · konteks: `/sdi/pembinaspasial/artefak`.

## v1.1.0 — 2026-10-25
- telaah model baru (#11193) — sama dengan walidata, jenis Spasial: PUTR = Pembina Spasial (ikut terhitung status), hak `approvalSpasial` dicek di server; `saveApproval`/`resaveStatus` dihapus. Sebelumnya: hotfix kurung OR (#11191, 620b289)

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
