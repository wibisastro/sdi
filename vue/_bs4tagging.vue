<template>
  <span class="sdi-tagging">
    <b-dropdown text="Tags" size="sm" variant="success" right>
        <li class="px-2 py-1">
            <b-form-input
                    v-model="search"
                    autocomplete="off"
                    type="search"
                    size="sm"
                    placeholder="Cari tag...">
            </b-form-input>
        </li>
        <b-dropdown-divider></b-dropdown-divider>
        <b-dropdown-item v-if="loading" :disabled="true">
            Memuat...
        </b-dropdown-item>
        <b-dropdown-item v-for="item in filteredData"
                         @click="setTag('setTag', source_id, item.id)"
                         v-bind:key="item.id"
                         :disabled="item.disabled">
            {{ setLabel(item) }}
        </b-dropdown-item>

        <b-dropdown-item v-if="!loading && (!filteredData || filteredData.length === 0)" :disabled="true">
            Tag tidak ditemukan
        </b-dropdown-item>
    </b-dropdown>
  </span>
</template>

<script>
    // Vue 3 + shim b-dropdown BS5 (bv.js framework): daftar dimuat saat menu dibuka lewat event DOM
    // Bootstrap 5 `show.bs.dropdown` (event BootstrapVue `bv::dropdown::show` tidak pernah dipancarkan).
    // Sumber daftar: prop `tags` (sudah dimuat induk sdi-tablepack via getTags) → fallback GET {getUrl}/table/1/-1.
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
            tags: {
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
                loading: false,
                loaded: false,
                gridData: [],
                form: new Form(),
                search: '',
                options: [],
            }
        },
        methods: {
            setLabel: function(data){
                let nama = String(data.nama ?? data.fullname ?? '');
                let kode = String(data.kode ?? data.account_id ?? '');
                let label = '';
                if(nama.length > 32){
                    label = kode+" - "+nama.substring(0,32)+"...";
                }else{
                    label = kode+" - "+nama;
                }
                return label;
            },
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
                this.search = '';
                this.isActive=false;
            },
            hasTags: function () {
                return Array.isArray(this.tags) && this.tags.some(row => row && typeof row === 'object');
            },
            getData: function () {
                if (this.hasTags()) {
                    this.loadData(this.tags);
                    return;
                }
                if (this.loading || this.loaded) { return; }
                var url = this.getUrl + (this.isTable2 ? '/table2/1/-1' : '/table/1/-1');
                this.loading = true;
                axios.get(url)
                    .then(response => { this.loadData(response.data); this.loaded = true; })
                    .catch(error =>  eventBus.$emit('openNotif',sdiErr(error)))
                    .finally(() => { this.loading = false; });
            },
            unSetTag: function(data) {
                this.setTag('unSetTag',this.source_id,0,data);
            },
            loadData: function(data) {
                // respons kosong = {"data":"empty","level":"1"} (bukan array); baris non-objek dibuang
                data = Array.isArray(data) ? data.filter(row => row && typeof row === 'object') : [];
                if (data.length > 0 && this.tagWhen.length > 0 && !this.isTagWilayah) {
                    const label = data[0].level_label;
                    if(!this.tagWhen.includes(label)) {
                        data = [{ id: 0, kode: '00', nama: 'Invalid reference level', disabled: true }];
                    }
                }
                if(!this.isTagWilayah){
                    this.options = data.map(row => ({
                        id: row.id,
                        kode: row.kode,
                        nama: row.nama,
                        level: row.level,
                        disabled: !!row.disabled,
                        text: `${row.nama}`
                    }));
                }else{
                    this.options = data.map(row => ({
                        id: row.id,
                        nama: row.fullname,
                        kode: row.account_id,
                        disabled: !!row.disabled,
                        text: `${row.fullname}`
                    }));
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
            // Opsi utama diisi watcher `tags` (daftar induk). Fallback fetch dipicu beberapa jalur sekaligus:
            // `show.bs.dropdown` (Bootstrap 5, menggelembung dari tombol toggle), mouseenter, dan click.
            this._onShow = () => { this.getData(); };
            if (this.$el && this.$el.addEventListener) {
                ['show.bs.dropdown', 'mouseenter', 'click'].forEach(ev => this.$el.addEventListener(ev, this._onShow));
            }
        },
        beforeUnmount: function() {
            if (this._onShow && this.$el && this.$el.removeEventListener) {
                ['show.bs.dropdown', 'mouseenter', 'click'].forEach(ev => this.$el.removeEventListener(ev, this._onShow));
            }
        },
        watch: {
            tags: {
                immediate: true,
                handler: function () {
                    if (this.hasTags()) { this.loadData(this.tags); this.loaded = true; }
                }
            },
            value: function(){
                this.id = this.value;
            },
            id: function () {
                this.setTag('setTag', this.sc_id, this.id);
            }
        }
    }
</script>
<style>
/* global (bukan scoped): ul.dropdown-menu dirender shim b-dropdown, di luar jangkauan scope komponen ini */
.sdi-tagging ul.dropdown-menu {
  max-height: 260px;
  min-width: 16rem;
  overflow-y: auto;
  overflow-x: hidden;
}
</style>
