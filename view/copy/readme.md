# Copy Data — sdi/copy

- Untuk apa: utilitas migrasi data. Satu tombol **Copy to Local** menghitung jumlah baris `dataset`, lalu modal *Copy* menjalankan penyalinan berurutan per 500 baris dengan bilah progres. Tiap nilai `dataset` disalin menjadi satu baris `history_dataset` (riwayat nilai) bila sel itu belum punya riwayat — memberi titik awal untuk modal History di Pengumpulan.
- Pengguna & peran: tidak bermenu (URL langsung `/sdi/copy`, sidebar `menu_all.xml`). `authenticate('admin')` di konstruktor sehingga `count` dan `copy` mensyaratkan admin/webmaster. Catatan: `copy` menulis massal — jangan diturunkan levelnya.
- Tabel: baca `dataset`, tulis `history_dataset` (`daftar_data_id`, `wilayah_id`, `level_label`, `nilai`, `created_at`, `created_by`, `periode_tahun` disalin dari baris sumber). `sql/copy.sql` adalah skrip bootstrap staging terpisah (salin struktur/view dari basis data `sdi_kukarkab`) — bukan bagian MVC, jangan dijalankan di produksi.
- Relasi: `wilayah_id` diambil dari `kab_id`/`kec_id`/`kel_id` sesuai `level_label`. Riwayat dibaca `produsendata` (`getHistory`) dan `perdataset`. Tidak ada `detail/{id}`.
- Aturan bisnis: idempoten per sel (daftar data + wilayah + level + tahun): sel yang sudah punya riwayat dilewati, jadi aman diulang. Potongan dijalankan berurutan dari peramban; satu potongan gagal di-rollback tanpa menghentikan potongan berikutnya. Jalankan sekali setelah migrasi/impor nilai, sebelum Produsen mulai mengubah nilai.

Kontrak API: `/sdi/copy/artefak/manifes` · riwayat versi: `/sdi/copy/artefak/rilis` · prompt spesifikasi: `/sdi/copy/artefak/spek`.
