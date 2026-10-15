# Pelatihan — sdi/pelatihan

- Untuk apa: pencatatan peserta pelatihan — siapa, jabatan, unit kerja, dan tanggal pelatihan. MVC ini ditambahkan September 2026 lewat jalur deploy agen gov3code (runbook deploy becik); tidak ada narasi SDI yang mewajibkannya dan tidak dirujuk MVC lain.
- Pengguna & peran: menu **Sekretariat > Pelatihan** (hanya `menu_all.xml`). `authenticate('member')` di konstruktor — halaman dan semua cmd butuh login member ke atas; tidak ada pembedaan role lebih lanjut.
- Tabel: `pelatihan` (id, nama_peserta, jabatan, unit_kerja, tanggal date, created_at/by, modify_at/by) — DDL `sql/pelatihan.sql` (InnoDB). Form `json/pelatihan.json` (keempat isian wajib).
- Relasi: tidak ada FK; `unit_kerja` teks bebas (bukan `kementerian.id`). `edit/{id}` memakai `pelatihan.id`.
- Aturan bisnis: tanpa kepemilikan baris — member mana pun dapat mengubah atau menghapus catatan siapa pun. Pada `update` validasi kolom wajib tidak berjalan (controller tidak mengisi `global $fields` yang dibaca `postUpdate`). Tidak ada filter instansi/tahun, pencarian server, atau unduhan.

Kontrak API: `/sdi/pelatihan/artefak/manifes` · riwayat versi: `/sdi/pelatihan/artefak/rilis` · prompt spesifikasi: `/sdi/pelatihan/artefak/spek`.
