/* Kunci Google Maps SDI. Berkas ASLI (js/sdi-kunci.js) di-gitignore — repo ini publik (syarat HKI),
   jadi kunci tidak boleh ikut ke commit. Cara pakai di server:
     cp js/_sdi-kunci.dev.js js/sdi-kunci.js   lalu isi kuncinya (chmod 644, cukup terbaca web server).
   Tanpa js/sdi-kunci.js, halaman peta gagal: loader vue tidak mendapat apiKey. */
window.SDI_PETA_KUNCI = '';
window.SDI_PETA_KUNCI_POPUP = '';
