<template>
  <div>
    <ul class="nav nav-tabs" :class="{ 'nav-pills': pills, 'nav-fill': fill, 'nav-justified': justified }" role="tablist">
      <li v-for="(tab, i) in tabs" :key="i" class="nav-item" role="presentation">
        <button type="button" class="nav-link" :class="{ active: i === activeIndex, disabled: tab.disabled }"
          @click="select(i)">{{ tab.title }}</button>
      </li>
    </ul>
    <div class="tab-content pt-3"><slot></slot></div>
  </div>
</template>
<script>
export default {
  name: 'b-tabs',
  props: { modelValue: { type: Number, default: undefined }, pills: Boolean, fill: Boolean, justified: Boolean },
  emits: ['update:modelValue', 'input', 'activate-tab'],
  data() { return { tabs: [], activeIndex: 0 } },
  provide() { return { bTabs: this } },
  watch: {
    modelValue(v) { if (typeof v === 'number') this.activeIndex = v },
  },
  methods: {
    register(tab) {
      this.tabs.push(tab)
      const idx = this.tabs.length - 1
      if (tab.active && this.modelValue === undefined) this.activeIndex = idx
      return idx
    },
    unregister(tab) {
      const i = this.tabs.indexOf(tab); if (i >= 0) this.tabs.splice(i, 1)
    },
    isActive(tab) { return this.tabs.indexOf(tab) === this.activeIndex },
    select(i) {
      if (this.tabs[i] && this.tabs[i].disabled) return
      this.activeIndex = i; this.$emit('update:modelValue', i); this.$emit('input', i); this.$emit('activate-tab', i)
    },
  },
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
