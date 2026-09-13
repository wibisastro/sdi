<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
<template>
  <li><form class="px-3 py-2" @submit.prevent="$emit('submit', $event)"><slot></slot></form></li>
</template>
<script>
export default { name: 'b-dropdown-form', emits: ['submit'] }
</script>
