# Payment — sdi/payment

- Untuk apa: uji coba pembayaran QRIS lewat Xendit. Kartu *Input Total* → **Submit** (`submit`) → kartu *Ringkasan Pembayaran* berisi gambar QR, total tagihan, dan hitung mundur 24 jam (jam peramban). Tidak ada narasi SDI yang memintanya; tampaknya sisa salinan dari portal Kukar (`callback_url` ke `kukar.kab.web.id/plan/callbackXendit`).
- Pengguna & peran: tidak bermenu (URL langsung `/sdi/payment`; sidebar `menu_all.xml`). `authenticate('member')` di konstruktor: setiap akun login bisa membuat tagihan QR dengan nominal bebas. Catatan keamanan internal: tiket #11001.
- Tabel: tidak ada. Model menunjuk `chatgpt`/`member` hanya karena salin-tempel dan tidak pernah melakukan query; hasil pindai `tabel: chatgpt` keliru.
- Relasi: layanan luar `POST https://api.xendit.co/qr_codes` (Basic auth) dan `api.qrserver.com` (render gambar QR dari `qr_string`). Callback pembayaran menuju app lain yang tidak ada di repo ini, sehingga status pembayaran tidak pernah diketahui (kartu menulis `-`).
- Aturan bisnis: amount = total + `ceil(0,71 % × total)`; `reference_id`/`external_id` = angka acak + timestamp; tagihan kedaluwarsa 1 hari. Kekurangan: tidak ada riwayat tagihan/rekonsiliasi; di `vue/payment.vue` tombol salin memanggil `copyToClipboard(value.total)` yang tidak ada dan `loading` tidak pernah dikembalikan ke false (tombol Submit terkunci setelah sekali klik).

Kontrak API: `/sdi/payment/artefak/manifes` · riwayat versi: `/sdi/payment/artefak/rilis` · prompt spesifikasi: `/sdi/payment/artefak/spek`.
