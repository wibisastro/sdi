<template>
    <div class="sdi-widget sw-kartu" :class="'sw-' + w.chart">
        <div class="sw-kepala">
            <div class="sw-judul">{{ w.judul }}</div>
            <div class="sw-aksi">
                <span v-for="t in abaikan" :key="t" class="sw-abaikan" :title="'Kartu ini tidak disaring ' + t.replace('tanpa filter ', '') + ' dari topbar'">{{ t }}</span>
                <span class="sw-meta" :title="metaJudul">
                    <i :class="w.tier === 'A' ? 'fa fa-circle sw-live' : 'fa fa-clock-o'" aria-hidden="true"></i>
                    {{ metaTeks }}
                </span>
                <button v-if="w.tier !== 'A' && !w.lazy" type="button" class="sw-ikon" :disabled="sedang" @click="$emit('segar', w.slug)" title="Hitung ulang kartu ini sekarang">
                    <i class="fa fa-refresh" :class="{ 'fa-spin': sedang }" aria-hidden="true"></i><span class="visually-hidden">Segarkan</span>
                </button>
                <a v-if="w.tautan" :href="w.tautan" class="sw-ikon" title="Buka halaman proses"><i class="fa fa-external-link" aria-hidden="true"></i><span class="visually-hidden">Buka halaman proses</span></a>
            </div>
        </div>

        <div v-if="w.lazy" class="sw-memuat"><span class="spinner-border spinner-border-sm me-2" role="status"></span>Menghitung…</div>
        <div v-else-if="w.galat" class="alert alert-warning mb-0 small"><i class="fa fa-exclamation-triangle me-1"></i>Kartu gagal dihitung: {{ w.galat }}</div>

        <!-- ANGKA -->
        <div v-else-if="w.chart === 'angka'" class="sw-angka-grid" :style="{ gridTemplateColumns: 'repeat(auto-fill, minmax(' + (op.lebar_kartu || 170) + 'px, 1fr))' }">
            <component :is="bisaRinci(r) ? 'button' : 'div'" v-for="(r, i) in baris" :key="i" :type="bisaRinci(r) ? 'button' : null"
                       class="sw-angka" :class="['sw-nada-' + (r.nada || 'netral'), { 'sw-klik': bisaRinci(r) }]"
                       @click="bisaRinci(r) && rinci(r.kunci, r.label)">
                <span class="sw-angka-label">{{ r.label }}</span>
                <span class="sw-angka-nilai">{{ angka(r.jumlah) }}<small v-if="num(r.total) !== null" class="sw-angka-dari"> / {{ angka(r.total) }}</small></span>
                <span v-if="num(r.total)" class="sw-mini-trek" aria-hidden="true"><span class="sw-mini-isi" :style="{ width: pct(r.jumlah, r.total) + '%' }"></span></span>
                <span class="sw-angka-ket">
                    <template v-if="num(r.total)">{{ persen(pct(r.jumlah, r.total)) }}<template v-if="r.ket"> · </template></template>{{ r.ket }}
                </span>
            </component>
        </div>

        <!-- PROGRESS -->
        <div v-else-if="w.chart === 'progress'" class="sw-progress-daftar">
            <div v-if="!baris.length" class="sw-kosong">{{ op.kosong || 'Tidak ada data.' }}</div>
            <component :is="bisaRinci(r) ? 'button' : 'div'" v-for="(r, i) in terlihat" :key="i" :type="bisaRinci(r) ? 'button' : null"
                       class="sw-progress" :class="{ 'sw-klik': bisaRinci(r) }" @click="bisaRinci(r) && rinci(r.kunci, r.label)">
                <span class="sw-progress-label">
                    <span class="sw-potong" :title="r.label">{{ r.label }}</span>
                    <span class="sw-progress-angka"><b>{{ persen(pct(r.jumlah, r.total)) }}</b> <span class="sw-redup">{{ angka(r.jumlah) }}/{{ angka(r.total) }}</span></span>
                </span>
                <span class="sw-trek"><span class="sw-isi" :style="{ width: pct(r.jumlah, r.total) + '%', background: warnaAmbang(pct(r.jumlah, r.total)) }"></span></span>
            </component>
            <button v-if="baris.length > batasN" type="button" class="sw-tautan-kecil" @click="semua = !semua">
                {{ semua ? 'Tampilkan lebih sedikit' : 'Tampilkan semua (' + baris.length + ')' }}
            </button>
        </div>

        <!-- STATUS -->
        <div v-else-if="w.chart === 'status'" class="sw-status">
            <div class="sw-status-batang" role="img" :aria-label="statusAria">
                <div v-for="s in statusBaris" :key="s.kode" :style="{ flex: s.n + ' 1 0', background: s.warna }" :title="s.label + ': ' + angka(s.n)"></div>
            </div>
            <div class="sw-status-legenda">
                <component :is="w.rinci ? 'button' : 'div'" v-for="s in statusBaris" :key="s.kode" :type="w.rinci ? 'button' : null"
                           class="sw-status-item" :class="{ 'sw-klik': w.rinci }" @click="w.rinci && rinci(s.kode, s.label)">
                    <span class="sw-status-titik" :style="{ background: s.warna }" aria-hidden="true"><i :class="'fa ' + s.ikon"></i></span>
                    <span class="flex-grow-1 text-start">{{ s.label }}</span>
                    <b>{{ angka(s.n) }}</b>
                    <span class="sw-redup sw-status-pct">{{ persen(s.pct, 1) }}</span>
                </component>
            </div>
        </div>

        <!-- KOLOM (ApexCharts bar) -->
        <div v-else-if="w.chart === 'kolom'">
            <div v-if="!baris.length" class="sw-kosong">{{ op.kosong || 'Tidak ada data.' }}</div>
            <apex-chart v-else type="bar" :series="kolom.series" :options="kolom.options" :height="w.tinggi || 260"></apex-chart>
        </div>

        <!-- DENYUT (deret waktu, celah diisi 0) -->
        <div v-else-if="w.chart === 'denyut'">
            <apex-chart type="bar" :series="denyut.series" :options="denyut.options" :height="w.tinggi || 230"></apex-chart>
            <div class="sw-denyut-ringkas" :class="{ 'sw-teks-waspada': !denyut.total }">
                <template v-if="denyut.total">{{ angka(denyut.total) }} dalam {{ denyut.jendela }} · aktivitas terakhir {{ denyut.terakhir }}</template>
                <template v-else><i class="fa fa-exclamation-circle me-1" aria-hidden="true"></i>Tidak ada aktivitas dalam {{ denyut.jendela }}.</template>
            </div>
        </div>

        <!-- DAFTAR -->
        <div v-else-if="w.chart === 'daftar'" class="sw-daftar">
            <div v-if="!baris.length" class="sw-kosong sw-kosong-baik"><i class="fa fa-check-circle me-1" aria-hidden="true"></i>{{ op.kosong || 'Tidak ada.' }}</div>
            <div v-else class="sw-redup sw-daftar-jumlah">{{ angka(baris.length) }}<template v-if="w.terpotong">+</template> butir</div>
            <component :is="op.tautan_item ? 'a' : 'div'" v-for="(r, i) in terlihat" :key="i" :href="op.tautan_item ? op.tautan_item.replace('{id}', r.id) : null"
                       class="sw-daftar-item" :class="'sw-nada-' + (r.nada || op.nada || 'netral')">
                <span class="sw-daftar-judul">{{ r.judul }}</span>
                <span class="sw-redup">{{ r.ket }}</span>
            </component>
            <button v-if="baris.length > batasN" type="button" class="sw-tautan-kecil" @click="semua = !semua">
                {{ semua ? 'Tampilkan lebih sedikit' : 'Tampilkan semua (' + baris.length + ')' }}
            </button>
        </div>

        <!-- TABEL -->
        <div v-else-if="w.chart === 'tabel'" class="sw-tabel-wadah" :style="{ maxHeight: (w.tinggi || 360) + 'px' }">
            <div v-if="!baris.length" class="sw-kosong">{{ w.kosong || op.kosong || 'Tidak ada data.' }}</div>
            <table v-else class="table table-sm sw-tabel mb-0">
                <thead><tr><th v-for="k in kolomTabel" :key="k" :class="{ 'text-end': kolomAngka[k] }">{{ (op.label || {})[k] || k }}</th></tr></thead>
                <tbody>
                    <tr v-for="(r, i) in baris" :key="i">
                        <td v-for="k in kolomTabel" :key="k" :class="[{ 'text-end': kolomAngka[k] }, nadaSel(k, r[k])]">{{ sel(k, r[k]) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else class="sw-kosong">Jenis kartu "{{ w.chart }}" belum dikenal.</div>

        <div v-if="w.terpotong && !w.galat" class="sw-catatan sw-teks-waspada">Hasil dipotong pada {{ angka(w.jumlah) }} baris.</div>
        <div v-if="w.catatan" class="sw-catatan">{{ w.catatan }}</div>
    </div>
</template>
<script>
/**
 * sdi-widget — renderer satu kartu dashboard dari hasil kueri {kolom, baris} (#11162; dipakai vue/pantau.vue).
 * Kontrak kolom per jenis (chart):
 *   angka    : label, jumlah, [total], [ket], [kunci], [nada baik|buruk|waspada|netral]   → kartu angka; total → "/ total" + bilah %
 *   progress : label, jumlah, total, [kunci]          → bilah persentase, warna dari opsi.ambang [merah<a, kuning<b, hijau]
 *   status   : status, jumlah                          → batang bertumpuk + legenda (opsi.label/warna/ikon)
 *   kolom    : label, [seri], jumlah                   → ApexCharts bar (opsi.horizontal, opsi.tumpuk, opsi.label, opsi.warna)
 *   denyut   : hari (YYYY-MM-DD | YYYY-MM), [seri], jumlah → deret waktu, jendela w.hari hari / 12 bulan, celah = 0
 *   daftar   : judul, [ket], [id], [nada]              → daftar butir (opsi.n, opsi.kosong, opsi.tautan_item "…{id}")
 *   tabel    : kolom bebas                             → tabel (opsi.label, opsi.sembunyi, opsi.tanggal, opsi.nada_kolom {kolom: [waspada, buruk]})
 * Kartu dengan w.rinci + baris ber-kunci → emit('rinci', {slug, kunci, label}); tombol segar (tier B/C) → emit('segar', slug).
 * Prop konteks (Instansi/Wilayah topbar): kartu ber-saring_opd/saring_wilayah false diberi label "tanpa filter …".
 */
module.exports = {
    name: 'sdi-widget',
    components: {
        'apex-chart': httpVueLoader('/sdi/vue/apex-chart.vue'),
    },
    props: {
        w: { type: Object, required: true },
        sedang: { type: Boolean, default: false },
        konteks: { type: Object, default: function () { return {}; } },
    },
    emits: ['rinci', 'segar'],
    data() {
        return { semua: false };
    },
    computed: {
        op() { return this.w.opsi || {}; },
        // filter topbar yang aktif tetapi tidak berlaku untuk kartu ini (dibaca dari placeholder SQL di server)
        abaikan() {
            var k = this.konteks || {}, out = [];
            if (k.opd && this.w.saring_opd === false) out.push('tanpa filter instansi');
            if (k.wilayah_level && k.wilayah_level !== 'kabupaten' && this.w.saring_wilayah === false && this.w.chart !== 'wilayah') out.push('tanpa filter wilayah');
            return out;
        },
        baris() {
            var kolom = this.w.kolom || [];
            return (this.w.baris || []).map(function (r) {
                var o = {};
                kolom.forEach(function (k, i) { o[k] = r[i]; });
                return o;
            });
        },
        batasN() { return Number(this.op.n || 8); },
        terlihat() { return this.semua ? this.baris : this.baris.slice(0, this.batasN); },
        metaTeks() {
            if (this.w.lazy) return 'menghitung';
            var j = this.jam(this.w.dihitung_pada);
            if (this.w.tier === 'A') return 'live ' + j;
            return (this.w.dari_cache ? 'cache ' : '') + j;
        },
        metaJudul() {
            var t = { A: 'Dihitung langsung setiap halaman dimuat', B: 'Disimpan sementara maksimal 60 detik', C: 'Disimpan sementara maksimal 10 menit' }[this.w.tier] || '';
            return t + (this.w.durasi_ms !== undefined ? ' · kueri ' + this.w.durasi_ms + ' ms' : '');
        },
        // ---------------------------------------------------- status
        statusBaris() {
            var vm = this, op = this.op;
            var warna = Object.assign({ approved: '#2e8b57', pending: '#d9822b', rejected: '#b5495b', advise: '#1f7a8c', belum: '#9aa0ad' }, op.warna || {});
            var ikon = Object.assign({ approved: 'fa-check', pending: 'fa-hourglass-half', rejected: 'fa-times', advise: 'fa-comment', belum: 'fa-circle-o' }, op.ikon || {});
            var palet = ['#5b4fb9', '#2e8b57', '#d9822b', '#1f7a8c', '#b5495b', '#8a6d3b'];
            var rows = this.baris.map(function (r, i) {
                var k = String(r.status);
                return { kode: k, label: (op.label || {})[k] || k, n: vm.num(r.jumlah) || 0, warna: warna[k] || palet[i % palet.length], ikon: ikon[k] || 'fa-square' };
            });
            var total = rows.reduce(function (a, r) { return a + r.n; }, 0);
            rows.forEach(function (r) { r.pct = total ? r.n / total * 100 : 0; });
            return rows;
        },
        statusAria() {
            var vm = this;
            return this.statusBaris.map(function (s) { return s.label + ' ' + vm.angka(s.n); }).join(', ');
        },
        // ---------------------------------------------------- kolom
        kolom() {
            var vm = this, op = this.op, adaSeri = (this.w.kolom || []).indexOf('seri') >= 0;
            var kat = [], seriNama = [], peta = {};
            this.baris.forEach(function (r) {
                var l = String(r.label), s = adaSeri ? String(r.seri) : 'jumlah';
                if (kat.indexOf(l) < 0) kat.push(l);
                if (seriNama.indexOf(s) < 0) seriNama.push(s);
                peta[s + '\u0001' + l] = (peta[s + '\u0001' + l] || 0) + (vm.num(r.jumlah) || 0);
            });
            var label = op.label || {}, warnaPeta = Object.assign({ approved: '#2e8b57', pending: '#d9822b', rejected: '#b5495b', advise: '#1f7a8c', belum: '#9aa0ad' }, op.warna || {});
            var series = seriNama.map(function (s) {
                return { name: adaSeri ? (label[s] || s) : 'Jumlah', data: kat.map(function (l) { return peta[s + '\u0001' + l] || 0; }) };
            });
            var palet = ['#5b4fb9', '#2e8b57', '#d9822b', '#1f7a8c', '#b5495b', '#7c72c7', '#8a6d3b'];
            var colors = adaSeri ? seriNama.map(function (s, i) { return warnaPeta[s] || palet[i % palet.length]; }) : [op.warna_tunggal || '#5b4fb9'];
            return {
                series: series,
                options: {
                    chart: { stacked: !!op.tumpuk },
                    plotOptions: { bar: { horizontal: !!op.horizontal, borderRadius: 3, columnWidth: '60%', barHeight: '70%' } },
                    xaxis: { categories: kat, labels: op.horizontal ? { formatter: function (v) { return vm.angka(v); } } : { rotate: -30, trim: true } },
                    yaxis: { labels: op.horizontal ? { maxWidth: 230 } : { formatter: function (v) { return vm.angka(Math.round(v)); } } },
                    colors: colors,
                    legend: { show: adaSeri, position: 'top' },
                    dataLabels: { enabled: !adaSeri && kat.length <= 8, formatter: function (v) { return vm.angka(v); } },
                    tooltip: { y: { formatter: function (v) { return vm.angka(v); } } },
                },
            };
        },
        // ---------------------------------------------------- denyut
        denyut() {
            var vm = this, op = this.op, bulan = op.satuan === 'bulan', adaSeri = (this.w.kolom || []).indexOf('seri') >= 0;
            var kunci = [], kat = [];
            var nb = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            var kini = new Date();
            var dua = function (n) { return String(n).padStart(2, '0'); };
            if (bulan) {
                for (var i = 11; i >= 0; i--) {
                    var d = new Date(kini.getFullYear(), kini.getMonth() - i, 1);
                    kunci.push(d.getFullYear() + '-' + dua(d.getMonth() + 1));
                    kat.push(nb[d.getMonth()] + (d.getMonth() === 0 || i === 11 ? ' ' + String(d.getFullYear()).slice(2) : ''));
                }
            } else {
                var hari = Math.max(1, Number(this.w.hari || 30));
                for (var j = hari - 1; j >= 0; j--) {
                    var e = new Date(kini.getFullYear(), kini.getMonth(), kini.getDate() - j);
                    kunci.push(e.getFullYear() + '-' + dua(e.getMonth() + 1) + '-' + dua(e.getDate()));
                    kat.push(e.getDate() + ' ' + nb[e.getMonth()]);
                }
            }
            var seriNama = [], peta = {}, total = 0, akhir = null;
            this.baris.forEach(function (r) {
                var k = String(r.hari).slice(0, bulan ? 7 : 10), s = adaSeri ? String(r.seri) : 'jumlah', n = vm.num(r.jumlah) || 0;
                if (seriNama.indexOf(s) < 0) seriNama.push(s);
                peta[s + '\u0001' + k] = (peta[s + '\u0001' + k] || 0) + n;
                if (kunci.indexOf(k) >= 0) { total += n; if (n > 0 && (!akhir || k > akhir)) akhir = k; }
            });
            if (!seriNama.length) seriNama = ['jumlah'];
            var label = op.label || {}, warnaPeta = Object.assign({ approved: '#2e8b57', pending: '#d9822b', rejected: '#b5495b', advise: '#1f7a8c' }, op.warna || {});
            var palet = ['#5b4fb9', '#2e8b57', '#d9822b', '#1f7a8c', '#b5495b'];
            var terakhir = '—';
            if (akhir) {
                var p = akhir.split('-');
                terakhir = bulan ? nb[Number(p[1]) - 1] + ' ' + p[0] : Number(p[2]) + ' ' + nb[Number(p[1]) - 1] + ' ' + p[0];
            }
            return {
                total: total,
                terakhir: terakhir,
                jendela: bulan ? '12 bulan terakhir' : (this.w.hari || 30) + ' hari terakhir',
                series: seriNama.map(function (s) { return { name: adaSeri ? (label[s] || s) : 'Jumlah', data: kunci.map(function (k) { return peta[s + '\u0001' + k] || 0; }) }; }),
                options: {
                    chart: { stacked: adaSeri && op.tumpuk !== false },
                    plotOptions: { bar: { columnWidth: bulan ? '60%' : '80%', borderRadius: 2 } },
                    xaxis: { categories: kat, labels: { rotate: -45, hideOverlappingLabels: true }, tickAmount: bulan ? 12 : 10 },
                    yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return vm.angka(Math.round(v)); } } },
                    colors: adaSeri ? seriNama.map(function (s, i) { return warnaPeta[s] || palet[i % palet.length]; }) : [op.warna_tunggal || '#5b4fb9'],
                    legend: { show: adaSeri, position: 'top' },
                    tooltip: { y: { formatter: function (v) { return vm.angka(v); } } },
                },
            };
        },
        // ---------------------------------------------------- tabel
        kolomTabel() {
            var sembunyi = this.op.sembunyi || [];
            return (this.w.kolom || []).filter(function (k) { return sembunyi.indexOf(k) < 0; });
        },
        kolomAngka() {
            var vm = this, out = {}, tgl = this.op.tanggal || [];
            this.kolomTabel.forEach(function (k) {
                out[k] = tgl.indexOf(k) < 0 && vm.baris.length > 0 && vm.baris.every(function (r) { return r[k] === null || typeof r[k] === 'number'; });
            });
            return out;
        },
    },
    methods: {
        num(v) {
            if (v === null || v === undefined || v === '') return null;
            var n = typeof v === 'number' ? v : Number(v);
            return isNaN(n) ? null : n;
        },
        angka(v) {
            var n = this.num(v);
            return n === null ? '—' : n.toLocaleString('id-ID', { maximumFractionDigits: 1 });
        },
        persen(v, d) {
            var n = this.num(v);
            return n === null ? '—' : n.toLocaleString('id-ID', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }) + '%';
        },
        pct(a, b) {
            var x = this.num(a), y = this.num(b);
            return (x === null || !y) ? 0 : Math.max(0, Math.min(100, x / y * 100));
        },
        warnaAmbang(p) {
            var a = this.op.ambang || [50, 80];
            return p < a[0] ? '#b5495b' : (p < a[1] ? '#d9822b' : '#2e8b57');
        },
        bisaRinci(r) { return !!this.w.rinci && r.kunci !== null && r.kunci !== undefined && r.kunci !== ''; },
        rinci(kunci, label) { this.$emit('rinci', { slug: this.w.slug, kunci: String(kunci), label: label, judul: this.w.judul }); },
        jam(iso) {
            if (!iso) return '';
            var d = new Date(iso);
            if (isNaN(d.getTime())) return '';
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' });
        },
        tanggal(v) {
            if (!v) return '—';
            var d = new Date(String(v).replace(' ', 'T'));
            if (isNaN(d.getTime())) return String(v);
            return d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' });
        },
        sel(k, v) {
            if ((this.op.tanggal || []).indexOf(k) >= 0) return this.tanggal(v);
            if (v === null || v === undefined || v === '') return '—';
            return typeof v === 'number' ? this.angka(v) : String(v);
        },
        nadaSel(k, v) {
            var a = (this.op.nada_kolom || {})[k], n = this.num(v);
            if (!a) return '';
            if (n === null) return 'sw-sel-buruk';
            return n >= a[1] ? 'sw-sel-buruk' : (n >= a[0] ? 'sw-sel-waspada' : '');
        },
    },
};
</script>
<style>
.sdi-widget.sw-kartu { background: var(--bs-body-bg, #fff); border: 1px solid var(--bs-border-color, #e3e5ee); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 12px; height: 100%; box-sizing: border-box; font-variant-numeric: tabular-nums; }
.sdi-widget .sw-kepala { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
.sdi-widget .sw-judul { font-size: 15px; font-weight: 700; line-height: 1.3; }
.sdi-widget .sw-aksi { display: flex; align-items: center; gap: 4px; flex: none; }
.sdi-widget .sw-meta { font-size: 11.5px; color: var(--bs-secondary-color, #5b6070); white-space: nowrap; margin-right: 4px; }
.sdi-widget .sw-abaikan { font-size: 11px; font-weight: 600; color: #8a6d3b; background: #fbf3e4; border-radius: 999px; padding: 2px 8px; white-space: nowrap; }
.sdi-widget .sw-live { color: #2e8b57; font-size: 8px; vertical-align: middle; }
.sdi-widget .sw-ikon { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; border: 0; background: transparent; color: var(--bs-secondary-color, #5b6070); text-decoration: none; }
.sdi-widget .sw-ikon:hover { background: var(--bs-tertiary-bg, #eef0f5); color: inherit; }
.sdi-widget .sw-memuat, .sdi-widget .sw-kosong { font-size: 13px; color: var(--bs-secondary-color, #5b6070); padding: 8px 0; }
.sdi-widget .sw-kosong-baik { color: #1b6e47; }
.sdi-widget .sw-redup { font-size: 12px; color: var(--bs-secondary-color, #5b6070); }
.sdi-widget .sw-catatan { font-size: 12px; color: var(--bs-secondary-color, #5b6070); line-height: 1.5; }
.sdi-widget .sw-teks-waspada { color: #8a4b12; }
.sdi-widget .sw-potong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
.sdi-widget .sw-klik { cursor: pointer; }
.sdi-widget button.sw-klik, .sdi-widget button.sw-angka, .sdi-widget button.sw-progress, .sdi-widget button.sw-status-item { font: inherit; color: inherit; text-align: left; width: 100%; }
.sdi-widget .sw-tautan-kecil { border: 0; background: transparent; color: var(--bs-primary, #5b4fb9); font-size: 12.5px; font-weight: 600; padding: 6px 0; min-height: 36px; text-align: left; }
/* angka */
.sdi-widget .sw-angka-grid { display: grid; gap: 10px; }
.sdi-widget .sw-angka { background: var(--bs-tertiary-bg, #f6f7fb); border: 1px solid transparent; border-left: 4px solid #9aa0ad; border-radius: 10px; padding: 12px 14px; display: flex; flex-direction: column; gap: 4px; min-height: 104px; }
.sdi-widget .sw-angka.sw-klik:hover { border-color: var(--bs-border-color, #c9cde0); border-left-color: inherit; filter: brightness(0.98); }
.sdi-widget .sw-angka-label { font-size: 12.5px; font-weight: 600; color: var(--bs-secondary-color, #5b6070); line-height: 1.3; }
.sdi-widget .sw-angka-nilai { font-size: 26px; font-weight: 800; line-height: 1.1; }
.sdi-widget .sw-angka-dari { font-size: 14px; font-weight: 600; color: var(--bs-secondary-color, #5b6070); }
.sdi-widget .sw-angka-ket { font-size: 12px; color: var(--bs-secondary-color, #5b6070); }
.sdi-widget .sw-mini-trek { height: 5px; border-radius: 3px; background: var(--bs-border-color, #dfe2ec); overflow: hidden; display: block; }
.sdi-widget .sw-mini-isi { display: block; height: 100%; background: currentColor; opacity: .55; }
.sdi-widget .sw-nada-baik { border-left-color: #2e8b57; } .sdi-widget .sw-nada-baik .sw-mini-isi { background: #2e8b57; opacity: 1; }
.sdi-widget .sw-nada-buruk { border-left-color: #b5495b; } .sdi-widget .sw-nada-buruk .sw-mini-isi { background: #b5495b; opacity: 1; }
.sdi-widget .sw-nada-waspada { border-left-color: #d9822b; } .sdi-widget .sw-nada-waspada .sw-mini-isi { background: #d9822b; opacity: 1; }
/* progress */
.sdi-widget .sw-progress-daftar { display: flex; flex-direction: column; gap: 6px; }
.sdi-widget .sw-progress { display: flex; flex-direction: column; gap: 4px; padding: 4px 6px; margin: 0 -6px; border: 0; background: transparent; border-radius: 6px; }
.sdi-widget .sw-progress.sw-klik:hover { background: var(--bs-tertiary-bg, #f2f3f8); }
.sdi-widget .sw-progress-label { display: flex; justify-content: space-between; gap: 10px; font-size: 12.5px; }
.sdi-widget .sw-progress-angka { flex: none; white-space: nowrap; }
.sdi-widget .sw-trek { display: block; height: 8px; background: var(--bs-tertiary-bg, #eceef5); border-radius: 4px; overflow: hidden; }
.sdi-widget .sw-isi { display: block; height: 100%; border-radius: 4px; }
/* status */
.sdi-widget .sw-status-batang { display: flex; height: 18px; border-radius: 9px; overflow: hidden; gap: 2px; }
.sdi-widget .sw-status-legenda { display: flex; flex-direction: column; gap: 2px; }
.sdi-widget .sw-status-item { display: flex; align-items: center; gap: 10px; font-size: 13px; padding: 6px; margin: 0 -6px; border: 0; background: transparent; border-radius: 6px; }
.sdi-widget .sw-status-item.sw-klik:hover { background: var(--bs-tertiary-bg, #f2f3f8); }
.sdi-widget .sw-status-titik { width: 20px; height: 20px; border-radius: 5px; flex: none; color: #fff; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; }
.sdi-widget .sw-status-pct { width: 52px; text-align: right; }
/* denyut */
.sdi-widget .sw-denyut-ringkas { font-size: 12.5px; color: var(--bs-secondary-color, #5b6070); }
/* daftar */
.sdi-widget .sw-daftar { display: flex; flex-direction: column; }
.sdi-widget .sw-daftar-jumlah { margin-bottom: 4px; }
.sdi-widget .sw-daftar-item { display: flex; flex-direction: column; gap: 2px; padding: 8px 0 8px 10px; border-left: 3px solid transparent; border-bottom: 1px solid var(--bs-border-color, #eef0f5); text-decoration: none; color: inherit; }
.sdi-widget .sw-daftar-item.sw-nada-buruk { border-left-color: #b5495b; } .sdi-widget .sw-daftar-item.sw-nada-waspada { border-left-color: #d9822b; }
.sdi-widget .sw-daftar-judul { font-size: 13px; font-weight: 600; line-height: 1.3; }
/* tabel */
.sdi-widget .sw-tabel-wadah { overflow: auto; }
.sdi-widget .sw-tabel { font-size: 12.5px; }
.sdi-widget .sw-tabel th { position: sticky; top: 0; background: var(--bs-body-bg, #fff); font-weight: 700; white-space: nowrap; }
.sdi-widget .sw-sel-waspada { color: #8a4b12; font-weight: 700; }
.sdi-widget .sw-sel-buruk { color: #a3401b; font-weight: 700; }
</style>
