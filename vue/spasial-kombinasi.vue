<template>
    <div>
        <b-modal id="modal-upload" title="Kombinasi" v-model="isOpen" hide-footer>
        <div class="row" id="myForm">
            <div class="col-lg-12">
                <div class="main-box">
                    <div class="main-box-body clearfix">
                        <label>Pilih Data Kombinasi</label>
                        <select2 v-if="proses" :options="options" v-model="ids" placeholder="Pilih Data Kombinasi" class="col-lg-12"></select2>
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
        name: "spasial-kombinasi",
        data: function () {
            return {
                ids: [],
                isOpen: false,
                proses: false,
                loading: false,
                url: "/sdi/metadata",
                row: null,
                options: []
            }
        },
        components: {
          'select2': httpVueLoader('/sdi/vue/select2-tags.vue'),
        },
        methods: {
            reset: function(){
                this.isOpen = false;
                this.loading = false;
                this.ids = [];
                this.options = [];
            },
            initialize: function(data) {
                this.reset();
                this.row = data;
                this.isOpen = true;

                axios.get(this.url + '/getDataSpasial')
                    .then(response => {
                        if (response.data) {
                            response.data.forEach((row, i) => {
                                this.options[i] = {
                                    id: row.id,
                                    text: '('+row.id+') '+row.portal.toUpperCase()+' - '+row.nama
                                }
                            });

                            this.proses = true;
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', err.response.data))
            },
            save: function(){
                this.loading = true;
                console.log(this.ids);
                var payload = {
                    cmd: 'saveSpasialKombinasi',
                    data: {
                        row: this.row,
                        id: this.ids
                    }
                };

                axios.post(this.url, payload)
                .then(response => {
                    var data = response.data;
                    if(data){
                        eventBus.$emit('openNotif', data);
                    }

                    this.isOpen = false;
                    this.loading = false;
                })
                .catch(e => {
                    eventBus.$emit('openNotif', e.response.data);
                    this.isOpen = false;
                })
            },
        },
        created: function () {
            eventBus.$on('set-spasial-kombinasi', this.initialize);
        },
    }
</script>