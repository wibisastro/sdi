<template>
    <div>
        <b-modal id="modal" title="Hitung Formula" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="form-group text-center">
                            <label>Daftar Data</label>
                            <br>
                            <select2-tags style="width: 100%" :options="optionsDaftarData" v-model="daftarDataIds" placeholder="Pilih Data" class="col-lg-12"></select2-tags>
                            <p v-if="namaKel">
                                <small><b>Sedang Hitung Formula Desa/Kelurahan {{ namaKel }}</b></small>
                            </p>
                            <p v-if="showTimer">
                                <small><b>{{ minutes }} : {{ seconds }}</b></small>
                            </p>
                            <b-progress v-if="isProgress" :value="progress" :max="max" show-progress animated></b-progress>
                            <p v-if="isProgress"><small>Progress: <strong>{{ progress }} / {{ max }}</strong></small></p>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="hitung()" class="btn btn-primary" :disabled="loading || daftarDataIds.length == 0">
                                    <b-spinner v-if="loading" small></b-spinner>
                                    <span v-if="loading">Sedang hitung Formula....</span>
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
  module.exports = {
    name: "hitung-rekap-data-kabpaten",
    props: {
        getUrl: String,
        value: String
    },
    data() {
      return {
        isOpen: false,
        loading: false,
        daftarDataIds: [],
        optionsDaftarData: [],
        showTimer: false,
        totalTimeInSeconds: 0,
        minutes: 0,
        seconds: 0,
        timer: null,
        progress: 0,
        max: 0,
        isProgress: false,
        listKelurahan: [],
        namaKel: null,
      }
    },
    components: {
        'select2-tags': httpVueLoader('/sdi/vue/select2-tags.vue'),
    },
    methods: {
        initialize: function(){
            this.loadDaftarData();
            this.loadKelurahan();
        },
        loadDaftarData: function () {
            axios.get(`${this.getUrl}/getDaftarDataFormula`)
                .then(response => {
                    var data = response.data;
                    if (data) {
                        data.forEach((row, i) => {
                            this.optionsDaftarData[i] = {
                                id: row.id,
                                text: '('+row.id+') '+row.portal.toUpperCase()+' - '+row.nama+'|'+row.type,
                                model: row
                            }
                        });
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.reset();
                })
        },
        loadKelurahan: function(){
            axios.get(`${this.getUrl}/getKelurahan`)
                .then(response => {
                    var data = response.data;
                    if(data){
                        this.listKelurahan = data;
                        this.loading = false;
                    }

                    if(this.listKelurahan){
                        this.max = this.listKelurahan.length;
                    }

                    this.isOpen = true;
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.reset();
                })
        },
        hitung: async function(){
            this.isProgress = true;
            this.loading = true;
            this.showTimer = true;
            this.startTimer();
            
            for (let i = 0; i < this.listKelurahan.length; i++) {
                await this.hitungRekap(this.listKelurahan[i]);
                this.progress = i + 1;
            }

            this.reset();
            eventBus.$emit("refreshDataprodusendata_kab");
        },
        hitungRekap: async function(row){
            this.namaKel = row.nama_kel;
            var list = this.optionsDaftarData.filter(x => this.daftarDataIds.includes(x.id));

            var payload = {
                cmd: 'hitungUlangFormula',
                data: {
                    wilayah_id: row.id,
                    list: list
                }
            };

            await axios.post(this.getUrl, payload)
                .then(response => {
                    var data = response.data;
                    if(data){
                        var notif = {
                            'class': 'success',
                            'callback': 'infoSnackbar',
                            'notification': 'Hitung Formula Desa/Kelurahan ' + row.nama_kel + ' Selesai.'
                        }
                        eventBus.$emit('openNotif', notif);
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
            this.daftarDataIds = [];
            this.progress = 0;
            this.max = 0;
            this.isProgress = false;
            this.stopTimer();
            this.listKelurahan = [];
            this.namaKel = null;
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
        eventBus.$on('set-hitung-rekap-kelurahan', this.initialize);
    },
  }
  </script>