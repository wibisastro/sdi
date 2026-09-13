<template>
  <ul class="list-group" :class="flush ? 'list-group-flush' : ''"><slot></slot></ul>
</template>
<script>
export default { name: 'b-list-group', props: { flush: Boolean } }
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
