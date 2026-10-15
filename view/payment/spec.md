<!-- spec phpVB: app=sdi mvc=payment diperbarui=2026-10-15 tiket=#11000 — salin seluruh isi berkas ini ke kancil untuk membangun ulang MVC ini -->
Di app sdi, buat halaman `payment` — Payment.
Tiket spesifikasi: #11000 — spec kanonik ada di tiket itu; berkas ini salinan beku saat MVC dibangkitkan.

<!-- spec:rincian start -->
Bentuk halaman: Kirim ke sistem pusat — Tombol kirim/tarik data ke aplikasi lain, status kirim tercatat per baris.
Data disimpan di tabel `chatgpt`.

Hak akses: halaman untuk pengguna yang login (member ke atas).
<!-- spec:rincian end -->

Catatan tambahan:
- Direkonstruksi dari kode dan readme MVC ini (dibuat tangan sebelum ada spec) — bukan prompt asli pengguna; tidak ada narasi SDI; dari kode.
- Satu halaman berisi kotak isian Total dan tombol Submit; setelah dikirim tampilkan kartu Ringkasan Pembayaran: metode QRIS, gambar QR 400×400, total tagihan (nominal ditambah biaya layanan 0,71 % dibulatkan ke atas) dengan tombol salin, dan hitung mundur masa berlaku 24 jam.
- QR dinamis dibuat lewat layanan Xendit dengan masa berlaku satu hari; kunci API, alamat callback, dan layanan gambar QR diambil dari pengaturan server, tidak pernah ditulis di kode.
- Hanya tombol kirim yang menjadi perintah yang bisa dipanggil; perhitungan biaya dan pemanggilan Xendit adalah bagian internal.
- Setiap tagihan yang dibuat dicatat (nominal, biaya, string QR, status) dan statusnya diperbarui dari callback yang benar-benar diterima portal ini; batasi siapa yang boleh membuat tagihan dan nominalnya sesuai keputusan pemilik. Tidak ada entri menu.
- Tombol kirim aktif kembali setelah balasan diterima, dan tombol salin benar-benar menyalin total.

Tunjukkan rancangannya dulu dan tunggu persetujuan saya sebelum menulis berkas.
