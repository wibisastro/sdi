<!-- spec phpVB: app=sdi mvc=pembinaspasial diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `pembinaspasial` — Pembina Spasial.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Persetujuan bertahap — Data diperiksa/diputus berurutan oleh beberapa pejabat.
Bentuk halaman: Peta lokasi — Titik/batas wilayah tampil di peta, unggah KML per wilayah.
Data disimpan di tabel `daftar_data`.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas
- Tab per jenis/tingkat: Tabel yang sama tampil di beberapa tab terpisah, mis. satu tab per tingkat
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 04-pemeriksaan (Spasial) dan 01-akun-role-penugasan.
- Halaman telaah data spasial: wilayah dipilih di topbar; tampilkan tabel Kabupaten, Kecamatan, atau Kelurahan/Desa berisi daftar data berjenis Spasial dengan status dan badge penelaah; tiap baris punya tombol Map untuk melihat berkas KML-nya di peta.
- Telaah dua tahap: admin Dinas Pertanahan dan Penataan Ruang (putr) menelaah dulu sebagai pendukung, lalu admin Diskominfo sebagai penelaah global; status approved setelah keduanya menyetujui, rejected bila ada yang menolak. Admin instansi lain hanya melihat data spasial instansinya.
- Telaah di kabupaten berlaku ke semua kecamatan dan desa; telaah kecamatan ke desanya; bila semua wilayah anak selesai ditelaah penelaah yang sama, telaah naik otomatis ke induk. Catatan wajib bila Rejected; riwayat telaah bisa dilihat dari dialog Approval.
- Bila dibangun ulang: periksa hak telaah spasial di server untuk setiap simpan, tentukan penelaah dan instansi dari sesi, isi nama penelaah dengan benar, parameterkan semua kueri, dan jangan biarkan fungsi pembantu bisa dipanggil sebagai perintah.
- Menu Pemeriksaan > Spasial; memakai tabel telaah dan status yang sama dengan halaman Sektoral (Wali Data).

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
