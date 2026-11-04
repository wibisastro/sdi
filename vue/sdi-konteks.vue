<template>
<nav class="sdi-konteks sdi-crumbs mb-3" aria-label="Wilayah konteks" v-if="loaded">
    <i class="bi bi-geo-alt-fill sdi-crumbs-icon" title="Wilayah konteks — ubah lewat Wilayah di topbar"></i>

    <template v-for="(w, i) in path" :key="w.id">
        <i v-if="i > 0" class="bi bi-chevron-right sdi-crumbs-sep"></i>
        <a v-if="i < path.length - 1 && i >= kunciIdx" href="#" class="sdi-crumbs-item"
           :title="'Kembali ke ' + levelName(w)" @click.prevent="goTo(w)">
            <span class="sdi-crumbs-lvl">{{ levelPrefix(w) }}</span>{{ w.nama }}
        </a>
        <span v-else-if="i < path.length - 1" class="sdi-crumbs-item" :title="levelName(w) + ' — di luar kecamatan penugasan'">
            <span class="sdi-crumbs-lvl">{{ levelPrefix(w) }}</span>{{ w.nama }}
        </span>
        <span v-else class="sdi-crumbs-item active" :title="levelName(w)">
            <span class="sdi-crumbs-lvl">{{ levelPrefix(w) }}</span>{{ w.nama }}
        </span>
    </template>
    <span v-if="!path.length" class="text-danger small">Wilayah portal tidak ditemukan</span>

    <!-- Pemilih turun level untuk role terkunci: panel Wilayah framework mengunci role member, padahal
         operator OPD (member) tetap harus memilih kecamatan/desa untuk input data. Role lain memakai
         panel Wilayah di topbar (tidak digandakan di sini). -->
    <template v-if="canDrill">
        <i class="bi bi-chevron-right sdi-crumbs-sep"></i>
        <div class="dropdown">
            <a href="#" class="sdi-crumbs-item pick dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"
               :title="'Pilih ' + nextLevelName" @click="loadChildren">pilih {{ nextLevelName }}</a>
            <div class="dropdown-menu shadow-sm">
                <div class="px-2 pb-1" v-if="children.length > 8">
                    <input type="search" class="form-control form-control-sm" v-model="filter" placeholder="Ketik untuk mencari…">
                </div>
                <div class="sdi-crumbs-list">
                    <div v-if="childLoading" class="dropdown-item-text text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Memuat…</div>
                    <div v-else-if="!filteredChildren.length" class="dropdown-item-text text-muted small">Tidak ada</div>
                    <a v-for="c in filteredChildren" :key="c.id" href="#" class="dropdown-item small" @click.prevent="pick(c)">{{ c.nama }}</a>
                </div>
            </div>
        </div>
    </template>

    <span v-if="busy" class="spinner-border spinner-border-sm text-muted ms-2"></span>
    <a v-if="agenDiagnosa && agenTersedia" href="#" class="btn btn-sm btn-outline-warning ms-2"
       v-bind="agenAtribut" title="Diagnosa halaman Produsen Data dengan Kakatua"
       aria-label="Diagnosa halaman Produsen Data dengan Kakatua">
        <i class="bi bi-robot" aria-hidden="true"></i>
    </a>
</nav>
</template>

<script>
/*
 * sdi-konteks — breadcrumb wilayah konteks halaman (pengganti widget.vue "Pilih wilayah" legacy dan
 * kartu Wilayah/Instansi ber-tombol Ubah/Pilih yang mubazir dengan filter di topbar).
 * Sumber konteks = sesi framework yang di-set topbar Cube:
 *   - panel Wilayah  (apps/gov2wilayah/vue/wilayah.vue)     → _SESSION wilayah_id/wilayah_nama
 *   - panel Instansi (apps/gov2option/vue/cube-instansi.vue) → _SESSION opd_id/unit_nama (+ cookie Gov2Session → $this->dsn_id model)
 * Dibaca lewat GET /sdi/index/konteks (wilayah_path = kab → kec → desa), lalu dipancarkan ulang sebagai
 * event `lastLevel` legacy supaya switchTable (loadTable model: produsendata/terbuka/tertutup/...) dan
 * sdi-formfield tetap jalan tanpa perubahan. Instansi sengaja tidak ditampilkan (cukup di topbar), tetapi
 * perubahannya tetap dideteksi supaya tabel dimuat ulang.
 * Klik crumb leluhur = naik level (endpoint changeWilayah panel framework, tidak memeriksa lock).
 * Perubahan konteks dideteksi dari DOM topbar (panel menulis ulang #topbarWilayah / #topbarUnitKerja)
 * + penutupan offcanvas + event `gov2ctx` (mode supervisor).
 */
module.exports = {
    name: 'sdi-konteks',
    props: {
        // pancarkan lastLevel saat dimuat (perilaku widget.vue lama)
        autoEmit: { type: Boolean, default: true },
        konteksUrl: { type: String, default: '/sdi/index/konteks' },
        agenDiagnosa: { type: Boolean, default: false },
        agenTahun: { type: [String, Number], default: '' }
    },
    data() {
        return {
            ctx: { wilayah: null, wilayah_parent: null, wilayah_path: [], wilayah_kab: null, wilayah_kunci: null, instansi: null, locked: true, role: '' },
            loaded: false,
            busy: false,
            // pemilih turun level (role terkunci)
            children: [], childParent: 0, childLoading: false, filter: '',
            sidepanelUrl: '/gov2wilayah/sidepanel',
            lastKey: null,
            observer: null,
            timer: null,
            offcanvasHandler: null,
            ctxHandler: null
        }
    },
    computed: {
        path() {
            var p = Array.isArray(this.ctx.wilayah_path) ? this.ctx.wilayah_path : [];
            if (!p.length && this.ctx.wilayah) { p = [this.ctx.wilayah]; }
            return p;
        },
        last() {
            return this.path.length ? this.path[this.path.length - 1] : null;
        },
        // operator kecamatan (#11183): crumb di atas kecamatan penugasan tidak bisa diklik
        kunciIdx() {
            var k = this.ctx.wilayah_kunci;
            if (!k) { return 0; }
            for (var i = 0; i < this.path.length; i++) {
                if (String(this.path[i].id) === String(k.id)) { return i; }
            }
            return 0;
        },
        canDrill() {
            var l = this.last;
            // operator kecamatan bekerja di level kecamatan (data tingkat kecamatan diisi langsung, bukan per desa)
            if (this.ctx.wilayah_kunci) { return false; }
            return !!(this.ctx.locked && l && (l.level_label === 'kabupaten' || l.level_label === 'kecamatan'));
        },
        nextLevelName() {
            return (this.last && this.last.level_label === 'kecamatan') ? 'desa/kelurahan' : 'kecamatan';
        },
        filteredChildren() {
            var q = String(this.filter || '').trim().toLowerCase();
            if (!q) { return this.children; }
            return this.children.filter(function (c) { return String(c.nama || '').toLowerCase().indexOf(q) !== -1; });
        },
        agenTersedia() {
            return !!(window.SDIAgen && window.SDIAgen.tersedia());
        },
        agenAtribut() {
            return window.SDIAgen ? window.SDIAgen.atribut(window.SDIAgen.diagnosa({ wilayah: this.last, tahun: this.agenTahun }), false) : {};
        }
    },
    methods: {
        levelPrefix(w) {
            var map = { provinsi: 'Prov.', kabupaten: 'Kab.', kecamatan: 'Kec.', kelurahan: 'Desa/Kel.' };
            var l = String((w && w.level_label) || '').toLowerCase();
            return map[l] || (l ? l.charAt(0).toUpperCase() + l.slice(1) : '');
        },
        levelName(w) {
            var map = { provinsi: 'Provinsi', kabupaten: 'Kabupaten', kecamatan: 'Kecamatan', kelurahan: 'Desa/Kelurahan' };
            var l = String((w && w.level_label) || '').toLowerCase();
            return map[l] || l;
        },
        ctxKey(c) {
            return (c.wilayah ? c.wilayah.id : 0) + '|' + (c.instansi ? c.instansi.id : 0);
        },
        load() {
            axios.get(this.konteksUrl)
                .then(resp => {
                    var d = resp.data || {};
                    if (!d || typeof d !== 'object' || d.class) { return; }
                    this.ctx = d;
                    this.loaded = true;
                    var key = this.ctxKey(d);
                    var changed = (this.lastKey !== null && key !== this.lastKey);
                    if (this.lastKey === null || changed) {
                        this.lastKey = key;
                        if (this.autoEmit || changed) { this.emitLevel(); }
                    }
                })
                .catch(err => {
                    this.loaded = true;
                    if (err.response && sdiErr(err)) { eventBus.$emit('openNotif', sdiErr(err)); }
                });
        },
        // Payload kompatibel dua konsumen legacy sekaligus:
        //  - switchTable: memeriksa data.data / data.parent (bentuk widget di level terakhir)
        //  - sdi-formfield.setlastLevel: membaca data.level_label langsung
        emitLevel() {
            if (!this.ctx.wilayah) { return; }
            var row = Object.assign({}, this.ctx.wilayah);
            var payload = Object.assign({}, row, { data: row, parent: this.ctx.wilayah_parent || undefined });
            eventBus.$emit('lastLevel', payload);
            eventBus.$emit('sdiKonteks', this.ctx);
        },
        // ---- navigasi ----
        goTo(w) {
            if (!w || (this.last && String(w.id) === String(this.last.id))) { return; }
            this.changeWilayah(w);
        },
        loadChildren() {
            var l = this.last;
            if (!l) { return; }
            this.filter = '';
            if (String(this.childParent) === String(l.id) && this.children.length) { return; }
            var self = this;
            this.childLoading = true;
            this.children = [];
            axios.get(this.sidepanelUrl + '/listWilayah/1/' + l.id)
                .then(function (resp) {
                    self.children = Array.isArray(resp.data) ? resp.data : [];
                    self.childParent = l.id;
                    self.childLoading = false;
                })
                .catch(function (e) {
                    self.childLoading = false;
                    if (e.response && sdiErr(e)) { eventBus.$emit('openNotif', sdiErr(e)); }
                });
        },
        pick(row) {
            if (row) { this.changeWilayah(row); }
        },
        changeWilayah(row) {
            var self = this;
            var url = this.sidepanelUrl + '/changeWilayah/' + row.id
                + '?nama=' + encodeURIComponent(row.nama)
                + '&level=' + encodeURIComponent(row.level_label || '')
                + '&parent_id=' + (row.parent_id || 0);
            this.busy = true;
            axios.get(url)
                .then(function () {
                    self.busy = false;
                    // menulis topbar memicu MutationObserver → scheduleReload (debounce), jadi cukup satu muat ulang
                    self.setTopbarWilayah(row.nama);
                    self.scheduleReload();
                })
                .catch(function (e) {
                    self.busy = false;
                    if (e.response && sdiErr(e)) { eventBus.$emit('openNotif', sdiErr(e)); }
                });
        },
        // cermin updateTopbar() di apps/gov2wilayah/vue/wilayah.vue (panel sendiri sinkron saat dibuka)
        setTopbarWilayah(nama) {
            var el = document.getElementById('topbarWilayah');
            if (!el) { return; }
            el.innerHTML = nama
                ? '<i class="bi bi-geo-alt-fill" style="font-size:1rem;color:#5b4fb9"></i><span class="text-truncate d-none d-lg-inline ms-1 text-dark" style="max-width:140px;font-size:0.8rem">' + this.escapeHtml(nama) + '</span>'
                : '<i class="bi bi-geo-alt" style="font-size:1rem"></i><span class="d-none d-lg-inline ms-1 text-muted" style="font-size:0.8rem">Wilayah</span>';
        },
        escapeHtml(str) {
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(String(str)));
            return div.innerHTML;
        },
        scheduleReload() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.load(), 250);
        }
    },
    created() {
        this.load();
    },
    mounted() {
        var self = this;
        // Panel Wilayah/Instansi menulis ulang innerHTML indikator topbar setelah changeWilayah/changePortal/reset.
        if (typeof MutationObserver !== 'undefined') {
            this.observer = new MutationObserver(function () { self.scheduleReload(); });
            ['topbarWilayah', 'topbarUnitKerja', 'topbarWilayahMenu'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el) { self.observer.observe(el, { childList: true, subtree: true, characterData: true }); }
            });
        }
        var oc = document.getElementById('sidePanelOffcanvas');
        if (oc) {
            this.offcanvasHandler = function () { self.scheduleReload(); };
            oc.addEventListener('hidden.bs.offcanvas', this.offcanvasHandler);
        }
        this.ctxHandler = function () { self.scheduleReload(); };
        window.addEventListener('gov2ctx', this.ctxHandler);
    },
    beforeUnmount() {
        if (this.observer) { this.observer.disconnect(); }
        var oc = document.getElementById('sidePanelOffcanvas');
        if (oc && this.offcanvasHandler) { oc.removeEventListener('hidden.bs.offcanvas', this.offcanvasHandler); }
        if (this.ctxHandler) { window.removeEventListener('gov2ctx', this.ctxHandler); }
        clearTimeout(this.timer);
    }
}
</script>

<style>
/* gaya bersama .sdi-crumbs ada di css/sdi.css (dipakai juga ren-breadcrumb.vue) */
.sdi-konteks .dropdown-toggle::after { font-size: 0.8em; vertical-align: 0.1em; }
</style>
