<!-- spec phpVB: app=sdi mvc=pelatihan diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `pelatihan` — Pelatihan.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Daftar sederhana — Satu tabel isian: tambah, ubah, hapus, cari.
Data disimpan di tabel `pelatihan`.

Isian tiap baris:
- Nama Peserta (`nama_peserta`) — teks; wajib
- Jabatan — teks; wajib
- Unit Kerja (`unit_kerja`) — teks; wajib
- Tanggal Pelatihan (`tanggal`) — tanggal; wajib

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; sumber kebutuhan: tidak ada narasi; dari kode.
- Daftar peserta pelatihan dengan kolom nama peserta, jabatan, unit kerja, dan tanggal pelatihan; tambah, ubah, dan hapus lewat formulir.
- Wajib login minimal member; batasi ubah dan hapus ke admin atau pembuat catatan.
- Periksa kolom wajib juga saat mengubah, bukan hanya saat menambah.
- Menu Sekretariat > Pelatihan.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
