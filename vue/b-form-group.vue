<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
<template>
  <div class="mb-3" :id="id">
    <label v-if="label" class="form-label" :for="labelFor">{{ label }}</label>
    <slot></slot>
    <div v-if="description" class="form-text">{{ description }}</div>
    <div v-if="state === false && invalidFeedback" class="invalid-feedback d-block">{{ invalidFeedback }}</div>
  </div>
</template>
<script>
export default {
  name: 'b-form-group',
  props: { id: String, label: String, labelFor: String, description: String, invalidFeedback: String, state: { default: null } },
}
</script>
