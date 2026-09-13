<template>
    <div>
        <b-modal id="modal" title="Push" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body">
                            <p class="text-center">
                                Data akan dipush, sehingga membutuhkan waktu.
                            </p>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="submit()" class="btn btn-primary" :disabled="loading">
                                    <b-spinner v-if="loading" small></b-spinner>
                                    <span v-if="loading">Loading....</span>
                                    <span v-else>Push</span>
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
    name: "dssd-push",
    props: {
        getUrl: String
    },
    data() {
      return {
        id: null,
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
            
            axios.get(`${this.getUrl}/push/` + this.id)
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
        eventBus.$on('dssd-push', this.initialize);
    },
  }
  </script>