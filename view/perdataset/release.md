# Riwayat rilis — sdi/perdataset

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/perdataset/artefak/manifes` · konteks: `/sdi/perdataset/artefak`.

## v1.2.0 — 2026-10-16
- manifest: `baris.kelompok` (`saveWebgrid` = `daftar_data_id`, `saveWebgridKabupaten` = null) — kolom id pengelompokan payload (= `data.id`) untuk pengemas generik gov3bulk (SDI #11020); tanpa perubahan kode

## v1.1.0 — 2026-10-16
- manifest: `saveWebgrid` wajib = `data.id`, `data.data` (bukan `data` saja); cmd `saveWebgrid` & `saveWebgridKabupaten` diberi `baris` {kolom, wajib, tahun, catatan}: semua kolom tahun wajib (yang tidak dikirim ditulis NULL), sumber daftar tahun = `detail/{id}.column` / `getDataWebgrid.column[2:]` — kontrak entri massal dari berkas (rencana/sdi-impor-opendata.md §2.4, dibaca pengemas lewat gov3sdi `sdi_manifes`); tanpa perubahan kode

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
