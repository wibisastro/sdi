<template>
    <div>
        <button class="btn btn-primary me-2" @click="initialize">Copy to Local</button>
        <b-modal id="modal" title="Copy" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body">
                            <p class="text-center">
                                Sedang copy data ke Lokal, sehingga membutuhkan waktu.
                            </p>
                            <b-progress v-if="isProgress" :value="progress" :max="totalData" show-progress animated></b-progress>
                            <p v-if="isProgress"><small>Progress: <strong>{{ progress }} / {{ totalData }}</strong></small></p>
                        </div>
                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button type="button" @click="copy()" class="btn btn-primary" :disabled="loading">
                                    <b-spinner v-if="loading" small></b-spinner>
                                    <span v-if="loading">Copy....</span>
                                    <span v-else>Copy</span>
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
    name: "dssd-copy",
    props: {
        getUrl: String
    },
    data() {
        return {
            loading: false,
            isOpen: false,
            totalData: 0,
            chunkSize: 500,
            progress: 0,
            max: 0,
            isProgress: false,
        }
    },
    methods: {
        initialize: function(){
            this.countData();
        },
        countData: function () {
            axios.get(`${this.getUrl}/count`)
                .then(response => {
                    var data = response.data;
                    if(data){
                        this.totalData = data.totalRecord;
                        this.isOpen = true;
                    }
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                });
        },
        copy: async function(){
            var data = Array.from({ length: this.totalData }, (_, i) => i + 1);
            var chunkedData = this.chunkArray(data, this.chunkSize);

            this.isProgress = true;

            for (let index = 0; index < chunkedData.length; index++) {
                const start = index * this.chunkSize;
                const end = (index + 1) * this.chunkSize;

                const max = Math.min((index + 1) * this.chunkSize, this.totalData);

                await this.startCopy(start, end);
                this.progress = max;
            }

            this.reset();
        },
        startCopy: async function(start, end){
            var payload = {
                cmd: 'copy',
                data: {
                    start: start,
                    end: end
                }
            };

            await axios.post(this.getUrl, payload)
            .then(response => {
                var data = response.data;
                if(data){
                    eventBus.$emit('openNotif', data);
                }

                // this.reset();
            })
            .catch(err => {
                eventBus.$emit('openNotif', err.response.data);
                // this.reset();
            })
        },
        chunkArray: function(array, chunkSize) {
            const result = [];
            for (let i = 0; i < array.length; i += chunkSize) {
                result.push(array.slice(i, i + chunkSize));
            }
            return result;
        },
        reset: function(){
            this.isOpen = false;
            this.isProgress = false;
            this.progress = 0;
            this.loading = false;
        }
    }
}
</script>