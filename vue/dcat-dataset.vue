<template>
<div class="card mb-3 dcat-dataset" v-if="loaded">
    <div class="card-body">
        <div v-if="error" class="alert alert-warning mb-0">{{ error }}</div>
        <template v-else>
            <div class="d-flex flex-wrap align-items-start gap-2">
                <div class="me-auto">
                    <div class="text-muted small">dcat:Dataset &middot;
                        <code>{{ ds.identifier }}</code>
                    </div>
                    <h4 class="mb-1">{{ ds.title }}</h4>
                    <p class="mb-2">{{ ds.description }}</p>
                    <span class="badge bg-success me-1">{{ ds.accessLevel }}</span>
                    <span class="badge bg-secondary me-1" v-for="t in (ds.theme || [])" :key="'t' + t">{{ t }}</span>
                    <span class="badge bg-light text-dark border me-1" v-for="k in (ds.keyword || [])" :key="'k' + k">{{ k }}</span>
                    <div v-if="statistik" class="small text-muted mt-2" title="Satu hitungan per pengunjung per hari; bot tidak dihitung">
                        <i class="fa fa-eye me-1" aria-hidden="true"></i>Dilihat {{ angka(statistik.dilihat) }} kali
                        <span class="mx-1">&middot;</span><i class="fa fa-download me-1" aria-hidden="true"></i>diunduh {{ angka(statistik.diunduh) }} kali
                        <span v-if="statistik.sejak"> (sejak {{ tanggal(statistik.sejak) }})</span>
                    </div>
                </div>
                <div class="text-end">
                    <a v-if="agenTersedia" href="#" class="btn btn-sm btn-outline-warning ms-1 mb-1"
                       v-bind="agenAtribut" title="Tanya Kakatua tentang dataset ini" aria-label="Tanya Kakatua tentang dataset ini">
                        <i class="bi bi-robot" aria-hidden="true"></i>
                    </a>
                    <a v-for="d in (ds.distribution || [])" :key="d.downloadURL" :href="d.downloadURL"
                       class="btn btn-sm btn-outline-primary ms-1 mb-1" target="_blank" :title="d.description">
                        <i class="fa fa-download"></i> {{ d.format.toUpperCase() }}
                    </a>
                </div>
            </div>
            <hr class="my-2">
            <dl class="row mb-1 small">
                <template v-for="f in fields" :key="f.key">
                    <dt class="col-sm-3 col-lg-2 text-muted font-monospace fw-normal">{{ f.key }}</dt>
                    <dd class="col-sm-9 col-lg-10 mb-1">
                        <a v-if="isUrl(f.val)" :href="f.val" target="_blank">{{ f.val }}</a>
                        <span v-else>{{ f.val }}</span>
                    </dd>
                </template>
            </dl>
            <a href="#" class="small" @click.prevent="showJson = !showJson">
                <i class="fa fa-code"></i> {{ showJson ? 'Sembunyikan' : 'Lihat' }} JSON-LD
            </a>
            <a href="/sdi/dcat" class="small ms-3"><i class="fa fa-list"></i> Kembali ke katalog</a>
            <pre v-if="showJson" class="bg-light p-2 small mt-2 mb-0" style="max-height: 360px; overflow: auto;">{{ json }}</pre>
        </template>
    </div>
</div>
</template>

<script>
/*
 * dcat-dataset — kartu landingPage satu dataset DCAT (/sdi/dcat/index/{id}).
 * Sumber: GET {getUrl}/dataset/{id} (JSON mentah dari controller dcat, tanpa pembungkus framework).
 * Dipasang di view/dcat.html; tampil hanya bila dcatId > 0.
 */
module.exports = {
    name: 'dcat-dataset',
    props: {
        id: { type: [Number, String], required: true },
        getUrl: { type: String, default: '/sdi/dcat' }
    },
    data() {
        return { ds: null, loaded: false, error: '', showJson: false };
    },
    computed: {
        agenTersedia() {
            return !!(window.SDIAgen && window.SDIAgen.tersedia());
        },
        agenAtribut() {
            return window.SDIAgen ? window.SDIAgen.atribut(window.SDIAgen.dataset(this.ds, this.id), false) : {};
        },
        // ekstensi sdi:statistik {dilihat, diunduh, sejak} dari GET dataset/{id} (#11171); tidak ada bila tabel belum dibuat
        statistik() {
            return this.ds && this.ds['sdi:statistik'] ? this.ds['sdi:statistik'] : null;
        },
        json() {
            return this.ds ? JSON.stringify(this.ds, null, 2) : '';
        },
        fields() {
            if (!this.ds) { return []; }
            const skip = ['@type', 'title', 'description', 'distribution', 'keyword', 'theme', 'contactpoint', 'sdi:statistik'];
            const out = [];
            Object.keys(this.ds).forEach((k) => {
                if (skip.includes(k)) { return; }
                let v = this.ds[k];
                if (v && typeof v === 'object') {
                    if (Array.isArray(v)) {
                        v = v.join(', ');
                    } else {
                        v = Object.keys(v).filter((x) => x !== '@type').map((x) => v[x]).join(' · ');
                    }
                }
                out.push({ key: k, val: v });
            });
            return out;
        }
    },
    methods: {
        angka(v) {
            return Number(v || 0).toLocaleString('id-ID');
        },
        tanggal(iso) {
            const d = new Date(iso + 'T00:00:00');
            return isNaN(d.getTime()) ? iso : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        },
        isUrl(v) {
            return typeof v === 'string' && /^https?:\/\//.test(v);
        },
        muat() {
            const vm = this;
            vm.loaded = false;
            vm.error = '';
            axios.get(`${vm.getUrl}/dataset/${vm.id}`)
                .then((r) => { vm.ds = r.data; vm.loaded = true; })
                .catch((e) => {
                    vm.error = (e.response && e.response.data && e.response.data.error) || 'Dataset tidak ditemukan';
                    vm.loaded = true;
                });
        }
    },
    watch: {
        id() { this.muat(); }
    },
    created() {
        this.muat();
    }
};
</script>

<style>
.dcat-dataset dl dt { word-break: break-all; }
.dcat-dataset dl dd { word-break: break-word; }
</style>
