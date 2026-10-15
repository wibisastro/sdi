<!-- spec phpVB: app=sdi mvc=spatial diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `spatial` — Spatial.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Peta lokasi — Titik/batas wilayah tampil di peta, unggah KML per wilayah.
Data disimpan di tabel `daftar_data`.

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; tidak ada narasi; dari kode (rujukan proses: panduan SDI 02-perencanaan jenis Spasial).
- Halaman peta layar penuh dengan panel samping berisi pohon layer wilayah (kecamatan dan desa); mencentang layer menampilkan berkas KML-nya di peta.
- Layer tematik stunting: hitung jumlah kasus per kecamatan atau desa di bawah wilayah terpilih menurut atribut yang dipilih, lalu warnai tiap wilayah dengan gradasi satu warna dasar (makin banyak makin pekat).
- Semua pengguna login boleh melihat; halaman tidak mengubah data. Bila dibangun ulang: batasi kolom dan nilai filter stunting ke daftar yang diizinkan, ambil folder berkas, id kabupaten, dan alamat penyaji peta dari konfigurasi portal (bukan nilai Kukar), dan jangan biarkan fungsi pewarnaan bisa dipanggil sebagai perintah.
- Tidak ada di menu (dibuka lewat alamat langsung); berkas peta disajikan halaman apispatial dan diunggah lewat Pengumpulan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
