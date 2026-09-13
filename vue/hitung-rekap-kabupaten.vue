<template>
    <div>
        <b-modal id="modal" title="Hitung Rekap Kabupaten" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body">
                            <p class="text-center">
                                Rekap akan menghitung semua Data dilevel Kabupaten, sehingga membutuhkan waktu.
                            </p>
                            <p v-if="showTimer" class="text-center">
                                <b>{{ minutes }} : {{ seconds }}</b>
                            </p>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="hitung()" class="btn btn-primary" :disabled="loading">
                                    <b-spinner v-if="loading" small></b-spinner>
                                    <span v-if="loading">Sedang hitung Rekap....</span>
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
    name: "hitung-rekap-kabpaten",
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
      }
    },
    methods: {
        initialize: function(){
            this.isOpen = true;
        },
        hitung: function(){
            this.loading = true;
            this.showTimer = true;
            this.startTimer();
            
            axios.get(`${this.getUrl}/hitungRekapKabupaten`)
                .then(response => {
                    var data = response.data;
                    if(data){
                        eventBus.$emit('openNotif', data);
                        eventBus.$emit("refreshDataprodusendata_kab");
                    }
                    this.reset();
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
        eventBus.$on('set-hitung-rekap-kabupaten', this.initialize);
    },
  }
  </script>