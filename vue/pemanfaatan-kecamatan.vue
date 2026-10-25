<template>
    <div class="sdi-pemanfaatan sdi-kecamatan">
        <ul class="nav nav-pills flex-wrap gap-1 mb-3" v-if="temaList && temaList.length">
            <li class="nav-item" v-for="t in temaList" :key="t.slug">
                <a class="nav-link py-1 px-3" :href="getUrl + '/index/' + t.slug" :title="t.ringkas"><i :class="t.ikon + ' me-1'"></i>{{ t.judul }}</a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 active" :href="getUrl + '/kecamatan'" aria-current="page"><i class="fa fa-map-signs me-1"></i>Data Kecamatan</a>
            </li>
        </ul>

        <div class="card mb-3">
            <div class="card-body py-2 small d-flex flex-wrap align-items-center gap-2">
                <span class="me-auto">Daftar data bersifat Terbuka yang punya nilai per kecamatan. Pilih urusan, lalu data; klik kecamatan untuk melihat desa/kelurahan.</span>
                <label class="mb-0" :for="'kt-' + uid">Tahun</label>
                <select :id="'kt-' + uid" v-model.number="tahun" class="form-select form-select-sm w-auto" @change="muatDaftar">
                    <option v-for="t in tahunList" :key="t.tahun" :value="t.tahun">{{ t.tahun }} ({{ angka(t.jumlah) }} data)</option>
                </select>
            </div>
        </div>

        <div v-if="galat" class="alert alert-warning"><i class="fa fa-exclamation-triangle me-1"></i>{{ galat }}</div>
        <div v-if="memuatDaftar" class="text-muted py-5 text-center"><span class="spinner-border spinner-border-sm me-2" role="status"></span>Memuat daftar data…</div>

        <div v-else class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h6 class="card-title mb-0">Urusan &amp; data</h6></div>
                    <div class="card-body d-flex flex-column gap-2">
                        <select v-model="urusanAktif" class="form-select form-select-sm" aria-label="Urusan">
                            <option value="">Semua urusan ({{ angka(jumlahData) }} data)</option>
                            <option v-for="u in urusan" :key="u.nama" :value="u.nama">{{ u.nama }} ({{ u.n }})</option>
                        </select>
                        <input v-model="cari" type="search" class="form-control form-control-sm" placeholder="Cari nama data atau OPD…" aria-label="Cari daftar data">
                        <div class="list-group list-group-flush kc-daftar" role="listbox" aria-label="Daftar data">
                            <button v-for="d in daftarTersaring" :key="d.id" type="button" role="option" :aria-selected="id === d.id ? 'true' : 'false'"
                                class="list-group-item list-group-item-action px-2 py-2" :class="{ active: id === d.id }" @click="pilih(d.id)">
                                <div class="small fw-semibold lh-sm">{{ d.nama }}</div>
                                <div class="kc-redup">{{ d.opd }}<span v-if="d.satuan"> · {{ d.satuan }}</span> · {{ d.n_kec }} kecamatan</div>
                            </button>
                            <div v-if="!daftarTersaring.length" class="text-muted small py-3 text-center">Tidak ada data yang cocok.</div>
                        </div>
                        <div class="kc-redup">{{ daftarTersaring.length }} dari {{ jumlahData }} daftar data</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card h-100">
                    <div v-if="!id" class="card-body text-muted text-center py-5"><i class="fa fa-hand-o-left me-1"></i>Pilih satu daftar data untuk melihat nilainya per kecamatan.</div>
                    <template v-else>
                        <div class="card-header d-flex flex-wrap align-items-center gap-2">
                            <h6 class="card-title mb-0 me-auto">{{ meta.nama || 'Memuat…' }}</h6>
                            <span class="badge bg-light text-dark border">{{ tahun }}</span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Urutan">
                                <button type="button" class="btn" :class="urut === 'nilai' ? 'btn-primary' : 'btn-outline-primary'" @click="urut = 'nilai'">Nilai</button>
                                <button type="button" class="btn" :class="urut === 'nama' ? 'btn-primary' : 'btn-outline-primary'" @click="urut = 'nama'">Nama</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="d-flex flex-wrap gap-3 small mb-2">
                                <span v-if="meta.opd"><i class="fa fa-building-o me-1"></i>{{ meta.opd }}</span>
                                <span v-if="meta.satuan">Satuan: {{ meta.satuan }}</span>
                                <span v-if="!kosong(meta.kabupaten)">Total kabupaten: <b>{{ tampil(meta.kabupaten) }}</b></span>
                                <span v-if="meta.tahun_kecamatan && meta.tahun_kecamatan.length" class="text-muted">Data kecamatan tersedia: {{ meta.tahun_kecamatan.join(', ') }}</span>
                            </div>
                            <div v-if="memuatKec" class="text-muted py-5 text-center"><span class="spinner-border spinner-border-sm me-2"></span>Memuat nilai kecamatan…</div>
                            <template v-else-if="kecamatan.length">
                                <apex-chart v-if="adaAngka(kecamatan)" type="bar" :series="seri(kecUrut)" :options="opsi(kecUrut, true)" :height="tinggi(kecUrut)"></apex-chart>
                                <div v-else class="alert alert-light border small">Nilai data ini bukan angka; ditampilkan sebagai tabel.</div>
                                <div class="kc-redup mb-1">Klik nama kecamatan untuk melihat desa/kelurahan.</div>
                                <div class="table-responsive kc-tabel">
                                    <table class="table table-sm table-hover small mb-0">
                                        <thead><tr><th>Kecamatan</th><th class="text-end">Nilai</th></tr></thead>
                                        <tbody>
                                            <tr v-for="r in kecUrut" :key="r.id" :class="{ 'table-active': kec === r.id }">
                                                <td><button type="button" class="btn btn-link btn-sm p-0 text-start" @click="pilihKec(r.id)">{{ r.nama }}</button></td>
                                                <td class="text-end" :class="{ 'kc-kosong': kosong(r.nilai) }">{{ tampil(r.nilai) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </template>

                            <div v-if="kec" class="mt-3 pt-3 border-top">
                                <div class="d-flex align-items-center mb-2">
                                    <h6 class="mb-0 me-auto">Desa/kelurahan di {{ namaKec }}</h6>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="kec = null; desa = []">Tutup</button>
                                </div>
                                <div v-if="memuatDesa" class="text-muted py-4 text-center"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</div>
                                <div v-else-if="!adaNilai(desa)" class="text-muted small">Belum ada nilai desa/kelurahan untuk data ini pada tahun {{ tahun }}.</div>
                                <template v-else>
                                    <apex-chart v-if="adaAngka(desa)" type="bar" :series="seri(desaUrut)" :options="opsi(desaUrut, false)" :height="tinggi(desaUrut)"></apex-chart>
                                    <div class="table-responsive kc-tabel">
                                        <table class="table table-sm small mb-0">
                                            <thead><tr><th>Desa/kelurahan</th><th class="text-end">Nilai</th></tr></thead>
                                            <tbody><tr v-for="r in desaUrut" :key="r.id"><td>{{ r.nama }}</td><td class="text-end" :class="{ 'kc-kosong': kosong(r.nilai) }">{{ tampil(r.nilai) }}</td></tr></tbody>
                                        </table>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="card-footer small text-muted">
                            Sumber: <a :href="'/sdi/dcat/index/' + id" target="_blank" rel="noopener">{{ meta.nama }}</a> · id {{ id }} · Terbuka.
                            Wilayah tanpa nilai ditulis "kosong", bukan nol.
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
/**
 * pemanfaatan-kecamatan — halaman publik Data Kecamatan (#11170, permintaan SDI Sumenep #11167).
 * GET {getUrl}/kecdaftar?tahun= → {tahun_list, tahun, urusan: [{nama, n, data: [{id, nama, opd, satuan, n_kec}]}]}
 * GET {getUrl}/kecnilai/{id}?kec=0&tahun= → nilai 27 kecamatan + total kabupaten; kec={id} → nilai desa/kelurahan.
 * Server memaksa kebijakan publik (Terbuka saja) dan meng-cache hasil 1 jam. Pilihan disimpan di hash URL
 * (#tahun/id/kec) supaya tautan bisa dibagikan. Nilai kosong = "kosong", bukan 0.
 */
module.exports = {
    name: 'pemanfaatan-kecamatan',
    components: {
        'apex-chart': httpVueLoader('/sdi/vue/apex-chart.vue'),
    },
    props: {
        temaList: { type: Array, default: function () { return []; } },
        getUrl: { type: String, default: '/sdi/pemanfaatan' },
    },
    data() {
        return {
            uid: Math.random().toString(36).slice(2, 8),
            tahunList: [], tahun: 0, urusan: [], urusanAktif: '', cari: '',
            id: null, meta: {}, kecamatan: [], kec: null, desa: [], urut: 'nilai',
            memuatDaftar: false, memuatKec: false, memuatDesa: false, galat: '',
        };
    },
    computed: {
        semuaData() {
            var out = [];
            this.urusan.forEach(function (u) { u.data.forEach(function (d) { out.push(Object.assign({ urusan: u.nama }, d)); }); });
            return out;
        },
        jumlahData() { return this.semuaData.length; },
        daftarTersaring() {
            var q = this.cari.trim().toLowerCase(), u = this.urusanAktif;
            return this.semuaData.filter(function (d) {
                return (!u || d.urusan === u) && (!q || (d.nama + ' ' + d.opd).toLowerCase().indexOf(q) >= 0);
            });
        },
        kecUrut() { return this.urutkan(this.kecamatan); },
        desaUrut() { return this.urutkan(this.desa); },
        namaKec() {
            var vm = this, r = this.kecamatan.filter(function (x) { return x.id === vm.kec; })[0];
            return r ? r.nama : '';
        },
    },
    mounted() {
        var h = this.bacaHash();
        this.muatDaftar(h);
    },
    methods: {
        pesan(e, bawaan) {
            var r = e && e.response && e.response.data ? e.response.data : null;
            return (r && (r.notification || r.sebab)) || (e && e.message) || bawaan;
        },
        bacaHash() {
            var p = (window.location.hash || '').replace(/^#/, '').split('/');
            return { tahun: Number(p[0]) || 0, id: Number(p[1]) || null, kec: Number(p[2]) || null };
        },
        tulisHash() {
            var h = '#' + [this.tahun, this.id || '', this.kec || ''].join('/').replace(/\/+$/, '');
            if (window.location.hash !== h) history.replaceState(null, '', window.location.pathname + window.location.search + h);
        },
        muatDaftar(awal) {
            var vm = this;
            awal = (awal && awal.tahun !== undefined) ? awal : {};
            vm.memuatDaftar = true; vm.galat = '';
            axios.get(vm.getUrl + '/kecdaftar', { params: { tahun: awal.tahun || vm.tahun || '' }, headers: { Accept: 'application/json' } })
                .then(function (res) {
                    var d = res.data || {};
                    vm.tahunList = d.tahun_list || []; vm.tahun = d.tahun; vm.urusan = d.urusan || [];
                    var ada = vm.semuaData.some(function (x) { return x.id === (awal.id || vm.id); });
                    if (ada) { vm.pilih(awal.id || vm.id, awal.kec || vm.kec); }
                    else { vm.id = null; vm.kecamatan = []; vm.kec = null; vm.desa = []; vm.tulisHash(); }
                })
                .catch(function (e) { vm.galat = vm.pesan(e, 'Gagal memuat daftar data.'); })
                .finally(function () { vm.memuatDaftar = false; });
        },
        pilih(id, kec) {
            var vm = this;
            vm.id = id; vm.meta = {}; vm.kecamatan = []; vm.kec = null; vm.desa = [];
            vm.memuatKec = true; vm.galat = ''; vm.tulisHash();
            axios.get(vm.getUrl + '/kecnilai/' + id, { params: { kec: 0, tahun: vm.tahun }, headers: { Accept: 'application/json' } })
                .then(function (res) {
                    vm.meta = res.data.data || {}; vm.kecamatan = res.data.wilayah || [];
                    if (kec) vm.pilihKec(kec);
                })
                .catch(function (e) { vm.galat = vm.pesan(e, 'Gagal memuat nilai kecamatan.'); })
                .finally(function () { vm.memuatKec = false; });
        },
        pilihKec(k) {
            var vm = this;
            vm.kec = k; vm.desa = []; vm.memuatDesa = true; vm.tulisHash();
            axios.get(vm.getUrl + '/kecnilai/' + vm.id, { params: { kec: k, tahun: vm.tahun }, headers: { Accept: 'application/json' } })
                .then(function (res) { vm.desa = res.data.wilayah || []; })
                .catch(function (e) { vm.galat = vm.pesan(e, 'Gagal memuat nilai desa.'); })
                .finally(function () { vm.memuatDesa = false; });
        },
        // ------------------------------------------------------------ tampilan
        kosong(v) { return v === null || v === undefined || v === ''; },
        numerik(v) {
            if (this.kosong(v)) return null;
            var n = Number(String(v).replace(',', '.'));
            return isNaN(n) ? null : n;
        },
        angka(v) {
            var n = this.numerik(v);
            return n === null ? '—' : n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        },
        tampil(v) {
            if (this.kosong(v)) return 'kosong';
            var n = this.numerik(v);
            return n === null ? String(v) : this.angka(n);
        },
        adaNilai(rows) { var vm = this; return rows.some(function (r) { return !vm.kosong(r.nilai); }); },
        adaAngka(rows) { var vm = this; return rows.some(function (r) { return vm.numerik(r.nilai) !== null; }); },
        urutkan(rows) {
            var vm = this, a = rows.slice();
            if (this.urut === 'nilai') {
                a.sort(function (x, y) {
                    var nx = vm.numerik(x.nilai), ny = vm.numerik(y.nilai);
                    if (nx === null && ny === null) return x.nama.localeCompare(y.nama);
                    if (nx === null) return 1;
                    if (ny === null) return -1;
                    return ny - nx;
                });
            } else {
                a.sort(function (x, y) { return x.nama.localeCompare(y.nama); });
            }
            return a;
        },
        tinggi(rows) { return Math.max(220, rows.length * 22 + 70); },
        seri(rows) {
            var vm = this;
            return [{ name: this.meta.nama || 'Nilai', data: rows.map(function (r) { return vm.numerik(r.nilai); }) }];
        },
        opsi(rows, klik) {
            var vm = this, satuan = this.meta.satuan || '';
            var o = {
                plotOptions: { bar: { horizontal: true, barHeight: '72%', borderRadius: 2 } },
                xaxis: { categories: rows.map(function (r) { return r.nama; }), labels: { formatter: function (v) { return vm.angka(v); } }, title: { text: satuan } },
                yaxis: { labels: { maxWidth: 180 } },
                tooltip: { y: { formatter: function (v) { return v === null || v === undefined ? 'kosong' : vm.angka(v) + (satuan ? ' ' + satuan : ''); } } },
                legend: { show: false },
                colors: ['#5b4fb9'],
            };
            if (klik) {
                o.chart = { events: { dataPointSelection: function (e, ctx, cfg) { var r = rows[cfg.dataPointIndex]; if (r) vm.pilihKec(r.id); } } };
            }
            return o;
        },
    },
};
</script>
<style>
.sdi-kecamatan .kc-daftar { max-height: 460px; overflow-y: auto; border: 1px solid var(--bs-border-color, #e3e5ee); border-radius: 8px; }
.sdi-kecamatan .kc-redup { font-size: 11.5px; color: var(--bs-secondary-color, #6c757d); }
.sdi-kecamatan .list-group-item.active .kc-redup { color: rgba(255,255,255,.85); }
.sdi-kecamatan .kc-tabel { max-height: 360px; overflow-y: auto; }
.sdi-kecamatan .kc-kosong { color: var(--bs-secondary-color, #9aa0ad); font-style: italic; }
</style>
