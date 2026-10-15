# Agen Sesi — sdi/agen

- Untuk apa: gerbang identitas untuk agen (MCP gov3sdi di kancil/gov3code): menerbitkan sesi `Gov2Session` setara login SSO Beo beserta token CSRF bagi pengguna kancil yang sudah terdaftar sebagai member, sehingga agen memanggil `daftardata`, `metadata`, dst. atas nama pengguna itu dan gerbang role tiap MVC tetap berlaku. `GET /sdi/agen/ping` untuk cek hidup.
- Pengguna & peran: tanpa halaman, tanpa menu, tanpa `authenticate` (pemanggil bukan browser). Gerbang = kredensial bersama yang dikonfigurasi di server (tidak di repo); tanpa konfigurasi → 503 (fitur mati). Catatan keamanan internal: tiket #11001.
- Tabel: `member` (baca saja lewat DSN master: cari `LOWER(email)`, urut `lastlogin_at`). Tidak ada tabel sendiri, view, json, atau DDL.
- Relasi: token = cookie `Gov2Session` untuk semua MVC sdi. Role di token diambil dari `member.role` (superuser.xml tidak dibaca saat penerbitan; `syncRole()` di MVC lain dapat menaikkannya). Endpoint inti phpVB v5.1.6 `Gov2lib\agen` (cmd `siapa`, header `X-Phpvb-Agen-Secret`) tertimpa controller app ini untuk `/sdi/agen`.
- Aturan bisnis: fail-closed — setiap penolakan memberi kode galat (lihat balasan `sesi`); `NoBecikAccount` berarti pengguna harus login sekali ke portal lewat browser, `AmbiguousAccount` berarti email ganda, status `suspended`/`pending` ditolak. TTL bawaan 8 jam, maksimum 24 jam. Setiap permintaan sesi dicatat satu baris JSON ke error_log (hasil, email, sesi agen, IP — tanpa token).

Kontrak API: `/sdi/agen/artefak/manifes` · riwayat versi: `/sdi/agen/artefak/rilis` · prompt spesifikasi: `/sdi/agen/artefak/spek`.
