<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
<template>
  <div :class="{ 'table-responsive': responsive }" :style="stickyHeader ? { maxHeight: typeof stickyHeader === 'string' ? stickyHeader : '300px', overflowY: 'auto' } : null">
    <table class="table" :class="{ 'table-striped': striped, 'table-hover': hover, 'table-bordered': bordered || outlined, 'table-sm': small }">
      <caption v-if="caption">{{ caption }}</caption>
      <thead>
        <tr>
          <th v-for="f in normalizedFields" :key="f.key" :class="f.class">{{ f.label }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="busy"><td :colspan="normalizedFields.length" class="text-center"><span class="spinner-border spinner-border-sm"></span> Memuat...</td></tr>
        <tr v-else-if="pagedItems.length === 0 && showEmpty"><td :colspan="normalizedFields.length" class="text-center">{{ emptyText }}</td></tr>
        <tr v-for="(row, ri) in pagedItems" :key="ri" v-show="!busy" @click="$emit('row-clicked', row, ri, $event)">
          <td v-for="f in normalizedFields" :key="f.key" :class="f.class">
            <slot :name="'cell(' + f.key + ')'" :item="row" :value="row[f.key]" :index="ri">{{ format(row, f) }}</slot>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
<script>
export default {
  name: 'b-table',
  props: {
    items: { type: Array, default: () => [] },
    fields: { type: Array, default: null },
    perPage: { type: [Number, String], default: 0 },
    currentPage: { type: [Number, String], default: 1 },
    busy: Boolean, striped: Boolean, hover: Boolean, bordered: Boolean, outlined: Boolean, small: Boolean,
    showEmpty: Boolean, emptyText: { type: String, default: 'Tidak ada data' },
    caption: String, stickyHeader: { type: [Boolean, String], default: false }, responsive: { type: [Boolean, String], default: false },
  },
  emits: ['row-clicked'],
  computed: {
    normalizedFields() {
      let fs = this.fields
      if (!fs || !fs.length) fs = this.items.length ? Object.keys(this.items[0]) : []
      return fs.map(f => (f && typeof f === 'object')
        ? { key: f.key, label: f.label != null ? f.label : this.humanize(f.key), class: f.class, formatter: f.formatter }
        : { key: f, label: this.humanize(f) })
    },
    pagedItems() {
      const pp = Number(this.perPage) || 0
      if (!pp) return this.items
      const cp = Math.max(1, Number(this.currentPage) || 1)
      return this.items.slice((cp - 1) * pp, cp * pp)
    },
  },
  methods: {
    humanize(k) { return String(k).replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) },
    format(row, f) { return typeof f.formatter === 'function' ? f.formatter(row[f.key], f.key, row) : row[f.key] },
  },
}
</script>
