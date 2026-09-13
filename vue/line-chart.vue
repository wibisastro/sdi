<template>
    <div :id="id" :style="`width:${width}; height:${height};`"></div>
</template>
<script>
module.exports = {
    name: "line-chart",
    props: {
        width: {
            type: String,
            default: '100%'
        },
        height: {
            type: String,
            default: '400px'
        },
        title: {
            type: Object,
            default: function() {
                return {
                    text: ''
                }
            }
        },
        subtitle: {
            type: Object,
            default: function() {
                return {
                    text: ''
                }
            }
        },
        xAxis: {
            type: Object,
            default: function() {
                return {
                    categories: []
                }
            }
        },
        yAxis: {
            type: Object,
            default: function() {
                return {
                    title: {
                        text: 'Total'
                    }
                }
            }
        },
        series: {
            type: Array,
            default: function() {
                return []
            }
        },
        loading: false
    },
    mounted() {
        const options = {
            title: this.title,
            subtitle: this.subtitle,
            xAxis: this.xAxis,
            yAxis: this.yAxis,
            legend: this.legend,
            plotOptions: this.plotOptions,
            series: this.series,
            responsive: this.responsive
        };
        console.log(options);
        this.chartInstance =  Highcharts.chart(this.id, options);
    },
    data() {
       return {
            id: Math.random().toString(16).slice(2),
            chartInstance: '',
            legend: {
                layout: 'vertical',
                align: 'right',
                verticalAlign: 'middle'
            },
            plotOptions: {
                series: {}
            },
            responsive: {
                rules: [{
                    condition: {
                        maxWidth: 500
                    },
                    chartOptions: {
                        legend: {
                            layout: 'horizontal',
                            align: 'center',
                            verticalAlign: 'bottom'
                        }
                    }
                }]
            }
       }
    },
    methods: {
        xAxisHandler(newValue) {
            if (this.chartInstance) {
                this.chartInstance.update({
                    xAxis: newValue
                }, true, true)
            }
        },
        yAxisHandler(newValue) {
            if (this.chartInstance) {
                this.chartInstance.update({
                    yAxis: newValue
                }, true, true)
            }
        },
        seriesHandler(newValue) {
            if (this.chartInstance) {
                this.chartInstance.update({
                    series: newValue
                }, true, true)
            }
        },
    },
    watch: {
        xAxis: {
            deep: true,
            handler: 'xAxisHandler'
        },
        yAxis: {
            deep: true,
            handler: 'yAxisHandler'
        },
        series: {
            deep: true,
            handler: 'seriesHandler'
        },
        loading(nv) {
            if (!nv && !this.chartInstance) {
                this.chartInstance =  Highcharts.chart(this.id, options);
            }
        }
    }
}
</script>
<style scoped>
.highcharts-figure,
.highcharts-data-table table {
    min-width: 360px;
    max-width: 800px;
    margin: 1em auto;
}

.highcharts-data-table table {
    font-family: Verdana, sans-serif;
    border-collapse: collapse;
    border: 1px solid #ebebeb;
    margin: 10px auto;
    text-align: center;
    width: 100%;
    max-width: 500px;
}

.highcharts-data-table caption {
    padding: 1em 0;
    font-size: 1.2em;
    color: #555;
}

.highcharts-data-table th {
    font-weight: 600;
    padding: 0.5em;
}

.highcharts-data-table td,
.highcharts-data-table th,
.highcharts-data-table caption {
    padding: 0.5em;
}

.highcharts-data-table thead tr,
.highcharts-data-table tr:nth-child(even) {
    background: #f8f8f8;
}

.highcharts-data-table tr:hover {
    background: #f1f7ff;
}
</style>
