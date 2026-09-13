<template>
  <div class="tab-pane" :class="{ active: isActive }" v-show="isActive" role="tabpanel"><slot></slot></div>
</template>
<script>
export default {
  name: 'b-tab',
  inject: { bTabs: { default: null } },
  props: { title: { type: String, default: '' }, active: Boolean, disabled: Boolean },
  computed: { isActive() { return this.bTabs ? this.bTabs.isActive(this) : true } },
  created() { if (this.bTabs) this.bTabs.register(this) },
  unmounted() { if (this.bTabs) this.bTabs.unregister(this) },
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
