<template>
  <li class="list-group-item"
    :class="[variant ? 'list-group-item-' + variant : '', button || href ? 'list-group-item-action' : '', active ? 'active' : '', disabled ? 'disabled' : '']"
    :style="button ? { cursor: 'pointer' } : null"
    @click="$emit('click', $event)">
    <slot></slot>
  </li>
</template>
<script>
export default {
  name: 'b-list-group-item',
  props: { variant: String, button: Boolean, href: String, active: Boolean, disabled: Boolean },
  emits: ['click'],
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
