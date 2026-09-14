<template>
    <div>
        <b-collapse id="filter-pencarian">
            <b-overlay :show="loading">
                <b-card class="mb-3">
                    <p class="card-text"><b>Pencarian</b></p>
                    <hr>
                    <div class="row clearfix">
                        <div class="col-lg-12">
                            <div class="row">
                                <b-col cols="12 mt-3">
                                    <b-row>
                                        <div class="col-lg-12">Kata Kunci</div>
                                        <div class="col-lg-12">
                                            <input v-model="keyword" type="text" class="form-control" placeholder="Masukan Kata Kunci">
                                        </div>
                                    </b-row>
                                </b-col>
                                <b-col cols="3 mt-3">
                                    <b-row>
                                        <div class="col-lg-12">Referensi</div>
                                        <div class="col-lg-12">
                                            <select2-tags
                                                style="width: 100%;"
                                                :options="optionsReferensi"
                                                v-model="referensiIds"
                                                placeholder="Pilih Referensi">
                                            </select2-tags>
                                        </div>
                                    </b-row>
                                </b-col>
                                <b-col cols="3 mt-3">
                                    <b-row>
                                        <div class="col-lg-12">Type</div>
                                        <div class="col-lg-12">
                                            <select2-tags
                                                style="width: 100%;"
                                                :options="optionsType"
                                                v-model="type"
                                                placeholder="Pilih Type">
                                            </select2-tags>
                                        </div>
                                    </b-row>
                                </b-col>
                                <b-col cols="3 mt-3">
                                    <b-row>
                                        <div class="col-lg-12">Jenis</div>
                                        <div class="col-lg-12">
                                            <select class="form-control" v-model="jenis">
                                                <option v-for="x in optionsJenis" v-bind:key="x.id" :value="x.id">
                                                    {{ x.nama }}
                                                </option>
                                            </select>
                                        </div>
                                    </b-row>
                                </b-col>
                                <b-col cols="3 mt-3">
                                    <b-row>
                                        <div class="col-lg-12">Urusan</div>
                                        <div class="col-lg-12">
                                            <select2
                                                style="width: 100%;"
                                                :options="optionsUrusan"
                                                v-model="urusan"
                                                placeholder="Pilih Urusan">
                                            </select2>
                                        </div>
                                    </b-row>
                                </b-col>
                            </div>
                            <div class="row mt-3">
                                <div class="col-lg-12">
                                    <button @click="search()" type="button" class="btn btn-primary float-end ms-2">Cari</button>
                                    <button @click="reset()" type="button" class="btn btn-secondary float-end">Reset</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </b-card>
            </b-overlay>
        </b-collapse>
    </div>
</template>
<script>
    module.exports = {
        name: "filter-search",
        components: {
            'select2-tags': httpVueLoader('/sdi/vue/select2-tags.vue'),
            'select2': httpVueLoader('/sdi/vue/select2.vue'),
        },
        props: {
            postUrl: String,
            getUrl: String,
            instance: {
                type: String,
                default: ''
            },
            // opsional: satu endpoint GET {referensi:[{id,text}], urusan:[{id,text}]} pengganti dua GET bawaan
            // (/sdi/ref_referensi/table butuh role admin -> halaman publik seperti DCAT memakai endpoint sendiri)
            optionsUrl: {
                type: String,
                default: ''
            },
        },
        data () {
            return {
                loading: false,
                postCmd: 'search',
                keyword: '',
                referensiIds: [],
                optionsReferensi: [],
                type: [],
                optionsType: [
                    {id: 'angka', text: 'Angka'},
                    {id: 'formula', text: 'Formula'},
                    {id: 'pertumbuhan', text: 'Pertumbuhan'}
                ],
                optionsJenis: [
                    {id: 'Spasial', nama: 'Spasial'},
                    {id: 'Statistik', nama: 'Statistik'},
                    {id: 'Keuangan', nama: 'Keuangan'}
                ],
                jenis: null,
                optionsUrusan: [],
                urusan: null
            }
        },
        methods: {
            reset: function(){
                this.loading = true;
                this.jenis = null;
                this.referensiIds = [];
                this.keyword = '';
                this.type = [];
                this.urusan = null;
                
                axios.get(`${this.getUrl}/resetSearch`)
                    .then(response => {
                        this.keyword = '';
                        this.referensiIds = [];
                        this.type = [];

                        eventBus.$emit(`refreshData${this.instance}`, -1);
                        this.loading = false;
                    })
                    .catch(err => eventBus.$emit('openNotif', sdiErr(err)))
            },
            search: function(){
                this.loading = true;
                var params = {
                    cmd: this.postCmd,
                    data: {
                        keyword: this.keyword,
                        search_referensi: this.referensiIds,
                        search_type: this.type,
                        search_jenis: this.jenis,
                        search_urusan: this.urusan
                    }
                };
                axios.post(this.postUrl, params)
                    .then(response => {
                        if (response) {
                            if (response.hasOwnProperty('data')) {
                                if (response.data.hasOwnProperty('class')) {
                                    if (response.data.class === 'success') {
                                        eventBus.$emit(`refreshData${this.instance}`, -1);
                                        this.loading = false;
                                    }
                                }
                            }
                        }
                    })
                    .catch(e => {
                        console.log(e);
                        this.loading = false;
                    })
            },
            loadReferensi: function () {
                axios.get('/sdi/ref_referensi/table')
                    .then(response => {
                        if (response.data) {
                            response.data.forEach((row, i) => {
                                this.optionsReferensi[i] = {
                                    id: row.id,
                                    text: row.nama
                                }
                            });
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', sdiErr(err)))
            },
            loadOptions: function () {
                axios.get(this.optionsUrl)
                    .then(response => {
                        var data = response.data || {};
                        (data.referensi || []).forEach((row, i) => { this.optionsReferensi[i] = {id: row.id, text: row.text}; });
                        (data.urusan || []).forEach((row, i) => { this.optionsUrusan[i] = {id: row.id, text: row.text}; });
                    })
                    .catch(err => eventBus.$emit('openNotif', sdiErr(err)))
            },
            loadUrusan: function () {
                axios.get('/sdi/metadata/getUrusanKategori')
                    .then(response => {
                        if (response.data) {
                            response.data.forEach((row, i) => {
                                this.optionsUrusan[i] = {
                                    id: row.id,
                                    text: row.nama
                                }
                            });
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', sdiErr(err)))
            }
        },
        created () {
            if (this.optionsUrl) {
                this.loadOptions();
            } else {
                this.loadReferensi();
                this.loadUrusan();
            }
        },
        mounted() {
        },
    }
</script>