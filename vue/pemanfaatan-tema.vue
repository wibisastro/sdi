<template>
    <div class="sdi-pemanfaatan">
        <ul class="nav nav-pills flex-wrap gap-1 mb-3" v-if="temaList && temaList.length">
            <li class="nav-item" v-for="t in temaList" :key="t.slug">
                <a class="nav-link py-1 px-3" :class="{ active: t.slug === tema }" :href="(pageUrl || (getUrl + '/index')) + '/' + t.slug" :title="t.ringkas">
                    <i :class="t.ikon + ' me-1'"></i>{{ t.judul }}
                </a>
            </li>
            <li class="nav-item" v-if="kecamatanUrl && registryOk">
                <a class="nav-link py-1 px-3" :href="kecamatanUrl" title="Nilai daftar data per kecamatan dan desa menurut urusan"><i class="fa fa-map-signs me-1"></i>Data Kecamatan</a>
            </li>
        </ul>

        <div v-if="!registryOk && diam" class="text-muted small"><!-- registry Pemanfaatan belum dikonfigurasi untuk portal ini --></div>
        <div v-else-if="!registryOk" class="alert alert-warning">
            <i class="fa fa-exclamation-triangle me-1"></i>{{ registrySebab || 'Registry Pemanfaatan belum dikonfigurasi untuk portal ini.' }}
        </div>
        <div v-else-if="galat" class="alert alert-danger"><i class="fa fa-times-circle me-1"></i>{{ galat }}</div>
        <div v-else-if="belum" class="alert alert-info d-flex flex-wrap align-items-center gap-2">
            <span class="me-auto"><i class="fa fa-info-circle me-1"></i>Data tema ini belum dibangkitkan.<span v-if="!bolehBangkitkan"> Silakan kembali lagi nanti.</span></span>
            <button v-if="bolehBangkitkan" type="button" class="btn btn-sm btn-primary" :disabled="sedang" @click="bangkitkan(tema)">
                <span v-if="sedang" class="spinner-border spinner-border-sm me-1"></span>Bangkitkan sekarang
            </button>
        </div>
        <div v-else-if="memuat" class="text-muted py-5 text-center">
            <span class="spinner-border spinner-border-sm me-2" role="status"></span>Mengambil data…
        </div>

        <template v-else-if="data">
            <div class="card mb-3">
                <div class="card-body py-2 small">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="me-auto">
                            <span v-if="data.tema.keterangan">{{ data.tema.keterangan }}</span>
                            <span v-else class="text-muted">Nilai tingkat kabupaten per tahun dari data SDI {{ data.kabupaten }}.</span>
                        </div>
                        <span class="badge bg-light text-dark border" title="Sifat data yang boleh dilihat sesi ini">Sifat: {{ data.kebijakan.sifat_terlihat.join(', ') }}</span>
                        <span class="badge bg-light text-dark border">Tahun aktif {{ data.tahun_aktif }}</span>
                        <span class="badge bg-light text-dark border" :title="'Snapshot dibangkitkan ' + (data.snapshot ? data.snapshot.dibuat_pada : '')">Data per {{ waktu(data.snapshot && data.snapshot.dibuat_pada) }}</span>
                        <button v-if="bolehBangkitkan" type="button" class="btn btn-sm btn-outline-primary py-0" :disabled="sedang" @click="bangkitkan(tema)" title="Hitung ulang data tema ini dari basis data (hanya admin)">
                            <span v-if="sedang" class="spinner-border spinner-border-sm me-1"></span><i v-else class="fa fa-refresh me-1"></i>Bangkitkan ulang
                        </button>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div v-for="w in widgetTampil" :key="w.slug" :class="'col-12 col-lg-' + (w.lebar || 12)">
                    <div class="card h-100">
                        <div class="card-header d-flex align-items-center">
                            <h6 class="card-title mb-0 me-auto">{{ w.judul }}</h6>
                            <a v-if="agenTersedia" href="#" class="btn btn-sm btn-link text-warning p-0 me-2"
                               v-bind="agenAtribut(w)" :title="'Tanya Kakatua — jelaskan chart ' + w.judul"
                               :aria-label="'Tanya Kakatua — jelaskan chart ' + w.judul">
                                <i class="bi bi-robot fs-5" aria-hidden="true"></i>
                            </a>
                            <span v-if="o(w).tampil_tahun && tahunWidget(w)" class="badge bg-light text-dark border me-1" title="Tahun data yang ditampilkan">{{ tahunWidget(w) }}</span>
                            <span v-if="w.terpotong" class="badge bg-warning text-dark" title="Baris melebihi batas widget">terpotong</span>
                        </div>
                        <div class="card-body">
                            <div v-if="w.galat" class="alert alert-warning mb-0 small"><i class="fa fa-exclamation-triangle me-1"></i>Kueri widget gagal: {{ w.galat }}</div>
                            <div v-else-if="!w.baris || !w.baris.length" class="text-muted small py-4 text-center">Belum ada data.</div>

                            <div v-else-if="w.chart === 'kpi'" class="row g-2">
                                <div v-for="k in kpi(w)" :key="k.id" class="col-12 col-sm-6 col-xl-3">
                                    <div class="border rounded p-2 h-100">
                                        <div class="small text-muted text-truncate" :title="k.nama + ' (id ' + k.id + ')'">{{ k.nama }}</div>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <div class="fs-4 fw-semibold">{{ k.nilai === null ? '—' : angka(k.nilai) }}</div>
                                            <div class="small text-muted">{{ k.satuan }}</div>
                                        </div>
                                        <div class="small" v-if="k.nilai !== null">
                                            <span :class="k.kelas" :title="k.judulDelta">{{ k.panah }} <span v-if="k.delta !== null">{{ angka(Math.abs(k.delta)) }}</span></span>
                                            <span class="text-muted" v-if="k.delta !== null"> vs {{ k.tahunSebelum }}</span>
                                            <span class="text-muted"> · {{ k.tahun }}</span>
                                        </div>
                                        <div class="small text-warning" v-if="k.nilai === null"><i class="fa fa-minus-circle me-1"></i>belum ada data</div>
                                        <div class="small text-warning" v-else-if="data.tahun_aktif && k.tahun < data.tahun_aktif"><i class="fa fa-clock-o me-1"></i>belum ada data {{ data.tahun_aktif }}</div>
                                        <apex-chart v-if="k.spark" type="line" :series="k.spark.series" :options="k.spark.options" :height="48"></apex-chart>
                                    </div>
                                </div>
                            </div>

                            <div v-else-if="w.chart === 'tabel'" class="table-responsive">
                                <table class="table table-sm small mb-0">
                                    <thead><tr><th v-for="c in w.kolom" :key="c">{{ c }}</th></tr></thead>
                                    <tbody><tr v-for="(r, i) in w.baris" :key="i"><td v-for="(v, j) in r" :key="j">{{ typeof v === 'number' ? angka(v) : v }}</td></tr></tbody>
                                </table>
                            </div>

                            <apex-chart v-else :type="apexTipe(w)" :series="seri(w)" :options="opsi(w)" :height="w.tinggi || 320"></apex-chart>
                        </div>
                        <div class="card-footer small text-muted">
                            <div v-if="w.catatan" class="mb-1"><i class="fa fa-info-circle me-1"></i>{{ w.catatan }}</div>
                            <template v-if="(w.sumber || []).length <= 3">
                                <div v-for="s in (w.sumber || [])" :key="s.id">
                                    Sumber:
                                    <a v-if="s.sifat === 'Terbuka'" :href="'/sdi/dcat/index/' + s.id" target="_blank" rel="noopener">{{ s.nama }}</a>
                                    <span v-else>{{ s.nama }}</span>
                                    — {{ s.opd }} · id {{ s.id }}<span v-if="s.satuan"> · {{ s.satuan }}</span> · {{ s.sifat }}<span v-if="tahunTerakhir(w, s.id)"> · s.d. {{ tahunTerakhir(w, s.id) }}</span>
                                </div>
                            </template>
                            <details v-else>
                                <summary>Sumber: {{ w.sumber.length }} daftar data — {{ opdSumber(w) }}</summary>
                                <div v-for="s in w.sumber" :key="s.id">
                                    <a v-if="s.sifat === 'Terbuka'" :href="'/sdi/dcat/index/' + s.id" target="_blank" rel="noopener">{{ s.nama }}</a>
                                    <span v-else>{{ s.nama }}</span>
                                    · id {{ s.id }}<span v-if="s.satuan"> · {{ s.satuan }}</span>
                                </div>
                            </details>
                            <div v-if="!w.galat && !(w.sumber && w.sumber.length)">Sumber: skema virtual v_* SDI {{ data.kabupaten }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
<script>
/**
 * pemanfaatan-tema — halaman tema Pemanfaatan (#11158). Data = snapshot JSON statis (GET {getUrl}/data/{tema});
 * admin/webmaster melihat tombol "Bangkitkan ulang" (POST cmd=bangkitkan). Mengambil GET {getUrl}/data/{tema} (semua widget tema:
 * kolom/baris hasil kueri tetap atas v_* + metadata sumber), lalu merender tiap widget sesuai `chart` registry:
 *   kpi | line | area | column | stacked | stacked100 | piramida | mixed | heatmap | radar | radialbar | donut | tabel
 *   data = tidak dirender (hanya sumber deret, mis. sparkline KPI)
 * Opsi tambahan (#11168): urut_x='baris' (kategori ikut urutan SQL) · horizontal · warna {nama seri: warna} · tampil_tahun
 * · kiri (seri piramida yang digambar ke kiri). Sumber > 3 daftar data diringkas dalam <details>.
 * Baris format panjang (id, nama, satuan, opd, tahun, nilai) dipivot menjadi seri Apex; tahun tanpa nilai = null
 * (celah di grafik, bukan 0 — sengaja, supaya data yang belum lengkap terlihat). SQL widget tidak ditampilkan ke publik
 * (keputusan Wibi 2026-10-25); cara hitung ada di registry xml/pemanfaatan.*.xml dan balasan JSON data/{tema}.
 * Kunci kolom bisa ditimpa lewat opsi widget: x (tahun), seri (nama), y (nilai), kunci (id).
 */
module.exports = {
    name: 'pemanfaatan-tema',
    components: {
        'apex-chart': httpVueLoader('/sdi/vue/apex-chart.vue'),
    },
    props: {
        tema: { type: String, default: '' },
        temaList: { type: Array, default: function () { return []; } },
        registryOk: { type: Boolean, default: true },
        registrySebab: { type: String, default: '' },
        kabupaten: { type: String, default: '' },
        getUrl: { type: String, default: '/sdi/pemanfaatan' },
        // pangkal tautan pil tema; kosong = getUrl + '/index' (halaman MVC pemanfaatan). (landing kini memakai komponen pemanfaatan-beranda).
        pageUrl: { type: String, default: '' },
        // true = tanpa peringatan bila registry tidak ada (dipakai landing portal lain, mis. Kukar)
        diam: { type: Boolean, default: false },
        // admin/webmaster: tampilkan tombol regenerasi snapshot (POST cmd=bangkitkan; server tetap memeriksa role)
        bolehBangkitkan: { type: Boolean, default: false },
        // pil tambahan ke halaman Data Kecamatan (#11170); kosong = disembunyikan
        kecamatanUrl: { type: String, default: '/sdi/pemanfaatan/kecamatan' },
    },
    data() {
        return { data: null, memuat: false, galat: '', belum: false, sedang: false };
    },
    computed: {
        // widget chart="data" hanya sumber deret (sparkline KPI), tidak digambar sebagai kartu
        widgetTampil() { return ((this.data && this.data.widget) || []).filter(function (w) { return w.chart !== 'data'; }); },
        agenTersedia() { return !!(window.SDIAgen && window.SDIAgen.tersedia()); },
    },
    mounted() {
        if (this.registryOk && this.tema) { this.muat(); }
    },
    watch: {
        tema() { this.muat(); },
    },
    methods: {
        agenAtribut(w) {
            return window.SDIAgen ? window.SDIAgen.atribut(window.SDIAgen.widget(this.tema, this.data, w, this.tahunWidget(w)), false) : {};
        },
        // ---------------------------------------------------------------- data
        muat() {
            var vm = this;
            vm.memuat = true; vm.galat = ''; vm.belum = false; vm.data = null;
            axios.get(vm.getUrl + '/data/' + encodeURIComponent(vm.tema))
                .then(function (res) {
                    var d = res.data || {};
                    if (!d.ok) { vm.galat = d.notification || d.sebab || 'Data tema tidak tersedia.'; return; }
                    vm.data = d;
                })
                .catch(function (e) {
                    var r = e && e.response && e.response.data ? e.response.data : null;
                    if (r && r.kode === 'SnapshotBelumAda') { vm.belum = true; return; }
                    vm.galat = (r && (r.notification || r.sebab)) || (e && e.message) || 'Gagal mengambil data.';
                })
                .finally(function () { vm.memuat = false; });
        },
        bangkitkan(slug) {
            var vm = this;
            if (!window.confirm('Hitung ulang data tema ini dari basis data? Proses bisa memakan waktu beberapa detik.')) return;
            vm.sedang = true;
            axios.post(vm.getUrl, { cmd: 'bangkitkan', tema: slug || 'semua' }, { headers: { Accept: 'application/json' } })
                .then(function (res) {
                    if (window.eventBus && res.data && res.data.notification) window.eventBus.$emit('openNotif', res.data);
                    vm.muat();
                })
                .catch(function (e) {
                    var r = e && e.response && e.response.data ? e.response.data : null;
                    var pesan = (r && (r.notification || r.sebab)) || (e && e.message) || 'Regenerasi gagal.';
                    if (window.eventBus) window.eventBus.$emit('openNotif', { class: 'is-danger', notification: pesan }); else window.alert(pesan);
                })
                .finally(function () { vm.sedang = false; });
        },
        idx(w, nama) {
            return (w.kolom || []).indexOf(nama);
        },
        objek(w) {
            var kolom = w.kolom || [];
            return (w.baris || []).map(function (r) {
                var o = {};
                kolom.forEach(function (k, i) { o[k] = r[i]; });
                return o;
            });
        },
        o(w) { return w.opsi || {}; },
        kX(w) { return this.o(w).x || 'tahun'; },
        kSeri(w) { return this.o(w).seri || 'nama'; },
        kY(w) { return this.o(w).y || 'nilai'; },
        kId(w) { return this.o(w).kunci || 'id'; },
        satuan(w) {
            var s = (w.sumber || []).map(function (x) { return x.satuan; }).filter(function (x, i, a) { return x && a.indexOf(x) === i; });
            return s.length === 1 ? s[0] : '';
        },
        numerik(v) {
            if (v === null || v === undefined || v === '') return null;
            var n = typeof v === 'number' ? v : Number(String(v).replace(',', '.'));
            return isNaN(n) ? null : n;
        },
        angka(v) {
            var n = this.numerik(v);
            if (n === null) return '—';
            return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        },
        waktu(iso) {
            if (!iso) return '';
            var d = new Date(iso);
            return isNaN(d.getTime()) ? iso : d.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
        },
        // ---------------------------------------------------------------- pivot
        pivot(w, ov) {
            ov = ov || {};
            var kx = ov.x || this.kX(w), ks = ov.seri || this.kSeri(w), ky = ov.y || this.kY(w), kid = this.kId(w);
            var baris = this.objek(w);
            var cats = [];
            var seri = {};
            var urut = [];
            baris.forEach(function (r) {
                var x = r[kx], s = r[ks];
                if (x === null || x === undefined) return;
                if (cats.indexOf(x) < 0) cats.push(x);
                var kunci = String(s) + '|' + String(r[kid] === undefined ? '' : r[kid]);
                if (!seri[kunci]) { seri[kunci] = { name: String(s), id: r[kid], peta: {} }; urut.push(kunci); }
                seri[kunci].peta[String(x)] = r[ky];
            });
            // opsi.urut_x = 'baris' → kategori mengikuti urutan baris SQL (kelompok umur, jenjang, fraksi), bukan abjad
            if (this.o(w).urut_x !== 'baris') {
                var semuaAngka = cats.every(function (c) { return !isNaN(Number(c)); });
                cats.sort(function (a, b) { return semuaAngka ? Number(a) - Number(b) : String(a).localeCompare(String(b)); });
            }
            var vm = this;
            var series = urut.map(function (k) {
                var s = seri[k];
                return {
                    name: s.name, id: s.id,
                    data: cats.map(function (c) { var v = s.peta[String(c)]; return v === undefined ? null : vm.numerik(v); }),
                };
            });
            return { categories: cats.map(String), series: series };
        },
        // ---------------------------------------------------------------- KPI
        kpi(w) {
            var vm = this, op = this.o(w);
            var turunBaik = (op.turun_baik || []).map(String);
            var sumberSpark = op.sparkline ? (this.data.widget || []).filter(function (x) { return x.slug === op.sparkline && x.baris; })[0] : null;
            var pv = sumberSpark ? this.pivot(sumberSpark, { y: op.sparkline_y || 'nilai' }) : null;
            return this.objek(w).map(function (r) {
                var nilai = vm.numerik(r.nilai), delta = vm.numerik(r.delta);
                var turun = w.polaritas === 'turun_baik' || turunBaik.indexOf(String(r.id)) >= 0;
                var baik = delta === null ? null : (delta === 0 ? null : ((delta > 0) !== turun));
                var k = {
                    id: r.id, nama: r.nama, satuan: r.satuan || '', opd: r.opd, tahun: r.tahun, tahunSebelum: r.tahun_sebelum,
                    nilai: nilai, delta: delta,
                    panah: delta === null ? '•' : (delta > 0 ? '▲' : (delta < 0 ? '▼' : '•')),
                    kelas: baik === null ? 'text-muted' : (baik ? 'text-success' : 'text-danger'),
                    judulDelta: turun ? 'Indikator ini makin kecil makin baik' : 'Indikator ini makin besar makin baik',
                    spark: null,
                };
                if (pv) {
                    var s = pv.series.filter(function (x) { return String(x.id) === String(r.id); })[0];
                    if (s && s.data.some(function (v) { return v !== null; })) {
                        k.spark = {
                            series: [{ name: k.nama, data: s.data }],
                            options: {
                                chart: { sparkline: { enabled: true }, toolbar: { show: false }, animations: { enabled: false } },
                                stroke: { width: 2, curve: 'straight' },
                                markers: { size: 2 },
                                xaxis: { categories: pv.categories },
                                tooltip: { fixed: { enabled: false }, x: { show: true }, y: { title: { formatter: function () { return ''; } }, formatter: function (v) { return vm.angka(v) + (k.satuan ? ' ' + k.satuan : ''); } }, marker: { show: false } },
                                colors: ['#5b4fb9'],
                            },
                        };
                    }
                }
                return k;
            });
        },
        // ---------------------------------------------------------------- chart
        apexTipe(w) {
            var c = (w.chart || 'line').toLowerCase();
            return ({ line: 'line', area: 'area', column: 'bar', stacked: 'bar', stacked100: 'bar', piramida: 'bar', mixed: 'line', heatmap: 'heatmap',
                radar: 'radar', radialbar: 'radialBar', gauge: 'radialBar', donut: 'donut', pie: 'pie', sparkline: 'line' })[c] || 'line';
        },
        terakhir(w) {
            // baris terakhir berdasarkan x (untuk radialBar/donut dari kueri Pola A: satu baris per id)
            var vm = this, ky = this.kY(w);
            var baris = this.objek(w).filter(function (r) { return vm.numerik(r[ky]) !== null; });
            return baris;
        },
        seri(w) {
            var vm = this, c = (w.chart || 'line').toLowerCase(), op = this.o(w);
            if (c === 'radialbar' || c === 'gauge') {
                var b = this.terakhir(w);
                if (!b.length) return [];
                var maks = Number(op.maks || 100);
                return [Math.round(vm.numerik(b[0][vm.kY(w)]) / maks * 1000) / 10];
            }
            if (c === 'donut' || c === 'pie') {
                var rows = this.terakhir(w);
                var nilai = rows.map(function (r) { return vm.numerik(r[vm.kY(w)]); });
                if (op.sisa) {
                    var jumlah = nilai.reduce(function (a, b) { return a + b; }, 0);
                    var total = Number(op.total || 100);
                    if (total - jumlah > 0) nilai.push(Math.round((total - jumlah) * 100) / 100);
                }
                return nilai;
            }
            if (c === 'radar') {
                var pv = this.pivot(w, { x: op.x || 'nama', seri: op.seri || 'tahun' });
                var n = Number(op.n_seri || 2);
                var min = op.saring_min === undefined ? null : Number(op.saring_min);
                return pv.series.slice(-n).map(function (s) {
                    return { name: s.name, data: s.data.map(function (v) { return (min !== null && v !== null && v < min) ? null : v; }) };
                });
            }
            var p = this.pivot(w);
            if (c === 'heatmap') {
                return p.series.map(function (s) {
                    return { name: s.name, data: p.categories.map(function (cat, i) { return { x: cat, y: s.data[i] === null ? 0 : s.data[i] }; }) };
                });
            }
            if (c === 'mixed') {
                var tipe = op.tipe || {};
                return p.series.map(function (s) { return { name: s.name, type: tipe[String(s.id)] || 'column', data: s.data }; });
            }
            if (c === 'piramida') {
                // seri pertama (opsi.kiri, default seri pertama = laki-laki) digambar ke kiri: nilai dinegatifkan, label tetap mutlak
                var kiri = op.kiri || (p.series[0] && p.series[0].name);
                return p.series.map(function (s) {
                    return { name: s.name, data: s.name === kiri ? s.data.map(function (v) { return v === null ? null : -v; }) : s.data };
                });
            }
            return p.series.map(function (s) { return { name: s.name, data: s.data }; });
        },
        opsi(w) {
            var vm = this, c = (w.chart || 'line').toLowerCase(), op = this.o(w), satuan = this.satuan(w);
            var fmt = function (v) { return v === null || v === undefined ? '' : vm.angka(v); };
            var fmtSatuan = function (v) { return v === null || v === undefined ? '—' : vm.angka(v) + (satuan ? ' ' + satuan : ''); };
            var o = { tooltip: { y: { formatter: fmtSatuan } } };

            if (c === 'radialbar' || c === 'gauge') {
                var b = this.terakhir(w);
                var val = b.length ? vm.numerik(b[0][vm.kY(w)]) : null;
                var label = b.length ? String(b[0][vm.kSeri(w)] || '') : '';
                var kategori = '';
                (op.kategori || []).some(function (k) { if (val !== null && val <= Number(k.sampai)) { kategori = k.label; return true; } return false; });
                var sub = (b.length && b[0].tahun ? String(b[0].tahun) : '') + (kategori ? ' · ' + kategori : '');
                return {
                    labels: [sub || label],
                    plotOptions: { radialBar: { hollow: { size: '62%' }, track: { strokeWidth: '100%' },
                        dataLabels: { name: { show: true, fontSize: '13px', offsetY: 22 }, value: { show: true, fontSize: '26px', fontWeight: 600, offsetY: -14,
                            formatter: function () { return val === null ? '—' : vm.angka(val) + (satuan ? ' ' + satuan : ''); } } } } },
                    stroke: { lineCap: 'round' },
                    tooltip: { enabled: false },
                };
            }
            if (c === 'donut' || c === 'pie') {
                var rows = this.terakhir(w);
                var labels = rows.map(function (r) { return String(r[vm.kSeri(w)]); });
                if (op.sisa) labels.push(String(op.sisa));
                return { labels: labels, legend: { position: 'bottom' }, dataLabels: { enabled: true, formatter: function (p) { return Math.round(p) + '%'; } },
                    tooltip: { y: { formatter: fmtSatuan } }, stroke: { width: 1 } };
            }
            if (c === 'radar') {
                var pv = this.pivot(w, { x: op.x || 'nama', seri: op.seri || 'tahun' });
                return { xaxis: { categories: pv.categories }, yaxis: { min: 0, max: op.maks ? Number(op.maks) : undefined, tickAmount: 4, labels: { formatter: fmt } },
                    markers: { size: 3 }, fill: { opacity: 0.15 }, stroke: { width: 2 }, tooltip: { y: { formatter: fmtSatuan } } };
            }
            var p = this.pivot(w);
            var horizontal = c === 'piramida' || (!!op.horizontal && (c === 'column' || c === 'stacked' || c === 'stacked100'));
            o.xaxis = { categories: p.categories, title: { text: op.judul_x || '' } };
            o.yaxis = { title: { text: op.judul_y || satuan }, labels: { formatter: fmt }, min: op.min0 ? 0 : (op.ymin !== undefined ? Number(op.ymin) : undefined), max: op.ymax !== undefined ? Number(op.ymax) : undefined, forceNiceScale: true };
            if (op.warna) {
                // warna tetap per nama seri (mis. Laki-laki/Perempuan sama di semua widget)
                var bawaan = ['#5b4fb9', '#2e8b57', '#d9822b', '#b5495b', '#1f7a8c'];
                o.colors = p.series.map(function (s, i) { return op.warna[s.name] || bawaan[i % bawaan.length]; });
            }
            if (c === 'line' || c === 'sparkline') { o.markers = { size: 4 }; }
            if (c === 'area') { o.markers = { size: 3 }; o.fill = { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } }; }
            if (c === 'column' || c === 'stacked' || c === 'stacked100') {
                o.plotOptions = { bar: { columnWidth: '55%', borderRadius: 3 } };
                o.stroke = { width: 0 };
                if (c !== 'column') o.chart = { stacked: true, stackType: c === 'stacked100' ? '100%' : 'normal' };
                if (c === 'stacked100') { o.tooltip = { y: { formatter: fmtSatuan } }; o.yaxis.labels = { formatter: function (v) { return Math.round(v) + '%'; } }; o.yaxis.title = { text: '% dari total' }; }
            }
            if (c === 'piramida') {
                var mutlak = function (v) { return v === null || v === undefined ? '' : vm.angka(Math.abs(v)); };
                o.chart = { stacked: true };
                o.plotOptions = { bar: { barHeight: '85%', borderRadius: 2 } };
                o.stroke = { width: 1, colors: ['transparent'] };
                o.dataLabels = { enabled: false };
                o.tooltip = { shared: false, y: { formatter: function (v) { return v === null || v === undefined ? '—' : mutlak(v) + (satuan ? ' ' + satuan : ''); } } };
                o.yaxis = { title: { text: op.judul_y || '' } };
                o.xaxis.labels = { formatter: mutlak };
            }
            if (horizontal) {
                // Apex bar horizontal: kategori pindah ke sumbu y, nilai ke sumbu x → formatter angka ikut pindah
                o.plotOptions = o.plotOptions || {};
                o.plotOptions.bar = Object.assign({}, o.plotOptions.bar, { horizontal: true, barHeight: (o.plotOptions.bar && o.plotOptions.bar.barHeight) || '70%' });
                if (c !== 'piramida') {
                    var ylab = o.yaxis.labels && o.yaxis.labels.formatter;
                    o.xaxis.labels = { formatter: ylab || fmt };
                    o.xaxis.title = { text: c === 'stacked100' ? '% dari total' : (op.judul_x || op.judul_y || satuan) };
                    o.yaxis = { labels: { maxWidth: 200 } };
                }
                o.yaxis.labels = Object.assign({ maxWidth: 200 }, o.yaxis.labels || {});
            }
            if (c === 'heatmap') {
                var biner = !!op.biner;
                o.plotOptions = { heatmap: { radius: 2, enableShades: !biner, colorScale: biner ? { ranges: [
                    { from: 0, to: 0, color: '#d9d9e3', name: 'kosong' }, { from: 1, to: 1, color: '#5b4fb9', name: 'terisi' }] } : {} } };
                o.stroke = { width: 1 };
                o.yaxis = { labels: { maxWidth: 220 } };
                o.tooltip = { y: { formatter: function (v) { return biner ? (v ? 'terisi' : 'kosong') : fmt(v); } } };
                o.legend = { show: biner };
                o.colors = ['#5b4fb9'];
            }
            if (c === 'mixed') {
                var kanan = (op.sumbu_kanan || []).map(String);
                var kiri = p.series.filter(function (s) { return kanan.indexOf(String(s.id)) < 0; });
                var kan = p.series.filter(function (s) { return kanan.indexOf(String(s.id)) >= 0; });
                var sat = {}; (w.sumber || []).forEach(function (s) { sat[String(s.id)] = s.satuan || ''; });
                var ya = [];
                kiri.forEach(function (s, i) { ya.push({ seriesName: kiri[0].name, show: i === 0, title: { text: sat[String(s.id)] || '' }, labels: { formatter: fmt }, forceNiceScale: true, min: op.min0 ? 0 : undefined }); });
                kan.forEach(function (s, i) { ya.push({ seriesName: kan[0].name, show: i === 0, opposite: true, title: { text: sat[String(s.id)] || '' }, labels: { formatter: fmt }, forceNiceScale: true }); });
                o.yaxis = ya;
                o.stroke = { width: p.series.map(function (s) { return (op.tipe || {})[String(s.id)] === 'line' ? 3 : 0; }), curve: 'straight' };
                o.markers = { size: 4 };
                o.plotOptions = { bar: { columnWidth: '50%', borderRadius: 3 } };
                o.tooltip = { shared: true, intersect: false, y: { formatter: function (v, ctx) {
                    var s = p.series[ctx && ctx.seriesIndex !== undefined ? ctx.seriesIndex : 0];
                    return v === null || v === undefined ? '—' : vm.angka(v) + (s && sat[String(s.id)] ? ' ' + sat[String(s.id)] : ''); } } };
            }
            // pita kategori (mis. kelas IKLH) dan garis dasar (mis. indeks 100)
            var anot = [];
            (op.pita || []).forEach(function (pt, i) {
                anot.push({ y: Number(pt.dari), y2: Number(pt.sampai), borderColor: 'transparent', fillColor: ['#5b4fb9', '#2e8b57', '#d9822b', '#b5495b', '#1f7a8c'][i % 5], opacity: 0.07,
                    label: { text: pt.label, position: 'left', textAnchor: 'start', borderColor: 'transparent', style: { background: 'transparent', color: '#6c757d', fontSize: '11px' } } });
            });
            var garisX = [];
            if (op.garis_dasar !== undefined) {
                var garis = { borderColor: '#6c757d', strokeDashArray: 4,
                    label: { text: op.garis_dasar_label || String(op.garis_dasar), borderColor: 'transparent', style: { background: 'transparent', color: '#6c757d' } } };
                // bar horizontal: garis nilai berdiri tegak (anotasi sumbu x)
                if (horizontal) { garisX.push(Object.assign({ x: Number(op.garis_dasar) }, garis, { label: Object.assign({}, garis.label, { orientation: 'horizontal', position: 'top' }) })); }
                else { anot.push(Object.assign({ y: Number(op.garis_dasar) }, garis, { label: Object.assign({}, garis.label, { position: 'right' }) })); }
            }
            if (anot.length || garisX.length) o.annotations = { yaxis: anot, xaxis: garisX };
            return o;
        },
        // tahun data widget (kolom `tahun`): satu tahun → "2025", beberapa → "2024–2025"
        tahunWidget(w) {
            var t = this.objek(w).map(function (r) { return Number(r.tahun); }).filter(function (x) { return x > 0; });
            if (!t.length) return '';
            var a = Math.min.apply(null, t), b = Math.max.apply(null, t);
            return a === b ? String(b) : a + '–' + b;
        },
        opdSumber(w) {
            var o = (w.sumber || []).map(function (s) { return s.opd; }).filter(function (x, i, a) { return x && a.indexOf(x) === i; });
            return o.join(', ');
        },
        tahunTerakhir(w, id) {
            if (!w.baris || w.chart === 'tabel') return '';
            var vm = this, kx = this.kX(w), ky = this.kY(w), kid = this.kId(w);
            var t = '';
            this.objek(w).forEach(function (r) {
                if (String(r[kid]) !== String(id)) return;
                if (vm.numerik(r[ky]) === null || r[kx] === null || r[kx] === undefined) return;
                if (t === '' || Number(r[kx]) > Number(t)) t = String(r[kx]);
            });
            return t;
        },
    },
};
</script>
