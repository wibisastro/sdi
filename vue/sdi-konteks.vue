<template>
<div class="sdi-konteks card border-0 shadow-sm mb-3" v-if="loaded">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap align-items-center gap-3">

            <!-- Wilayah -->
            <div class="d-flex align-items-center flex-grow-1" style="min-width:220px">
                <i class="bi bi-geo-alt-fill text-primary me-2" style="font-size:1.1rem"></i>
                <div class="lh-sm">
                    <div class="text-muted" style="font-size:0.68rem">WILAYAH<span v-if="ctx.wilayah"> · {{ levelName(ctx.wilayah) }}</span></div>
                    <div class="small">
                        <span v-if="ctx.wilayah_parent && ctx.wilayah_parent.level > 1" class="text-muted">{{ ctx.wilayah_parent.nama }} <i class="bi bi-chevron-right" style="font-size:0.6rem"></i> </span>
                        <strong v-if="ctx.wilayah">{{ ctx.wilayah.nama }}</strong>
                        <span v-else class="text-danger">Wilayah portal tidak ditemukan</span>
                    </div>
                </div>
                <button v-if="!ctx.locked" type="button" class="btn btn-sm btn-outline-primary ms-3 py-0" @click="openPanel('wilayah')" title="Pilih wilayah dari panel Wilayah (topbar)">
                    <i class="bi bi-pencil-square"></i> Ubah
                </button>
            </div>

            <!-- Pemilih wilayah inline: panel Wilayah framework mengunci role member, padahal operator OPD
                 (member) tetap harus memilih kecamatan/desa untuk input data. Endpoint changeWilayah
                 framework tidak memeriksa lock, jadi konteks tetap disimpan ke sesi yang sama. -->
            <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1" v-if="ctx.locked && ctx.wilayah_kab" style="min-width:260px">
                <div class="input-group input-group-sm" style="max-width:260px">
                    <span class="input-group-text" style="font-size:0.7rem">KECAMATAN</span>
                    <select class="form-select form-select-sm" v-model="pickKec" @change="onPickKec" :disabled="pickLoading">
                        <option value="">— Kabupaten —</option>
                        <option v-for="k in kecList" :key="k.id" :value="k.id">{{ k.nama }}</option>
                    </select>
                </div>
                <div class="input-group input-group-sm" style="max-width:260px" v-if="pickKec">
                    <span class="input-group-text" style="font-size:0.7rem">KEL/DESA</span>
                    <select class="form-select form-select-sm" v-model="pickKel" @change="onPickKel" :disabled="pickLoading">
                        <option value="">— Semua di kecamatan —</option>
                        <option v-for="d in kelList" :key="d.id" :value="d.id">{{ d.nama }}</option>
                    </select>
                </div>
                <span v-if="pickLoading" class="spinner-border spinner-border-sm text-muted"></span>
            </div>

            <!-- Instansi -->
            <div class="d-flex align-items-center flex-grow-1" style="min-width:220px" v-if="showInstansi">
                <i class="bi me-2" :class="ctx.instansi ? 'bi-building-fill text-primary' : 'bi-building text-muted'" style="font-size:1.1rem"></i>
                <div class="lh-sm">
                    <div class="text-muted" style="font-size:0.68rem">INSTANSI / OPD<span v-if="ctx.instansi && ctx.instansi.tagging"> · tagging</span></div>
                    <div class="small">
                        <strong v-if="ctx.instansi">{{ ctx.instansi.nama }}</strong>
                        <span v-else class="text-muted">Semua OPD</span>
                    </div>
                </div>
                <button v-if="!ctx.locked" type="button" class="btn btn-sm ms-3 py-0" :class="ctx.instansi ? 'btn-outline-primary' : 'btn-primary'" @click="openPanel('instansi')" title="Pilih instansi dari panel Instansi (topbar)">
                    <i class="bi bi-pencil-square"></i> {{ ctx.instansi ? 'Ubah' : 'Pilih' }}
                </button>
            </div>

        </div>
    </div>
</div>
</template>

<script>
/*
 * sdi-konteks — pengganti widget.vue ("Pilih wilayah") + pemilih OPD legacy.
 * Sumber konteks = sesi framework yang di-set topbar Cube:
 *   - panel Wilayah  (apps/gov2wilayah/vue/wilayah.vue)     → _SESSION wilayah_id/wilayah_nama
 *   - panel Instansi (apps/gov2option/vue/cube-instansi.vue) → _SESSION opd_id/unit_nama (+ cookie Gov2Session → $this->dsn_id model)
 * Dibaca lewat GET /sdi/index/konteks, lalu dipancarkan ulang sebagai event `lastLevel` legacy
 * supaya switchTable (loadTable model: produsendata/terbuka/tertutup/...) dan sdi-formfield tetap jalan
 * tanpa perubahan. Perubahan konteks dideteksi dari DOM topbar (panel menulis ulang #topbarWilayah /
 * #topbarUnitKerja) + penutupan offcanvas + event `gov2ctx` (mode supervisor).
 */
module.exports = {
    name: 'sdi-konteks',
    props: {
        showInstansi: { type: Boolean, default: true },
        // pancarkan lastLevel saat dimuat (perilaku widget.vue lama)
        autoEmit: { type: Boolean, default: true },
        konteksUrl: { type: String, default: '/sdi/index/konteks' }
    },
    data() {
        return {
            ctx: { wilayah: null, wilayah_parent: null, wilayah_kab: null, instansi: null, locked: true, role: '' },
            loaded: false,
            // pemilih inline (role terkunci)
            kecList: [], kelList: [], pickKec: '', pickKel: '', pickLoading: false,
            sidepanelUrl: '/gov2wilayah/sidepanel',
            lastKey: null,
            observer: null,
            timer: null,
            offcanvasHandler: null,
            ctxHandler: null
        }
    },
    methods: {
        levelName(w) {
            var l = (w && w.level_label ? String(w.level_label) : '').toUpperCase();
            return l === 'KELURAHAN' ? 'KEL/DESA' : l;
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
                    this.syncPicker();
                    var key = this.ctxKey(d);
                    var changed = (this.lastKey !== null && key !== this.lastKey);
                    if (this.lastKey === null || changed) {
                        this.lastKey = key;
                        if (this.autoEmit || changed) { this.emitLevel(); }
                    }
                })
                .catch(err => {
                    this.loaded = true;
                    if (err.response && err.response.data) { eventBus.$emit('openNotif', err.response.data); }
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
        // ---- pemilih inline (role terkunci) ----
        listWilayah(parentId) {
            return axios.get(this.sidepanelUrl + '/listWilayah/1/' + parentId)
                .then(resp => Array.isArray(resp.data) ? resp.data : []);
        },
        syncPicker() {
            if (!this.ctx.locked || !this.ctx.wilayah_kab) { return; }
            var w = this.ctx.wilayah, p = this.ctx.wilayah_parent, kab = this.ctx.wilayah_kab;
            var kecId = '', kelId = '';
            if (w && w.level_label === 'kecamatan') { kecId = w.id; }
            else if (w && w.level_label === 'kelurahan') { kelId = w.id; kecId = p ? p.id : ''; }
            var self = this;
            var after = function () {
                self.pickKec = kecId ? String(kecId) : '';
                if (kecId) {
                    self.listWilayah(kecId).then(function (rows) { self.kelList = rows; self.pickKel = kelId ? String(kelId) : ''; });
                } else { self.kelList = []; self.pickKel = ''; }
            };
            if (this.kecList.length === 0) { this.listWilayah(kab.id).then(function (rows) { self.kecList = rows; after(); }); }
            else { after(); }
        },
        onPickKec() {
            var self = this;
            this.pickKel = ''; this.kelList = [];
            if (!this.pickKec) { return this.resetToKab(); }
            var kec = this.kecList.find(function (k) { return String(k.id) === String(self.pickKec); });
            if (!kec) { return; }
            this.pickLoading = true;
            this.listWilayah(kec.id).then(function (rows) { self.kelList = rows; });
            this.changeWilayah(kec);
        },
        onPickKel() {
            var self = this;
            if (!this.pickKel) {
                var kec = this.kecList.find(function (k) { return String(k.id) === String(self.pickKec); });
                return kec ? this.changeWilayah(kec) : null;
            }
            var kel = this.kelList.find(function (d) { return String(d.id) === String(self.pickKel); });
            if (kel) { this.pickLoading = true; this.changeWilayah(kel); }
        },
        changeWilayah(row) {
            var self = this;
            var url = this.sidepanelUrl + '/changeWilayah/' + row.id
                + '?nama=' + encodeURIComponent(row.nama)
                + '&level=' + encodeURIComponent(row.level_label || '')
                + '&parent_id=' + (row.parent_id || 0);
            axios.get(url)
                .then(function () { self.setTopbarWilayah(row.nama); self.pickLoading = false; self.load(); })
                .catch(function (e) { self.pickLoading = false; if (e.response && e.response.data) { eventBus.$emit('openNotif', e.response.data); } });
        },
        resetToKab() {
            var self = this;
            this.pickLoading = true;
            axios.get(this.sidepanelUrl + '/resetWilayah')
                .then(function () { self.setTopbarWilayah(''); self.pickLoading = false; self.load(); })
                .catch(function () { self.pickLoading = false; });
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
        openPanel(view) {
            if (typeof window.openSidePanel === 'function') {
                window.openSidePanel(view);
            } else {
                eventBus.$emit('openNotif', { class: 'warning', callback: 'infoSnackbar', notification: 'Panel ' + view + ' tidak tersedia di layout ini' });
            }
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
.sdi-konteks .btn { white-space: nowrap; }
</style>
