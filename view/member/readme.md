# Member — sdi/member

- Untuk apa: daftar akun portal (baca-saja) — siapa saja yang terdaftar dan role-nya. Akun tercipta otomatis (role guest) saat seseorang pertama kali login SSO Beo ke portal; MVC ini tidak membuat atau mengubah akun. `table` juga menjadi sumber boks kanan "USER" dan dropdown **Tags** di `opdmember` dan `wilayahmember` (`member/table/1/-1`).
- Pengguna & peran: tidak ada di menu mana pun (buka lewat URL `/sdi/member`). Catatan keamanan: controller tidak memanggil `authenticate` — halaman dan cmd tidak memeriksa login; jangan dijadikan acuan izin (catatan keamanan internal: tiket #11001). Guest/member melihat akun ber-role guest, admin melihat member+guest, webmaster melihat admin+member+guest (bukan webmaster lain).
- Tabel: `member` (milik framework gov2login: id, account_id, fullname, email, status pending/active/suspended, role guest/member/admin/webmaster, created_at, lastlogin_at, counter, attr). Tanpa `json/member.json`, tanpa DDL di app.
- Relasi: `member.id` = `target_id` pada `setTag` penugasan (`tagging_opdmember`, `tagging_wilayahmember`, `tagging_datamember` menyimpan `member_id` + `account_id`). Tidak ada `detail/{id}`.
- Aturan bisnis: baca-saja, tanpa paging server (semua baris dikirim, paging di browser). `count` menghitung seluruh tabel tanpa saring role sehingga bisa lebih besar dari isi `table`. `children` rusak (method `readLevel` tidak ada). Mengubah role dilakukan di Pengaturan > Role (gov2login), bukan di sini; urutan yang benar: ubah role → akun login ulang → penugasan → akun refresh.

Kontrak API: `/sdi/member/artefak/manifes` · riwayat versi: `/sdi/member/artefak/rilis` · prompt spesifikasi: `/sdi/member/artefak/spek`.
