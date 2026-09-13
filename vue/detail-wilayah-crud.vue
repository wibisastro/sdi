<template>
    <div class="row mb-5" v-if="item && !item.hasOwnProperty('_display_type')">
        <div class="col-lg-12">
            <button type="button" class="btn btn-sm btn-primary mb-2" @click="setWebgridKec()" v-if="isTableKec && item.profile != 'Walidata Daerah'">Input Data</button>
            <button type="button" class="btn btn-sm btn-primary mb-2" @click="setBrowseKec()" v-if="isWebgridKec">Browse</button>
            <div class="card">
                <div class="card-body">
                    <div class="row" v-if="isTableKec">
                        <table class="table table-bordered">
                            <thead>
                                <tr class="text-center">
                                    <th></th> 
                                    <th>No</th>
                                    <th>Kecamatan</th>
                                    <template v-for="(th, index) in item.column">
                                    <th>{{ th }}</th>
                                    </template>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody v-for="(tr, index) in item.data" :key="index">
                                <tr>
                                    <td class="text-center">
                                    <i class="text-primary"
                                        :class="{
                                            'fa fa-minus-circle': expandedRows.includes(item.id +'-'+ index),
                                            'fa fa-plus-circle': !expandedRows.includes(item.id +'-'+ index)
                                        }"
                                        @click="toggleRow(item.id +'-'+ index, tr)">
                                    </i>
                                    </td>
                                    <td class="text-center">{{ index + 1 }}</td>
                                    <td v-for="(td, tdIndex) in tr" :key="tdIndex">{{ td }}</td>
                                    <td class="text-center">
                                        <b-dropdown id="dropdown-right" right  variant="primary" size="sm"
                                        :data-test="`button-action-${tr.id}`">
                                            <template #button-content>
                                                <i class="fa fa-cog"></i>
                                            </template>
                                            <b-dropdown-item @click="setRekapKelurahan(tr)">
                                                <i class="fa fa-copy"></i> Rekap Desa/Kelurahan
                                            </b-dropdown-item>
                                        </b-dropdown>
                                    </td>
                                </tr>

                                <tr v-show="expandedRows.includes(item.id +'-'+ index)">
                                    <td :colspan="3 + item.column.length">
                                    <div class="row mb-5">
                                        <div class="col-lg-12">
                                            <b-spinner style="margin-left: 50%;" variant="info" label="Memuat..." v-if="loading && !rowKelurahan[item.id +'-'+ index]"></b-spinner>  
                                            <button type="button" class="btn btn-sm btn-primary mb-2" @click="setWebgridKel(item.id +'-'+ index)" v-if="isTableKel[[item.id +'-'+ index]] && item.profile != 'Walidata Daerah'">Input Data</button>
                                            <button type="button" class="btn btn-sm btn-primary mb-2" @click="setBrowseKel(item.id +'-'+ index, tr)" v-if="isWebgridKel [item.id +'-'+ index]">Browse</button>
                                            <div class="card">
                                                <div class="card-body">
                                                    <div class="row" v-if="isTableKel[item.id +'-'+ index]">
                                                        <table class="table table-bordered">
                                                            <thead>
                                                                <tr class="text-center">
                                                                    <th>No</th>
                                                                    <th>Desa/Kelurahan</th>
                                                                    <template v-for="(th, y) in item.column">
                                                                        <th>{{ th }}</th>
                                                                    </template>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr v-for="(trKel, kelIndex) in rowKelurahan[item.id +'-'+ index]" :key="kelIndex">
                                                                    <td class="text-center">{{ kelIndex + 1 }}</td>
                                                                    <td v-for="(tdKel, tdKelIndex) in trKel" :key="tdKelIndex">{{ tdKel }}</td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <webgrid-perdataset
                                                        v-if="isWebgridKel[item.id +'-'+ index]"
                                                        :id="item.id"
                                                        :is-active="isWebgridKel[item.id +'-'+ index]"
                                                        :post-url="getUrl"
                                                        :header="dataKelurahan[item.id +'-'+ index].column_webgrid"
                                                        :list="dataKelurahan[item.id +'-'+ index].list_webgrid">
                                                    </webgrid-perdataset>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <webgrid-perdataset
                        v-if="isWebgridKec"
                        :is-active="isWebgridKec"
                        :id="item.id"
                        :post-url="getUrl"
                        :header="item.column_webgrid"
                        :list="item.data_webgrid">
                    </webgrid-perdataset>
                </div>
            </div>
        </div>

        <b-modal :id="'modal' + modalId" title="Hitung Rekap Desa/Kelurahan" v-model="isOpen" hide-footer>
            <div class="row" :id="'myForm' + modalId">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body text-center">
                            <p>
                                Rekap akan menghitung Data dilevel Kelurahan, sehingga membutuhkan waktu.
                            </p>
                            <p v-if="showTimer">
                                <small><b>{{ minutes }} : {{ seconds }}</b></small>
                            </p>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="hitungRekap()" class="btn btn-primary" :disabled="loading">
                                    <b-spinner v-if="loading" small></b-spinner>
                                    <span v-if="loading">Loading...</span>
                                    <span v-else>Hitung</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </b-modal>
    </div>
</template>

<script>
    module.exports =  {
        name: "detail_wilayah-crud",
        components: {
            'webgrid-perdataset': httpVueLoader('/sdi/vue/webgrid-perdataset.vue'),
        },
        props: {
            row: Object,
            getUrl: String
        },
        data() {
            return {
                expandedRows: [],
                item: this.row,
                rowKelurahan: [],
                loading: false,
                isTableKec: true,
                isWebgridKec: false,
                isTableKel: [],
                isWebgridKel: [],
                dataKelurahan: [],
                modalId: null,
                isOpen: false,
                showTimer: false,
                totalTimeInSeconds: 0,
                minutes: 0,
                seconds: 0,
                timer: null,
            }
        },
        methods: {
            toggleRow(key, row) {
                const index = this.expandedRows.indexOf(key);
                
                if (index > -1) {
                    this.expandedRows.splice(index, 1);
                } else {
                    this.loading = true;
                    this.expandedRows.push(key);

                    this.getDetailKel(key, row);
                }
            },
            setWebgridKec: function(){
                this.isTableKec = false;
                this.isWebgridKec = true;
            },
            setBrowseKec: function(){
                this.getDetailKec();

                this.isTableKec = true;
                this.isWebgridKec = false;
            },
            setWebgridKel: function(key){
                this.isTableKel[key] = false;
                this.isWebgridKel[key] = true;
            },
            setBrowseKel: function(key, row){
                this.getDetailKel(key, row);
                
                this.isTableKel[key] = true;
                this.isWebgridKel[key] = false;
            },
            getDetailKec: function(){
                axios.get(`${this.getUrl}/detail/` + this.item.id)
                .then(response => {
                    var data = response.data;
                    if(data){
                        this.item = data;
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.reset();
                })
            },
            getDetailKel: function(key, row){
                var listKecamatan = this.row.list_kecamatan;
                var namaWilayah = row[0];

                var cariDataWilayah = listKecamatan.find(x => x.nama == namaWilayah);
                var wilayahId = cariDataWilayah.id;

                var arr = key.split("-");
                var id = arr[0];
                
                var payload = {
                    cmd: 'getDetailKelurahan',
                    data: {
                        id: id,
                        wilayah_id: wilayahId
                    }
                };

                axios.post(this.getUrl, payload)
                .then(response => {
                    var data = response.data;
                    if(data){
                        this.rowKelurahan[key] = data.list;
                        this.dataKelurahan[key] = data;

                        this.isTableKel[key] = true;
                        this.isWebgridKel[key] = false;
                    }
                    this.loading = false;
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.loading = false;
                })
            },
            setRekapKelurahan: function(row){
                var nama = row[0];
                var listKecamatan = this.row.list_kecamatan;

                var cariDataWilayah = listKecamatan.find(x => x.nama == nama);

                if(cariDataWilayah){
                    var wilayahId = cariDataWilayah.id;
                
                    this.modalId = wilayahId;
                    this.isOpen = true;
                }
            },
            hitungRekap: function(){
                var payload = {
                    cmd: 'hitungRekapKecamatan',
                    data: {
                        id: this.item.id,
                        wilayah_id: this.modalId
                    }
                };

                axios.post(this.getUrl, payload)
                    .then(response => {
                        var data = response.data;
                        this.reset();
                        
                        if(data){
                            eventBus.$emit('openNotif', data);
                            this.getDetailKec();
                        }
                    })
                    .catch(err => {
                        eventBus.$emit('openNotif', err.response.data);
                        this.reset();
                    })
            },
            reset: function(){
                this.loading = false;
                this.isOpen = false;
                this.showTimer = false;
                this.stopTimer();
            },
            startTimer: function() {
                this.timer = setInterval(() => {
                    this.totalTimeInSeconds += 1;
                    this.minutes = Math.floor(this.totalTimeInSeconds / 60);
                    this.seconds = this.totalTimeInSeconds % 60;
                }, 1000);
            },
            stopTimer: function() {
                clearInterval(this.timer);
                this.timer = null;
                this.minutes = 0;
                this.seconds = 0;
                this.totalTimeInSeconds = 0;
            },
        },
        created() {
        },
    }
</script>

<style >
    .left-20 {
        margin-left: 20px;
    }
    .left--20 {
        margin-left: -20px;
    }
    .card-body {
        font-size: 12px;
    }
    .row-detail .col-2:after, .row-detail .col-4:after {
      content: ':';
      top: 0;
      right: 0;
      position: absolute;
    }
</style>