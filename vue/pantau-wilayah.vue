<template>
    <div class="sdi-widget sw-kartu pantau-wilayah">
        <div class="sw-kepala">
            <div class="sw-judul">{{ w.judul }}</div>
            <div class="sw-aksi">
                <a v-if="w.tautan" :href="w.tautan" class="sw-ikon" title="Buka halaman proses"><i class="fa fa-external-link" aria-hidden="true"></i><span class="visually-hidden">Buka halaman proses</span></a>
            </div>
        </div>
        <div>
            <label class="form-label small fw-semibold" :for="'pw-' + uid">Daftar data (punya nilai desa tahun {{ konteks.tahun }})</label>
            <div v-if="memuatDaftar" class="sw-memuat"><span class="spinner-border spinner-border-sm me-2" role="status"></span>Memuat daftar data…</div>
            <template v-else>
                <input v-model="cari" type="search" class="form-control form-control-sm mb-2" placeholder="Cari nama data atau OPD…" aria-label="Cari daftar data">
                <select :id="'pw-' + uid" v-model="id" class="form-select form-select-sm" size="5">
                    <option v-for="d in daftarTersaring" :key="d.id" :value="d.id">{{ d.nama }} — {{ d.opd }}{{ d.satuan ? ' (' + d.satuan + ')' : '' }}</option>
                </select>
                <div class="sw-redup mt-1">{{ daftarTersaring.length }} dari {{ daftar.length }} daftar data</div>
            </template>
        </div>
        <div v-if="galat" class="alert alert-warning small mb-0">{{ galat }}</div>
        <div v-if="id" class="pw-kolom">
            <div>
                <div class="small fw-semibold mb-1">Kecamatan</div>
                <div v-if="kabupaten !== null && kabupaten !== undefined && kabupaten !== ''" class="pw-baris pw-total"><span>Total kabupaten</span><b>{{ tampil(kabupaten) }}</b></div>
                <div v-if="memuatKec" class="sw-memuat"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</div>
                <button v-for="r in kecamatan" :key="r.id" type="button" class="pw-baris" :class="{ 'pw-aktif': kec === r.id }" @click="pilihKec(r.id)">
                    <span>{{ r.nama }}</span><b :class="{ 'pw-kosong': kosong(r.nilai) }">{{ tampil(r.nilai) }}</b>
                </button>
            </div>
            <div>
                <div class="small fw-semibold mb-1">Desa/kelurahan</div>
                <div v-if="!kec" class="sw-redup">Klik kecamatan.</div>
                <div v-else-if="memuatKel" class="sw-memuat"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</div>
                <div v-for="r in kelurahan" :key="r.id" class="pw-baris" :class="{ 'pw-aktif': konteks.wilayah_level === 'kelurahan' && Number(konteks.wilayah) === r.id }">
                    <span>{{ r.nama }}</span><b :class="{ 'pw-kosong': kosong(r.nilai) }">{{ tampil(r.nilai) }}</b>
                </div>
            </div>
        </div>
        <div v-if="w.catatan" class="sw-catatan">{{ w.catatan }}</div>
    </div>
</template>
<script>
/**
 * pantau-wilayah — panel nilai per wilayah di dashboard Pengumpulan (#11162; pengganti dashboard-wilayah.vue lama).
 * GET {getUrl}/wilayahdata?opd&tahun → daftar data ber-isian desa; GET {getUrl}/wilayah/{id}?kec&tahun → nilai per kecamatan
 * (kec=0) atau per desa. Server menyaring sifat data menurut peran akun (kebijakan Penyebarluasan), bukan kebijakan pantau.
 */
module.exports = {
    name: 'pantau-wilayah',
    props: {
        w: { type: Object, required: true },
        konteks: { type: Object, default: function () { return {}; } },
        getUrl: { type: String, default: '/sdi/pantau' },
    },
    data() {
        return {
            uid: Math.random().toString(36).slice(2, 8),
            daftar: [], cari: '', id: null, kec: null,
            kecamatan: [], kelurahan: [], kabupaten: null,
            memuatDaftar: false, memuatKec: false, memuatKel: false, galat: '',
        };
    },
    computed: {
        daftarTersaring() {
            var q = this.cari.trim().toLowerCase();
            if (!q) return this.daftar;
            return this.daftar.filter(function (d) { return (d.nama + ' ' + d.opd).toLowerCase().indexOf(q) >= 0; });
        },
        params() { return { opd: this.konteks.opd, tahun: this.konteks.tahun }; },
    },
    watch: {
        id() { this.kec = null; this.kelurahan = []; this.muatKec(); },
        'konteks.opd'() { this.reset(); },
        'konteks.tahun'() { this.reset(); },
        'konteks.wilayah'() { if (this.id) this.muatKec(); },
    },
    mounted() { this.muatDaftar(); },
    methods: {
        pesan(e, bawaan) {
            var r = e && e.response && e.response.data ? e.response.data : null;
            return (r && (r.notification || r.sebab)) || (e && e.message) || bawaan;
        },
        reset() { this.id = null; this.kecamatan = []; this.kelurahan = []; this.kabupaten = null; this.muatDaftar(); },
        muatDaftar() {
            var vm = this;
            vm.memuatDaftar = true; vm.galat = '';
            axios.get(vm.getUrl + '/wilayahdata', { params: vm.params, headers: { Accept: 'application/json' } })
                .then(function (res) { vm.daftar = (res.data && res.data.data) || []; })
                .catch(function (e) { vm.galat = vm.pesan(e, 'Gagal memuat daftar data.'); })
                .finally(function () { vm.memuatDaftar = false; });
        },
        muatKec() {
            var vm = this;
            if (!vm.id) return;
            vm.memuatKec = true; vm.galat = '';
            axios.get(vm.getUrl + '/wilayah/' + vm.id, { params: Object.assign({ kec: 0 }, vm.params), headers: { Accept: 'application/json' } })
                .then(function (res) {
                    vm.kecamatan = res.data.wilayah || []; vm.kabupaten = res.data.kabupaten;
                    // Wilayah topbar = kecamatan/desa → langsung buka kecamatan itu
                    var k = vm.konteks || {};
                    if ((k.wilayah_level === 'kecamatan' || k.wilayah_level === 'kelurahan') && k.wilayah_induk) vm.pilihKec(Number(k.wilayah_induk));
                })
                .catch(function (e) { vm.galat = vm.pesan(e, 'Gagal memuat nilai kecamatan.'); })
                .finally(function () { vm.memuatKec = false; });
        },
        pilihKec(k) {
            var vm = this;
            vm.kec = k; vm.kelurahan = []; vm.memuatKel = true; vm.galat = '';
            axios.get(vm.getUrl + '/wilayah/' + vm.id, { params: Object.assign({ kec: k }, vm.params), headers: { Accept: 'application/json' } })
                .then(function (res) { vm.kelurahan = res.data.wilayah || []; })
                .catch(function (e) { vm.galat = vm.pesan(e, 'Gagal memuat nilai desa.'); })
                .finally(function () { vm.memuatKel = false; });
        },
        kosong(v) { return v === null || v === undefined || v === ''; },
        tampil(v) {
            if (this.kosong(v)) return 'kosong';
            var n = Number(String(v).replace(',', '.'));
            return isNaN(n) ? String(v) : n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        },
    },
};
</script>
<style>
.pantau-wilayah .pw-kolom { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
.pantau-wilayah .pw-baris { display: flex; justify-content: space-between; gap: 8px; width: 100%; padding: 6px 8px; border: 0; border-bottom: 1px solid var(--bs-border-color, #eef0f5); background: transparent; font: inherit; font-size: 12.5px; color: inherit; text-align: left; }
.pantau-wilayah button.pw-baris:hover { background: var(--bs-tertiary-bg, #f2f3f8); }
.pantau-wilayah .pw-aktif { background: var(--bs-primary-bg-subtle, #efedf9); }
.pantau-wilayah .pw-total { font-weight: 700; background: var(--bs-tertiary-bg, #f6f7fb); }
.pantau-wilayah .pw-kosong { color: var(--bs-secondary-color, #9aa0ad); font-weight: 400; font-style: italic; }
</style>
