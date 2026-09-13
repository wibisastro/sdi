<template>
    <div>
        <b-modal id="modal" title="Hitung Rekap Kecamatan" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body text-center">
                            <p>
                                Rekap akan menghitung Data dilevel Kecamatan, sehingga membutuhkan waktu.
                            </p>
                            <p v-if="showTimer">
                                <small><b>{{ minutes }} : {{ seconds }}</b></small>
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
    name: "hitung-rekap-kecamatan-per-dataset",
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
        id: null
      }
    },
    methods: {
        initialize: function(id){
            this.isOpen = true;
            this.id = id;
        },
        hitung: async function(){
            this.loading = true;
            this.showTimer = true;
            this.startTimer();

            await this.hitungKabupaten();
        },
        hitungKabupaten: async function(){
            await axios.get(`${this.getUrl}/hitungRekapKabupaten/` + this.id)
                .then(response => {
                    var data = response.data;
                    this.reset();

                    if(data){
                        eventBus.$emit('openNotif', data);
                        eventBus.$emit("refreshData");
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
        eventBus.$on('set-rekap-kecamatan-perdata', this.initialize);
    },
  }
  </script>