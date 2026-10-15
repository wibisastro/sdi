# Webgrid Statistik — sdi/webgrid_statistik

- Untuk apa: rintisan (belum jadi) halaman entri data statistik dari Excel. Komponen `webgrid-statistik` hanya menampilkan pemilih berkas `.xlsx`; isi semua sheet dibaca di peramban lalu ditulis ke console. Tidak ada grid, tombol simpan, maupun endpoint.
- Pengguna & peran: tidak bermenu (URL langsung `/sdi/webgrid_statistik`, sidebar `menu_all.xml`). `authenticate('admin')` di konstruktor.
- Tabel: tidak ada yang dibaca/ditulis; model menunjuk `ref_urusan` sebagai tabel utama tetapi tidak dipakai.
- Relasi: tidak ada `detail/{id}` maupun cmd selain halaman. Fungsi entri nilai yang berjalan ada di `produsendata` (per wilayah) dan `perdataset` (per dataset); impor XLSX nyata ada di `importxls`.
- Aturan bisnis: belum ada. Jangan dijadikan acuan; tentukan dulu tujuan halaman (mis. impor nilai statistik per wilayah) sebelum dilanjutkan, atau hapus bila tidak dipakai.

Kontrak API: `/sdi/webgrid_statistik/artefak/manifes` · riwayat versi: `/sdi/webgrid_statistik/artefak/rilis` · prompt spesifikasi: `/sdi/webgrid_statistik/artefak/spek`.
