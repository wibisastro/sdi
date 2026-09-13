<template>
  <div :class="fluid ? 'container-fluid' : 'container'"><slot></slot></div>
</template>
<script>
export default { name: 'b-container', props: { fluid: { type: [Boolean, String], default: false } } }
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
