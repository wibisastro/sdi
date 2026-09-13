<template>
    <div>
        <chart-pie
            :width="500"
            :height="400"
            :labels="labels"
            :bg-colors="bgColors"
            :border-colors="bgColors"
            :values="values">
        </chart-pie>
    </div>
</template>
<script>
module.exports = {
    name: "dashboard-jumlah-daftar-data-chart-status",
    methods: {
        initialize() {
            this.loading = true;
            axios.get(`dashboardverval/jumlahDaftarDataStatusChart`)
            .then(res => {
                if (res.hasOwnProperty('data') && res.data.hasOwnProperty('class')) {
                    eventBus.$emit('openNotif', res.data);
                } else {
                    const values = [res.data.approved,
                                    res.data.pending,
                                    res.data.rejected
                                ];
                    this.values = Array.from(values);
                }

                this.loading = false;
            })
            .catch(e => {
                console.log(e);
                this.loading = false;
            })
        }
    },
    mounted() {
        this.initialize();
    },
    data() {
        return {
            labels: ['Approved', 'Pending', 'Rejected'],
            bgColors: ['rgba(139, 195, 74, 1)', 'rgba(254, 195, 84, 1)', 'rgba(232, 78, 64, 1)'],
            loading: false,
            values: [0, 0, 0]
        }
    },
    components: {
        'chart-pie': httpVueLoader('/sdi/vue/chart-pie.vue'),
    }
}
</script>
<style scoped>

</style>