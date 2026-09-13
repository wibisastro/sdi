<template>
    <div v-if="proses">
        <label>Data Formula</label>
        <select2 :options="options" v-model="id" placeholder="Pilih Data Formula" class="col-lg-12"></select2>
    </div>
</template>

<script>
    module.exports = {
        name: "field-data-formula",
        props: ['modelValue'],
    computed: {
        // kompat v-model Vue 2 (prop `value` -> `modelValue`)
        value: {
            get() { return this.modelValue; },
            set(v) { this.$emit('update:modelValue', v); },
        },
    },
        data: function () {
            return {
                id: [],
                getUrl: "/sdi/metadata/getDaftarData",
                options: [],
                proses: false,
                loading: true
            }
        },
        components: {
          'select2': httpVueLoader('/sdi/vue/select2-tags.vue'),
        },
        methods: {
            initialize: function (type) {
                if(type == 'formula'){
                    if(Array.isArray(this.value)){
                        this.id = this.value;
                    }

                    axios.get(this.getUrl)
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
                }else{
                    this.id = [];
                    this.proses = false;
                }
            }
        },
        mounted () {
            eventBus.$on('set-data-formula', this.initialize);
        },
        watch: {
            value: function(){
                this.id = this.value;
            },
            id: function () {
                this.$emit('update:modelValue', this.id);
            }
        }
    }
</script>

<style scoped>

</style>
