<template>
    <div>
        <div class="input-group mb-3">
            <select class="form-control" v-model="type">
                <option v-for="x in options" v-bind:key="x.id" :value="x.id">
                    {{ x.nama }}
                </option>
            </select>
            <div class="input-group-append">
                <button
                    title="Add Formula"
                    @click="setAddField"
                    :disabled="!type || type == 'angka'"
                    type="button"
                    class="btn btn-primary">
                    <i class="fa fa-refresh"></i>
                </button>
            </div>
        </div>
    </div>
</template>

<script>
    module.exports = {
        name: "field-type",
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
                    {id: 'angka', nama: 'Angka'},
                    {id: 'formula', nama: 'Formula'},
                    {id: 'pertumbuhan', nama: 'Pertumbuhan'}
                ],
            }
        },
        methods: {
            initialize: function () {
            },
            setAddField: function(){
                eventBus.$emit(`set-pertumbuhan`, this.value);
                eventBus.$emit(`set-data-formula`, this.value);
                eventBus.$emit(`set-formula`, this.value);
            }
        },
        mounted: function () {
            this.initialize();
        },
        watch: {
            value: function(){
                this.type = this.value;
            },
            type: function () {
                this.$emit('update:modelValue', this.type);

                if(this.type == 'angka'){
                    eventBus.$emit(`set-pertumbuhan`, this.type);
                    eventBus.$emit(`set-data-formula`, this.type);
                    eventBus.$emit(`set-formula`, this.type);
                }
            }
        }
    }
</script>

<style scoped>

</style>
