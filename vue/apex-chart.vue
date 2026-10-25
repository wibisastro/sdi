<template>
    <div ref="el" class="sdi-apex" :style="{ minHeight: height + 'px' }"></div>
</template>
<script>
/**
 * apex-chart — pembungkus ApexCharts generik (vendor Cube: framework public/vendor/apex, dimuat lewat externalJS
 * view/pemanfaatanAssets.html). Props: type, series, options (digabung ke konfigurasi dasar theme-aware), height.
 * Warna label/grid dibaca dari token Bootstrap (--bs-*) saat render supaya kontras di tema cube maupun gelap
 * (pola apps/home/view/grafikAssets.html). Menunggu window.ApexCharts bila vendor belum selesai dimuat.
 */
module.exports = {
    name: 'apex-chart',
    props: {
        type: { type: String, default: 'line' },
        series: { type: Array, default: function () { return []; } },
        options: { type: Object, default: function () { return {}; } },
        height: { type: [Number, String], default: 320 },
    },
    data() {
        return { chart: null, mati: false };
    },
    mounted() {
        this.tunggu(0);
    },
    beforeUnmount() {
        this.mati = true;
        this.hancurkan();
    },
    watch: {
        series: { deep: true, handler() { this.perbarui(); } },
        options: { deep: true, handler() { this.perbarui(); } },
        type() { this.hancurkan(); this.tunggu(0); },
    },
    methods: {
        tunggu(n) {
            if (this.mati) return;
            if (typeof window.ApexCharts !== 'undefined') { this.render(); return; }
            if (n > 100) { console.warn('[apex-chart] ApexCharts belum dimuat (vendor/apex/apexcharts.min.js)'); return; }
            var vm = this;
            setTimeout(function () { vm.tunggu(n + 1); }, 100);
        },
        tema() {
            var css = getComputedStyle(document.documentElement);
            var ambil = function (v, d) { var x = (css.getPropertyValue(v) || '').trim(); return x || d; };
            var gelap = document.documentElement.getAttribute('data-bs-theme') === 'dark'
                || (document.body && document.body.classList.contains('gelap'));
            return {
                grid: ambil('--bs-border-color', '#dee2e6'),
                label: ambil('--bs-secondary-color', '#6c757d'),
                gelap: gelap,
                // ungu Cube dulu, lalu warna kontras untuk seri berikutnya
                palet: ['#5b4fb9', '#2e8b57', '#d9822b', '#1f7a8c', '#b5495b', '#7c72c7', '#8a6d3b', '#493f94'],
            };
        },
        gabung(a, b) {
            var out = Array.isArray(a) ? a.slice() : Object.assign({}, a);
            Object.keys(b || {}).forEach(function (k) {
                var v = b[k];
                if (v && typeof v === 'object' && !Array.isArray(v) && out[k] && typeof out[k] === 'object' && !Array.isArray(out[k])) {
                    out[k] = Object.keys(v).reduce(function (acc, kk) {
                        var vv = v[kk];
                        acc[kk] = (vv && typeof vv === 'object' && !Array.isArray(vv) && acc[kk] && typeof acc[kk] === 'object' && !Array.isArray(acc[kk]))
                            ? Object.assign({}, acc[kk], vv) : vv;
                        return acc;
                    }, Object.assign({}, out[k]));
                } else {
                    out[k] = v;
                }
            });
            return out;
        },
        konfig() {
            var t = this.tema();
            var dasar = {
                chart: {
                    type: this.type, height: this.height, fontFamily: 'inherit', foreColor: t.label,
                    toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
                    animations: { enabled: true, speed: 350 },
                },
                colors: t.palet,
                grid: { borderColor: t.grid, strokeDashArray: 4 },
                tooltip: { theme: t.gelap ? 'dark' : 'light' },
                legend: { labels: { colors: t.label } },
                dataLabels: { enabled: false },
                stroke: { width: 3, curve: 'straight' },
                noData: { text: 'Belum ada data', style: { color: t.label } },
            };
            var k = this.gabung(dasar, this.options || {});
            k.series = JSON.parse(JSON.stringify(this.series || []));
            return k;
        },
        render() {
            if (!this.$refs.el || this.chart) return;
            try {
                this.chart = new window.ApexCharts(this.$refs.el, this.konfig());
                this.chart.render();
            } catch (e) {
                console.error('[apex-chart] gagal render', e);
            }
        },
        perbarui() {
            if (!this.chart) return;
            try { this.chart.updateOptions(this.konfig(), false, true); } catch (e) { console.error('[apex-chart] gagal update', e); }
        },
        hancurkan() {
            if (this.chart) { try { this.chart.destroy(); } catch (e) {} this.chart = null; }
        },
    },
};
</script>
