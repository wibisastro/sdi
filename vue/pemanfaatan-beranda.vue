<template>
    <div class="sdi-beranda" v-if="registryOk">
        <div v-if="memuat" class="text-muted py-5 text-center">
            <span class="spinner-border spinner-border-sm me-2" role="status"></span>Memuat dashboard…
        </div>
        <div v-else-if="galat" class="alert alert-danger"><i class="fa fa-times-circle me-1"></i>{{ galat }}</div>
        <div v-else-if="belum" class="sb-kartu sb-kosong">
            <div class="sb-h2">Dashboard belum dibangkitkan</div>
            <div class="sb-ket">Data halaman depan dihitung sekali lalu disimpan. Admin perlu menekan tombol di bawah untuk pertama kali.</div>
            <button v-if="bolehBangkitkan" type="button" class="btn btn-primary mt-2" :disabled="sedang" @click="bangkitkan">
                <span v-if="sedang" class="spinner-border spinner-border-sm me-1"></span>Bangkitkan semua data
            </button>
        </div>

        <template v-else-if="data">
            <!-- 1. HERO -->
            <section v-if="hero" class="sb-hero">
                <div class="sb-hero-bulat" aria-hidden="true"></div>
                <div class="sb-hero-teks">
                    <div class="sb-eyebrow">{{ hero.opsi.eyebrow }}</div>
                    <h1 class="sb-h1">{{ hero.opsi.judul }}</h1>
                    <p class="sb-hero-desk">{{ hero.opsi.deskripsi }}</p>
                    <div class="sb-tombol-baris">
                        <a v-for="t in (hero.opsi.tombol || [])" :key="t.url" :href="t.url" :class="t.utama ? 'sb-tombol-utama' : 'sb-tombol-garis'">
                            {{ t.label }}<i v-if="t.utama" class="fa fa-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="sb-hero-angka">
                    <div class="sb-hero-sel">
                        <div class="sb-hero-lbl">Daftar data terbuka</div>
                        <div class="sb-hero-nilai">{{ angka(hero.r.daftar) }}</div>
                        <div class="sb-hero-lbl">bebas diunduh</div>
                    </div>
                    <div class="sb-hero-sel">
                        <div class="sb-hero-lbl">Produsen data</div>
                        <div class="sb-hero-nilai">{{ angka(hero.r.opd) }}</div>
                        <div class="sb-hero-lbl">perangkat daerah</div>
                    </div>
                    <div class="sb-hero-sel sb-hero-radial">
                        <svg width="64" height="64" viewBox="0 0 100 100" role="img" :aria-label="'Kelengkapan tahun ' + hero.r.tahun_aktif + ' ' + persen(hero.pct)">
                            <circle cx="50" cy="50" r="42" fill="none" stroke="rgba(255,255,255,0.18)" stroke-width="12"></circle>
                            <circle cx="50" cy="50" r="42" fill="none" stroke="#ffffff" stroke-width="12" stroke-linecap="round" :stroke-dasharray="dash(hero.pct)" transform="rotate(-90 50 50)"></circle>
                        </svg>
                        <div>
                            <div class="sb-hero-nilai sb-hero-nilai-kecil">{{ persen(hero.pct, 1) }}</div>
                            <div class="sb-hero-lbl">terisi tahun {{ hero.r.tahun_aktif }}</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PINTU: Satu Data / Satu Peta (#11169) — grafik baru dirender setelah pintu Satu Data dipilih -->
            <nav class="sb-pintu-grid" :class="{ 'sb-pintu-ringkas': pintu }" aria-label="Pilih layanan">
                <button type="button" class="sb-kartu sb-pintu" :class="{ 'sb-pintu-aktif': pintu === 'data' }" :aria-pressed="pintu === 'data' ? 'true' : 'false'" @click="pilihPintu(pintu === 'data' ? '' : 'data')">
                    <span class="sb-pintu-ikon" aria-hidden="true"><i class="fa fa-bar-chart"></i></span>
                    <span class="sb-pintu-teks">
                        <span class="sb-pintu-judul">Satu Data</span>
                        <span v-if="!pintu" class="sb-pintu-ket">{{ satuData.keterangan }}</span>
                    </span>
                    <span class="sb-pintu-aksi" aria-hidden="true"><i :class="pintu === 'data' ? 'fa fa-chevron-up' : 'fa fa-arrow-right'"></i></span>
                </button>
                <a v-if="satuPeta.url" :href="satuPeta.url" class="sb-kartu sb-pintu">
                    <span class="sb-pintu-ikon" aria-hidden="true"><i class="fa fa-map-o"></i></span>
                    <span class="sb-pintu-teks">
                        <span class="sb-pintu-judul">Satu Peta</span>
                        <span v-if="!pintu" class="sb-pintu-ket">{{ satuPeta.keterangan }}</span>
                    </span>
                    <span class="sb-pintu-aksi" aria-hidden="true"><i class="fa fa-arrow-right"></i></span>
                </a>
                <div v-else class="sb-kartu sb-pintu sb-pintu-nanti" aria-disabled="true">
                    <span class="sb-pintu-ikon" aria-hidden="true"><i class="fa fa-map-o"></i></span>
                    <span class="sb-pintu-teks">
                        <span class="sb-pintu-judul">Satu Peta <span class="sb-chip sb-netral">segera hadir</span></span>
                        <span v-if="!pintu" class="sb-pintu-ket">{{ satuPeta.keterangan }}</span>
                    </span>
                </div>
            </nav>

            <!-- 2.. BAGIAN -->
            <template v-if="pintu === 'data'">
            <section v-for="b in bagian" :key="b.judul" class="sb-bagian">
                <div class="sb-bagian-kepala">
                    <div>
                        <h2 class="sb-h2">{{ b.judul }}</h2>
                        <div class="sb-ket" v-if="b.ket">{{ b.ket }}</div>
                    </div>
                    <a v-if="b.tautan" :href="b.tautan.url" class="sb-tautan">{{ b.tautan.label }} →</a>
                </div>
                <div class="sb-baris">
                    <div v-for="w in b.widget" :key="w.slug" :class="'sb-sel sb-l' + (w.lebar || 12)">

                        <div v-if="w.galat" class="sb-kartu"><div class="alert alert-warning mb-0 small">Widget "{{ w.judul }}" gagal: {{ w.galat }}</div></div>

                        <!-- KPI IKU -->
                        <div v-else-if="w.chart === 'kpi'" class="sb-kpi-grid">
                            <a v-for="k in kpi(w)" :key="k.id" :href="b.tautan ? b.tautan.url : '#'" class="sb-kartu sb-kpi">
                                <div class="sb-kpi-nama" :title="k.nama + ' — ' + k.opd">{{ k.nama }}</div>
                                <div class="sb-kpi-nilai-baris">
                                    <span class="sb-kpi-nilai">{{ k.nilai === null ? '—' : angka(k.nilai) }}</span>
                                    <span class="sb-ket">{{ k.satuan }}</span>
                                </div>
                                <div class="sb-kpi-delta" v-if="k.nilai !== null">
                                    <span :class="'sb-chip ' + k.kelas" :title="k.judulDelta">{{ k.panah }} <template v-if="k.delta !== null">{{ angka(Math.abs(k.delta)) }}</template></span>
                                    <span class="sb-ket">{{ k.tahun }}</span>
                                </div>
                                <svg v-if="k.titik" viewBox="0 0 100 30" preserveAspectRatio="none" class="sb-spark" aria-hidden="true">
                                    <polyline :points="k.titik" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"></polyline>
                                </svg>
                                <div class="sb-basi" v-if="k.nilai === null">Belum ada data</div>
                                <div class="sb-basi" v-else-if="k.tahun < data.tahun_aktif">Belum ada data {{ data.tahun_aktif }}</div>
                            </a>
                        </div>

                        <!-- KOLOM PER TAHUN -->
                        <div v-else-if="w.chart === 'kolom_tahun'" class="sb-kartu">
                            <div class="sb-judul-kartu">{{ w.judul }}</div>
                            <div class="sb-kolom-wadah">
                                <div v-for="t in kolomTahun(w)" :key="t.tahun" class="sb-kolom">
                                    <div class="sb-kolom-pct">{{ persen(t.pct) }}</div>
                                    <div class="sb-kolom-batang" :class="{ 'sb-aktif': t.aktif }" :style="{ height: Math.max(4, t.pct * 1.2) + 'px' }" :title="angka(t.terisi) + ' daftar data terisi'"></div>
                                    <div class="sb-ket">{{ t.tahun }}</div>
                                </div>
                            </div>
                            <div class="sb-catatan" v-if="w.catatan">{{ w.catatan }}</div>
                        </div>

                        <!-- BAR OPD -->
                        <div v-else-if="w.chart === 'barh'" class="sb-kartu">
                            <div class="sb-kepala-kartu">
                                <div class="sb-judul-kartu">{{ w.judul.replace('tahun aktif', data.tahun_aktif) }}</div>
                                <div class="sb-toggle" role="group" aria-label="Urutan OPD">
                                    <button type="button" :class="{ 'sb-on': urut === 'rendah' }" :aria-pressed="urut === 'rendah' ? 'true' : 'false'" @click="urut = 'rendah'">{{ w.opsi.label_rendah || 'Terendah' }}</button>
                                    <button type="button" :class="{ 'sb-on': urut === 'tinggi' }" :aria-pressed="urut === 'tinggi' ? 'true' : 'false'" @click="urut = 'tinggi'">{{ w.opsi.label_tinggi || 'Tertinggi' }}</button>
                                </div>
                            </div>
                            <div class="sb-barh-daftar">
                                <div v-for="o in barh(w)" :key="o.nama" class="sb-barh">
                                    <div class="sb-barh-label"><span class="sb-potong" :title="o.nama + ' — ' + angka(o.terisi) + ' dari ' + angka(o.daftar)">{{ o.nama }}</span><b>{{ persen(o.pct) }}</b></div>
                                    <div class="sb-barh-trek"><div class="sb-barh-isi" :style="{ width: o.pct + '%', background: o.warna }"></div></div>
                                </div>
                            </div>
                        </div>

                        <!-- STATUS -->
                        <div v-else-if="w.chart === 'status'" class="sb-kartu">
                            <div class="sb-judul-kartu">{{ w.judul.replace('tahun aktif', data.tahun_aktif) }}</div>
                            <div class="sb-status-batang">
                                <div v-for="s in status(w).baris" :key="s.kode" :style="{ flex: s.n + ' 1 0', background: s.warna }" :title="s.label + ': ' + angka(s.n)"></div>
                            </div>
                            <div class="sb-status-legenda">
                                <div v-for="s in status(w).baris" :key="s.kode" class="sb-status-item">
                                    <span class="sb-status-titik" :style="{ background: s.warna }" aria-hidden="true"></span>
                                    <span class="flex-grow-1">{{ s.label }}</span>
                                    <b>{{ angka(s.n) }}</b>
                                    <span class="sb-ket sb-status-pct">{{ persen(s.pct, 1) }}</span>
                                </div>
                            </div>
                            <div class="sb-catatan">Dari {{ angka(status(w).total) }} daftar data yang sudah diajukan untuk tahun {{ data.tahun_aktif }}. {{ w.catatan }}</div>
                        </div>

                        <!-- TREEMAP URUSAN -->
                        <div v-else-if="w.chart === 'treemap'" class="sb-treemap-wadah">
                            <div class="sb-kartu sb-treemap-kartu">
                                <div class="sb-treemap">
                                    <a v-for="u in treemap(w).kotak" :key="u.nama" :href="w.opsi.tautan_dasar || '#'" class="sb-ubin-urusan"
                                       :style="{ flex: u.daftar + ' 1 ' + Math.max(110, Math.sqrt(u.daftar) * 9) + 'px', background: u.bg, color: u.fg }"
                                       :title="u.nama + ': ' + angka(u.daftar) + ' daftar data, ' + persen(u.pct) + ' terisi'">
                                        <span class="sb-ubin-urusan-nama">{{ u.nama }}</span>
                                        <span class="sb-ubin-urusan-angka">{{ angka(u.daftar) }} · {{ persen(u.pct) }}</span>
                                    </a>
                                </div>
                            </div>
                            <div class="sb-kartu sb-treemap-top">
                                <div class="sb-judul-kartu">Urusan dengan data terbanyak</div>
                                <div v-for="(u, i) in treemap(w).top" :key="u.nama" class="sb-top-item">
                                    <span class="sb-top-no">{{ i + 1 }}</span>
                                    <div class="sb-top-teks">
                                        <span class="sb-potong fw-semibold">{{ u.nama }}</span>
                                        <span class="sb-ket">{{ angka(u.daftar) }} daftar data · {{ persen(u.pct) }} terisi</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BULANAN -->
                        <div v-else-if="w.chart === 'bulanan'" class="sb-kartu">
                            <div class="sb-judul-kartu">{{ w.judul }}</div>
                            <apex-chart type="area" :series="bulanan(w).series" :options="bulanan(w).options" :height="w.tinggi || 220"></apex-chart>
                            <div class="sb-catatan">
                                <template v-if="bulanan(w).puncak">Puncak: <b>{{ bulanan(w).puncak }}</b>. </template>{{ w.catatan }}
                            </div>
                        </div>

                        <!-- DAFTAR TERAKHIR -->
                        <div v-else-if="w.chart === 'daftar'" class="sb-kartu">
                            <div class="sb-judul-kartu">{{ w.judul }}</div>
                            <div v-if="!daftar(w).length" class="sb-ket">Belum ada pembaruan dalam 12 bulan terakhir.</div>
                            <a v-for="r in daftar(w)" :key="r.id" :href="(w.opsi.tautan_dasar || '/sdi/dcat/index') + '/' + r.id" class="sb-daftar-item">
                                <span class="sb-daftar-nama">{{ r.nama }}</span>
                                <span class="sb-ket">{{ r.opd }} · tahun {{ r.tahun }} · {{ tanggal(r.waktu) }}</span>
                            </a>
                        </div>

                        <!-- POPULER (#11171): paling dilihat & diunduh -->
                        <div v-else-if="w.chart === 'populer'" class="sb-kartu">
                            <div class="sb-judul-kartu">{{ w.judul }}</div>
                            <div v-if="!populer(w).length" class="sb-ket">{{ (w.opsi && w.opsi.kosong) || 'Belum ada catatan akses.' }}</div>
                            <ol v-else class="sb-populer">
                                <li v-for="r in populer(w)" :key="r.id">
                                    <a :href="(w.opsi.tautan_dasar || '/sdi/dcat/index') + '/' + r.id" class="sb-daftar-item">
                                        <span class="sb-daftar-nama">{{ r.nama }}</span>
                                        <span class="sb-ket">{{ r.opd }}</span>
                                    </a>
                                    <span class="sb-populer-angka" :title="'Dilihat ' + angka(r.dilihat) + ' kali, diunduh ' + angka(r.diunduh) + ' kali'">
                                        <span><i class="fa fa-eye" aria-hidden="true"></i> {{ angka(r.dilihat) }}</span>
                                        <span><i class="fa fa-download" aria-hidden="true"></i> {{ angka(r.diunduh) }}</span>
                                    </span>
                                </li>
                            </ol>
                            <div v-if="w.catatan" class="sb-catatan">{{ w.catatan }}</div>
                        </div>

                        <!-- UBIN TEMA -->
                        <div v-else-if="w.chart === 'ubin'" class="sb-ubin-grid">
                            <a v-for="t in ubin(w)" :key="t.slug" :href="'/sdi/pemanfaatan/index/' + t.slug" class="sb-kartu sb-ubin">
                                <span class="sb-ubin-ikon" aria-hidden="true"><i :class="t.ikon"></i></span>
                                <span class="sb-ubin-teks">
                                    <span class="sb-ubin-judul">{{ t.judul }}</span>
                                    <span class="sb-ket">{{ t.ringkas }}</span>
                                </span>
                                <span class="sb-ubin-nilai">
                                    <span class="sb-ubin-angka">{{ t.nilai }}</span>
                                    <span class="sb-ket">{{ t.tahun }}</span>
                                </span>
                            </a>
                        </div>

                    </div>
                </div>
            </section>
            </template>

            <!-- KAKI -->
            <footer class="sb-kaki">
                <div>
                    <div>Data per {{ tanggal(data.snapshot && data.snapshot.dibuat_pada, true) }} · dihitung dari daftar data bersifat Terbuka di portal SDI {{ data.kabupaten }}.</div>
                    <div>Tahun tanpa nilai ditampilkan kosong, bukan nol, agar kekurangan data terlihat.</div>
                </div>
                <button v-if="bolehBangkitkan" type="button" class="sb-tombol-admin" :disabled="sedang" @click="bangkitkan" title="Hitung ulang data beranda dan semua tema Pemanfaatan (hanya admin)">
                    <span v-if="sedang" class="spinner-border spinner-border-sm me-1"></span>Bangkitkan ulang semua data
                </button>
            </footer>
        </template>
    </div>
</template>
<script>
/**
 * pemanfaatan-beranda — dashboard halaman depan /sdi (#11158; rencana/sdi-pemanfaatan-kueri-chart.md §11, mockup §11.1b).
 * Data = snapshot JSON statis tema registry `beranda` (GET {getUrl}/data/beranda). Tiap widget dirender menurut `chart`:
 *   hero | kpi (+ sparkline dari widget opsi.sparkline) | data (tak dirender) | kolom_tahun | barh | status | treemap |
 *   bulanan (ApexCharts area) | daftar | populer (#11171: id, nama, opd, dilihat, diunduh) | ubin (opsi.sumber = slug widget kpi, opsi.peta id→slug tema)
 * Widget dengan opsi.bagian memulai bagian baru (judul + keterangan); widget sesudahnya tanpa opsi.bagian ikut bagian itu.
 * Admin/webmaster: tombol "Bangkitkan ulang semua data" (POST cmd=bangkitkan tema=semua; server memeriksa role).
 * Dua pintu (#11169): di bawah hero hanya ada pilihan "Satu Data" dan "Satu Peta"; bagian grafik baru dirender setelah
 * Satu Data dipilih (hash #satu-data, jadi tombol kembali browser menutupnya lagi). Tautan & keterangan pintu dari opsi
 * widget hero: satu_data {keterangan}, satu_peta {url, keterangan}; url kosong → kartu "segera hadir".
 */
module.exports = {
    name: 'pemanfaatan-beranda',
    components: {
        'apex-chart': httpVueLoader('/sdi/vue/apex-chart.vue'),
    },
    props: {
        temaList: { type: Array, default: function () { return []; } },
        registryOk: { type: Boolean, default: true },
        bolehBangkitkan: { type: Boolean, default: false },
        getUrl: { type: String, default: '/sdi/pemanfaatan' },
        tema: { type: String, default: 'beranda' },
    },
    data() {
        return { data: null, memuat: false, galat: '', belum: false, sedang: false, urut: 'rendah', pintu: '' };
    },
    mounted() {
        this.sinkronPintu();
        window.addEventListener('hashchange', this.sinkronPintu);
        if (this.registryOk) { this.muat(); }
    },
    beforeUnmount() {
        window.removeEventListener('hashchange', this.sinkronPintu);
    },
    computed: {
        satuData() {
            var o = (this.hero && this.hero.opsi.satu_data) || {};
            return { keterangan: o.keterangan || 'Indikator pembangunan, kelengkapan data, dan daftar data perangkat daerah.' };
        },
        satuPeta() {
            var o = (this.hero && this.hero.opsi.satu_peta) || {};
            return { url: o.url || '', keterangan: o.keterangan || 'Peta tematik dan data spasial wilayah.' };
        },
        widgetPeta() {
            var m = {};
            ((this.data && this.data.widget) || []).forEach(function (w) { m[w.slug] = w; });
            return m;
        },
        hero() {
            var w = ((this.data && this.data.widget) || []).filter(function (x) { return x.chart === 'hero' && !x.galat; })[0];
            if (!w) return null;
            var r = this.objek(w)[0] || {};
            var pct = r.daftar ? (Number(r.terisi) / Number(r.daftar)) * 100 : 0;
            return { opsi: w.opsi || {}, r: r, pct: pct };
        },
        bagian() {
            var out = [], kini = null;
            ((this.data && this.data.widget) || []).forEach(function (w) {
                if (w.chart === 'hero' || w.chart === 'data') return;
                var o = w.opsi || {};
                if (o.bagian || !kini) {
                    kini = { judul: o.bagian || w.judul, ket: o.bagian_ket || '', tautan: o.tautan || null, widget: [] };
                    out.push(kini);
                }
                kini.widget.push(w);
            });
            return out;
        },
    },
    methods: {
        // ------------------------------------------------------------ pintu
        sinkronPintu() {
            this.pintu = window.location.hash === '#satu-data' ? 'data' : '';
        },
        pilihPintu(p) {
            this.pintu = p;
            if (p === 'data') { window.location.hash = 'satu-data'; }
            else if (window.location.hash) { history.pushState('', document.title, window.location.pathname + window.location.search); }
        },
        // ------------------------------------------------------------ data
        muat() {
            var vm = this;
            vm.memuat = true; vm.galat = ''; vm.belum = false;
            axios.get(vm.getUrl + '/data/' + encodeURIComponent(vm.tema), { headers: { Accept: 'application/json' } })
                .then(function (res) {
                    var d = res.data || {};
                    if (!d.ok) { vm.galat = d.notification || d.sebab || 'Data beranda tidak tersedia.'; return; }
                    vm.data = d;
                })
                .catch(function (e) {
                    var r = e && e.response && e.response.data ? e.response.data : null;
                    if (r && r.kode === 'SnapshotBelumAda') { vm.belum = true; return; }
                    vm.galat = (r && (r.notification || r.sebab)) || (e && e.message) || 'Gagal mengambil data.';
                })
                .finally(function () { vm.memuat = false; });
        },
        bangkitkan() {
            var vm = this;
            if (!window.confirm('Hitung ulang data beranda dan semua tema Pemanfaatan dari basis data? Proses bisa memakan waktu sekitar satu menit.')) return;
            vm.sedang = true;
            axios.post(vm.getUrl, { cmd: 'bangkitkan', tema: 'semua' }, { headers: { Accept: 'application/json' } })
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
        objek(w) {
            var kolom = (w && w.kolom) || [];
            return ((w && w.baris) || []).map(function (r) {
                var o = {};
                kolom.forEach(function (k, i) { o[k] = r[i]; });
                return o;
            });
        },
        num(v) {
            if (v === null || v === undefined || v === '') return null;
            var n = typeof v === 'number' ? v : Number(String(v).replace(',', '.'));
            return isNaN(n) ? null : n;
        },
        angka(v) {
            var n = this.num(v);
            return n === null ? '—' : n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        },
        persen(v, d) {
            var n = this.num(v);
            return n === null ? '—' : n.toLocaleString('id-ID', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }) + '%';
        },
        dash(pct) {
            var k = 2 * Math.PI * 42;
            return ((Math.max(0, Math.min(100, pct || 0)) / 100) * k).toFixed(1) + ' ' + k.toFixed(1);
        },
        tanggal(iso, jam) {
            if (!iso) return '—';
            var d = new Date(String(iso).replace(' ', 'T'));
            if (isNaN(d.getTime())) return String(iso);
            var o = { day: 'numeric', month: 'short', year: 'numeric' };
            if (jam) { o.hour = '2-digit'; o.minute = '2-digit'; }
            return d.toLocaleString('id-ID', o);
        },
        // ------------------------------------------------------------ widget
        kpi(w) {
            var vm = this, op = w.opsi || {};
            var turun = (op.turun_baik || []).map(String);
            var deret = op.sparkline ? this.objek(this.widgetPeta[op.sparkline]) : [];
            var ta = Number(this.data.tahun_aktif) || new Date().getFullYear();
            return this.objek(w).map(function (r) {
                var nilai = vm.num(r.nilai), delta = vm.num(r.delta);
                var tb = w.polaritas === 'turun_baik' || turun.indexOf(String(r.id)) >= 0;
                var baik = (delta === null || delta === 0) ? null : ((delta > 0) !== tb);
                var seri = deret.filter(function (x) { return String(x.id) === String(r.id) && vm.num(x[op.sparkline_y || 'nilai']) !== null; })
                    .map(function (x) { return [Number(x.tahun), vm.num(x[op.sparkline_y || 'nilai'])]; });
                var titik = '';
                if (seri.length > 1) {
                    var v = seri.map(function (p) { return p[1]; }), mn = Math.min.apply(null, v), mx = Math.max.apply(null, v), rg = (mx - mn) || 1;
                    var t0 = Math.min.apply(null, seri.map(function (p) { return p[0]; })), t1 = Math.max(ta, t0 + 1);
                    titik = seri.map(function (p) { return (((p[0] - t0) / (t1 - t0)) * 100).toFixed(1) + ',' + (26 - ((p[1] - mn) / rg) * 22).toFixed(1); }).join(' ');
                }
                return {
                    id: r.id, nama: r.nama, opd: r.opd || '', satuan: r.satuan || '', tahun: r.tahun, nilai: nilai, delta: delta,
                    panah: delta === null ? '•' : (delta > 0 ? '▲' : (delta < 0 ? '▼' : '•')),
                    kelas: baik === null ? 'sb-netral' : (baik ? 'sb-baik' : 'sb-buruk'),
                    judulDelta: tb ? 'Indikator ini makin kecil makin baik' : 'Indikator ini makin besar makin baik',
                    titik: titik,
                };
            });
        },
        kolomTahun(w) {
            var vm = this, ta = Number(this.data.tahun_aktif);
            return this.objek(w).map(function (r) { return { tahun: r.tahun, pct: vm.num(r.nilai) || 0, terisi: r.terisi, aktif: Number(r.tahun) === ta }; });
        },
        barh(w) {
            var vm = this, n = Number((w.opsi || {}).n || 6), urut = this.urut;
            var b = this.objek(w).map(function (r) { return { nama: r.nama || '(tanpa OPD)', daftar: r.daftar, terisi: r.terisi, pct: vm.num(r.nilai) || 0 }; });
            b.sort(function (a, c) { return urut === 'rendah' ? (a.pct - c.pct || c.daftar - a.daftar) : (c.pct - a.pct || c.daftar - a.daftar); });
            return b.slice(0, n).map(function (o) { o.warna = o.pct < 50 ? '#c4622d' : (o.pct < 80 ? '#8f86d6' : '#352c78'); return o; });
        },
        status(w) {
            var vm = this, op = w.opsi || {}, lbl = op.label || {}, wr = op.warna || {};
            var rows = this.objek(w).map(function (r) { return { kode: r.nama, label: lbl[r.nama] || r.nama, n: vm.num(r.nilai) || 0, warna: wr[r.nama] || '#8f86d6' }; });
            var total = rows.reduce(function (a, r) { return a + r.n; }, 0);
            rows.forEach(function (r) { r.pct = total ? r.n / total * 100 : 0; });
            return { baris: rows, total: total };
        },
        bersihUrusan(nama) {
            var s = String(nama || '').replace(/[^\x20-\x7E]/g, ' ').replace(/\s+/g, ' ').trim();
            s = s.replace(/^urusan pemerintahan bidang\s+/i, '');
            if (s === s.toUpperCase()) {
                var kecil = ['dan', 'serta', 'atau', 'di', 'ke', 'dari'];
                s = s.toLowerCase().split(' ').map(function (k, i) { return (i && kecil.indexOf(k) >= 0) ? k : k.charAt(0).toUpperCase() + k.slice(1); }).join(' ');
            }
            return s || 'Belum diberi urusan';
        },
        treemap(w) {
            var vm = this, n = Number((w.opsi || {}).n || 15), peta = {};
            this.objek(w).forEach(function (r) {
                var k = vm.bersihUrusan(r.nama);
                if (!peta[k]) peta[k] = { nama: k, daftar: 0, terisi: 0 };
                peta[k].daftar += Number(r.daftar) || 0;
                peta[k].terisi += Number(r.terisi) || 0;
            });
            var semua = Object.keys(peta).map(function (k) { return peta[k]; }).sort(function (a, b) { return b.daftar - a.daftar; });
            var kotak = semua.slice(0, n), sisa = semua.slice(n);
            if (sisa.length) {
                kotak.push(sisa.reduce(function (a, u) { a.daftar += u.daftar; a.terisi += u.terisi; return a; }, { nama: 'Urusan lainnya (' + sisa.length + ')', daftar: 0, terisi: 0, lain: true }));
            }
            kotak.forEach(function (u) {
                u.pct = u.daftar ? u.terisi / u.daftar * 100 : 0;
                if (u.pct >= 90) { u.bg = '#352c78'; u.fg = '#ffffff'; }
                else if (u.pct >= 75) { u.bg = '#5b4fb9'; u.fg = '#ffffff'; }
                else if (u.pct >= 50) { u.bg = '#a9a1df'; u.fg = '#1d2130'; }
                else { u.bg = '#e4e1f5'; u.fg = '#1d2130'; }
            });
            var top = semua.filter(function (u) { return u.nama !== 'Belum diberi urusan'; }).slice(0, 5);
            top.forEach(function (u) { u.pct = u.daftar ? u.terisi / u.daftar * 100 : 0; });
            return { kotak: kotak, top: top };
        },
        bulanan(w) {
            var vm = this, peta = {};
            this.objek(w).forEach(function (r) { peta[String(r.bulan)] = vm.num(r.nilai) || 0; });
            var akhir = new Date(String((this.data.snapshot && this.data.snapshot.dibuat_pada) || new Date().toISOString()).replace(' ', 'T'));
            if (isNaN(akhir.getTime())) akhir = new Date();
            var nama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            var cat = [], val = [], puncak = null;
            for (var i = 11; i >= 0; i--) {
                var d = new Date(akhir.getFullYear(), akhir.getMonth() - i, 1);
                var k = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
                var v = peta[k] || 0;
                cat.push(nama[d.getMonth()] + (d.getMonth() === 0 || i === 11 ? ' ' + String(d.getFullYear()).slice(2) : ''));
                val.push(v);
                if (!puncak || v > puncak.v) puncak = { v: v, l: nama[d.getMonth()] + ' ' + d.getFullYear() };
            }
            return {
                series: [{ name: 'Nilai diperbarui', data: val }],
                options: {
                    xaxis: { categories: cat },
                    yaxis: { min: 0, labels: { formatter: function (v) { return vm.angka(Math.round(v)); } } },
                    stroke: { width: 2.5, curve: 'straight' },
                    fill: { type: 'gradient', gradient: { opacityFrom: 0.3, opacityTo: 0.04 } },
                    markers: { size: 3 },
                    tooltip: { y: { formatter: function (v) { return vm.angka(v) + ' nilai'; } } },
                    colors: ['#5b4fb9'],
                },
                puncak: puncak && puncak.v ? puncak.l + ', ' + vm.angka(puncak.v) + ' nilai' : '',
            };
        },
        populer(w) {
            var n = Number((w.opsi || {}).n || 10);
            return this.objek(w).slice(0, n).map(function (r) {
                return { id: r.id, nama: r.nama, opd: r.opd || '', dilihat: Number(r.dilihat) || 0, diunduh: Number(r.diunduh) || 0 };
            });
        },
        daftar(w) {
            var n = Number((w.opsi || {}).n || 6), peta = {}, urut = [];
            this.objek(w).forEach(function (r) {
                if (!peta[r.id]) { peta[r.id] = { id: r.id, nama: r.nama, opd: r.opd || '', waktu: r.waktu, tahun: [] }; urut.push(r.id); }
                if (peta[r.id].tahun.indexOf(r.tahun) < 0) peta[r.id].tahun.push(r.tahun);
            });
            return urut.slice(0, n).map(function (id) {
                var x = peta[id];
                var t = x.tahun.map(Number).sort();
                x.tahun = t.length > 1 ? t[0] + '–' + t[t.length - 1] : String(t[0]);
                return x;
            });
        },
        ubin(w) {
            var vm = this, op = w.opsi || {}, peta = op.peta || {}, nilai = {};
            this.objek(this.widgetPeta[op.sumber]).forEach(function (r) {
                var slug = peta[String(r.id)];
                if (slug && vm.num(r.nilai) !== null) nilai[slug] = { nilai: vm.angka(r.nilai) + (r.satuan === '%' || r.satuan === 'Persen' ? '%' : ''), tahun: String(r.tahun) };
            });
            if (op.iku) nilai.iku = { nilai: op.iku.nilai, tahun: op.iku.tahun };
            return (this.temaList || []).map(function (t) {
                var v = nilai[t.slug] || { nilai: '—', tahun: 'belum ada data' };
                return { slug: t.slug, judul: t.judul, ringkas: t.ringkas, ikon: t.ikon, nilai: v.nilai, tahun: v.tahun };
            });
        },
    },
};
</script>
<style>
.sdi-beranda { --sb-ungu: #352c78; --sb-ungu2: #5b4fb9; --sb-ungu-muda: #efedf9; display: flex; flex-direction: column; gap: 28px; font-variant-numeric: tabular-nums; padding-bottom: 24px; }
.sdi-beranda .sb-kartu { background: var(--bs-body-bg, #fff); border: 1px solid var(--bs-border-color, #e3e5ee); border-radius: 14px; padding: 18px; display: flex; flex-direction: column; gap: 12px; color: inherit; text-decoration: none; height: 100%; box-sizing: border-box; }
.sdi-beranda .sb-ket { font-size: 12.5px; color: var(--bs-secondary-color, #5b6070); }
.sdi-beranda .sb-catatan { font-size: 12px; color: var(--bs-secondary-color, #5b6070); line-height: 1.5; }
.sdi-beranda .sb-h1 { margin: 0; font-size: 32px; line-height: 1.15; font-weight: 800; max-width: 620px; color: #fff; }
.sdi-beranda .sb-h2 { margin: 0; font-size: 20px; font-weight: 800; }
.sdi-beranda .sb-judul-kartu { font-size: 15px; font-weight: 700; }
.sdi-beranda .sb-kosong { align-items: flex-start; }
.sdi-beranda .sb-potong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
/* hero */
.sdi-beranda .sb-hero { background: var(--sb-ungu); color: #fff; border-radius: 20px; padding: 32px; display: flex; flex-wrap: wrap; gap: 28px; align-items: center; position: relative; overflow: hidden; }
.sdi-beranda .sb-hero-bulat { position: absolute; right: -80px; top: -110px; width: 320px; height: 320px; border-radius: 50%; border: 48px solid rgba(255,255,255,0.06); }
.sdi-beranda .sb-hero-teks { flex: 999 1 420px; min-width: 0; position: relative; display: flex; flex-direction: column; gap: 12px; }
.sdi-beranda .sb-eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #cfcbe9; }
.sdi-beranda .sb-hero-desk { margin: 0; font-size: 15px; line-height: 1.55; color: #dedbf0; max-width: 560px; }
.sdi-beranda .sb-tombol-baris { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 6px; }
.sdi-beranda .sb-tombol-utama, .sdi-beranda .sb-tombol-garis { display: inline-flex; align-items: center; min-height: 44px; padding: 0 20px; border-radius: 10px; font-weight: 700; font-size: 14px; text-decoration: none; }
.sdi-beranda .sb-tombol-utama { background: #fff; color: var(--sb-ungu); }
.sdi-beranda .sb-tombol-utama:hover { background: #ecebf7; color: var(--sb-ungu); }
.sdi-beranda .sb-tombol-garis { border: 1.5px solid rgba(255,255,255,.55); color: #fff; font-weight: 600; }
.sdi-beranda .sb-tombol-garis:hover { background: rgba(255,255,255,.1); color: #fff; }
.sdi-beranda .sb-hero-angka { flex: 1 1 460px; min-width: 0; position: relative; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
.sdi-beranda .sb-hero-sel { background: rgba(255,255,255,.09); border-radius: 14px; padding: 16px; display: flex; flex-direction: column; gap: 4px; }
.sdi-beranda .sb-hero-radial { flex-direction: row; align-items: center; gap: 12px; }
.sdi-beranda .sb-hero-lbl { font-size: 12px; color: #cfcbe9; }
.sdi-beranda .sb-hero-nilai { font-size: 34px; font-weight: 800; line-height: 1.05; }
.sdi-beranda .sb-hero-nilai-kecil { font-size: 26px; }
/* pintu Satu Data / Satu Peta */
.sdi-beranda .sb-pintu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; }
.sdi-beranda .sb-pintu { flex-direction: row; align-items: center; gap: 18px; padding: 26px; min-height: 132px; text-align: left; font: inherit; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
.sdi-beranda .sb-pintu:hover { border-color: var(--sb-ungu2); box-shadow: 0 4px 18px rgba(53,44,120,.10); }
.sdi-beranda .sb-pintu:focus-visible { outline: 3px solid var(--sb-ungu2); outline-offset: 2px; }
.sdi-beranda .sb-pintu-aktif { border-color: var(--sb-ungu2); background: var(--sb-ungu-muda); }
.sdi-beranda .sb-pintu-nanti { cursor: default; opacity: .78; }
.sdi-beranda .sb-pintu-nanti:hover { border-color: var(--bs-border-color, #e3e5ee); box-shadow: none; }
.sdi-beranda .sb-pintu-ikon { flex: 0 0 auto; width: 60px; height: 60px; border-radius: 16px; background: var(--sb-ungu-muda); color: var(--sb-ungu); display: inline-flex; align-items: center; justify-content: center; font-size: 26px; }
.sdi-beranda .sb-pintu-aktif .sb-pintu-ikon { background: var(--sb-ungu); color: #fff; }
.sdi-beranda .sb-pintu-teks { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; gap: 6px; }
.sdi-beranda .sb-pintu-judul { font-size: 22px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.sdi-beranda .sb-pintu-ket { font-size: 13.5px; color: var(--bs-secondary-color, #5b6070); line-height: 1.45; }
.sdi-beranda .sb-pintu-aksi { flex: 0 0 auto; color: var(--sb-ungu2); font-size: 18px; }
.sdi-beranda .sb-pintu-ringkas .sb-pintu { min-height: 0; padding: 14px 18px; }
.sdi-beranda .sb-pintu-ringkas .sb-pintu-ikon { width: 40px; height: 40px; border-radius: 12px; font-size: 18px; }
.sdi-beranda .sb-pintu-ringkas .sb-pintu-judul { font-size: 17px; }
/* bagian */
.sdi-beranda .sb-bagian { display: flex; flex-direction: column; gap: 14px; }
.sdi-beranda .sb-bagian-kepala { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 8px; }
.sdi-beranda .sb-tautan { font-size: 14px; font-weight: 600; text-decoration: none; min-height: 44px; display: inline-flex; align-items: center; }
.sdi-beranda .sb-baris { display: flex; flex-wrap: wrap; gap: 12px; }
.sdi-beranda .sb-sel { min-width: 0; flex: 1 1 100%; }
.sdi-beranda .sb-l4 { flex: 1 1 320px; } .sdi-beranda .sb-l5 { flex: 1 1 360px; } .sdi-beranda .sb-l6 { flex: 1 1 420px; }
.sdi-beranda .sb-l7 { flex: 999 1 520px; } .sdi-beranda .sb-l8 { flex: 999 1 560px; }
/* kpi */
.sdi-beranda .sb-kpi-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(168px, 1fr)); gap: 12px; }
.sdi-beranda .sb-kpi { padding: 14px 14px 10px; gap: 6px; }
.sdi-beranda .sb-kpi:hover { border-color: var(--sb-ungu2); }
.sdi-beranda .sb-kpi-nama { font-size: 12.5px; font-weight: 600; color: var(--bs-secondary-color, #5b6070); line-height: 1.3; min-height: 33px; }
.sdi-beranda .sb-kpi-nilai-baris { display: flex; align-items: baseline; gap: 5px; }
.sdi-beranda .sb-kpi-nilai { font-size: 26px; font-weight: 800; line-height: 1; }
.sdi-beranda .sb-kpi-delta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 12px; }
.sdi-beranda .sb-chip { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-weight: 700; }
.sdi-beranda .sb-baik { background: #e6f3ec; color: #1b6e47; } .sdi-beranda .sb-buruk { background: #fbeae3; color: #a3401b; } .sdi-beranda .sb-netral { background: #eef0f5; color: #5b6070; }
.sdi-beranda .sb-spark { width: 100%; height: 30px; display: block; color: var(--sb-ungu2); }
.sdi-beranda .sb-basi { font-size: 11.5px; color: #8a4b12; font-weight: 600; }
/* kolom tahun */
.sdi-beranda .sb-kolom-wadah { display: flex; align-items: flex-end; gap: 10px; height: 170px; padding-top: 8px; }
.sdi-beranda .sb-kolom { flex: 1 1 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 6px; height: 100%; }
.sdi-beranda .sb-kolom-pct { font-size: 11.5px; font-weight: 700; }
.sdi-beranda .sb-kolom-batang { width: 100%; max-width: 44px; border-radius: 6px 6px 2px 2px; background: #b9b3e3; }
.sdi-beranda .sb-kolom-batang.sb-aktif { background: var(--sb-ungu); }
/* barh */
.sdi-beranda .sb-kepala-kartu { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
.sdi-beranda .sb-toggle { display: inline-flex; border: 1px solid var(--bs-border-color, #d6d9e5); border-radius: 10px; padding: 3px; gap: 3px; }
.sdi-beranda .sb-toggle button { min-height: 36px; padding: 0 12px; border-radius: 7px; border: 0; font-size: 12.5px; font-weight: 700; background: transparent; color: var(--sb-ungu2); }
.sdi-beranda .sb-toggle button.sb-on { background: var(--sb-ungu); color: #fff; }
.sdi-beranda .sb-barh-daftar { display: flex; flex-direction: column; gap: 9px; }
.sdi-beranda .sb-barh { display: flex; flex-direction: column; gap: 4px; }
.sdi-beranda .sb-barh-label { display: flex; justify-content: space-between; gap: 10px; font-size: 12.5px; }
.sdi-beranda .sb-barh-trek { height: 8px; background: var(--bs-tertiary-bg, #eceef5); border-radius: 4px; overflow: hidden; }
.sdi-beranda .sb-barh-isi { height: 100%; border-radius: 4px; }
/* status */
.sdi-beranda .sb-status-batang { display: flex; height: 18px; border-radius: 9px; overflow: hidden; gap: 2px; }
.sdi-beranda .sb-status-legenda { display: flex; flex-direction: column; gap: 8px; }
.sdi-beranda .sb-status-item { display: flex; align-items: center; gap: 10px; font-size: 13px; }
.sdi-beranda .sb-status-titik { width: 12px; height: 12px; border-radius: 3px; flex: none; }
.sdi-beranda .sb-status-pct { width: 52px; text-align: right; }
/* treemap */
.sdi-beranda .sb-treemap-wadah { display: flex; flex-wrap: wrap; gap: 12px; }
.sdi-beranda .sb-treemap-kartu { flex: 999 1 560px; min-width: 0; padding: 14px; }
.sdi-beranda .sb-treemap-top { flex: 1 1 280px; min-width: 0; }
.sdi-beranda .sb-treemap { display: flex; flex-wrap: wrap; gap: 4px; min-height: 300px; align-content: stretch; }
.sdi-beranda .sb-ubin-urusan { border-radius: 8px; padding: 10px; box-sizing: border-box; display: flex; flex-direction: column; justify-content: space-between; gap: 4px; text-decoration: none; min-height: 72px; }
.sdi-beranda .sb-ubin-urusan:hover { filter: brightness(1.08); }
.sdi-beranda .sb-ubin-urusan-nama { font-size: 12.5px; font-weight: 700; line-height: 1.25; }
.sdi-beranda .sb-ubin-urusan-angka { font-size: 12px; font-weight: 600; }
.sdi-beranda .sb-top-item { display: flex; align-items: center; gap: 12px; }
.sdi-beranda .sb-top-no { width: 28px; height: 28px; border-radius: 8px; background: var(--sb-ungu-muda); color: var(--sb-ungu); font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; flex: none; }
.sdi-beranda .sb-top-teks { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; font-size: 13px; }
/* daftar */
.sdi-beranda .sb-daftar-item { display: flex; flex-direction: column; gap: 2px; padding: 8px 0; border-bottom: 1px solid var(--bs-border-color, #eef0f5); text-decoration: none; color: inherit; }
.sdi-beranda .sb-daftar-item:hover .sb-daftar-nama { color: var(--sb-ungu2); }
.sdi-beranda .sb-daftar-nama { font-size: 13px; font-weight: 600; line-height: 1.3; }
/* populer */
.sdi-beranda .sb-populer { list-style: decimal; margin: 0; padding-left: 22px; display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); column-gap: 24px; }
.sdi-beranda .sb-populer li { display: flex; align-items: center; gap: 10px; padding: 6px 0; border-bottom: 1px solid var(--bs-border-color, #eef0f5); }
.sdi-beranda .sb-populer li > a { flex: 1 1 auto; min-width: 0; border-bottom: 0; padding: 0; }
.sdi-beranda .sb-populer-angka { flex: 0 0 auto; display: inline-flex; gap: 10px; font-size: 12.5px; font-weight: 700; color: var(--sb-ungu2); white-space: nowrap; }
/* ubin tema */
.sdi-beranda .sb-ubin-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
.sdi-beranda .sb-ubin { flex-direction: row; align-items: center; gap: 14px; padding: 16px; }
.sdi-beranda .sb-ubin:hover { border-color: var(--sb-ungu2); }
.sdi-beranda .sb-ubin-ikon { width: 44px; height: 44px; border-radius: 12px; background: var(--sb-ungu-muda); color: var(--sb-ungu); display: flex; align-items: center; justify-content: center; flex: none; font-size: 18px; }
.sdi-beranda .sb-ubin-teks { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.sdi-beranda .sb-ubin-judul { font-size: 14px; font-weight: 700; }
.sdi-beranda .sb-ubin-nilai { flex: none; text-align: right; display: flex; flex-direction: column; gap: 1px; }
.sdi-beranda .sb-ubin-angka { font-size: 17px; font-weight: 800; }
/* kaki */
.sdi-beranda .sb-kaki { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; border-top: 1px solid var(--bs-border-color, #dfe2ec); padding-top: 18px; font-size: 12.5px; color: var(--bs-secondary-color, #5b6070); }
.sdi-beranda .sb-tombol-admin { min-height: 44px; padding: 0 16px; border-radius: 10px; border: 1.5px solid var(--bs-border-color, #c9cde0); background: var(--bs-body-bg, #fff); color: var(--sb-ungu2); font-weight: 700; font-size: 13px; }
@media (max-width: 640px) {
  .sdi-beranda .sb-hero { padding: 22px 18px; }
  .sdi-beranda .sb-h1 { font-size: 25px; }
  .sdi-beranda .sb-hero-angka { grid-template-columns: repeat(1, minmax(0, 1fr)); }
}
</style>
