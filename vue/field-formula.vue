<template>
    <div v-if="proses">
        <label>Formula</label>
        <textarea v-model="data" class="form-control"></textarea>
    </div>
</template>

<script>
    module.exports = {
        name: "field-formula",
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
                data: this.value,
                proses: false
            }
        },
        methods: {
            initialize: function (type) {
                if(type == 'formula'){
                    this.proses = true;
                }else{
                    this.data = null;
                    this.proses = false;
                }
            }
        },
        created: function () {
            eventBus.$on('set-formula', this.initialize);
        },
        watch: {
            value: function(){
                this.data = this.value;
            },
            data: function () {
                this.$emit('update:modelValue', this.data);
            }
        }
    }
</script>

<style scoped>

</style>
