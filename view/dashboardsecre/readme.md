# Dashboard Sekretariat — sdi/dashboardsecre

- Untuk apa: layar pembuka grup **Sekretariat** (kelembagaan SDI: petugas, penugasan OPD/wilayah/data, forum, pelatihan; panduan 00-peta-proses & 01-akun-role-penugasan). Isinya hanya satu laporan Looker Studio tersemat (iframe tinggi 1400) yang dipilih dari id wilayah kabupaten portal (`config->domain->attr['id']` → `vueData.is_iframe`): 50735 Sumenep, 59018 Sintang, 69442 Selayar; portal lain melihat halaman kosong.
- Pengguna & peran: menu **Sekretariat > Dashboard** (`menu_all.xml`, juga `menu_karo.xml` — di portal karo tidak ada laporan sehingga halaman kosong), `authenticate('member')` di konstruktor.
- Tabel: tidak membaca tabel apa pun. Konstruktor model masih mendaftar sembilan alias tabel (`dataset`, `daftar_data`, `kementerian`, `chart_dashboard`, …) sisa salinan dari `dashboard` yang tidak dipakai.
- Relasi: tidak ada cmd dan tidak ada id. Method `dataPerTahun`/`dataSemuaTahun` (salinan dari `dashboard`: jumlah data terisi per OPD per tahun) **dikomentari** di controller dan model, dan view tidak memanggilnya — bukan cmd yang tersedia. Data laporan Looker berasal dari luar aplikasi.
- Aturan bisnis: tidak mengubah data. URL laporan Looker dan id wilayah di-hard-code di `view/dashboardsecre.html`; menambah portal = menambah blok iframe (sebaiknya dipindah ke konfigurasi).

Kontrak API: `/sdi/dashboardsecre/artefak/manifes` · riwayat versi: `/sdi/dashboardsecre/artefak/rilis` · prompt spesifikasi: `/sdi/dashboardsecre/artefak/spek`.
