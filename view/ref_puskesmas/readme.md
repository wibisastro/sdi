# Referensi Puskesmas — sdi/ref_puskesmas

- Untuk apa: daftar referensi puskesmas (kode, nama, alamat) — CRUD datar satu tabel. Bukan bagian alur SDI inti (perencanaan → pengumpulan → pemeriksaan → penyebarluasan); sisa modul stunting.
- Pengguna & peran: **tidak ada entri menu** di `xml/menu_*.xml` (dibuka langsung `/sdi/ref_puskesmas`); `authenticate('admin')` di konstruktor sehingga semua cmd, termasuk JSON, butuh admin/webmaster.
- Tabel: `ref_puskesmas` (`id`, `kec_id`, `kel_id`, `kode`, `nama`, `alamat`, audit). `kec_id`/`kel_id` ada di tabel tetapi tidak muncul di form maupun tabel.
- Relasi: tidak ada MVC yang membaca tabel ini. Dropdown puskesmas (`vue/field-puskesmas.vue`) memakai `GET /sdi/api/getPuskesmas` atas tabel **`puskesmas`** (diisi `importxls`, dipakai `stunting`) — tabel berbeda, jadi mengisi di sini tidak memengaruhi stunting. `edit/{id}` memakai `id` baris `ref_puskesmas`.
- Aturan bisnis: tidak ada validasi kode unik; hapus langsung permanen (tanpa arsip/riwayat). Tabel memuat 100 baris per scroll, paginasi & cari di sisi peramban.

Kontrak API: `/sdi/ref_puskesmas/artefak/manifes` · riwayat versi: `/sdi/ref_puskesmas/artefak/rilis` · prompt spesifikasi: `/sdi/ref_puskesmas/artefak/spek`.
