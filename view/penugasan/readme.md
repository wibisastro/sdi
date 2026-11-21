# penugasan — sdi/penugasan

- Untuk apa: endpoint akses efektif (email → role + slug penugasan) untuk konsumen luar (gov3sdi/agen), kelola role akun (guest/member/admin), dan riwayat penugasan.
- Pengguna & peran: layanan eksternal (header `X-Penugasan-Secret`), pemilik akun (akses diri), webmaster (ubahRole), admin ke atas (pengguna/riwayat).
- Tabel: `member`, `tagging_instansimember`, `tagging_wilayahmember`, `tagging_datamember`, `tagging_log` (semua logika di `model/penugasan.php`).
- Relasi: tagging_* → `member.id` (member_id) dan → target masing-masing (instansi/wilayah/daftar_data).
- Aturan bisnis: satu akun = satu penugasan instansi dan satu wilayah (sesi mengambil satu konteks OPD); penugasan data boleh banyak; admin tanpa penugasan = Walidata Daerah (akses semua), admin ber-penugasan = Walidata Pendukung; tulis hanya webmaster; turun ke guest wajib bebas penugasan dulu.

Kontrak API: `/sdi/penugasan/artefak/manifes` · riwayat versi: `/sdi/penugasan/artefak/rilis` · prompt spesifikasi: `/sdi/penugasan/artefak/spek`.
