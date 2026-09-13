<template>
    <div v-if="proses">
        <label>Pertumbuhan</label>
        <select2 :options="options" v-model="id" modal-id="modal-tall" class="col-lg-12"></select2>
    </div>
</template>

<script>
    module.exports = {
        name: "field-pertumbuhan",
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
                getUrl: "/sdi/metadata/getDaftarData",
                options: [],
                proses: false,
                loading: true
            }
        },
        components: {
          'select2': httpVueLoader('/sdi/vue/select2.vue'),
        },
        methods: {
            initialize: function (type) {
                if(type == 'pertumbuhan'){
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
                    this.id = null;
                    this.proses = false;
                }
            }
        },
        created: function () {
            eventBus.$on('set-pertumbuhan', this.initialize);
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
