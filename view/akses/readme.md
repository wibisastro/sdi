# Minta Akses — sdi/akses

- Untuk apa: tahap **Sekretariat** — halaman petunjuk untuk akun yang **sudah login tetapi belum diberi peran** (role `guest`, bawaan saat akun pertama kali masuk portal; phpVB v5.1.15 `peranEfektif()`). Menjelaskan siapa yang dihubungi (Walidata Daerah / Walidata Pendukung instansi) dan data yang perlu disampaikan (email akun, instansi, peran Produsen Data atau Pengguna Data).
- Pengguna & peran: menu **Sekretariat > Minta Akses** hanya di `xml/menu_all_guest.xml` (dan `menu_all.xml` webmaster sebagai sumber turunan); member/admin tidak mendapat tautannya. `authenticate('guest')` di konstruktor — wajib login, semua role. Konstruktor menjalankan `autoFillTagging()` → `syncRole()` membaca role DB tiap permintaan, sehingga begitu peran diberikan, menu berubah pada halaman berikutnya tanpa login ulang.
- Tabel: tidak ada (model kosong).
- Relasi: tidak ada `{id}`; berdiri sendiri di grup Sekretariat bersama `forumdata`. Tiket #11230.
- Aturan bisnis: statis, baca-saja; teks di `view/akses.html`, tidak menyebut nama instansi supaya berlaku untuk semua portal (Sumenep, Kukar).

Riwayat versi: `/sdi/akses/artefak/rilis`.
