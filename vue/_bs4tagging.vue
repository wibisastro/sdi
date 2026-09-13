<template>
    <!--<b-dropdown id="tags" text="Tags" size="sm" variant="success">
        <b-dropdown-form>
          <select2 :options="options" v-model="id" v-if="isActive" style="width:100%"></select2>
        </b-dropdown-form>
    </b-dropdown>-->
    <b-dropdown id="tags" text="Tags" size="sm" variant="success">
        <b-row>
            <b-col>
                <b-form-input
                        v-model="search"
                        autocomplete="off"
                        type="search"
                        placeholder="Cari tag...">
                </b-form-input>
            </b-col>
        </b-row>
        <b-dropdown-divider></b-dropdown-divider>
        <b-dropdown-item v-for="item in filteredData"
                         @click="setTag('setTag', source_id, item.id)"
                         v-bind:key="item.id"
                         :disabled="item.disabled">
            {{ setLabel(item) }}
        </b-dropdown-item>

        <b-dropdown-item v-if="!filteredData || filteredData.length === 0" :disabled="true">
            Tag tidak ditemukan
        </b-dropdown-item>
    </b-dropdown>
</template>

<script>
    module.exports = {
        name: 'bs4tagging',
        props: {
            value:0,
            getUrl: String,
            postUrl: String,
            source_id: Number,
            instance: {
                type: String,
                default: ""
            },
            tagLimit: Number,
            tagWhen: {
                type: Array,
                default: function () {
                    return []
                }
            },
            isTagWilayah: false,
            isTable2: false,
        },
        data() {
            return {
                sc_id:this.source_id,
                id: this.value,
                isActive: false,
                gridData: [],
                form: new Form(),
                search: '',
                options: [],
            }
        },
        components: {
          'select2': httpVueLoader('/sdi/vue/select2.vue'),
        },
        methods: {
            setLabel: function(data){
                let nama = data.hasOwnProperty('nama') ? data.nama : data.fullname;
                let kode = data.hasOwnProperty('kode') ? data.kode : data.account_id;
                let label = '';
                if(nama.length > 32){
                    label = kode+" - "+nama.substring(0,32)+"...";
                }else{
                    label = kode+" - "+nama.substring(0,32);
                }
                return label;
            },
            /*
            selectedTag: function (data) {
                for (let row in this.taggedData) {
                    if (this.taggedData[row]['target_id']==data) {
                        return true;
                    } else {
                        return false;
                    }
                }
            },
            */
            onTagLimit: function () {
                if (this.tagLimit) {
                    return this.gridData.length <= this.tagLimit;
                } else {
                    return true;
                }
            },
            formSuccess: function (data) {
                eventBus.$emit('refreshData'+this.instance);
                eventBus.$emit('refreshTags'+this.instance);
                eventBus.$emit('openNotif',data);
                if (data['callback']) {this[data['callback']]();}
            },
            formFail: function (data) {
                console.log(data);
                eventBus.$emit('openNotif',data);
                // if (data['callback']) {this[data['callback']]();}
            },
            setTag: function (cmd,source_id,target_id,id="") {
                this.form['cmd'] = cmd;
                this.form['source_id'] = source_id;
                if (cmd === "setTag") {
                    this.form['target_id'] = target_id;
                } else {
                    this.form['id'] = id;
                }
                this.form.submit('post',this.postUrl)
                    .then(data => this.formSuccess(data))
                    .catch(error => this.formFail(error));
                this.options=[];
                this.isActive=false;
            },
            getData: function () {
                if(this.isTable2){
                    var url=this.getUrl+'/table2/1/-1';
                }else{
                    var url=this.getUrl+'/table/1/-1';
                }

                axios.get(url)
                    .then(response => this.loadData(response.data))
                    .catch(error =>  eventBus.$emit('openNotif',error.response.data));
            },
            unSetTag: function(data) {
                this.setTag('unSetTag',this.source_id,0,data);
            },
            loadData: function(data) {
                this.options=[];
                if (data) {
                    const label = data[0].level_label;
                    if (this.tagWhen.length > 0) {
                        if(!this.tagWhen.includes(label) && !this.isTagWilayah) {
                            data = [];
                            const row = {};
                            row.id = 0;
                            row.kode = '00';
                            row.nama = 'Invalid reference level';
                            row.disabled = true;
                            data.push(row);
                        }
                    }
                }
                if(!this.isTagWilayah){
                    data.forEach((row, i) => {
                        this.options[i] = {
                            id              :row.id, 
                            kode            :row.kode,
                            nama            :row.nama,
                            level           :row.level,
                            text            :`${row.nama}`
                        }
                    });
                }else{
                    data.forEach((row, i) => {
                        this.options[i] = {
                            id              :row.id, 
                            nama            :row.fullname,
                            kode            : row.account_id,
                            text            :`${row.fullname}`
                        }
                    });
                }
                this.isActive=true;
            },
        },
        computed: {
          filteredData() {
            const query = this.search.toLowerCase();
            if (query && query.length) {
                return this.options.filter(function (row) {
                  return Object.keys(row).some(function (key) {
                    return String(row[key]).toLowerCase().indexOf(query) > -1
                  })
                })
            }
            return this.options
          }
        },
        created: function() {
            eventBus.$on('unSetTag'+this.source_id, this.unSetTag);
        },
        mounted: function() {
            eventBus.$on('bv::dropdown::show', bvEvent => {
                this.getData();
            });
        },
        watch: {
            value: function(){
                this.id = this.value;
            },
            id: function () {
                this.setTag('setTag', this.sc_id, this.id);
            }
        }
    }
</script>
<style scoped>
ul.dropdown-menu {
  max-height: 130px;
  overflow-y: auto;
  overflow-x: hidden;
}
.b-dropdown-form {
  padding: 0rem 0.2rem;
}
</style>