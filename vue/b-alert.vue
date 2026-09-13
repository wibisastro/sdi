<template>
  <div v-if="visible" class="alert" role="alert"
    :class="['alert-' + variant, dismissible ? 'alert-dismissible' : '']">
    <slot></slot>
    <button v-if="dismissible" type="button" class="btn-close" aria-label="Close" @click="dismiss"></button>
  </div>
</template>
<script>
export default {
  name: 'b-alert',
  props: {
    show: { type: [Boolean, Number, String], default: false },
    modelValue: { type: [Boolean, Number, String], default: undefined },
    variant: { type: String, default: 'info' },
    dismissible: Boolean,
  },
  emits: ['update:modelValue', 'dismissed'],
  data() { return { localShow: false } },
  computed: {
    visible() { return this.modelValue !== undefined ? !!this.modelValue : this.localShow },
  },
  watch: { show: { immediate: true, handler(v) { this.localShow = v === '' ? true : !!v } } },
  methods: {
    dismiss() { this.localShow = false; this.$emit('update:modelValue', false); this.$emit('dismissed') },
  },
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
