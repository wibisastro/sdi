# Ref Wilayah — sdi/ref_wilayah

- Untuk apa: melihat pohon wilayah portal — kabupaten (dari `config domain id`) → kecamatan → kelurahan/desa — dengan jejak navigasi. Wilayah ini yang dipakai entri nilai per desa, telaah per level, dan penugasan wilayah petugas.
- Pengguna & peran: menu **Sekretariat > Wilayah** (`menu_all.xml`, `menu_karo.xml`); halaman `authenticate('admin')`. Tabel dipasang `readonly` dari `index::getPermissionCrud()` — bernilai true untuk admin **dan** webmaster, jadi UI baca-saja bagi semua. Catatan keamanan: pemeriksaan login hanya di `index()` (J09) — cmd JSON termasuk `add/update/del` tidak memeriksa login; jangan dijadikan acuan izin.
- Tabel: `wilayah` (`id`, `parent_id`, `level`, `level_label` provinsi/kabupaten/kecamatan/kelurahan, `nama`, `kabupaten_id`, …). Di staging ini **VIEW lintas basis data** (`sql/view.sql`), bukan tabel milik app — tulis ke sini mengubah master wilayah bersama atau gagal.
- Relasi: `tagging_wilayahmember` (penugasan wilayah, MVC `wilayahmember` memakai `ref_wilayah/breadcrumb`), nilai dataset per `wilayah_id`, status telaah per wilayah. `table/{scroll}/{id}` dan `breadcrumb/{id}` memakai **id wilayah induk**; `edit/{id}` id wilayah.
- Aturan bisnis: konteks wilayah aktif dipegang panel Wilayah framework (`/gov2wilayah/sidepanel`), bukan MVC ini (kunci sesi `wilayah_id` sengaja tidak ditulis lagi). `update()` rusak — menjadikan baris induk dirinya sendiri dan menggeser level; `add` menambah kelurahan bahkan di bawah kelurahan. Perlakukan MVC ini sebagai baca-saja.

Kontrak API: `/sdi/ref_wilayah/artefak/manifes` · riwayat versi: `/sdi/ref_wilayah/artefak/rilis` · prompt spesifikasi: `/sdi/ref_wilayah/artefak/spek`.
