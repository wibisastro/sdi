<template>
    <div>
        <b-row>
            <b-col cols="12">
                <label><b>Daftar Data</b></label>
                <select2
                    v-if="proses"
                    :options="listData"
                    v-model="id"
                    modal-id="modal-tall"
                    class="col-lg-12">        
                </select2>
            </b-col>
        </b-row>
        <b-row>
            <b-col cols="6" class="mt-3 mb-3">
                <label><b>Kecamatan</b></label>
                <b-list-group>
                    <b-overlay :show="loadingKec">
                        <b-list-group-item v-if="total > 0" class="d-flex justify-content-between align-items-center" disabled>
                            <b>TOTAL NILAI KABUPATEN</b>
                            <b-badge variant="primary" pill>{{ total }}</b-badge>
                        </b-list-group-item>
                        <template v-for="row in listKecamatan">
                            <b-list-group-item class="d-flex justify-content-between align-items-center" button @click="setKelurahan(row.id)" :variant="kecId == row.id ? 'info' : ''">
                                {{ row.nama }}
                                <b-badge v-if="row.nilai" variant="primary" pill>{{ row.nilai }}</b-badge>
                            </b-list-group-item>
                        </template>
                    </b-overlay>
                </b-list-group>
            </b-col>
            <b-col cols="6" class="mt-3 mb-3">
                <label><b>Desa/Kelurahan</b></label>
                <b-list-group v-if="isKelurahan">
                    <b-overlay :show="loadingKel">
                        <template v-for="row in listKelurahan">
                            <b-list-group-item class="d-flex justify-content-between align-items-center">
                                {{ row.nama }}
                                <b-badge v-if="row.nilai" variant="primary" pill>{{ row.nilai }}</b-badge>
                            </b-list-group-item>
                        </template>
                    </b-overlay>
                </b-list-group>
            </b-col>
        </b-row>
    </div>
  </template>

  <script>
  module.exports = {
    name: "dashboard-wilayah",
    props: {
        getUrl: String
    },
    components: {
      'select2': httpVueLoader('/sdi/vue/select2.vue'),
    },
    data() {
        return {
            id: null,
            kecId: null,
            proses: false,
            isKelurahan: false,
            listData: [],
            listKecamatan: [],
            listKelurahan: [],
            total: 0,
            loadingKel: false,
            loadingKec: false
        }
    },
    watch: {
        id: function () {
            this.isKelurahan = false;
            this.kecId = null;
            this.total = 0;

            this.getDatasetKecamatan();
        }
    },
    methods: {
        initialize: function(){
            axios.get(`${this.getUrl}/getDaftarData`)
                .then(response => {
                    if (response.data) {
                        response.data.forEach((row, i) => {
                            this.listData[i] = {
                                id: row.id,
                                text: row.opd.toUpperCase() + ' | ' + '(' + row.id + ') ' + row.nama + ' | ' + row.satuan + ' - ' + row.rekap
                            }
                        });

                        this.proses = true;
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                })
        },
        getDatasetKecamatan: function(){
            this.loadingKec = true;

            axios.get(`${this.getUrl}/getDatasetKecamatan/` + this.id)
                .then(response => {
                    var data = response.data;
                    if(data){
                        this.listKecamatan = data.list;

                        if(data.total){
                           this.total = data.total.nilai; 
                       }
                    }
                    this.loadingKec = false;
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.loadingKec = false;
                })
        },
        setKelurahan: function(kecId){
            this.kecId = kecId;
            this.loadingKel = true;

            var payload = {
                cmd: 'getDatasetKelurahan',
                data: {
                    id: this.id,
                    kec_id: kecId
                }
            };

            axios.post(this.getUrl, payload)
            .then(response => {
                var data = response.data;
                if(data){
                    if(data){
                        this.listKelurahan = data;
                        this.isKelurahan = true;
                    }
                }
                this.loadingKel = false;
            })
            .catch(e => {
                console.log(e);
                this.loadingKel = false;
            })
        },
    },
    created() {
        this.initialize();
        this.getDatasetKecamatan();
    },
  }
  </script>