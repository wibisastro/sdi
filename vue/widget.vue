<template>
<div class="main-box" v-if="isActive">
    <header class="main-box-header clearfix">
        <h2>Pilih {{ maxLevelLabel }}
            <span 
                v-if="explore" 
                class="label label-default" 
                @click="toggleExplore" 
                style="color:white;font-size:10px;font-weight:500;cursor:pointer;padding:2px 4px;margin-left:5px;border-radius:2px;background-color:gold;vertical-align:middle"
            >Explore</span>
        </h2>
    </header>

    <div class="main-box-body clearfix">
        <form role="form"> 
            <template v-for="(path, pathIdx) in pathData" :key="pathIdx">
            <div class="form-group" v-if="path['level']<=maxLevel">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <div class="input-group-text" style="min-width: 100px">{{ setLevel(path['level_label'],path['level']) }}</div>
                    </div>
                    <input type="text" class="form-control" v-model="path['caption']" readonly @click="getBack(path['id'])" style="cursor: pointer; height: 37px">
                    <div class="input-group-append" style="cursor: pointer">
                        <button @click="getBack(path['id'])" class="btn btn-primary fa fa-refresh" type="button"></button>
                    </div>
                </div>
            </div>
            </template>
            <div class="form-group" v-if="pathData.length && pathData[pathData.length-1]['level']<maxLevel">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <div class="input-group-text" style="min-width: 100px">{{ wilayahName(listData[0]) == 'KELURAHAN' ? 'KELURAHAN/DESA' : wilayahName(listData[0]) }}</div>
                    </div>
                    <select id="mySelect" ref="mySelect" class="form-control" v-model="wilayah" @change="getChildren(listData[0])" style="cursor: pointer; height: 37px">
                        <option value="" disabled>Pilih...</option>
                        <option v-for="(val, key) in filteredData" :value="val['id']">
                            {{ val['nama'] }}
                        </option>
                    </select>
                    <div class="input-group-append">
                        <button style="width: 35px" class="btn btn-primary" disabled type="button">{{ countOpt }}</button>
                    </div>
                </div>
            </div>

        </form>
    </div>
</div>
</template>

<script>

module.exports = {
    name: 'widget',
    props: {
        pathUrl: String,
        isHorizontal: Boolean,
        explore: Boolean,
        instance: {
            type: String,
            default: ""
        },
        urlListener: {
            type: String,
            default: ""
        },
        getUrl: String,
        independent: Boolean,
        maxLevel: {
            type: Number,
            default: 4
        },
        maxLevelLabel: String,
        validLevel: {
            type: Object,
            default: function () {
                return {
                    level: '',
                    level_label: ''
                }
            }
        },
        zeroLevelLabel: {
            type : String,
            default: 'MONEV'
        }
    },
    data () {
        return {
            pathData: [],
            isActive: false,
            onInstance: "",
            listData: [],
            filteredData: [],
            wilayah: 0,
            lastData: {}
        }
    },
    methods: {
        wilayahName: function (data) {
            if (typeof data !== 'undefined') {
                if (data.hasOwnProperty('level_label')) {
                    if (data.level === this.validLevel.level) {
                        return this.validLevel.level_label.toUpperCase();
                    } else {
                        return data.level_label.toUpperCase();
                    }
                }
            }
            return "No Data";
        },
        setLevel: function (data, level) {
            if (level === this.maxLevel) {
                // eventBus.$emit('lastLevel',this.pathData[level]);   
            }
            if (level === 0) {data=this.zeroLevelLabel;}
            return data.toUpperCase();
        },
        getChildren: function (data) {
            if (data.level < this.maxLevel) {
                this.filteredData = [];
                this.getData(this.wilayah);
            }
            else {
                const rdi = this.filteredData.findIndex(row => row.id === this.wilayah);
                this.lastData = this.filteredData[rdi];
                eventBus.$emit('lastLevel',
                    {'data': this.lastData, 'parent': this.pathData[this.pathData.length-2]});
            }
        },
        getData: function(id) {
            const url = this.printUrl(id);
            this.filteredData = [];
            this.wilayah = 0;
            axios.get(url)
                .then(response => this.loadData(response.data))
                .catch(error => this.onGetDataFail(error.response.data));
        },
        loadData: function(data) {
            if (data) {
                this.pathData=Array.from(Object.keys(data), k=>data[k]);
            }
            this.isActive = this.pathData.length > 0;
            this.getSubord(this.pathData);
            this.emit();
            // eventBus.$emit('loadingDone');
        },
        getSubord: function (data) {
            // eventBus.$emit('loadingStart');
            if (typeof data !== 'undefined') {
                axios.get(this.getUrl+'/listWilayah/1/-1')
                    .then(response => this.loadList(response.data))
                    .catch(error => this.onGetDataFail(error.response.data));
            }
        },
        loadList: function(data) {
            this.listData=Array.from(Object.keys(data), k=>data[k]);
            for(let x in data) {
                if(this.checkBranch(data[x])) {
                    this.filteredData.push(data[x])
                }
            }
            // eventBus.$emit('loadingDone');
        },
        checkBranch: function (data) {
            if (data.hasOwnProperty('level')) {
                if (data.level === this.validLevel.level) {
                    return data.level_label === this.validLevel.level_label;
                } else {
                    return true;
                }
            }
            return false;
        },
        onGetDataFail: function(data) {
            eventBus.$emit('openNotif',data);
            // eventBus.$emit('loadingDone');
        },
        getBack: function(data) {
            if (this.instance) {
                eventBus.$emit('setInstance',this.instance);
                eventBus.$emit('setGetUrl',this.instance);
            }
            if (data > 0) {data = this.pathData[this.pathData.length-2].id;}
            if (data==0) { data=-2 }
            this.getData(data);
        },
        activeInstance: function (data) {
            this.onInstance=data;
        },
        toggleExplore: function() {
            eventBus.$emit('toggleExplore');
        },
        printUrl: function(id) {
            // eventBus.$emit('loadingStart');
            let url;
            if (id) {url=this.pathUrl+'/'+id}
            else {url=this.pathUrl;}

            let printUrl;
            let linger=url.indexOf('-1');
            let reset=url.indexOf('-2');
            if (linger > 0 || reset > 0) {
                printUrl="Invalid";
            } else {
                printUrl=url.replace(this.instance+'/', "");
            }
            eventBus.$emit('printUrl'+this.urlListener,printUrl);
            return url;
        },
        emit: function () {
            const l = this.pathData.length;
            const li = l-1;
            if (this.independent!==true) {
                if(li === this.maxLevel) {
                    eventBus.$emit('lastLevel',
                        {'data':this.pathData[li], 'parent':this.pathData[l-2]});
                }
                // prevent table not showing when change submenu to which has higher level (free to delete)
                else if(li > this.maxLevel) {

                    let diff = li-this.maxLevel;
                    let temp = [];
                    for(let x=0; x<l-diff; x++) {
                        temp.push(this.pathData[x]);
                    }
                    eventBus.$emit('lastLevel', {'data':temp[l-diff-1], 'parent':temp[l-diff-2]});
                }
                else {
                    eventBus.$emit('lastLevel',this.pathData[li]);
                }
            }
        }
    },
    computed: {
      countOpt: function () {
        return this.filteredData.length
      }
    },
    created: function () { 
        this.getData(-1);
        eventBus.$on('refreshPath'+this.instance, this.getData);
        eventBus.$on('onInstance', this.activeInstance);
        if (this.pathData.length>0) {
            eventBus.$emit('lastLevel',this.pathData[this.pathData.length-1]);    
        }
    }
}
</script>

<style>

</style>
