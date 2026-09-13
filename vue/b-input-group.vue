<template>
  <div class="input-group" :class="size ? 'input-group-' + size : ''">
    <span v-if="prepend" class="input-group-text">{{ prepend }}</span>
    <slot name="prepend"></slot>
    <slot></slot>
    <slot name="append"></slot>
    <span v-if="append" class="input-group-text">{{ append }}</span>
  </div>
</template>
<script>
export default { name: 'b-input-group', props: { prepend: String, append: String, size: String } }
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
