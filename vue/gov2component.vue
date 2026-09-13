<template>
    <div>
        <field-opd v-if="isMe('opd_id')" v-model="content"></field-opd>
        <field-kode-referensi v-else-if="isMe('kode_referensi_id')" v-model="content"></field-kode-referensi>
        <field-daftar-data v-else-if="isMe('daftar_data_id')" v-model="content"></field-daftar-data>
        <field-produsen v-else-if="isMe('produsen_opd_id')" v-model="content"></field-produsen>
        <field-wali-data v-else-if="isMe('wali_data_opd_id')" v-model="content"></field-wali-data>
        <field-meta-data v-else-if="isMe('meta_data_id')" v-model="content"></field-meta-data>
        <field-puskesmas v-else-if="isMe('puskesmas_id')" v-model="content"></field-puskesmas>
        <field-sifat-data v-else-if="isMe('sifat_data_id')" v-model="content"></field-sifat-data>
        <field-referensi-daftar-data v-else-if="isMe('referensi_id')" v-model="content"></field-referensi-daftar-data>
        <field-ref-satuan v-else-if="isMe('satuan_id')" v-model="content"></field-ref-satuan>
        <field-type v-else-if="isMe('type')" v-model="content"></field-type>
        <field-pertumbuhan v-else-if="isMe('pertumbuhan_id')" v-model="content"></field-pertumbuhan>
        <field-ref-urusan v-else-if="isMe('urusan_id')" v-model="content"></field-ref-urusan>
        <field-data-formula v-else-if="isMe('data_formula_id')" v-model="content"></field-data-formula>
        <field-formula v-else-if="isMe('formula')" v-model="content"></field-formula>
        <field-jenis v-else-if="isMe('jenis')" v-model="content"></field-jenis>
        <field-jenis-spasial v-else-if="isMe('jenis_spasial')" v-model="content"></field-jenis-spasial>
    </div>
</template>
<script>
    module.exports = {
        name: 'gov2component',
        props: {
            componentName: String,
            modelValue: '',
        },
    computed: {
        // kompat v-model Vue 2 (prop `value` -> `modelValue`)
        value: {
            get() { return this.modelValue; },
            set(v) { this.$emit('update:modelValue', v); },
        },
    },
        data: function() {
            return {
                content: this.value
            }
        },
        methods: {
            isMe: function (fieldName = null) {
                if (!fieldName)
                {
                    return this.useDatePickerFields.includes(this.componentName)
                } else {
                    return this.componentName === fieldName;
                }
            }
        },
        components: {
            'field-opd': httpVueLoader('/sdi/vue/field-opd.vue'),
            'field-kode-referensi': httpVueLoader('/sdi/vue/field-kode-referensi.vue'),
            'field-daftar-data': httpVueLoader('/sdi/vue/field-daftar-data.vue'),
            'field-produsen': httpVueLoader('/sdi/vue/field-produsen.vue'),
            'field-wali-data': httpVueLoader('/sdi/vue/field-wali-data.vue'),
            'field-meta-data': httpVueLoader('/sdi/vue/field-meta-data.vue'),
            'field-puskesmas': httpVueLoader('/sdi/vue/field-puskesmas.vue'),
            'field-sifat-data': httpVueLoader('/sdi/vue/field-sifat-data.vue'),
            'field-referensi-daftar-data': httpVueLoader('/sdi/vue/field-referensi-daftar-data.vue'),
            'field-ref-satuan': httpVueLoader('/sdi/vue/field-ref-satuan.vue'),
            'field-type': httpVueLoader('/sdi/vue/field-type.vue'),
            'field-pertumbuhan': httpVueLoader('/sdi/vue/field-pertumbuhan.vue'),
            'field-ref-urusan': httpVueLoader('/sdi/vue/field-ref-urusan.vue'),
            'field-data-formula': httpVueLoader('/sdi/vue/field-data-formula.vue'),
            'field-formula': httpVueLoader('/sdi/vue/field-formula.vue'),
            'field-jenis': httpVueLoader('/sdi/vue/field-jenis.vue'),
            'field-jenis-spasial': httpVueLoader('/sdi/vue/field-jenis-spasial.vue'),
        },
        watch: {
            value: function() {
                this.content = this.value;
            },
            content: function () {
                this.$emit('update:modelValue', this.content);
            }
        }
    }
</script>

<style>

</style>