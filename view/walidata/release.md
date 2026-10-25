# Riwayat rilis — sdi/walidata

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/walidata/artefak/manifes` · konteks: `/sdi/walidata/artefak`.

## v1.1.0 — 2026-10-25
- telaah model baru (#11193, sdi.git rencana/sdi-telaah-redesign.md): satu keputusan = satu baris `telaah` + riwayat `telaah_log`, pewarisan wilayah saat dibaca; approvalKabupaten/Kecamatan/Kelurahan satu jalur `lib/TelaahTrait::simpanTelaah` (penelaah dari sesi, hak dicek di server, satu transaksi); `history` dari telaah_log (+ kolom jenjang, tingkat); `saveApproval`/`resaveStatus` dihapus. Sebelumnya: hotfix kurung OR (#11191, 620b289)

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
