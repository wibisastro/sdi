<template>
    <div>
        <button class="btn btn-primary me-2" @click="initialize">Chat</button>
        <b-modal id="modal" title="Chat" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body text-center">
                            <label>Prompt</label>
                            <textarea v-model="prompt" class="form-control" placeholder="Masukan Prompt" :disabled="loading" rows="10"></textarea>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="submit()" class="btn btn-primary" :disabled="loading">
                                    <b-spinner v-if="loading" small></b-spinner>
                                    <span v-if="loading">Simpan....</span>
                                    <span v-else>Simpan</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </b-modal>
        <!-- <div class="card mt-3">
            <div class="card-header">
                Prompt
            </div>
            <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                <div v-html="formattedPrompt"></div>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-header">
                Response
            </div>
            <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                <div v-html="formattedResponse"></div>
            </div>
        </div> -->
    </div>
</template>
<script>
module.exports = {
    name: "chatgpt",
    props: {
        getUrl: String
    },
    data() {
        return {
            loading: false,
            isOpen: false,
            prompt: null,
            formattedPrompt: null,
            formattedResponse: null
        }
    },
    mounted: function() {
    },
    methods: {
        initialize: function(){
            this.isOpen = true;
        },
        submit: async function(){
            this.loading = true;

            if(!this.prompt){
                var notification = {
                    class: 'warning',
                    callback: 'infoSnackbar',
                    notification: 'Masukan Prompt !'
                };

                eventBus.$emit('openNotif', notification);
                this.reset();

                return;
            }

            var payload = {
                cmd: 'chat',
                data: {
                    prompt: this.prompt
                }
            };

            await axios.post(this.getUrl, payload)
            .then(response => {
                var data = response.data;
                if(data){
                    eventBus.$emit('openNotif', data);
                    eventBus.$emit('refreshData', 0);
                }

                this.reset();
            })
            .catch(err => {
                eventBus.$emit('openNotif', err.response.data);
                this.reset();
            })
        },
        // loadChat: function(){
        //     axios.get(`${this.getUrl}/loadChat`)
        //         .then(response => {
        //             var data = response.data;
        //             if(data){
        //                 this.formattedPrompt = data.prompt;
        //                 this.formattedResponse = data.response;
        //             }
        //         })
        //         .catch(err => {
        //             eventBus.$emit('openNotif', err.response.data);
        //         });
        // },
        reset: function(){
            this.isOpen = false;
            this.loading = false;
            this.prompt = null;
        }
    }
}
</script>