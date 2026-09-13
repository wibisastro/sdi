<template>
    <div v-if="proses">
        <label>Jenis Spasial</label>
        <select class="form-control" v-model="type">
            <option v-for="x in options" v-bind:key="x.id" :value="x.id">
                {{ x.nama }}
            </option>
        </select>
    </div>
</template>

<script>
    module.exports = {
        name: "field-jenis-spasial",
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
                type: this.value,
                options: [
                    {id: 'polygon', nama: 'Polygon'},
                    {id: 'point', nama: 'Point'},
                    {id: 'kombinasi', nama: 'Kombinasi'},
                    {id: 'tematik', nama: 'Tematik'},
                    {id: 'lingkaran', nama: 'Lingkaran'}
                ],
                proses: false
            }
        },
        methods: {
            initialize: function (type) {
                if(type == 'Spasial'){
                    this.proses = true;
                }else{
                    this.type = null;
                    this.proses = false;
                }
            }
        },
        created: function () {
            eventBus.$on('set-jenis-spasial', this.initialize);
        },
        watch: {
            value: function(){
                this.type = this.value;
            },
            type: function () {
                this.$emit('update:modelValue', this.type);
            }
        }
    }
</script>

<style scoped>

</style>
