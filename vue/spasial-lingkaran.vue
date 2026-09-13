<template>
    <div>
        <b-modal id="lingkaran" title="Lingkaran" v-model="isOpen" hide-footer>
        <div class="row" id="myForm">
            <div class="col-lg-12">
                <div class="main-box">
                    <div class="main-box-body clearfix">
                        <label>Radius (Km)</label>
                        <input type="number" v-model="radius" class="form-control" required>
                        <br>
                        <label>Pilih Data Spasial (Point)</label>
                        <select2 v-if="proses" :options="options" v-model="id" placeholder="Pilih Data Lingkaran" class="col-lg-12" modal-id="lingkaran"></select2>
                        <br>
                        <label>Pilih Data Statistik</label>
                        <select2-tags v-if="proses" :options="optionsStatistik" v-model="statistikId" placeholder="Pilih Data Statistik" class="col-lg-12" modal-id="statistik"></select2-tags>
                    </div>
                    <div class="form-group">
                        <hr>
                        <div class="float-end">
                            <button class="btn btn-primary"
                                    @click="save()"
                                    :disabled="loading"
                                    data-test="button-form-submit">
                                    <b-spinner v-if="loading" small></b-spinner> Simpan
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
    module.exports  = {
        name: "spasial-lingkaran",
        props: ['value'],
        data: function () {
            return {
                id: null,
                isOpen: false,
                proses: false,
                loading: false,
                url: "/sdi/metadata",
                row: null,
                options: [],
                radius: null,
                optionsStatistik: [],
                statistikId: []
            }
        },
        components: {
          'select2': httpVueLoader('/sdi/vue/select2.vue'),
          'select2-tags': httpVueLoader('/sdi/vue/select2-tags.vue'),
        },
        methods: {
            reset: function(){
                this.isOpen = false;
                this.loading = false;
                this.id = null;
                this.statistikId = [];
                this.radius = null;
                this.optionsStatistik = [];
                this.options = [];
            },
            initialize: function(data) {
                this.reset();
                this.row = data;

                axios.get(this.url + '/getDataSpasialPoint')
                    .then(response => {
                        if (response.data) {
                            response.data.forEach((row, i) => {
                                this.options[i] = {
                                    id: row.id,
                                    text: '('+row.id+') '+row.portal.toUpperCase()+' - '+row.nama
                                }
                            });
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', err.response.data));
                
                this.statistik();
            },
            statistik: function() {
                this.isOpen = true;

                axios.get(this.url + '/getDataStatistik')
                    .then(response => {
                        if (response.data) {
                            response.data.forEach((row, i) => {
                                this.optionsStatistik[i] = {
                                    id: row.id,
                                    text: '('+row.id+') '+row.portal.toUpperCase()+' - '+row.nama
                                }
                            });

                            this.proses = true;
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', err.response.data));
            },
            save: function(){
                if(!this.radius || !this.id || !this.statistikId){
                    var msg = {
                        callback: 'infoSnackbar',
                        class: 'danger',
                        notification: 'Data wajib diisi.'
                    };

                    eventBus.$emit('openNotif', msg);
                    return;
                }

                this.loading = true;

                var payload = {
                    cmd: 'saveSpasialLingkaran',
                    data: {
                        id: this.id,
                        statistikId: this.statistikId,
                        row: this.row,
                        radius: this.radius
                    }
                };

                axios.post(this.url, payload)
                .then(response => {
                    var data = response.data;
                    if(data){
                        data.forEach(function (msg) {
                            eventBus.$emit('openNotif', msg);
                        });

                        this.isOpen = false;
                        this.loading = false;
                    }
                })
                .catch(e => {
                    eventBus.$emit('openNotif', e.response.data);
                    this.isOpen = false;
                })
            },
        },
        created: function () {
            this.reset();
            eventBus.$on('set-spasial-lingkaran', this.initialize);
        },
    }
</script>