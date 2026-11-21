# Riwayat rilis — sdi/opdmember

Kronologis versi MVC ini, terbaru di atas. Kontrak API: `/sdi/opdmember/artefak/manifes` · konteks: `/sdi/opdmember/artefak`.

## v1.1.0 — 2026-11-21
- Implementasi baru (port aisakip instansimember, Lebah #11238): halaman satu pohon + panel akun seret-lepas, kontrak JSON baru (table/getTags/pengguna/setTag/unSetTag), tulis hanya webmaster + CSRF, tercatat di tagging_log.
- Tabel: `tagging_instansimember` (baru, ber-slug); pembaca lama tetap lewat view kompatibilitas `tagging_opdmember` (sql/penugasan.sql).
- Kontrak lama (postTagging source_id/target_id, getBrowseTags) dihentikan — konsumen (mis. gov3sdi `sdi_penugasan`) wajib pindah ke kontrak baru.

## v1.0.0 — 2026-10-15
- manifest pertama — artefak dibangkitkan dari kode sdi-staging ebbdc73 (MVC sudah ada; tanpa perubahan kode) + kurasi gov3sdi (#11000)
