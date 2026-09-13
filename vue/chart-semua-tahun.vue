<template>
    <div>
        <div class="col-lg-12 col-md-12 col-sm-12">
            <line-chart :x-axis="{categories: barCategories}" :series="barSeries" :title="{text: 'Semua Tahun'}"></line-chart>
        </div>
    </div>
</template>
<script>
    module.exports =  {
        name: "chart-semua-tahun",
        components: {
            'line-chart': httpVueLoader('/sdi/vue/line-chart.vue'),
        },
        props: {
            getUrl: {
                type: String
            }
        },
        data() {
            return {
                barCategories: [],
                barSeries: [],
            }
        },
        mounted() {
            this.initialize();
        },
        methods: {
            initialize() {
                this.loading = true;
                axios.get(`${this.getUrl}/dataSemuaTahun`)
                    .then(res => {
                        if (res.hasOwnProperty('data')) {
                            if (res.data.hasOwnProperty('class')) {
                                eventBus.$emit('openNotif', res.data);
                            } else {
                                this.processData(res.data);
                            }
                        }
                    })
                    .catch(e => {
                        if (e.hasOwnProperty('response')) {
                            if (e.response.hasOwnProperty('data') && e.response.data.hasOwnProperty('class')) {
                                eventBus.$emit('openNotif', e.response.data);
                            }
                        }
                        console.log(e);
                    })
            },
            processData(data) {
                var categories = data.label;
                var barSeries = data.data;

                this.barCategories = categories;
                this.barSeries = barSeries;
            },
        }
    }
</script>