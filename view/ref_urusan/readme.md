# Referensi Urusan — sdi/ref_urusan

- Untuk apa: data dasar **urusan pemerintahan** dua tingkat — **kategori** (level 1) → **urusan** (level 2, dengan instansi pengampu). Daftar data/metadata ditandai urusannya saat perencanaan.
- Pengguna & peran: menu **Perencanaan > Data Dasar > Urusan** (`menu_all.xml`, `menu_karo.xml`; halaman `authenticate('admin')`). Catatan keamanan: pemeriksaan hanya di `index()` (J09) — `table/count/edit/getUrusanAll` dan `add/update/del` (juga lewat alias `/sdi/instance_kategori`, `/sdi/instance_urusan`) tidak memeriksa login; jangan dijadikan acuan izin.
- Tabel: `ref_urusan` (`id`, `parent_id`, `level` 1/2, `level_label` kategori/urusan, `kode`, `nama`, `opd_id`, audit); JOIN `kementerian` (instansi) untuk nama/slug instansi pengampu.
- Relasi: `opd_id` → instansi (`kementerian.id`, dipilih lewat `field-opd_id.vue`); `metadata.urusan_id` → urusan level 2 (opsi dari `getUrusanAll`, ditampilkan "{instansi}: {nama}"); webgrid metadata menolak urusan tak terdaftar (`Urusan baris ke=N tidak valid`). `breadcrumb/{id}` memakai **id kategori**; `edit/{id}` id baris ref_urusan.
- Aturan bisnis: urutan yang benar — buat kategori di akar → `breadcrumb/{kategori_id}` (klik kategori) → tambah urusan + instansi. Induk ditentukan dari sesi, bukan dari body. Saat ubah, kirim balik `parent_id` dan `level` dari `edit`. `count` menghitung semua baris (bug), dan tabel kategori memakai klik-anak tanpa cmd `children` di controller.

Kontrak API: `/sdi/ref_urusan/artefak/manifes` · riwayat versi: `/sdi/ref_urusan/artefak/rilis` · prompt spesifikasi: `/sdi/ref_urusan/artefak/spek`.
