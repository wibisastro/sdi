<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
<template>
  <input type="file" class="form-control" :multiple="multiple" :disabled="disabled" :accept="accept" :required="required" @change="onChange" />
</template>
<script>
export default {
  name: 'b-form-file',
  props: { modelValue: { default: null }, multiple: Boolean, disabled: Boolean, accept: String, required: Boolean, placeholder: String },
  emits: ['update:modelValue', 'change', 'input'],
  methods: {
    onChange(e) {
      const files = Array.from(e.target.files || [])
      const v = this.multiple ? files : (files[0] || null)
      this.$emit('update:modelValue', v); this.$emit('input', v); this.$emit('change', e)
    },
  },
}
</script>
