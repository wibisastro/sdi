<template>
    <div>
        <b-form-group>
            <b-form-checkbox-group
                v-model="selected"
                :options="options"
                name="flavour-2a">
            </b-form-checkbox-group>
        </b-form-group>
    </div>
</template>

<script>
    module.exports = {
        name: "field-referensi-daftar-data",
        props: {
            modelValue:""
        },
    computed: {
        // kompat v-model Vue 2 (prop `value` -> `modelValue`)
        value: {
            get() { return this.modelValue; },
            set(v) { this.$emit('update:modelValue', v); },
        },
    },
        data: function () {
            return {
                data: '',
                selected: [],
                options: [],
                getUrl: "/sdi/ref_referensi/table",
            }
        },
        methods: {
            initialize: function () {
                axios.get(this.getUrl)
                    .then(response => {
                        var data = response.data;
                        if (response.data)
                        {
                            response.data.forEach((row, i) => {
                              this.options[i] = {value: row.id, text: row.nama}
                            });
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', err.response.data))
            }
        },
        created: function () {
            this.initialize();
            this.data=this.value;
        },
        watch: {
            data: function(){
                if(this.data){
                    this.selected=this.data.split(",");
                }
            },
            selected: function(){
                this.$emit('update:modelValue', this.selected);
            }
        }
    }
</script>

<style scoped>

</style>
