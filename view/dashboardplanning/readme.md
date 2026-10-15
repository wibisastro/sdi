# Dashboard Perencanaan — sdi/dashboardplanning

- Untuk apa: layar pembuka grup **Perencanaan** (Daftar, Klasifikasi, Standar, Metadata, Interop, data dasar; panduan 02-perencanaan). Isinya hanya satu laporan Looker Studio tersemat (iframe tinggi 1400) yang dipilih dari id wilayah kabupaten portal (`config->domain->attr['id']` → `vueData.is_iframe`): 50735 Sumenep, 59018 Sintang, 69442 Selayar; portal lain melihat halaman kosong.
- Pengguna & peran: menu **Perencanaan > Dashboard** (`menu_all.xml` saja), `authenticate('member')` di konstruktor.
- Tabel: tidak membaca tabel apa pun (model tanpa alias tabel; `loadTable()` hanya menyuntik `is_iframe`).
- Relasi: tidak ada cmd dan tidak ada id; tidak dipanggil MVC lain. Data laporan Looker berasal dari luar aplikasi. Kembarannya: `dashboardsecre` (struktur sama).
- Aturan bisnis: tidak mengubah data. URL laporan Looker dan id wilayah di-hard-code di `view/dashboardplanning.html`; menambah portal = menambah blok iframe (sebaiknya dipindah ke konfigurasi).

Kontrak API: `/sdi/dashboardplanning/artefak/manifes` · riwayat versi: `/sdi/dashboardplanning/artefak/rilis` · prompt spesifikasi: `/sdi/dashboardplanning/artefak/spek`.
