# Riwayat rilis — sdi/wilayahmember

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/wilayahmember/artefak/manifes` · konteks: `/sdi/wilayahmember/artefak`.

## v1.1.0 — 2026-11-21
- Implementasi baru (port aisakip wilayahmember, Lebah #11238): halaman satu pohon + panel akun seret-lepas, kontrak JSON baru (table/getTags/pengguna/setTag/unSetTag), tulis hanya webmaster + CSRF, tercatat di tagging_log.
- Tabel `tagging_wilayahmember` ditambah kolom `wilayah_slug`, `member_email`, `dibuat_oleh` + backfill (sql/penugasan.sql).
- Kontrak lama (postTagging source_id/target_id) dihentikan — konsumen wajib pindah ke kontrak baru.

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging + kurasi gov3sdi (#11000)
