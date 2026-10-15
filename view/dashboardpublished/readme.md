# Dashboard Penyebarluasan — sdi/dashboardpublished

- Untuk apa: ringkasan tahap **Penyebarluasan** (dataset yang sudah disetujui tampil sesuai sifat data; panduan 05-penyebarluasan-pemanfaatan). Yang tampil sekarang hanya satu laporan Looker Studio tersemat (iframe tinggi 600) bila id wilayah portal = 50735 (Sumenep); portal lain melihat halaman kosong. Kartu *Data Per Tahun* (`chart-per-tahun` + `chart-semua-tahun` ke cmd `dataPerTahun`/`dataSemuaTahun`) ada di view tetapi dikomentari.
- Pengguna & peran: menu **Penyebarluasan > Dashboard** (`menu_all.xml` saja), `authenticate('member')` di konstruktor — kedua cmd perlu login member ke atas.
- Tabel: baca-saja — VIEW `view_status` (`daftar_data` ⟕ `status_daftar_data` tingkat kabupaten → kolom `status`, `periode_tahun`), `kementerian` (OPD), `options` (anak opsi bernama `%Tahun%` sebagai sumbu tahun). Catatan: definisi `view_status` di `sql/view.sql` memakai `IF(status.nama, status.nama, 'pending')`; di MySQL string non-angka bernilai 0, sehingga kolom `status` kemungkinan besar selalu `pending` dan hitungan *approved* selalu 0 — periksa VIEW di server.
- Relasi: tidak memakai id; agregat per `kementerian.id` = `view_status.opd_id`. Tidak dipanggil MVC lain. Halaman sejawat: `terbuka`, `terbatas`, `tertutup`, `dcat`.
- Aturan bisnis: tidak mengubah data. Hanya status **approved** yang dihitung; tahun aktif dari `getActiveYear`, deret semua tahun dari opsi Tahun. Akun ter-tag OPD hanya melihat OPD-nya. URL laporan Looker dan id wilayah portal di-hard-code di view.

Kontrak API: `/sdi/dashboardpublished/artefak/manifes` · riwayat versi: `/sdi/dashboardpublished/artefak/rilis` · prompt spesifikasi: `/sdi/dashboardpublished/artefak/spek`.
