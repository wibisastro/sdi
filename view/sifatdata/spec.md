<!-- spec phpVB: app=sdi mvc=sifatdata diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `sifatdata` — Sifat Data.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Data disimpan di tabel `sifat_data`.

Isian tiap baris:
- Klasifikasi (`sifat`) — pilihan: Tertutup, Terbatas, Terbuka; wajib
- Pengertian — teks panjang; wajib
- Hak Akses (`hak_akses`) — teks panjang; wajib
- Kepala — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Deputi — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Direktur — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Kasubdit — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Kabag — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Pegawai — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Pengawas Internal (`pengawas_internal`) — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Auditor Eksternal (`auditor_eksternal`) — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib
- Penegak Hukum (`penegak_hukum`) — pilihan: (v) Memiliki Hak Akses, (A) Dengan Izin dan, jika diperlukan, dengan batasan waktu, (B) Dengan Izin dan dengan batasan waktu, (C) Dengan Izin berdasarkan surat permintaan resmi, (D) Dengan Izin dan sesuai kewenangan, (E) Dengan Izin; wajib

Fitur:
- Rincian per baris: Baris bisa dibentangkan untuk membaca isian yang panjang

Hak akses: halaman hanya untuk admin ke atas.
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode MVC ini — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 02-perencanaan (Sifat data) dan 05-penyebarluasan.
- Daftar sifat data (Terbuka, Terbatas, Tertutup) dengan pengertian dan uraian hak akses; baris bisa dibentangkan untuk melihat matriks akses per jabatan dengan label lengkap kode v dan A–E.
- Hanya admin dan webmaster; semua permintaan ikut diperiksa login.
- Daftar ini menjadi pilihan Sifat Data di form Metadata dan menentukan dataset tampil di halaman Terbuka/DCAT, Terbatas, atau Tertutup — beri peringatan sebelum menghapus atau mengganti nama sifat yang sudah dipakai.
- Rincian baris harus aman untuk id yang tidak ada atau kode akses di luar daftar.
- Menu Perencanaan > Data Dasar > Sifatdata.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
