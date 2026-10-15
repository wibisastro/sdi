# Satuan — sdi/ref_satuan

- Untuk apa: data dasar **satuan** indikator (persen, jiwa, unit, …) beserta **`rekap`**: `akumulasi` (kecamatan = jumlah desa, kabupaten = jumlah kecamatan), `rata-rata` (rerata), `formula` (tidak direkap; nilai level atas dihitung dari rumus).
- Pengguna & peran: menu **Perencanaan > Data Dasar > Satuan** (`menu_all.xml`, `menu_karo.xml`; tampil juga untuk member, tetapi halaman `authenticate('admin')`). Catatan keamanan: pemeriksaan hanya di `index()` (J09) — `table/count/edit/bulk` dan `add/update/del` tidak memeriksa login; jangan dijadikan acuan izin.
- Tabel: `ref_satuan` (`id`, `nama`, `rekap` enum akumulasi/rata-rata/formula, audit).
- Relasi: `daftar_data.satuan_id` (field `satuan_id` metadata → `vue/field-ref-satuan.vue` memuat `GET /sdi/ref_satuan/table`); kolom `rekap` dibaca Hitung Rekap di `produsendata`/`perdataset`; nama satuan di-JOIN banyak MVC (`walidata`, `standardata`, `terbuka`, `dcat`, `dataset`, …). Webgrid metadata menolak satuan yang tidak terdaftar (`Satuan baris ke=N tidak valid`). `edit/{id}` memakai `id` ref_satuan.
- Aturan bisnis: salah memilih rekap (mis. persentase dengan akumulasi) menghasilkan angka kabupaten salah; perubahan rekap baru berlaku saat rekap dihitung ulang (nilai level approved dilewati). Hapus permanen tanpa cek pemakaian.

Kontrak API: `/sdi/ref_satuan/artefak/manifes` · riwayat versi: `/sdi/ref_satuan/artefak/rilis` · prompt spesifikasi: `/sdi/ref_satuan/artefak/spek`.
