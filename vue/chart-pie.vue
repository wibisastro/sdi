<template>
    <canvas :id="`chart-pie-${id}`" :width="width" :height="height"></canvas>
</template>
<script>

module.exports = {
   name: "chart-pie",
   props: {
       width: {
           type: Number,
           default: 400,
       }, 
       height: {
           type: Number,
           default: 400,
       },
       labels: {
           type: Array,
           default: function () {
               return ['Red', 'Blue', 'Yellow', 'Green', 'Purple', 'Orange']
           }
       },
       values: {
           type: Array,
           default: function() {
               return [12, 19, 3, 5, 2, 3] 
           }
       },
       bgColors: {
           type: Array,
           default: function() {
               return [
                            'rgba(255, 99, 132)',
                            'rgba(54, 162, 235)',
                            'rgba(255, 206, 86)',
                            'rgba(75, 192, 192)',
                            'rgba(153, 102, 255)',
                            'rgba(255, 159, 64)'
                        ]
           }
       },
       borderColors: {
           type: Array,
           default: function() {
               return [
                            'rgba(255, 99, 132, 1)',
                            'rgba(54, 162, 235, 1)',
                            'rgba(255, 206, 86, 1)',
                            'rgba(75, 192, 192, 1)',
                            'rgba(153, 102, 255, 1)',
                            'rgba(255, 159, 64, 1)'
                        ]
           }
       },
       borderWidth: {
           type: Number,
           default: 1
       },
       responsive: {
           type: Boolean,
           default: true
       },
       fontColor: {
           type: String,
           default: '#fff'
       },
       fontSize: {
           type: Number,
           default: 12
       },
       render: {
           type: String,
           default: 'percentage'
       },
       fontFamily: {
           type: String,
           default: "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif"
       },
       hoverOffset: {
           type: Number,
           default: 5
       },
       datasets: Array,
       legendShow: {
           type: Boolean,
           default: true
       },
       legendPosition: {
           type: String,
           default: 'top'
       },
       titleShow: {
           type: Boolean,
           default: false
       },
       title: {
           type: String,
           default: 'Chart Title'
       },
       titleAlign: {
           type: String,
           default: 'center'
       }
   },
   methods: {
       initialize() {
           var ctx = document.getElementById(`chart-pie-${this.id}`);

           let datasets =  [{
                   label: 'Dataset',
                   data: this.values,
                   backgroundColor: this.bgColors,
                   borderColor: this.borderColors,
                   borderWidth: this.borderWidth,
                   hoverOffset: this.hoverOffset
                }]
            
            datasets = this.datasets ? this.datasets : datasets;

           let data = {
               labels: this.labels,
               datasets: datasets
            }

            const plugins = {
                title: {
                    display: this.titleShow,
                    text: this.title,
                    align: this.titleAlign
                },
                labels: {
                    // render 'label', 'value', 'percentage', 'image' or custom function, default is 'percentage'
                    render: this.render,
                    fontFamily: this.fontFamily,
                    fontColor: this.fontColor,
                    fontSize: this.fontSize,
                },
                legend: {
                    display: this.legendShow,
                    position: this.legendPosition
                },
            };

            

           const options = {
                responsive: this.responsive,
                plugins: plugins
            }

            const config = {
               type: 'pie',
               data: data,
               options: options
            }

           this.chart = new Chart(ctx, config);
       },
   },
   mounted() {
       this.initialize()
   },
   data() {
       return {
           id: Math.random().toString(16).slice(2),
           chart: ''
       }
   },
   watch: {
       labels(newValue) {
           this.chart.data.labels = newValue;
           this.chart.update();
       },
       values(newValue) {
           this.chart.data.datasets[0].data = newValue;
           this.chart.update();
       },
       datasets(newValue) {
           this.cart.data.datasets = newValue;
           this.cart.update();
       }
   }
}
</script>
<style scoped>

</style>