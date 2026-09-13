<template>
    
    <div class="">
        <button class="fa fa-arrow-up btn btn-info" title="Drill-up" @click="getBack()" data-test="button-drillup">
        </button>
    </div>
    
</template>

<script>

module.exports = {
    name: "drillup",
    props: {
        pathUrl: String,
        isHorizontal: Boolean,
        isActive: Boolean,
        instance: {
            type: String,
            default: ""
        },
        urlListener: String,
    },
    data() {
        return {
            pathData: [],
            onInstance: "",
            myId: 0,
            myLevel: '',
        }
    },
    methods: {
        setLevel: function (data) {
            return data.toUpperCase();
        },
        loadData: function (data) {
            if (data) {
                this.pathData = Array.from(Object.keys(data), k => data[k]);
                if(data.length >= 2) {
                    var temp = data[data.length-2];
                }
                else {
                    var temp = data[data.length-1];
                }
                
                this.myId = temp.id;
                this.myLevel = temp.level_label;
                
                eventBus.$emit('lastLevel',this.pathData[this.pathData.length-1]);
            }
        },
        getData: function (id) {
            let url;
            if (id) { url = this.pathUrl + '/' + id }
            else { url = this.pathUrl }

            let printUrl;
            let linger = url.indexOf('-1');
            let reset = url.indexOf('-2');

            if (linger > 0 || reset > 0)
            {
                printUrl = 'Invalid';
            } else {
                printUrl = url.replace(this.instance + '/', '');
            }

            eventBus.$emit('printUrl' + this.urlListener, printUrl);
            axios.get(url)
                .then(response => this.loadData(response.data))
                .catch(error => this.onGetDataFail(error.response.data));
        },
        onGetDataFail: function (data) {
            eventBus.$emit('openNotif', data);
        },
        getBack: function() {
            // console.log(this.myId)
            if (this.instance) {
                eventBus.$emit('setInstance', this.instance);
                eventBus.$emit('setGetUrl', this.instance);
            }
            if (this.myId == 0) { this.myId = -2; }
            
            eventBus.$emit('getChildren',this.myId);
            eventBus.$emit('refreshPath'+this.instance,this.myId);
            this.getData(this.myId);
        },
        setId: function (data) {
            if(typeof data == 'object') {
                data = data["id"];
            }
            // console.log(typeof data)
            this.myId = data;
        }
    },
    created: function () {
        eventBus.$on('drillup', this.setId);
    }
}
</script>

<style scoped>
a {
    cursor: pointer;
}
</style>
