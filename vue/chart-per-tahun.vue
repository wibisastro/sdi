<template>
    <div>
        <div class="col-lg-12 col-md-12 col-sm-12">
            <highchart-bar height="100%" v-bind:key="`chart-jumlah`"
                :title="{text: 'Tahun ' + tahun}"
                :x-axis="{categories: barCategories, title: {text: 'Tahun'}}" 
                :y-axis="barYAxis"
                :series="barSeries">
            </highchart-bar>
        </div>
    </div>
</template>
<script>
    module.exports =  {
        name: "chart-per-tahun",
        components: {
            'highchart-bar': httpVueLoader('/sdi/vue/highchart-bar.vue'),
        },
        props: {
            getUrl: {
                type: String
            },
            tahun: {
                type: String,
                default: ''
            },
        },
        data() {
            return {
                rows: [],
                barCategories: [],
                barSeries: [],
                barYAxis: {
                    allowDecimals: false,
                    min: 0,
                    title: {
                        text: 'Jumlah'
                    }
                },
            }
        },
        mounted() {
            this.initialize();
        },
        methods: {
            initialize() {
                this.loading = true;
                axios.get(`${this.getUrl}/dataPerTahun`)
                    .then(res => {
                        if (res.hasOwnProperty('data')) {
                            if (res.data.hasOwnProperty('class')) {
                                eventBus.$emit('openNotif', res.data);
                            } else {
                                this.rows = Array.from(res.data);
                                this.processData(res.data);
                            }
                        }
                    })
                    .catch(e => {
                        if (e.hasOwnProperty('response')) {
                            if (e.response.hasOwnProperty('data') && sdiErr(e).hasOwnProperty('class')) {
                                eventBus.$emit('openNotif', sdiErr(e));
                            }
                        }
                        console.log(e);
                    })
            },
            processData(data) {
                this.processJumlah(data);
            },
            processJumlah(data) {
                const categories = [];
                const barSeries = [];
                let seriesIndexMap = {};

                data.forEach(row => {
                    if (!categories.includes(row.tahun)) {
                        categories.push(row.tahun);
                    }
                    const seriesDataIndex = categories.indexOf(row.tahun); // strict mode loader: wajib deklarasi

                    const serie =  {
                        name: row.opd.trim(),
                        data: []
                    }

                    if (!(serie.name in seriesIndexMap)) {
                        barSeries.push(serie);
                        seriesIndexMap[serie.name] = barSeries.length-1;
                    }


                    barSeries[seriesIndexMap[serie.name]].data[seriesDataIndex] = parseInt(row.jumlah);
                })

                barSeries.forEach((serie, i) => {

                    categories.forEach((cat, index) => {
                        if (!serie.data[index]) {
                            barSeries[i].data[index] = 0;
                        }
                    })
                })

                this.barCategories = categories;
                this.barSeries = barSeries;
            },
        }
    }
</script>