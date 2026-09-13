<template>
    <div>
        <div class="input-group mb-3">
            <select class="form-control" v-model="type">
                <option v-for="x in options" v-bind:key="x.id" :value="x.id">
                    {{ x.nama }}
                </option>
            </select>
            <div class="input-group-append" v-if="type == 'Spasial'">
                <button
                    @click="setAddField"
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
        name: "field-jenis",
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
                    {id: 'Statistik', nama: 'Statistik'},
                    {id: 'Spasial', nama: 'Spasial'},
                    {id: 'Keuangan', nama: 'Keuangan'}
                ],
            }
        },
        methods: {
            setAddField: function(){
                eventBus.$emit(`set-jenis-spasial`, this.value);
            }
        },
        watch: {
            value: function(){
                this.type = this.value;
            },
            type: function () {
                this.$emit('update:modelValue', this.type);

                if(this.type == 'angka'){
                    eventBus.$emit(`set-jenis-spasial`, this.type);
                }
            }
        }
    }
</script>

<style scoped>

</style>
