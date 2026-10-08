# Petugas — sdi/sekretariat

- Untuk apa: monitoring petugas portal SDI (Narasi *SEKRETARIAT - MONITORING*). Admin/webmaster melihat siapa saja member portal, role-nya, dan penugasan instansi/wilayahnya; klik `+` (cmd `detail`) untuk rincian satu akun: login terakhir, berapa kali login, email, dan daftar data yang ditugaskan kepadanya.
- Pengguna & peran: menu **Sekretariat > Petugas**, halaman `authenticate('admin')` (admin dan webmaster). Catatan keamanan: pemeriksaan hanya di `index()` (J09) — cmd JSON `count/table/detail/bulk` tidak memeriksa login; jangan dijadikan acuan izin.
- Tabel: view `sekretariat` (baca-saja, gabungan member + penugasan); `detail` membaca `member` (login terakhir, counter, email) dan `tagging_datamember` ⨝ `daftar_data` (data yang ditugaskan).
- Relasi: `detail/{id}` memakai **account_id** member (kolom `account_id`, bukan `id` baris view).
- Aturan bisnis: MVC ini tidak mengubah data. Mengubah role → Pengaturan > Role (`gov2login`); penugasan instansi/wilayah/data → `opdmember`, `wilayahmember`, `datamember` (webmaster). Urutan yang benar: ubah role → akun login ulang → penugasan → akun refresh.

Kontrak API: `/sdi/sekretariat/readme/manifest` · riwayat versi: `/sdi/sekretariat/readme/release`.
