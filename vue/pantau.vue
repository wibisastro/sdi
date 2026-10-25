<template>
    <div class="sdi-pantau">
        <!-- KEPALA: tab grup + konteks + kesegaran -->
        <div class="sp-kepala">
            <nav class="sp-tab" aria-label="Dashboard grup menu">
                <a v-for="g in grupList" :key="g.slug" :href="getUrl + '/index/' + g.slug + kueri" class="sp-tab-item" :class="{ 'sp-aktif': g.slug === grup }" :aria-current="g.slug === grup ? 'page' : null">
                    <i :class="g.ikon" aria-hidden="true"></i><span>{{ pendek(g.judul) }}</span>
                </a>
            </nav>
            <div class="sp-kendali">
                <div class="sp-konteks" aria-label="Filter dari topbar">
                    <button type="button" class="sp-chip" :class="{ 'sp-chip-aktif': kt.opd }" :disabled="kt.opd_terkunci" @click="bukaPanel('instansi')"
                            :title="kt.opd_terkunci ? 'Akun Anda ditugaskan ke instansi ini' : 'Ubah lewat Instansi di topbar'">
                        <i :class="kt.opd_terkunci ? 'fa fa-lock' : 'fa fa-building-o'" aria-hidden="true"></i>
                        <span class="sp-chip-lbl">Instansi</span>
                        <span class="sp-chip-isi">{{ kt.opd ? (kt.opd_nama || ('OPD ' + kt.opd)) : 'Semua instansi' }}</span>
                    </button>
                    <span class="sp-dan" aria-hidden="true">dan</span>
                    <button type="button" class="sp-chip" :class="{ 'sp-chip-aktif': kt.wilayah_level && kt.wilayah_level !== 'kabupaten' }" @click="bukaPanel('wilayah')"
                            title="Ubah lewat Wilayah di topbar (atau breadcrumb wilayah di atas)">
                        <i class="fa fa-map-marker" aria-hidden="true"></i>
                        <span class="sp-chip-lbl">Wilayah</span>
                        <span class="sp-chip-isi">{{ jalurWilayah }}</span>
                    </button>
                </div>
                <label class="sp-pilih">
                    <span>Tahun</span>
                    <select v-model.number="tahun" class="form-select form-select-sm" @change="gantiKonteks">
                        <option v-for="t in tahunList" :key="t" :value="t">{{ t }}{{ t === konteks.tahun_aktif ? ' (aktif)' : '' }}</option>
                    </select>
                </label>
                <div class="sp-segar">
                    <span class="sp-cap" :class="{ 'sp-basi': basi }" aria-live="polite">
                        <i class="fa fa-circle" :class="auto && !basi ? 'sp-hidup' : 'sp-mati'" aria-hidden="true"></i>
                        <template v-if="data">Diperbarui {{ jamWib(data.meta.dibuat_pada) }} WIB</template>
                        <template v-else>Memuat…</template>
                    </span>
                    <div class="form-check form-switch m-0">
                        <input :id="'sp-auto-' + grup" v-model="auto" class="form-check-input" type="checkbox" role="switch" @change="simpanAuto">
                        <label class="form-check-label small" :for="'sp-auto-' + grup">Otomatis 60 dtk</label>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="memuat" @click="muat(false)">
                        <i class="fa fa-refresh" :class="{ 'fa-spin': memuat }" aria-hidden="true"></i> Segarkan
                    </button>
                </div>
            </div>
        </div>

        <div v-if="pesanAwal" class="alert alert-info small">{{ pesanAwal }}</div>
        <div v-if="kt.wilayah_diabaikan" class="alert alert-warning small"><i class="fa fa-info-circle me-1" aria-hidden="true"></i>Wilayah di topbar berada di luar kabupaten portal, jadi dashboard memakai seluruh kabupaten.</div>
        <div v-if="data && catatanFilter" class="sp-catatan-filter"><i class="fa fa-filter me-1" aria-hidden="true"></i>{{ catatanFilter }}</div>
        <div v-if="galat" class="alert alert-danger"><i class="fa fa-times-circle me-1" aria-hidden="true"></i>{{ galat }}</div>
        <div v-if="!data && memuat" class="text-muted py-5 text-center"><span class="spinner-border spinner-border-sm me-2" role="status"></span>Menghitung dashboard…</div>

        <template v-if="data">
            <div class="sp-ringkas">
                <span><b>{{ data.grup.judul }}</b> · {{ kt.opd ? (kt.opd_nama || ('OPD ' + kt.opd)) : 'semua instansi' }} · {{ jalurWilayah }} · tahun {{ kt.tahun }}</span>
                <span v-if="data.meta.widget_galat" class="sp-galat-kecil"><i class="fa fa-exclamation-triangle me-1" aria-hidden="true"></i>{{ data.meta.widget_galat }} kartu gagal dihitung</span>
            </div>
            <section v-for="(b, bi) in data.bagian" :key="bi" class="sp-bagian">
                <div class="sp-bagian-kepala">
                    <h2 class="sp-h2">{{ b.judul }}</h2>
                    <div v-if="b.ket" class="sp-ket">{{ b.ket }}</div>
                </div>
                <div class="sp-baris">
                    <div v-for="w in b.widget" :key="w.slug" :class="'sp-sel sp-l' + (w.lebar || 12)">
                        <pantau-wilayah v-if="w.chart === 'wilayah'" :w="w" :konteks="data.konteks" :get-url="getUrl"></pantau-wilayah>
                        <sdi-widget v-else :w="w" :konteks="kt" :sedang="!!segarSlug[w.slug]" @rinci="bukaRinci" @segar="segarSatu"></sdi-widget>
                    </div>
                </div>
            </section>
            <footer class="sp-kaki">
                Dibaca langsung dari basis data: kartu bertanda <i class="fa fa-circle sp-hidup" aria-hidden="true"></i> live dihitung setiap muat; kartu lain disimpan sementara 60 detik.
                Filter Instansi dan Wilayah diambil dari topbar dan digabung (keduanya berlaku sekaligus); kartu yang tidak terpengaruh diberi tanda.
                Dashboard menghitung jumlah dan status untuk semua sifat data, tanpa menampilkan isi nilai. Waktu dalam WIB.
            </footer>
        </template>

        <!-- MODAL RINCIAN -->
        <div v-if="rinci.buka" class="sp-modal-latar" @click.self="tutupRinci">
            <div class="sp-modal" role="dialog" aria-modal="true" :aria-label="rinci.judul" tabindex="-1" ref="modal">
                <div class="sp-modal-kepala">
                    <div>
                        <div class="sp-modal-judul">{{ rinci.label }}</div>
                        <div class="sp-ket">{{ rinci.judul }}<template v-if="!rinci.memuat && !rinci.galat"> · {{ rinci.jumlah }}{{ rinci.terpotong ? '+' : '' }} baris</template></div>
                    </div>
                    <button type="button" class="btn-close" aria-label="Tutup" @click="tutupRinci"></button>
                </div>
                <div class="sp-modal-isi">
                    <div v-if="rinci.memuat" class="text-muted py-4 text-center"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</div>
                    <div v-else-if="rinci.galat" class="alert alert-warning mb-0">{{ rinci.galat }}</div>
                    <div v-else-if="!rinci.baris.length" class="text-muted">Tidak ada baris.</div>
                    <table v-else class="table table-sm table-hover mb-0 sp-tabel">
                        <thead><tr><th>#</th><th v-for="k in rinciKolom" :key="k">{{ rinci.label_kolom[k] || labelBawaan(k) }}</th></tr></thead>
                        <tbody>
                            <tr v-for="(r, i) in rinci.baris" :key="i">
                                <td class="text-muted">{{ i + 1 }}</td>
                                <td v-for="k in rinciKolom" :key="k">
                                    <a v-if="k === 'nama' && rinci.tautan && r.id" :href="rinci.tautan.replace('{id}', r.id)">{{ r[k] }}</a>
                                    <template v-else>{{ selRinci(k, r[k]) }}</template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div v-if="rinci.terpotong" class="small text-muted mt-2">Hanya {{ rinci.jumlah }} baris pertama yang ditampilkan.</div>
                    <div v-if="rinci.catatan && !rinci.memuat" class="small text-muted mt-2">{{ rinci.catatan }}</div>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
/**
 * pantau — dashboard per grup menu, dibaca LIVE untuk pemantauan proses (#11162; rencana/sdi-dashboard-grup-menu.md).
 * Satu permintaan GET {getUrl}/data/{grup}?opd&tahun (server: tier A live, B cache 60 dtk, C lazy → GET widget/{grup}/{slug}).
 * Pembaruan otomatis tiap 60 detik hanya saat tab terlihat; server mengirim ETag sehingga balasan tak berubah = 304.
 * Rincian angka: GET {getUrl}/rinci/{grup}/{slug}?kunci → modal. Instansi & Wilayah = konteks topbar (sesi), digabung AND;
 * berubah → sdi-konteks memancarkan sdiKonteks → muat ulang. Tahun disimpan di URL (?tahun=).
 */
module.exports = {
    name: 'pantau',
    components: {
        'sdi-widget': httpVueLoader('/sdi/vue/sdi-widget.vue'),
        'pantau-wilayah': httpVueLoader('/sdi/vue/pantau-wilayah.vue'),
    },
    props: {
        grup: { type: String, default: '' },
        grupList: { type: Array, default: function () { return []; } },
        konteks: { type: Object, default: function () { return {}; } },
        tahunList: { type: Array, default: function () { return []; } },
        pesanAwal: { type: String, default: '' },
        getUrl: { type: String, default: '/sdi/pantau' },
    },
    data() {
        var auto = true;
        try { auto = window.localStorage.getItem('sdi_pantau_auto') !== '0'; } catch (e) { auto = true; }
        return {
            data: null, memuat: false, galat: '', auto: auto, timer: null, terakhirMuat: 0, kini: Date.now(),
            tahun: Number(this.konteks.tahun || 0),
            segarSlug: {},
            rinci: { buka: false, judul: '', label: '', memuat: false, galat: '', kolom: [], baris: [], jumlah: 0, terpotong: false, label_kolom: {}, tautan: '', catatan: '' },
        };
    },
    computed: {
        kueri() {
            // Instansi & Wilayah hidup di sesi (topbar); antar-tab cukup membawa tahun
            return this.tahun ? '?tahun=' + this.tahun : '';
        },
        // konteks terbaru: dari balasan data bila ada, selain itu dari vueData halaman
        kt() { return (this.data && this.data.konteks) || this.konteks || {}; },
        jalurWilayah() {
            var j = this.kt.wilayah_jalur || [];
            if (!j.length) return this.kt.wilayah_nama || 'kabupaten';
            var awalan = ['Kab. ', 'Kec. ', 'Desa/Kel. '];
            return j.map(function (n, i) { return (awalan[i] || '') + n; }).join(' › ');
        },
        catatanFilter() {
            var semua = [];
            (this.data.bagian || []).forEach(function (b) { semua = semua.concat(b.widget || []); });
            var wil = this.kt.wilayah_level && this.kt.wilayah_level !== 'kabupaten';
            var bagian = [];
            if (this.kt.opd && !semua.some(function (w) { return w.saring_opd; })) bagian.push('Instansi');
            if (wil && !semua.some(function (w) { return w.saring_wilayah; })) bagian.push('Wilayah');
            return bagian.length ? 'Dashboard ini tidak bergantung pada filter ' + bagian.join(' dan ') + ' di topbar; angkanya untuk seluruh portal.' : '';
        },
        basi() { return this.data && (this.kini - this.terakhirMuat) > 150000; },
        rinciKolom() { return (this.rinci.kolom || []).filter(function (k) { return k !== 'id'; }); },
    },
    mounted() {
        var vm = this;
        if (vm.grup) vm.muat(false);
        vm.timer = setInterval(function () {
            vm.kini = Date.now();
            if (vm.auto && !document.hidden && !vm.memuat && vm.data && (Date.now() - vm.terakhirMuat) >= 60000) vm.muat(true);
        }, 5000);
        vm._lihat = function () { if (!document.hidden && vm.auto && vm.data && (Date.now() - vm.terakhirMuat) >= 60000) vm.muat(true); };
        document.addEventListener('visibilitychange', vm._lihat);
        vm._esc = function (e) { if (e.key === 'Escape' && vm.rinci.buka) vm.tutupRinci(); };
        document.addEventListener('keydown', vm._esc);
        // sdi-konteks (breadcrumb wilayah di halaman ini) memancarkan sdiKonteks saat Instansi/Wilayah topbar berubah
        vm._konteks = function () { vm.muat(false); };
        if (window.eventBus && typeof window.eventBus.$on === 'function') window.eventBus.$on('sdiKonteks', vm._konteks);
    },
    beforeUnmount() {
        clearInterval(this.timer);
        document.removeEventListener('visibilitychange', this._lihat);
        document.removeEventListener('keydown', this._esc);
        if (window.eventBus && typeof window.eventBus.$off === 'function') window.eventBus.$off('sdiKonteks', this._konteks);
    },
    methods: {
        pesan(e, bawaan) {
            var r = e && e.response && e.response.data ? e.response.data : null;
            return (r && (r.notification || r.sebab)) || (e && e.message) || bawaan;
        },
        params() { return { tahun: this.tahun }; },
        bukaPanel(jenis) {
            if (jenis === 'instansi' && this.kt.opd_terkunci) return;
            if (typeof window.openSidePanel === 'function') window.openSidePanel(jenis);
        },
        muat(diam) {
            var vm = this;
            if (!vm.grup) return;
            vm.memuat = true;
            if (!diam) vm.galat = '';
            axios.get(vm.getUrl + '/data/' + encodeURIComponent(vm.grup), { params: vm.params(), headers: { Accept: 'application/json' } })
                .then(function (res) {
                    var d = res.data || {};
                    if (!d.ok) { vm.galat = d.notification || d.sebab || 'Dashboard tidak tersedia.'; return; }
                    vm.data = d;
                    vm.galat = '';
                    vm.terakhirMuat = Date.now();
                    vm.kini = vm.terakhirMuat;
                    vm.muatLazy();
                })
                .catch(function (e) { vm.galat = vm.pesan(e, 'Gagal mengambil data dashboard.'); })
                .finally(function () { vm.memuat = false; });
        },
        ganti(slug, w) {
            (this.data.bagian || []).forEach(function (b) {
                b.widget = b.widget.map(function (x) { return x.slug === slug ? w : x; });
            });
        },
        ambilWidget(slug, segar) {
            var vm = this;
            vm.segarSlug = Object.assign({}, vm.segarSlug, { [slug]: true });
            var p = vm.params();
            if (segar) p.segar = 1;
            return axios.get(vm.getUrl + '/widget/' + encodeURIComponent(vm.grup) + '/' + encodeURIComponent(slug), { params: p, headers: { Accept: 'application/json' } })
                .then(function (res) { if (res.data && res.data.widget) vm.ganti(slug, res.data.widget); })
                .catch(function (e) {
                    var lama = null;
                    (vm.data.bagian || []).forEach(function (b) { b.widget.forEach(function (x) { if (x.slug === slug) lama = x; }); });
                    if (lama) vm.ganti(slug, Object.assign({}, lama, { lazy: false, galat: vm.pesan(e, 'gagal menghitung') }));
                })
                .finally(function () { var s = Object.assign({}, vm.segarSlug); delete s[slug]; vm.segarSlug = s; });
        },
        muatLazy() {
            var vm = this;
            (vm.data.bagian || []).forEach(function (b) { b.widget.forEach(function (w) { if (w.lazy) vm.ambilWidget(w.slug, false); }); });
        },
        segarSatu(slug) { this.ambilWidget(slug, true); },
        gantiKonteks() {
            try {
                var u = new URL(window.location.href);
                u.searchParams.delete('opd');
                u.searchParams.set('tahun', String(this.tahun));
                window.history.replaceState(null, '', u.toString());
            } catch (e) { /* URL API tidak tersedia: abaikan */ }
            this.muat(false);
        },
        simpanAuto() {
            try { window.localStorage.setItem('sdi_pantau_auto', this.auto ? '1' : '0'); } catch (e) { /* penyimpanan diblokir */ }
            if (this.auto && this.data && (Date.now() - this.terakhirMuat) >= 60000) this.muat(true);
        },
        bukaRinci(ev) {
            var vm = this;
            vm.rinci = { buka: true, judul: ev.judul, label: ev.label, memuat: true, galat: '', kolom: [], baris: [], jumlah: 0, terpotong: false, label_kolom: {}, tautan: '', catatan: '' };
            vm.$nextTick(function () { if (vm.$refs.modal) vm.$refs.modal.focus(); });
            var p = vm.params();
            p.kunci = ev.kunci;
            axios.get(vm.getUrl + '/rinci/' + encodeURIComponent(vm.grup) + '/' + encodeURIComponent(ev.slug), { params: p, headers: { Accept: 'application/json' } })
                .then(function (res) {
                    var d = res.data || {};
                    var kolom = d.kolom || [];
                    vm.rinci.kolom = kolom;
                    vm.rinci.baris = (d.baris || []).map(function (r) { var o = {}; kolom.forEach(function (k, i) { o[k] = r[i]; }); return o; });
                    vm.rinci.jumlah = d.jumlah || 0;
                    vm.rinci.terpotong = !!d.terpotong;
                    vm.rinci.label_kolom = (d.opsi && d.opsi.label) || {};
                    vm.rinci.tautan = (d.opsi && d.opsi.tautan) || '';
                    vm.rinci.catatan = d.catatan || '';
                })
                .catch(function (e) { vm.rinci.galat = vm.pesan(e, 'Gagal memuat rincian.'); })
                .finally(function () { vm.rinci.memuat = false; });
        },
        tutupRinci() { this.rinci.buka = false; },
        labelBawaan(k) {
            return ({ nama: 'Daftar data', opd: 'OPD', satuan: 'Satuan', keadaan: 'Keadaan', status: 'Status', sejak: 'Sejak', hari: 'Hari',
                      jenis: 'Jenis', type: 'Tipe', kodeindikator: 'Kode indikator', kurang: 'Yang kurang', standar: 'Jumlah standar',
                      peran: 'Peran', login_terakhir: 'Login terakhir', jumlah_login: 'Jumlah login' })[k] || k;
        },
        selRinci(k, v) {
            if (v === null || v === undefined || v === '') return '—';
            if (/(sejak|login_terakhir|tanggal|waktu)$/.test(k)) {
                var d = new Date(String(v).replace(' ', 'T'));
                if (!isNaN(d.getTime())) return d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' });
            }
            return typeof v === 'number' ? v.toLocaleString('id-ID') : String(v);
        },
        jamWib(iso) {
            if (!iso) return '—';
            var d = new Date(iso);
            return isNaN(d.getTime()) ? '—' : d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta' });
        },
        pendek(j) { return String(j || '').replace(/^Dashboard\s+/i, ''); },
    },
};
</script>
<style>
.sdi-pantau { display: flex; flex-direction: column; gap: 22px; padding-bottom: 24px; }
.sdi-pantau .sp-kepala { display: flex; flex-direction: column; gap: 12px; position: sticky; top: 0; z-index: 5; background: var(--bs-body-bg, #fff); padding: 10px 0; border-bottom: 1px solid var(--bs-border-color, #e3e5ee); }
.sdi-pantau .sp-tab { display: flex; flex-wrap: wrap; gap: 6px; }
.sdi-pantau .sp-tab-item { display: inline-flex; align-items: center; gap: 8px; min-height: 40px; padding: 0 14px; border-radius: 10px; border: 1px solid var(--bs-border-color, #e3e5ee); text-decoration: none; color: inherit; font-size: 13.5px; font-weight: 600; }
.sdi-pantau .sp-tab-item:hover { background: var(--bs-tertiary-bg, #f2f3f8); color: inherit; }
.sdi-pantau .sp-tab-item.sp-aktif { background: #352c78; border-color: #352c78; color: #fff; }
.sdi-pantau .sp-kendali { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
.sdi-pantau .sp-pilih { display: flex; flex-direction: column; gap: 2px; font-size: 12px; font-weight: 600; color: var(--bs-secondary-color, #5b6070); margin: 0; min-width: 0; }
.sdi-pantau .sp-pilih select { min-width: 140px; max-width: 360px; }
.sdi-pantau .sp-konteks { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-width: 0; }
.sdi-pantau .sp-chip { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; max-width: 420px; padding: 0 12px; border-radius: 999px; border: 1px dashed var(--bs-border-color, #c9cde0); background: transparent; color: inherit; font-size: 12.5px; }
.sdi-pantau .sp-chip:hover:not(:disabled) { background: var(--bs-tertiary-bg, #f2f3f8); }
.sdi-pantau .sp-chip:disabled { cursor: default; opacity: 1; }
.sdi-pantau .sp-chip-aktif { border-style: solid; border-color: #5b4fb9; background: #efedf9; color: #352c78; }
.sdi-pantau .sp-chip-lbl { font-weight: 700; color: var(--bs-secondary-color, #5b6070); }
.sdi-pantau .sp-chip-aktif .sp-chip-lbl { color: #5b4fb9; }
.sdi-pantau .sp-chip-isi { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; font-weight: 600; }
.sdi-pantau .sp-dan { font-size: 11.5px; color: var(--bs-secondary-color, #5b6070); }
.sdi-pantau .sp-catatan-filter { font-size: 12.5px; color: var(--bs-secondary-color, #5b6070); background: var(--bs-tertiary-bg, #f6f7fb); border-radius: 8px; padding: 8px 12px; }
.sdi-pantau .sp-terkunci { font-size: 13px; color: inherit; font-weight: 600; min-height: 31px; display: inline-flex; align-items: center; }
.sdi-pantau .sp-segar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-left: auto; }
.sdi-pantau .sp-cap { font-size: 12.5px; color: var(--bs-secondary-color, #5b6070); }
.sdi-pantau .sp-cap.sp-basi { color: #8a4b12; }
.sdi-pantau .sp-hidup { color: #2e8b57; font-size: 8px; vertical-align: middle; }
.sdi-pantau .sp-mati { color: #9aa0ad; font-size: 8px; vertical-align: middle; }
.sdi-pantau .sp-ringkas { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; font-size: 13px; color: var(--bs-secondary-color, #5b6070); }
.sdi-pantau .sp-galat-kecil { color: #8a4b12; font-weight: 600; }
.sdi-pantau .sp-bagian { display: flex; flex-direction: column; gap: 12px; }
.sdi-pantau .sp-h2 { margin: 0; font-size: 18px; font-weight: 800; }
.sdi-pantau .sp-ket { font-size: 12.5px; color: var(--bs-secondary-color, #5b6070); }
.sdi-pantau .sp-baris { display: flex; flex-wrap: wrap; gap: 12px; }
.sdi-pantau .sp-sel { min-width: 0; flex: 1 1 100%; }
.sdi-pantau .sp-l3 { flex: 1 1 240px; } .sdi-pantau .sp-l4 { flex: 1 1 300px; } .sdi-pantau .sp-l5 { flex: 1 1 340px; } .sdi-pantau .sp-l6 { flex: 1 1 400px; }
.sdi-pantau .sp-l7 { flex: 999 1 480px; } .sdi-pantau .sp-l8 { flex: 999 1 540px; }
.sdi-pantau .sp-kaki { border-top: 1px solid var(--bs-border-color, #dfe2ec); padding-top: 14px; font-size: 12px; color: var(--bs-secondary-color, #5b6070); line-height: 1.6; }
/* modal */
.sdi-pantau .sp-modal-latar { position: fixed; inset: 0; background: rgba(20, 22, 35, .45); z-index: 1060; display: flex; align-items: flex-start; justify-content: center; padding: 6vh 16px; }
.sdi-pantau .sp-modal { background: var(--bs-body-bg, #fff); color: var(--bs-body-color, #1d2130); border-radius: 14px; width: min(920px, 100%); max-height: 86vh; display: flex; flex-direction: column; box-shadow: 0 18px 50px rgba(0, 0, 0, .25); outline: none; }
.sdi-pantau .sp-modal-kepala { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 16px 18px; border-bottom: 1px solid var(--bs-border-color, #e3e5ee); }
.sdi-pantau .sp-modal-judul { font-size: 16px; font-weight: 800; }
.sdi-pantau .sp-modal-isi { padding: 12px 18px 18px; overflow: auto; }
.sdi-pantau .sp-tabel { font-size: 12.5px; }
.sdi-pantau .sp-tabel th { position: sticky; top: 0; background: var(--bs-body-bg, #fff); white-space: nowrap; }
@media (max-width: 640px) {
  .sdi-pantau .sp-segar { margin-left: 0; }
  .sdi-pantau .sp-kepala { position: static; }
}
</style>
