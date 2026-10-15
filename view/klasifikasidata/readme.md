# Klasifikasi Data — sdi/klasifikasidata

- Untuk apa: tahap perencanaan (prinsip SDI *Standar Data*) — mendaftar **klasifikasi** yang sah untuk setiap daftar data. Klasifikasi inilah yang boleh dipilih di kolom Klasifikasi halaman Standar Data.
- Pengguna & peran: menu **Perencanaan > Klasifikasi** (`menu_all.xml`, `menu_karo.xml`); halaman `authenticate('admin')` (Walidata/Pembina/webmaster). Catatan keamanan: pemeriksaan hanya di `index()` (J09) — `table/count/edit` dan `add/update/del` (juga lewat alias `/sdi/instance_daftardata`, `/sdi/instance_klasifikasidata`) tidak memeriksa login maupun instansi pemanggil; jangan dijadikan acuan izin.
- Tabel: `klasifikasi_data` (`id`, `daftar_data_id`, `nama_klasifikasi`, `keterangan`, audit); boks kiri membaca `daftar_data` (filter `opd_id` = instansi konteks sesi).
- Relasi: `klasifikasi_data.daftar_data_id` → `daftar_data.id`; `standar_data.klasifikasi_data_id` → `klasifikasi_data.id` (MVC `standardata` mencocokkan **nama** klasifikasi). `breadcrumb/{id}` memakai **id daftar data**; `edit/{id}` memakai **id klasifikasi**.
- Aturan bisnis: urutan — pilih instansi di topbar → klik daftar data (breadcrumb) → tambah klasifikasi → isi Standar Data. Boks daftar data baca-saja (kelola di Daftar/Metadata). Hierarki bukan `parent_id` (panduan lama menyebut `parent_id`; kode memakai `daftar_data_id`). Paginasi boks klasifikasi memakai jumlah daftar data (bug); klik baris rekursif tanpa cmd `children`.

Kontrak API: `/sdi/klasifikasidata/artefak/manifes` · riwayat versi: `/sdi/klasifikasidata/artefak/rilis` · prompt spesifikasi: `/sdi/klasifikasidata/artefak/spek`.
