# Analisis — sdi/analisis

- Untuk apa: tahap **Pemanfaatan** (panduan 05-penyebarluasan-pemanfaatan): menampilkan laporan analisis Looker Studio tersemat (iframe tinggi 1400) per topik. `/sdi/analisis` → laporan *Analisis*; `/sdi/analisis/index/{slug}` → laporan IKU, IPM-IP, e-Walidata, PE-PDRB, PK-KAPT, atau IKS-STAB. Slug masuk ke `vueData.referensi` dan menjadi judul halaman.
- Pengguna & peran: publik — `authenticate('public')` di konstruktor (tanpa login). Menu **Pemanfaatan > Analisis** + enam sub-item di `menu_all.xml` (member/admin/webmaster) dan `menu.xml` (pengunjung anonim); `menu_karo.xml` hanya *Analisis*. Konstruktor juga memanggil `ModelIndex::autoFillTagging()` (sinkron role & tagging OPD sesi) pada setiap kunjungan, termasuk anonim.
- Tabel: tidak membaca tabel apa pun; data laporan berasal dari Looker Studio di luar aplikasi.
- Relasi: tidak ada cmd JSON; `index/{id}` memakai **slug laporan** (bukan id baris). Submenu e-Walidata di sini hanya laporan Looker — push data ke e-Walidata BPS ada di MVC `ewalidata`.
- Aturan bisnis: tidak mengubah data. Slug tidak divalidasi: slug tak dikenal menghasilkan halaman kosong berjudul teks dari URL. Tujuh URL laporan di-hard-code di `view/analisis.html` (plus satu iframe *blitar* yang dikomentari) — semuanya berlaku untuk portal mana pun. Karena publik, jangan menambah data internal ke `vueData` halaman ini.

- Catatan 2026-10-25: menu **Pemanfaatan** kini berisi 8 tema chart MVC `pemanfaatan` (#11158); item ini tersisa sebagai *Analisis (Looker Studio)* di urutan terakhir (`menu.xml`, `menu_all.xml`, `menu_karo.xml`) sampai Sumenep memutuskan Looker dimatikan. Sub-item IKU/IPM-IP/e-Walidata/PE-PDRB/PK-KAPT/IKS-STAB tidak lagi ada di menu; URL `/sdi/analisis/index/{slug}` tetap berfungsi.

Kontrak API: `/sdi/analisis/artefak/manifes` · riwayat versi: `/sdi/analisis/artefak/rilis` · prompt spesifikasi: `/sdi/analisis/artefak/spek`.
