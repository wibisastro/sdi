<template>
    <div>
        <b-spinner small v-if="loading"></b-spinner>
        <select2 :options="options" v-model="id" v-if="proses" modal-id="modal-tall" class="col-lg-12"></select2>
    </div>
</template>

<script>
    module.exports = {
        name: "field-ref-urusan",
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
                id: this.value,
                getUrl: "/sdi/ref_urusan/getUrusanAll",
                options: [],
                proses: false,
                loading: true
            }
        },
        components: {
          'select2': httpVueLoader('/sdi/vue/select2.vue'),
        },
        methods: {
            initialize: function () {
                axios.get(this.getUrl)
                    .then(response => {
                        if (response.data) {
                            response.data.forEach((row, i) => {
                                var opd = row.opd ? row.opd.toUpperCase() : '-';

                                this.options[i] = {
                                    id: row.id,
                                    text: opd + ': ' + row.nama
                                }
                            });
                            this.loading=false;
                            this.proses = true;
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', err.response.data))
            }
        },
        created: function () {
            this.initialize();
        },
        watch: {
            value: function(){
                this.id = this.value;
            },
            id: function () {
                this.$emit('update:modelValue', this.id);
                let obj = this.options.filter(obj => {
                    return obj.id === this.id
                })[0];

                try {
                    obj['id']   = this.id;
                    obj['name'] = 'urusan_id';
                    eventBus.$emit(`set_chain`, obj);

                    if(obj){
                        this.emit(obj)
                    }
                } catch (e) {

                }
            }
        }
    }
</script>

<style scoped>

</style>
