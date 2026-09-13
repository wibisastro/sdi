<template>
    <b-modal id="history" size="xl" :title="row.title" scrollable centered>
        <b-row>
            <b-col cols="12">
                <b-form-input v-model="search" placeholder="Search..."></b-form-input>
            </b-col>
        </b-row>
        <b-row>&nbsp;</b-row>
        <b-table striped hover bordered
                 :items="filteredData"
                 :fields="fields"
                 :busy="isBusy"
                 :per-page="perPage"
                 :current-page="currentPage"
                 :caption="`Total row: ${items.length}`">
        </b-table>
        <b-container fluid>
            <b-row>
                <b-col>
                    <b-pagination
                        v-if="rows > perPage"
                        v-model="currentPage"
                        :total-rows="rows"
                        :per-page="perPage"
                        aria-controls="history"
                    ></b-pagination>
                </b-col>
            </b-row>
        </b-container>
    </b-modal>
</template>
<script>

module.exports = {
    name: 'table-modal',
    props: {
        getUrl: String,
        instance: String,
        perPage: {
            type: Number,
            default: 10
        },
        cmd: String
    },
    data: function() {
        return {
            items: [],
            isBusy: true,
            currentPage: 1,
            search: '',
            rows: 0,
            onInstance: '',
            fields: ['no','id','opd','nama'],
            row: []
        }
    },
    methods: {
        getData: function (row) {
            this.$bvModal.show('history');
            this.row = row;

            this.isBusy = true;
            var params = {
                cmd: this.cmd,
                data: row
            };

            axios.post(`${this.getUrl}`, params)
            .then(response => {
                if(response.data){
                    this.loadData(response.data);
                }
            })
            .catch(e => {
                console.log(e);
            })
        },
        loadData: function(data) {
            this.items=Array.from(Object.keys(data), k=>data[k]);
            this.isBusy = false;
        },
        setActiveInstance: function (instance) {
            this.onInstance = instance;
        },
        _humanize(str) {
            const words = str.split('_')
            let word = words.join(' ')
            return word.toUpperCase();
        },
    },
    computed: {
        filteredData: function () {
            let i = 1;
            let ar = [];
            this.items.forEach(row => {
                row['no'] = i;
                i++;
                ar.push(row)
            });

            if (this.search) {
                var search = this.search && this.search.toLowerCase();
                ar = ar.filter(function (row) {
                    return Object.keys(row).some(function (key) {
                        return String(row[key]).toLowerCase().indexOf(search) > -1
                    })
                });
            }

            this.rows = ar.length;
            return ar;
        },
    },
    created: function () {
        eventBus.$on("setTableModal", this.getData);
    }
}
</script>
<style>
    .table tbody > tr > td:first-child {
        font-size: 14px;
    }
    .pointer {
  cursor: pointer;
}
</style>