<template>
  <nav v-if="pages > 1">
    <ul class="pagination" :class="[size ? 'pagination-' + size : '', align === 'center' ? 'justify-content-center' : '', align === 'right' ? 'justify-content-end' : '']">
      <li class="page-item" :class="{ disabled: current <= 1 }"><a class="page-link" href="#" @click.prevent="go(current - 1)">&laquo;</a></li>
      <li v-for="p in visiblePages" :key="p" class="page-item" :class="{ active: p === current }">
        <a class="page-link" href="#" @click.prevent="go(p)">{{ p }}</a>
      </li>
      <li class="page-item" :class="{ disabled: current >= pages }"><a class="page-link" href="#" @click.prevent="go(current + 1)">&raquo;</a></li>
    </ul>
  </nav>
</template>
<script>
export default {
  name: 'b-pagination',
  props: { modelValue: { type: [Number, String], default: 1 }, totalRows: { type: [Number, String], default: 0 }, perPage: { type: [Number, String], default: 20 }, limit: { type: [Number, String], default: 7 }, size: String, align: String },
  emits: ['update:modelValue', 'input', 'change'],
  computed: {
    current() { return Math.max(1, Number(this.modelValue) || 1) },
    pages() { return Math.max(1, Math.ceil((Number(this.totalRows) || 0) / (Number(this.perPage) || 1))) },
    visiblePages() {
      const lim = Number(this.limit) || 7, half = Math.floor(lim / 2)
      let start = Math.max(1, this.current - half), end = Math.min(this.pages, start + lim - 1)
      start = Math.max(1, end - lim + 1)
      const out = []; for (let p = start; p <= end; p++) out.push(p); return out
    },
  },
  methods: {
    go(p) {
      if (p < 1 || p > this.pages || p === this.current) return
      this.$emit('update:modelValue', p); this.$emit('input', p); this.$emit('change', p)
    },
  },
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
