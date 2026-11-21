# Riwayat rilis — sdi/datamember

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/datamember/artefak/manifes` · konteks: `/sdi/datamember/artefak`.

## v1.1.0 — 2026-11-21
- Implementasi baru (port aisakip penugasan, Lebah #11238): halaman daftar + panel akun seret-lepas, kontrak JSON baru (table/getTags/pengguna/setTag/unSetTag), tulis hanya webmaster + CSRF, tercatat di tagging_log.
- Tabel `tagging_datamember` ditambah kolom `data_slug`, `member_email`, `dibuat_oleh` + backfill (sql/penugasan.sql).
- Kontrak lama (postTagging source_id/target_id) dihentikan — konsumen wajib pindah ke kontrak baru.

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging + kurasi gov3sdi (#11000)
