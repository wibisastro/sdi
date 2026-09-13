<template>
  <div class="progress" :style="height ? { height: height } : null">
    <div class="progress-bar" role="progressbar"
      :class="[variant ? 'bg-' + variant : '', striped || animated ? 'progress-bar-striped' : '', animated ? 'progress-bar-animated' : '']"
      :style="{ width: percent + '%' }" :aria-valuenow="value" aria-valuemin="0" :aria-valuemax="max">
      <span v-if="showProgress">{{ percent }}%</span>
      <span v-else-if="showValue">{{ value }}</span>
      <slot></slot>
    </div>
  </div>
</template>
<script>
export default {
  name: 'b-progress',
  props: {
    value: { type: [Number, String], default: 0 },
    max: { type: [Number, String], default: 100 },
    variant: String, height: String,
    showProgress: Boolean, showValue: Boolean, animated: Boolean, striped: Boolean,
    precision: { type: [Number, String], default: 0 },
  },
  computed: {
    percent() {
      const m = Number(this.max) || 100
      const p = Math.min(100, Math.max(0, (Number(this.value) || 0) / m * 100))
      return Number(p.toFixed(Number(this.precision) || 0))
    },
  },
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
