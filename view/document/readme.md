# Dokumen — sdi/document

- Untuk apa: prototipe halaman **daftar dokumen** perencanaan daerah (LPPD, Pohon Kinerja, RPJMD, RKPD, Perjanjian Kinerja) — satu tabel baca-saja kolom *name* dengan roda gigi baris berisi item **Upsert**. Isinya sembilan berkas Google Drive milik **Kab. Bangli** yang ditulis literal di controller; bukan data Sumenep.
- Pengguna & peran: **tidak ada di menu** — URL langsung `/sdi/document`. `authenticate('member')` di konstruktor (semua cmd perlu login). Tidak ada aksi tulis.
- Tabel: tidak ada yang dibaca/ditulis. Model memetakan `$this->tbl->table` ke `chatgpt` (sisa salin-tempel, tidak dipakai).
- Relasi: `id` baris = file id Google Drive (bukan id basis data); tidak ada `detail/{id}`. Tidak dirujuk MVC lain.
- Aturan bisnis: tidak ada. Cacat yang diketahui: tidak ada cmd `count` sehingga komponen tabel memicu `MethodNotExist: count()` setiap memuat; `index()` tidak memanggil `loadTable()` sehingga pilihan jumlah baris memakai bawaan komponen (1/2/5/10); item *Upsert* tidak melakukan apa pun (method komponen kosong). Perlakukan sebagai purwarupa — jangan dijadikan acuan.

Kontrak API: `/sdi/document/artefak/manifes` · riwayat versi: `/sdi/document/artefak/rilis` · prompt spesifikasi: `/sdi/document/artefak/spek`.
