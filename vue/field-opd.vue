<template>
    <div>
        <!-- Konteks instansi dari topbar (panel Instansi framework) — nilai terkunci ke OPD konteks -->
        <div v-if="ctx && ctx.instansi" class="input-group">
            <span class="input-group-text"><i class="bi bi-building-fill text-primary"></i></span>
            <input type="text" class="form-control" :value="ctx.instansi.nama" readonly>
            <button v-if="!ctx.locked" type="button" class="btn btn-outline-primary" @click="openPanel" title="Ganti instansi lewat panel Instansi (topbar)">
                <i class="bi bi-pencil-square"></i> Ganti
            </button>
        </div>
        <!-- Tanpa konteks (admin/webmaster belum memilih instansi): select2 legacy sebagai cadangan -->
        <div v-else>
            <b-spinner small v-if="loading"></b-spinner>
            <select2 :options="options" v-model="id" v-if="proses" modal-id="modal-tall" class="col-lg-12"></select2>
            <div v-if="ctx && !ctx.locked" class="form-text">
                Belum ada instansi konteks. <a href="#" @click.prevent="openPanel">Pilih Instansi</a> di topbar agar terisi otomatis.
            </div>
        </div>
    </div>
</template>

<script>
    /*
     * field-opd — dulu select2 OPD (GET /sdi/opd/getOpd). Kini mengikuti konteks Instansi framework
     * (GET /sdi/index/konteks → instansi.id = _SESSION opd_id yang di-set panel Instansi / autoFillTagging).
     * select2 hanya tampil bila belum ada konteks. Lihat rencana/sdi-topbar-wilayah-instansi.md.
     */
    module.exports = {
        name: "field-opd",
        props: ['modelValue'],
    computed: {
        // kompat v-model Vue 2 (prop `value` -> `modelValue`)
        value: {
            get() { return this.modelValue; },
            set(v) { this.$emit('update:modelValue', v); },
        },
    },
        data: function () {
            return {
                id: this.value,
                getUrl: "/sdi/opd/getOpd",
                konteksUrl: "/sdi/index/konteks",
                options: [],
                ctx: null,
                proses: false,
                loading: true,
                offcanvasHandler: null
            }
        },
        components: {
          'select2': httpVueLoader('/sdi/vue/select2.vue'),
        },
        methods: {
            initialize: function () {
                axios.get(this.konteksUrl)
                    .then(response => {
                        var d = response.data;
                        this.ctx = (d && typeof d === 'object' && !d.class) ? d : { instansi: null, locked: false };
                        if (this.ctx.instansi) {
                            this.loading = false;
                            this.proses = false;
                            this.applyKonteks();
                        } else {
                            this.loadOptions();
                        }
                    })
                    .catch(() => { this.ctx = { instansi: null, locked: false }; this.loadOptions(); });
            },
            applyKonteks: function () {
                var ins = this.ctx.instansi;
                var obj = { id: ins.id, text: ins.nama, name: 'opd_id' };
                this.options = [obj];
                if (this.id !== ins.id) { this.id = ins.id; }
                else { this.$emit('update:modelValue', this.id); this.emitChain(obj); }
            },
            loadOptions: function () {
                axios.get(this.getUrl)
                    .then(response => {
                        if (response.data) {
                            var opts = [];
                            response.data.forEach((row, i) => {
                                opts[i] = { id: row.id, text: row.kode + ' - ' + row.nama }
                            });
                            this.options = opts;
                            this.loading=false;
                            this.proses = true;
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', err.response.data))
            },
            emitChain: function (obj) {
                try {
                    var chain = Object.assign({}, obj, { id: this.id, name: 'opd_id' });
                    eventBus.$emit(`set_chain`, chain);
                } catch (e) {}
            },
            openPanel: function () {
                if (typeof window.openSidePanel === 'function') { window.openSidePanel('instansi'); }
            }
        },
        created: function () {
            this.initialize();
        },
        mounted: function () {
            var self = this;
            var oc = document.getElementById('sidePanelOffcanvas');
            if (oc) {
                this.offcanvasHandler = function () { self.initialize(); };
                oc.addEventListener('hidden.bs.offcanvas', this.offcanvasHandler);
            }
        },
        beforeUnmount: function () {
            var oc = document.getElementById('sidePanelOffcanvas');
            if (oc && this.offcanvasHandler) { oc.removeEventListener('hidden.bs.offcanvas', this.offcanvasHandler); }
        },
        watch: {
            value: function(){
                // nilai dari form (edit record) — bila ada konteks, konteks yang berlaku
                if (this.ctx && this.ctx.instansi) { return; }
                this.id = this.value;
            },
            id: function () {
                this.$emit('update:modelValue', this.id);
                let obj = this.options.filter(obj => {
                    return obj.id === this.id
                })[0];
                if (obj) { this.emitChain(obj); }
            }
        }
    }
</script>

<style scoped>

</style>
