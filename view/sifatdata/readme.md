# Sifat Data — sdi/sifatdata

- Untuk apa: data dasar **sifat data** — `Terbuka` / `Terbatas` / `Tertutup` — beserta pengertian, uraian hak akses, dan matriks akses per jabatan (kepala, deputi, direktur, kasubdit, kabag, pegawai, pengawas internal, auditor eksternal, penegak hukum) dengan kode `v` (memiliki hak akses) atau `A`–`E` (dengan izin bersyarat).
- Pengguna & peran: menu **Perencanaan > Data Dasar > Sifatdata** (`menu_all.xml`, `menu_karo.xml`); `authenticate('admin')` di konstruktor, jadi semua cmd (termasuk `table` yang dipakai dropdown) butuh admin/webmaster.
- Tabel: `sifat_data` (`id`, `sifat`, `pengertian`, `hak_akses`, sembilan kolom jabatan enum v/A–E, audit).
- Relasi: `daftar_data.sifat_data_id` (field Sifat Data di metadata, opsi dari `GET /sdi/sifatdata/table`). Halaman `terbuka`, `dcat` (katalog publik) memfilter `sifat = 'Terbuka'`; `terbatas`/`tertutup` memfilter teks `'Terbatas'`/`'Tertutup'`; `metadata` di salah satu cabangnya memakai `sifat_data_id = 5` secara tetap. `detail/{id}` dan `edit/{id}` memakai `id` sifat_data.
- Aturan bisnis: sifat menentukan **di mana dataset disebarluaskan** (Terbuka → publik & DCAT; Terbatas → login; Tertutup → member instansi), tidak membatasi siapa yang mengisi. Jangan mengganti teks `sifat` atau menghapus/mengubah id baris yang sudah dipakai — kode lain mencocokkan teks dan id tetap.

Kontrak API: `/sdi/sifatdata/artefak/manifes` · riwayat versi: `/sdi/sifatdata/artefak/rilis` · prompt spesifikasi: `/sdi/sifatdata/artefak/spek`.
