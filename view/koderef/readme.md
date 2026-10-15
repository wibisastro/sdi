# Kode Referensi — sdi/koderef

- Untuk apa: data dasar **kode referensi** (prinsip SDI *Kode Referensi*) tiga tingkat: **arsitektur** → **referensi** → **taksonomi**, masing-masing dengan kode, nama (`referensi_arsitektur`) dan deskripsi.
- Pengguna & peran: **tidak ada menu aktif** — entri *Perencanaan > Data Dasar > Kode* dikomentari di `menu_all.xml` dan `menu_karo.xml`; hanya ada di `menu_admin_bps_bappeda.xml` (*Prinsip SDI > Kode*) yang tidak lagi dimuat `index.php`. Buka langsung `/sdi/koderef`. `authenticate('admin')` di konstruktor, jadi semua cmd butuh admin/webmaster.
- Tabel: `kode_referensi` (`id`, `parent_id`, `arsitektur_id`, `referensi_id`, `taksonomi_id`, `level` 1–3, `level_label`, `children`, `kode`, `referensi_arsitektur`, `deskripsi_referensi`, audit) — kolom leluhur & `children` diisi mesin rekursif framework.
- Relasi: tidak ada pembaca aktif — `vue/field-kode-referensi.vue` (field `kode_referensi_id`) memanggil `GET /sdi/metadata/getKodeReferensi` yang sudah tidak ada, dan tidak ada json form yang memakai field itu. `table/{scroll}/{id}`, `breadcrumb/{id}` memakai **id induk**; `edit/{id}` id baris.
- Aturan bisnis: induk baris baru diambil dari sesi (induk terakhir yang dibuka), bukan dari body; menambah di bawah taksonomi menghasilkan arsitektur baru di akar. Klik nama (kolom `referensi_arsitektur`) untuk turun tingkat; controller tidak punya cmd `children` untuk tabel rekursif.

Kontrak API: `/sdi/koderef/artefak/manifes` · riwayat versi: `/sdi/koderef/artefak/rilis` · prompt spesifikasi: `/sdi/koderef/artefak/spek`.
