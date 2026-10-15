<!-- spec phpVB: app=sdi mvc=dashboardcollecting diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `dashboardcollecting` — Dashboard Pengumpulan.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Ringkasan dan grafik — Kartu angka dan grafik untuk pimpinan, klik untuk rincian.

Fitur:
- Batasi hak akses: Hanya peran tertentu yang boleh menambah/mengubah/menghapus; yang lain hanya melihat (peran disebut di catatan tambahan)
- Per instansi dan tahun: Data mengikuti instansi/unit dan tahun aktif yang dipilih di bagian atas

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: panduan SDI 00-peta-proses dan 03-pengumpulan, kontrak lama dashboardcollecting.
- Halaman pemantauan baca-saja tahap Pengumpulan untuk tahun aktif: donat data terisi/belum dan OPD sudah/belum mengisi (donat OPD hanya tampil bila akun tidak terikat ke satu OPD).
- Tabel kartu berisi lima daftar — data sudah/belum diisi, OPD sudah/belum mengisi, data yang diisi angka nol — tiap kartu membuka jendela rincian daftar data beserta OPD-nya.
- Panel Wilayah: pilih satu daftar data, tampilkan nilai per kecamatan beserta total kabupaten, klik kecamatan untuk nilai per desa/kelurahan.
- Untuk semua anggota yang login; akun yang terikat OPD hanya melihat data OPD-nya. Rincian kartu hanya menerima jenis dan nilai dari daftar yang diizinkan, dikirim sebagai parameter kueri.
- Menu Pengumpulan > Dashboard, sejajar dengan Per Wilayah dan Per Dataset tempat data diisi.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
