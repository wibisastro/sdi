# Riwayat rilis — sdi/perdataset

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/perdataset/artefak/manifes` · konteks: `/sdi/perdataset/artefak`.

## v1.2.1 — 2026-12-07
- `fetchDataset` (model `perdataset` + `dataset`): `$ids` kosong tidak lagi dikirim ke SQL (`IN ()` → MeekroDBException → 500 di `getDataWebgrid`); setiap id yang diminta selalu punya kunci hasil (isi `[]`) sehingga `$dataset[$id]` di controller tidak pernah `null` — bentang baris `detail/{id}` dan `getDetailKelurahan` untuk daftar data tanpa nilai di level itu tidak lagi TypeError; galat DB tidak lepas ke pemanggil (#11718)
- controller `perdataset`: `$dataset[$id] ?? []` / `$datasetKab[$id] ?? []` di `detail`, `getDetailKelurahan`, `downloadFileXls`; `$listStatus`/`$dataset` + `['nama']`/`['nilai']` dijaga di `saveWebgrid`/`saveWebgridKabupaten` agar tidak ada warning yang merusak body JSON (#11718)
- `getDataWebgrid`: sumber baris = `browse()` (opd_id sesi + panel filter + urutan `parent.id`) — dulu `getData()` tanpa filter sehingga webgrid Input Data berbeda dari tabel yang tampil dan bisa gagal pada scroll tertentu; balasan lewat `responseGet` (galat DB → 422 `danger`, bukan 500 generik) (#11718)
- `browse`/`getCounts` berbagi `browseFrom()`/`browseWhere()`, `getCounts` selalu `{totalRecord:int}`, `browse` ber-`ORDER BY parent.id` — jumlah scroll = baris yang dijelajahi (#11715)
- manifest: catatan BUG pada `table` dan `detail` dicabut; `count` dan `getDataWebgrid` diperbarui
- uji baru: `tests/perdataset_fetch_test.php` (php), `tests/perdataset_scroll_test.js` (node)

## v1.2.0 — 2026-10-16
- manifest: `baris.kelompok` (`saveWebgrid` = `daftar_data_id`, `saveWebgridKabupaten` = null) — kolom id pengelompokan payload (= `data.id`) untuk pengemas generik gov3bulk (SDI #11020); tanpa perubahan kode

## v1.1.0 — 2026-10-16
- manifest: `saveWebgrid` wajib = `data.id`, `data.data` (bukan `data` saja); cmd `saveWebgrid` & `saveWebgridKabupaten` diberi `baris` {kolom, wajib, tahun, catatan}: semua kolom tahun wajib (yang tidak dikirim ditulis NULL), sumber daftar tahun = `detail/{id}.column` / `getDataWebgrid.column[2:]` — kontrak entri massal dari berkas (rencana/sdi-impor-opendata.md §2.4, dibaca pengemas lewat gov3sdi `sdi_manifes`); tanpa perubahan kode

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
