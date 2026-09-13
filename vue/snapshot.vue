<template>
    <div>
        <b-modal id="modal" title="Snapshot" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="form-group text-center">
                            <label>Daftar Data</label>
                            <br>
                            <select2-tags style="width: 100%" :options="optionsDaftarData" v-model="daftarDataIds" placeholder="Pilih Data" class="col-lg-12"></select2-tags>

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
                                    <span v-if="loading">Sedang snapshot....</span>
                                    <span v-else>Snapshot</span>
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
    name: "snapshot",
    props: {
        getUrl: String,
        instance: String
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
        daftarDataIds: [],
        optionsDaftarData: [],
        progress: 0,
        max: 0,
        isProgress: false
      }
    },
    components: {
        'select2-tags': httpVueLoader('/sdi/vue/select2-tags.vue'),
    },
    methods: {
        initialize: function(){
            this.loadData();
        },
        loadData: function(){
            axios.get(`${this.getUrl}/getData`)
                .then(response => {
                    var data = response.data;
                    if (data) {
                        data.forEach((row, i) => {
                            this.optionsDaftarData[i] = {
                                id: row.id,
                                text: '('+row.id+') ' +row.nama,
                                model: row
                            }
                        });
                        
                        this.isOpen = true;
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                    this.reset();
                })
        },
        hitung: async function(){
            this.max = this.daftarDataIds.length;

            this.isProgress = true;
            this.loading = true;
            this.showTimer = true;
            this.startTimer();

            var data = this.optionsDaftarData.filter(x => this.daftarDataIds.includes(x.id));

            for (let i = 0; i < data.length; i++) {
                await this.snapshot(data[i]);
                this.progress = i + 1;
            }

            this.reset();
            eventBus.$emit("refreshData" + this.instance, 0);
        },
        snapshot: async function(row){
            var payload = {
                cmd: 'snapshotData',
                data: {
                    item: row.model
                }
            };

            await axios.post(this.getUrl, payload)
                .then(response => {
                    var data = response.data;
                    if(data){
                        eventBus.$emit('openNotif', data);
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
            this.optionsDaftarData = [];
            this.progress = 0;
            this.max = 0;
            this.isProgress = false;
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
        eventBus.$on('set-snapshot', this.initialize);
    },
  }
  </script>