<template>
    <div>
        <b-modal id="modal" title="Hitung Rekap Kecamatan dan Kabupaten" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body text-center">
                            <p>
                                Rekap akan menghitung semua Data dilevel Kecamatan dan Kabupaten, sehingga membutuhkan waktu.
                            </p>
                            <p v-if="namaKec">
                                <small><b>Sedang Hitung Ulang Rekap Kecamatan {{ namaKec }}</b></small>
                            </p>
                            <p v-if="showTimer">
                                <small><b>{{ minutes }} : {{ seconds }}</b></small>
                            </p>
                            <b-progress v-if="isProgress" :value="progress" :max="max" show-progress animated></b-progress>
                            <p v-if="isProgress"><small>Progress: <strong>{{ progress }} / {{ max }}</strong></small></p>
                            <p v-if="isKab">
                                <small>Mohon tunggu sebentar, sedang Hitung Ulang Rekap Kabupaten</small>
                            </p>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="hitung()" class="btn btn-primary" :disabled="loading">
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
  module.exports = {
    name: "hitung-rekap-kecamatan",
    props: {
        getUrl: String
    },
    data() {
      return {
        isOpen: false,
        loading: false,
        showTimer: false,
        totalTimeInSeconds: 0,
        minutes: 0,
        seconds: 0,
        timer: null,
        listKecamatan: [],
        namaKec: null,
        progress: 0,
        max: 0,
        isProgress: false,
        isKab: false
      }
    },
    methods: {
        initialize: function(){
            this.isOpen = true;
            this.loading = true;
            
            this.loadKecamatan();
        },
        loadKecamatan: function(){
            axios.get(`${this.getUrl}/getKecamatan`)
                .then(response => {
                    var data = response.data;
                    if(data){
                        this.listKecamatan = data;
                        this.loading = false;
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.reset();
                })
        },
        hitung: async function(){
            this.max = this.listKecamatan.length;

            this.isProgress = true;
            this.loading = true;
            this.showTimer = true;
            this.startTimer();

            for (let i = 0; i < this.listKecamatan.length; i++) {
                await this.hitungKecamatan(this.listKecamatan[i]);
                this.progress = i + 1;
            }

            await this.hitungKabupaten();
        },
        hitungKecamatan: async function(row){
            this.namaKec = row.nama;

            await axios.get(`${this.getUrl}/hitungRekapKecamatan/` + row.id)
                .then(response => {
                    var data = response.data;
                    if(data){
                        var notif = {
                            'class': 'success',
                            'callback': 'infoSnackbar',
                            'notification': 'Hitung Ulang Rekap Kecamatan ' + row.nama + ' Selesai.'
                        }
                        eventBus.$emit('openNotif', notif);
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.reset();
                })
        },
        hitungKabupaten: async function(){
            this.isKab = true;
            await axios.get(`${this.getUrl}/hitungRekapKabupaten`)
                .then(response => {
                    var data = response.data;
                    this.reset();

                    if(data){
                        eventBus.$emit('openNotif', data);
                        eventBus.$emit("refreshDataprodusendata_kab");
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
            this.listKecamatan = [];
            this.progress = 0;
            this.max = 0;
            this.isProgress = false;
            this.namaKec = null;
            this.isKab = false;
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
        eventBus.$on('set-hitung-rekap-kecamatan', this.initialize);
    },
  }
  </script>