# Riwayat rilis — sdi/produsendata

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/produsendata/artefak/manifes` · konteks: `/sdi/produsendata/artefak`.

## v1.3.0 — 2026-10-25
- `save` sah di level kecamatan untuk operator kecamatan (data tingkat kecamatan); saringan produsen `kondisiProdusen()` untuk table/count/save menggantikan bendera referensi `kec`; rekap kecamatan melewati data tingkat kecamatan (#11183, sdi-staging dd6a8bb)

## v1.2.0 — 2026-10-16
- manifest: `save`: `baris.kelompok` = `wilayah_id` (= `data.id`) dan `baris.ubah_bila` = {type: angka} (hanya baris type angka yang boleh diubah) untuk pengemas generik gov3bulk (SDI #11020); tanpa perubahan kode

## v1.1.0 — 2026-10-16
- manifest: cmd `save` diberi `baris` {kolom, wajib, sumber, catatan}: baris persis `webgridData/{wilayah_id}`, hanya `nilai` baris type=angka yang diubah, tahun = tahun aktif sesi — kontrak entri massal dari berkas (rencana/sdi-impor-opendata.md §2.4, dibaca pengemas lewat gov3sdi `sdi_manifes`); tanpa perubahan kode

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
