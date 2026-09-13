<template>
    <div>
        <b-modal id="modal" title="Disable" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body">
                            <div class="form-group text-center">
                                <label>Catatan</label>
                                <textarea v-model="notes" class="form-control" placeholder="Masukan Catatan" :disabled="loading"></textarea>
                            </div>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="submit()" class="btn btn-primary" :disabled="loading">
                                    <b-spinner v-if="loading" small></b-spinner>
                                    <span v-if="loading">Loading....</span>
                                    <span v-else>Disable</span>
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
    name: "dssd-disable",
    props: {
        getUrl: String
    },
    data() {
      return {
        id: null,
        notes: null,
        isOpen: false,
        loading: false,
      }
    },
    methods: {
        initialize: function(id){
            this.isOpen = true;
            this.id = id;
        },
        submit: function(){
            this.loading = true;
            
            if(this.notes == '' || this.notes == null){
                var notification = {
                    class: 'warning',
                    callback: 'infoSnackbar',
                    notification: 'Berikan Catatan !'
                };

                eventBus.$emit('openNotif', notification);
                this.reset();

                return;
            }

            var payload = {
                cmd: 'disable',
                data: {
                    id: this.id,
                    notes: this.notes
                }
            };

            axios.post(this.getUrl, payload)
                .then(response => {
                    var data = response.data;
                    if(data){
                        eventBus.$emit('openNotif', data);
                        eventBus.$emit("refreshData");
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
        },
    },
    created() {
        eventBus.$on('dssd-disable', this.initialize);
    },
  }
  </script>